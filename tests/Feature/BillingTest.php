<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Services\WaterService;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private Property $property;
    private Unit $unit;
    private Lease $lease;
    private string $period;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(SmsSender::class, new class implements SmsSender {
            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                return null;
            }
        });

        $this->period = now()->format('Y-m');
        $this->account = Account::create(['name' => 'Test', 'status' => 'active']);
        $this->landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        Membership::create(['account_id' => $this->account->id, 'user_id' => $this->landlord->id, 'role' => Role::Landlord->value]);
        app(CurrentAccount::class)->set($this->account, Role::Landlord);

        $this->property = Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN', 'water_rate_cents' => 15000, 'missing_reading_rule' => 'hold']);
        $this->unit = Unit::create(['property_id' => $this->property->id, 'label' => 'A4', 'type' => '1BR',
            'rent_cents' => 1500000, 'garbage_fee_cents' => 20000, 'status' => 'occupied']);
        $mary = User::create(['name' => 'Mary', 'phone' => '254722553908']);
        $tenant = Tenant::create(['user_id' => $mary->id]);
        $this->lease = Lease::create(['unit_id' => $this->unit->id, 'tenant_id' => $tenant->id, 'start_date' => now()->subMonths(6),
            'rent_cents' => 1500000, 'deposit_cents' => 1500000, 'billing_day' => 5, 'opening_reading' => 1200, 'status' => 'active']);
    }

    private function billing(): BillingService
    {
        return app(BillingService::class);
    }

    public function test_invoice_has_rent_garbage_and_water_from_the_reading(): void
    {
        app(WaterService::class)->record($this->unit, $this->period, 1212, $this->landlord);
        $invoice = $this->billing()->generateForLease($this->lease, $this->period, notify: false);

        $this->assertSame('open', $invoice->status);
        $this->assertSame(['rent', 'garbage', 'water'], $invoice->items->pluck('type')->all());
        $this->assertSame(1500000 + 20000 + 12 * 15000, $invoice->total_cents); // KES 15,000 + 200 + 1,800
        $this->assertSame('billed', MeterReading::first()->status);
        $this->assertNotContains('deposit', $invoice->items->pluck('type')->all()); // tenant moved in months ago
    }

    public function test_missing_reading_holds_the_invoice_until_recorded(): void
    {
        $invoice = $this->billing()->generateForLease($this->lease, $this->period, notify: false);
        $this->assertSame('draft', $invoice->status);

        app(WaterService::class)->record($this->unit, $this->period, 1210, $this->landlord);

        $invoice->refresh();
        $this->assertSame('open', $invoice->status);
        $this->assertSame(1500000 + 20000 + 10 * 15000, $invoice->total_cents);
    }

    public function test_payments_settle_invoices_and_extra_becomes_credit(): void
    {
        app(WaterService::class)->record($this->unit, $this->period, 1210, $this->landlord);
        $invoice = $this->billing()->generateForLease($this->lease, $this->period, notify: false);
        $payments = app(PaymentService::class);

        $payments->record($this->lease, 1000000, 'mpesa', now()->toDateTimeString(), 'QLAAA11111', null, $this->landlord, needsApproval: false);
        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertSame($invoice->total_cents - 1000000, $invoice->balance_cents);

        // Pay KES 10,000 more: clears the invoice and leaves credit
        $payments->record($this->lease, 1000000, 'cash', now()->toDateTimeString(), null, null, $this->landlord, needsApproval: false);
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $credit = 2000000 - $invoice->total_cents;
        $this->assertSame($credit, $this->billing()->creditCents($this->lease));

        // Next month's invoice uses the credit straight away
        $next = now()->addMonthNoOverflow()->format('Y-m');
        $this->property->update(['missing_reading_rule' => 'average']);
        $nextInvoice = $this->billing()->generateForLease($this->lease->fresh(), $next, notify: false);
        $this->assertSame($nextInvoice->total_cents - $credit, $nextInvoice->balance_cents);
    }

    public function test_caretaker_cash_counts_only_after_approval(): void
    {
        app(WaterService::class)->record($this->unit, $this->period, 1210, $this->landlord);
        $invoice = $this->billing()->generateForLease($this->lease, $this->period, notify: false);
        $peter = User::create(['name' => 'Peter', 'phone' => '254711000002']);

        $payment = app(PaymentService::class)->record($this->lease, 500000, 'cash', now()->toDateTimeString(), null, null, $peter, needsApproval: true);
        $this->assertSame($invoice->total_cents, $invoice->fresh()->balance_cents);

        $this->actingAs($this->landlord)->post("/payments/{$payment->id}/approve")->assertRedirect();
        $this->assertSame($invoice->total_cents - 500000, $invoice->fresh()->balance_cents);
    }

    public function test_unusually_high_reading_waits_for_landlord(): void
    {
        MeterReading::create(['unit_id' => $this->unit->id, 'period' => now()->subMonthNoOverflow()->format('Y-m'),
            'previous' => 1190, 'current' => 1200, 'usage' => 10, 'rate_cents' => 15000, 'amount_cents' => 150000, 'status' => 'billed']);

        $invoice = $this->billing()->generateForLease($this->lease, $this->period, notify: false);
        $reading = app(WaterService::class)->record($this->unit, $this->period, 1260, $this->landlord); // 60 units vs average 10

        $this->assertSame('flagged', $reading->status);
        $this->assertSame('draft', $invoice->fresh()->status);

        $this->actingAs($this->landlord)->post("/water/{$reading->id}/confirm")->assertRedirect();
        $this->assertSame('open', $invoice->fresh()->status);
    }

    public function test_landlord_pages_load(): void
    {
        app(WaterService::class)->record($this->unit, $this->period, 1210, $this->landlord);
        $invoice = $this->billing()->generateForLease($this->lease, $this->period, notify: false);

        foreach (['/invoices', "/invoices/{$invoice->id}", '/payments', '/payments/record', '/water', '/settings', '/landlord'] as $url) {
            $this->actingAs($this->landlord)->get($url)->assertOk();
        }
    }
}
