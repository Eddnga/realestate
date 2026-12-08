<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use App\Services\WaterService;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrPayTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private Property $property;
    private Unit $unit;
    private Unit $vacant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(SmsSender::class, new class implements SmsSender {
            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                return null;
            }
        });

        $this->account = Account::create(['name' => 'Muthoni Properties', 'status' => 'active', 'paybill_display' => '522533']);
        $this->landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        Membership::create(['account_id' => $this->account->id, 'user_id' => $this->landlord->id, 'role' => Role::Landlord->value]);

        app(CurrentAccount::class)->runAs($this->account, function () {
            $this->property = Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN', 'water_rate_cents' => 15000, 'missing_reading_rule' => 'hold']);
            $this->unit = Unit::create(['property_id' => $this->property->id, 'label' => 'A4', 'type' => '1BR',
                'rent_cents' => 1500000, 'garbage_fee_cents' => 20000, 'status' => 'occupied']);
            $this->vacant = Unit::create(['property_id' => $this->property->id, 'label' => 'B1', 'type' => '1BR',
                'rent_cents' => 1500000, 'status' => 'vacant']);

            $mary = User::create(['name' => 'Mary Wanjiku', 'phone' => '254722553908']);
            $tenant = Tenant::create(['user_id' => $mary->id]);
            $lease = Lease::create(['unit_id' => $this->unit->id, 'tenant_id' => $tenant->id, 'start_date' => now()->subMonths(6),
                'rent_cents' => 1500000, 'deposit_cents' => 1500000, 'billing_day' => 5, 'opening_reading' => 1200, 'status' => 'active']);

            $period = now()->format('Y-m');
            app(WaterService::class)->record($this->unit, $period, 1210, $this->landlord);
            app(BillingService::class)->generateForLease($lease, $period, notify: false);
        });
    }

    public function test_house_qr_shows_amount_due_and_paybill_but_not_the_tenant(): void
    {
        $this->get($this->unit->payUrl())
            ->assertOk()
            ->assertSee('SUN-A4')
            ->assertSee('16,700')   // 15,000 rent + 200 garbage + 10 units x 150 water
            ->assertSee('522533')
            ->assertDontSee('Mary')
            ->assertDontSee('254722553908');
    }

    public function test_property_qr_finds_the_house_by_number(): void
    {
        $url = route('pay.property', $this->property->qr_token);

        $this->get($url)->assertOk()->assertSee('Enter your house number');
        $this->get($url.'?house=a4')->assertOk()->assertSee('SUN-A4')->assertSee('16,700');
        $this->get($url.'?house=SUN-A4')->assertOk()->assertSee('16,700');
        $this->get($url.'?house=B1')->assertOk()->assertSee("couldn't find house B1"); // vacant
        $this->get($url.'?house=Z9')->assertOk()->assertSee("couldn't find house Z9");
    }

    public function test_unknown_or_reset_token_is_not_found(): void
    {
        $this->get('/pay/u/not-a-real-token')->assertNotFound();
        $this->get('/pay/p/not-a-real-token')->assertNotFound();

        $old = $this->unit->payUrl();
        $this->actingAs($this->landlord)->post(route('landlord.qr.reset-unit', $this->unit->id))->assertRedirect();
        $this->get($old)->assertNotFound();
        $this->get($this->unit->fresh()->payUrl())->assertOk();
    }

    public function test_landlord_qr_page_and_print_sheet_load(): void
    {
        $this->actingAs($this->landlord)->get(route('landlord.qr'))->assertOk()->assertSee('SUN-A4')->assertSee('data-qr', false);
        $this->actingAs($this->landlord)->get(route('landlord.qr.print', $this->property->id))->assertOk()->assertSee('Pay rent here');
    }

    public function test_other_accounts_cannot_reset_or_print_my_codes(): void
    {
        $other = Account::create(['name' => 'Other', 'status' => 'active']);
        $bob = User::create(['name' => 'Bob', 'phone' => '254711000009', 'password' => 'password']);
        Membership::create(['account_id' => $other->id, 'user_id' => $bob->id, 'role' => Role::Landlord->value]);

        $this->actingAs($bob)->post(route('landlord.qr.reset-unit', $this->unit->id))->assertNotFound();
        $this->actingAs($bob)->get(route('landlord.qr.print', $this->property->id))->assertNotFound();
    }
}
