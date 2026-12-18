<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceUpdate;
use App\Models\Membership;
use App\Models\MeterReading;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Services\WaterService;
use App\Support\CurrentAccount;
use Illuminate\Database\Seeder;

/**
 * The same sample data as the clickable prototype, for local testing only.
 * Logins (password "password"):
 *   Landlord  Jane Muthoni   0711 000 001
 *   Caretaker Peter Otieno   0711 000 002
 *   Tenant    Mary Wanjiku   0722 553 908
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
            'sms_balance' => 500,
            'paybill_display' => '522 533',
        ]);

        $jane = User::create(['name' => 'Jane Muthoni', 'phone' => '254711000001', 'email' => 'jane@example.com', 'password' => 'password']);
        $peter = User::create(['name' => 'Peter Otieno', 'phone' => '254711000002', 'password' => 'password']);

        Membership::create(['account_id' => $account->id, 'user_id' => $jane->id, 'role' => Role::Landlord->value]);
        Membership::create(['account_id' => $account->id, 'user_id' => $peter->id, 'role' => Role::Caretaker->value,
            'permissions' => ['add_tenants' => false, 'record_cash' => true]]);

        app(CurrentAccount::class)->runAs($account, function () use ($account, $peter, $jane) {
            // Areas for the public listings (Kasarani open, Ruaka still closed)
            $kasarani = \App\Models\Area::firstOrCreate(['name' => 'Kasarani'], ['town' => 'Nairobi', 'is_live' => true]);
            $ruaka = \App\Models\Area::firstOrCreate(['name' => 'Ruaka'], ['town' => 'Kiambu', 'is_live' => false]);

            $sun = Property::create(['name' => 'Sunrise Apartments', 'code_prefix' => 'SUN', 'location' => 'Kasarani, Nairobi', 'water_rate_cents' => 15000, 'missing_reading_rule' => 'average',
                'area_id' => $kasarani->id, 'lat' => -1.2219, 'lng' => 36.8971, 'directions' => 'Behind Kasarani stage, blue gate next to the chemist',
                'listing_description' => 'Quiet, secure compound with borehole water and a caretaker on site.', 'amenities' => ['Borehole', 'Parking', 'CCTV', 'Near main road']]);
            $kij = Property::create(['name' => 'Kijani Court', 'code_prefix' => 'KIJ', 'location' => 'Ruaka, Kiambu', 'water_rate_cents' => 12000, 'area_id' => $ruaka->id]);
            $peter->caretakerProperties()->attach([$sun->id, $kij->id]);

            // [property, label, type, rent, garbage, tenant name, phone, previous reading, current reading or null, paid in full?]
            $rows = [
                [$sun, 'A1', '1 Bedroom', 15000, 200, 'James Mwangi', '254711204118', 2105, 2116, true],
                [$sun, 'A2', '1 Bedroom', 15000, 200, 'Grace Achieng', '254722870341', 1876, 1885, true],
                [$sun, 'A3', '1 Bedroom', 15000, 200, null, null, 640, null, false],
                [$sun, 'A4', '1 Bedroom', 15000, 200, 'Mary Wanjiku', '254722553908', 1240, null, false],
                [$sun, 'B1', '2 Bedroom', 22000, 300, 'Kevin Kiprop', '254733118220', 3310, 3328, true],
                [$sun, 'B2', '2 Bedroom', 22000, 300, 'Faith Njeri', '254712345678', 2954, null, false],
                [$sun, 'B3', '2 Bedroom', 22000, 300, 'Brian Omondi', '254790442016', 2471, 2486, false],
                [$sun, 'S1', 'Shop', 30000, 1000, 'Baraka Hardware', '254701909332', 812, 816, true],
                [$kij, '1', 'Bedsitter', 8500, 150, 'Dennis Mutua', '254745210667', 1033, 1040, true],
                [$kij, '2', 'Bedsitter', 8500, 150, 'Lucy Wairimu', '254757381004', 988, null, false],
                [$kij, '3', 'Bedsitter', 8500, 150, null, null, 415, null, false],
                [$kij, '4', '1 Bedroom', 12000, 200, 'Samuel Kariuki', '254768015593', 1520, 1529, true],
            ];

            $period = now()->format('Y-m');
            $lastPeriod = now()->subMonthNoOverflow()->format('Y-m');
            $units = [];
            $water = app(WaterService::class);
            $billing = app(BillingService::class);
            $payments = app(PaymentService::class);

            // Unit types per property, each with its prices
            $types = [];
            foreach ($rows as [$property, , $type, $rent, $garbage]) {
                $types[$property->id.'|'.$type] ??= UnitType::create([
                    'property_id' => $property->id, 'name' => $type, 'rent_cents' => $rent * 100,
                    'garbage_fee_cents' => $garbage * 100, 'deposit_cents' => $rent * 100, 'sort' => count($types),
                ]);
            }

            foreach ($rows as [$property, $label, $type, $rent, $garbage, $name, $phone, $prev, $cur, $paid]) {
                $unit = Unit::create([
                    'property_id' => $property->id, 'unit_type_id' => $types[$property->id.'|'.$type]->id, 'label' => $label, 'type' => $type,
                    'rent_cents' => $rent * 100, 'garbage_fee_cents' => $garbage * 100,
                    'deposit_cents' => $rent * 100, 'meter_no' => 'M-'.$property->code_prefix.$label,
                    'status' => $name ? 'occupied' : 'vacant',
                ]);

                if (! $name) {
                    continue;
                }

                // Mary is the sample tenant who can log in with a password (others use SMS codes)
                $user = User::create(['name' => $name, 'phone' => $phone] + ($phone === '254722553908' ? ['password' => 'password'] : []));
                Membership::create(['account_id' => $account->id, 'user_id' => $user->id, 'role' => Role::Tenant->value]);
                $tenant = Tenant::create(['user_id' => $user->id]);
                $lease = Lease::create([
                    'unit_id' => $unit->id, 'tenant_id' => $tenant->id, 'start_date' => now()->subMonths(8)->startOfMonth(),
                    'rent_cents' => $rent * 100, 'deposit_cents' => $rent * 100, 'billing_day' => 5,
                    'opening_reading' => $prev - 60, 'status' => 'active',
                ]);

                // Last month's reading (so there's a "previous" and an average), then this month's
                MeterReading::create([
                    'unit_id' => $unit->id, 'period' => $lastPeriod, 'previous' => $prev - 12, 'current' => $prev,
                    'usage' => 12, 'rate_cents' => $property->water_rate_cents, 'amount_cents' => 12 * $property->water_rate_cents,
                    'recorded_by' => $peter->id, 'status' => 'billed',
                ]);
                if ($cur !== null) {
                    $water->record($unit, $period, $cur, $peter);
                }

                $units[$unit->code] = [$unit, $user, $lease, $paid];
            }

            // This month's invoices, built the same way the daily job builds them
            foreach ($units as [$unit, $user, $lease]) {
                $billing->generateForLease($lease, $period, notify: false);
            }

            // Payments recorded by the landlord (M-Pesa codes typed in)
            $n = 0;
            foreach ($units as $code => [$unit, $user, $lease, $paid]) {
                $invoice = Invoice::where('lease_id', $lease->id)->where('period', $period)->first();
                $amount = $paid ? $invoice->total_cents : ($code === 'SUN-B3' ? 1100000 : 0);
                if ($amount > 0) {
                    $payments->record($lease, $amount, 'mpesa', now()->startOfMonth()->addDays($n % 6)->setTime(9 + $n, 15)->toDateTimeString(),
                        'QL'.strtoupper(substr(md5($code.$period), 0, 8)), null, $jane, needsApproval: false);
                    $n++;
                }
            }

            // Cash the caretaker collected, waiting for the landlord to approve
            $payments->record($units['SUN-B2'][2], 500000, 'cash', now()->toDateTimeString(), 'Receipt 0214', 'Paid at the gate', $peter, needsApproval: true);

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
                $r = MaintenanceRequest::forceCreate([
                    'unit_id' => $unit->id, 'raised_by' => $user->id, 'assigned_to' => $peter->id,
                    'title' => $title, 'description' => $desc, 'category' => $cat, 'priority' => $prio, 'status' => $status, 'cost_cents' => $cost,
                    'resolved_at' => $status === 'closed' ? now()->subDays(4) : null,
                    'closed_at' => $status === 'closed' ? now()->subDays(3) : null,
                    'created_at' => now()->subDays(match ($status) { 'closed' => 6, 'awaiting_approval' => 3, 'in_progress' => 2, default => 1 }),
                ]);
                $steps = [['open', $user->id, 'Reported']];
                if (in_array($status, ['in_progress', 'awaiting_approval', 'closed'])) {
                    $steps[] = ['in_progress', $peter->id, 'Work started'];
                }
                if ($status === 'awaiting_approval') {
                    $steps[] = ['awaiting_approval', $peter->id, 'Fixed, cost needs approval. Cost KES 7,500. New pump capacitor and fitting.'];
                }
                if ($status === 'closed') {
                    $steps[] = ['resolved', $peter->id, 'Marked fixed. Cost KES 350. Replaced the bulb.'];
                    $steps[] = ['closed', $user->id, 'Tenant confirmed it\'s fixed'];
                }
                foreach ($steps as $i => [$st, $by, $note]) {
                    MaintenanceUpdate::forceCreate(['maintenance_request_id' => $r->id, 'user_id' => $by, 'status' => $st, 'note' => $note,
                        'created_at' => $r->created_at->copy()->addHours($i * 5)]);
                }
            }
        });
    }
}
