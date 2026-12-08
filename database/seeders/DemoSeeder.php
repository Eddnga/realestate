<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Membership;
use App\Models\MeterReading;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentAccount;
use Illuminate\Database\Seeder;

/**
 * The same sample data as the clickable prototype, for local testing only.
 * Logins (password "password"):
 *   Landlord  Jane Muthoni   0711 000 001
 *   Caretaker Peter Otieno   0711 000 002  (phone OTP; code appears in storage/logs/laravel.log)
 *   Tenant    Mary Wanjiku   0722 553 908  (phone OTP)
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $account = Account::create([
            'name' => 'Muthoni Properties',
            'plan_id' => Plan::where('slug', 'growth')->value('id'),
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'sms_balance' => 50,
            'paybill_display' => '522 533',
        ]);

        $jane = User::create(['name' => 'Jane Muthoni', 'phone' => '254711000001', 'email' => 'jane@example.com', 'password' => 'password']);
        $peter = User::create(['name' => 'Peter Otieno', 'phone' => '254711000002', 'password' => 'password']);

        Membership::create(['account_id' => $account->id, 'user_id' => $jane->id, 'role' => Role::Landlord->value]);
        Membership::create(['account_id' => $account->id, 'user_id' => $peter->id, 'role' => Role::Caretaker->value,
            'permissions' => ['add_tenants' => false, 'record_cash' => true]]);

        app(CurrentAccount::class)->runAs($account, function () use ($account, $peter) {
            $sun = Property::create(['name' => 'Sunrise Apartments', 'code_prefix' => 'SUN', 'location' => 'Kasarani, Nairobi', 'water_rate_cents' => 15000]);
            $kij = Property::create(['name' => 'Kijani Court', 'code_prefix' => 'KIJ', 'location' => 'Ruaka, Kiambu', 'water_rate_cents' => 12000]);
            $peter->caretakerProperties()->attach([$sun->id, $kij->id]);

            // [property, label, type, rent, garbage, tenant name, phone, previous reading, current reading or null, paid in full?]
            $rows = [
                [$sun, 'A1', '1BR', 15000, 200, 'James Mwangi', '254711204118', 2105, 2116, true],
                [$sun, 'A2', '1BR', 15000, 200, 'Grace Achieng', '254722870341', 1876, 1885, true],
                [$sun, 'A3', '1BR', 15000, 200, null, null, 640, null, false],
                [$sun, 'A4', '1BR', 15000, 200, 'Mary Wanjiku', '254722553908', 1240, null, false],
                [$sun, 'B1', '2BR', 22000, 300, 'Kevin Kiprop', '254733118220', 3310, 3328, true],
                [$sun, 'B2', '2BR', 22000, 300, 'Faith Njeri', '254712345678', 2954, null, false],
                [$sun, 'B3', '2BR', 22000, 300, 'Brian Omondi', '254790442016', 2471, 2486, false],
                [$sun, 'S1', 'Shop', 30000, 1000, 'Baraka Hardware', '254701909332', 812, 816, true],
                [$kij, '1', 'Bedsitter', 8500, 150, 'Dennis Mutua', '254745210667', 1033, 1040, true],
                [$kij, '2', 'Bedsitter', 8500, 150, 'Lucy Wairimu', '254757381004', 988, null, false],
                [$kij, '3', 'Bedsitter', 8500, 150, null, null, 415, null, false],
                [$kij, '4', '1BR', 12000, 200, 'Samuel Kariuki', '254768015593', 1520, 1529, true],
            ];

            $period = now()->format('Y-m');
            $units = [];
            $methods = ['paybill', 'stk', 'qr_stk', 'paybill', 'stk', 'paybill', 'stk'];
            $n = 0;

            foreach ($rows as [$property, $label, $type, $rent, $garbage, $name, $phone, $prev, $cur, $paid]) {
                $unit = Unit::create([
                    'property_id' => $property->id, 'label' => $label, 'type' => $type,
                    'rent_cents' => $rent * 100, 'garbage_fee_cents' => $garbage * 100,
                    'deposit_cents' => $rent * 100, 'meter_no' => 'M-'.$property->code_prefix.$label,
                    'status' => $name ? 'occupied' : 'vacant',
                ]);

                if (! $name) {
                    continue;
                }

                $user = User::create(['name' => $name, 'phone' => $phone]);
                Membership::create(['account_id' => $account->id, 'user_id' => $user->id, 'role' => Role::Tenant->value]);
                $tenant = Tenant::create(['user_id' => $user->id]);
                $lease = Lease::create([
                    'unit_id' => $unit->id, 'tenant_id' => $tenant->id, 'start_date' => now()->subMonths(8)->startOfMonth(),
                    'rent_cents' => $rent * 100, 'deposit_cents' => $rent * 100, 'billing_day' => 1,
                    'opening_reading' => $prev - 60, 'status' => 'active',
                ]);

                $items = [['rent', 'Rent', $rent * 100, null], ['garbage', 'Garbage', $garbage * 100, null]];

                if ($cur !== null) {
                    $usage = $cur - $prev;
                    $reading = MeterReading::create([
                        'unit_id' => $unit->id, 'period' => $period, 'previous' => $prev, 'current' => $cur,
                        'usage' => $usage, 'rate_cents' => $property->water_rate_cents,
                        'amount_cents' => $usage * $property->water_rate_cents, 'recorded_by' => $peter->id, 'status' => 'billed',
                    ]);
                    $items[] = ['water', "Water: {$prev} to {$cur} = {$usage} units", $reading->amount_cents, $reading->id];
                }

                $total = array_sum(array_column($items, 2));
                $invoice = Invoice::create([
                    'lease_id' => $lease->id, 'period' => $period, 'due_date' => now()->startOfMonth()->addDays(4),
                    'total_cents' => $total,
                    'balance_cents' => $paid ? 0 : ($label === 'B3' ? $total - 1100000 : $total),
                    'status' => $paid ? 'paid' : ($label === 'B3' ? 'partial' : 'open'),
                ]);

                foreach ($items as [$type, $desc, $amount, $readingId]) {
                    InvoiceItem::create(['invoice_id' => $invoice->id, 'type' => $type, 'description' => $desc,
                        'amount_cents' => $amount, 'meter_reading_id' => $readingId]);
                }

                $units[$unit->code] = [$unit, $user];
                $paidAmount = $invoice->total_cents - $invoice->balance_cents;

                if ($paidAmount > 0) {
                    Payment::create([
                        'lease_id' => $lease->id, 'amount_cents' => $paidAmount, 'method' => $methods[$n % count($methods)],
                        'mpesa_code' => 'QL'.strtoupper(substr(md5($unit->code.$period), 0, 8)), 'phone' => $phone,
                        'account_ref' => $unit->code, 'status' => 'matched', 'matched_by' => 'unit_code',
                        'paid_at' => now()->startOfMonth()->addDays($n % 6)->setTime(9 + $n, 15),
                    ]);
                    $n++;
                }
            }

            // One M-Pesa payment that didn't match any house (typed a wrong account)
            Payment::create([
                'amount_cents' => 800000, 'method' => 'paybill', 'mpesa_code' => 'QLC7P2M4RA', 'phone' => '254712345678',
                'account_ref' => 'b2 sunrise', 'status' => 'unmatched', 'paid_at' => now()->startOfMonth()->addDays(5),
            ]);

            // Repairs in different states
            $repairs = [
                ['SUN-B1', 'Water pump not working', 'plumbing', 'high', 'awaiting_approval', 750000, 'No water on the second floor since Friday morning. The pump makes a noise but nothing comes up.'],
                ['KIJ-2', 'Broken window latch', 'security', 'medium', 'in_progress', 0, 'The bedroom window will not lock, so it opens with the wind at night.'],
                ['SUN-A4', 'Kitchen sink leaking', 'plumbing', 'medium', 'assigned', 0, 'Water drips under the kitchen sink and the cabinet floor is getting soft.'],
                ['SUN-B2', 'Socket sparks', 'electrical', 'high', 'open', 0, 'The socket next to the fridge sparked when I plugged in the kettle.'],
                ['SUN-A2', 'Corridor bulb blown', 'electrical', 'low', 'closed', 35000, 'The corridor light outside A2 is out.'],
            ];
            foreach ($repairs as [$code, $title, $cat, $prio, $status, $cost, $desc]) {
                [$unit, $user] = $units[$code];
                MaintenanceRequest::create([
                    'unit_id' => $unit->id, 'raised_by' => $user->id, 'assigned_to' => $peter->id,
                    'title' => $title, 'description' => $desc, 'category' => $cat, 'priority' => $prio, 'status' => $status, 'cost_cents' => $cost,
                    'closed_at' => $status === 'closed' ? now()->subDays(3) : null,
                ]);
            }
        });
    }
}
