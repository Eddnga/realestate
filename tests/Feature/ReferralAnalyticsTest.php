<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Property;
use App\Models\ReferralCommission;
use App\Models\ReferralPartner;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Services\WaterService;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(SmsSender::class, new class implements SmsSender {
            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                return null;
            }
        });

        $this->plan = Plan::create(['name' => 'Starter', 'slug' => 'starter', 'max_units' => 10, 'price_cents' => 100000]);
        $this->admin = User::create(['name' => 'Admin', 'phone' => '254700000000', 'password' => 'password']);
        $this->admin->forceFill(['is_platform_admin' => true])->save();
    }

    private function register(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/register', $extra + [
            'name' => 'Jane Muthoni', 'business_name' => 'Muthoni Properties', 'phone' => '0712 345 678',
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ]);
    }

    public function test_admin_adds_partner_and_signup_through_their_link_earns_commission(): void
    {
        $this->actingAs($this->admin)->post(route('admin.partners.store'), [
            'name' => 'Kevin Sales', 'phone' => '0733 000 111', 'rate' => 20, 'duration_months' => 12,
        ])->assertRedirect();
        $partner = ReferralPartner::firstOrFail();
        $this->assertSame(2000, $partner->rate_bps);
        auth()->logout();

        // Landlord opens the partner's link, then signs up: the code is remembered
        $this->get('/register?ref='.strtolower($partner->code))->assertOk()->assertSee('Referred by Kevin Sales')->assertCookie('rd_ref');
        $this->withCookie('rd_ref', $partner->code)->post('/register', [
            'name' => 'Jane Muthoni', 'business_name' => 'Muthoni Properties', 'phone' => '0712 345 678',
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('landlord.dashboard'));

        $account = Account::where('name', 'Muthoni Properties')->firstOrFail();
        $this->assertSame($partner->id, $account->referral_partner_id);
        auth()->logout();

        // Admin records a KES 3,000 payment: partner earns 20% = KES 600
        $this->actingAs($this->admin)->put(route('admin.accounts.update', $account->id), [
            'action' => 'renew', 'plan_id' => $this->plan->id, 'months' => 3, 'amount' => 3000,
        ])->assertRedirect();

        $c = ReferralCommission::firstOrFail();
        $this->assertSame(300000, $c->base_cents);
        $this->assertSame(60000, $c->commission_cents);
        $this->assertSame('pending', $c->status);

        $this->get(route('admin.partners.show', $partner->id))->assertOk()->assertSee('Muthoni Properties')->assertSee('600');

        // A later rate change doesn't rewrite what was earned
        $this->put(route('admin.partners.update', $partner->id), ['name' => 'Kevin Sales', 'rate' => 10, 'status' => 'active'])->assertRedirect();
        $this->assertSame(60000, $c->fresh()->commission_cents);

        // Pay out
        $this->post(route('admin.partners.payout', $partner->id), ['reference' => 'QPAY12345'])->assertRedirect();
        $this->assertSame('paid', $c->fresh()->status);
        $this->assertSame('QPAY12345', $c->fresh()->paid_reference);

        // Referral lines stay out of the landlord's audit log
        $this->assertFalse(AuditLog::where('account_id', $account->id)->where('action', 'like', 'referral.%')->exists());
    }

    public function test_paused_or_expired_partner_earns_nothing_and_bad_code_is_rejected(): void
    {
        $partner = ReferralPartner::create(['name' => 'Kevin', 'rate_bps' => 2000, 'duration_months' => 6]);

        $this->register(['referral_code' => 'NOPE99'])->assertSessionHasErrors('referral_code');
        $this->register(['referral_code' => $partner->code])->assertRedirect();
        $account = Account::firstOrFail();
        auth()->logout();

        // Signed up 7 months ago: past the 6-month window
        $account->forceFill(['referred_at' => now()->subMonths(7)])->save();
        $this->actingAs($this->admin)->put(route('admin.accounts.update', $account->id), ['action' => 'renew', 'plan_id' => $this->plan->id, 'months' => 1]);
        $this->assertSame(0, ReferralCommission::count());

        // Within the window but paused
        $account->forceFill(['referred_at' => now()->subMonth()])->save();
        $partner->update(['status' => 'paused']);
        $this->put(route('admin.accounts.update', $account->id), ['action' => 'renew', 'plan_id' => $this->plan->id, 'months' => 1]);
        $this->assertSame(0, ReferralCommission::count());
    }

    public function test_only_platform_admin_reaches_partner_pages(): void
    {
        $landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        $account = Account::create(['name' => 'A', 'status' => 'active']);
        Membership::create(['account_id' => $account->id, 'user_id' => $landlord->id, 'role' => Role::Landlord->value]);

        $this->actingAs($landlord)->get(route('admin.partners'))->assertForbidden();
        $this->actingAs($landlord)->post(route('admin.partners.store'), ['name' => 'X', 'rate' => 50])->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.partners'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.analytics'))->assertOk()->assertSee('Monthly recurring revenue');
        $this->actingAs($this->admin)->get(route('admin.audit'))->assertOk();
    }

    public function test_landlord_analytics_shows_collection_and_occupancy(): void
    {
        $landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        $account = Account::create(['name' => 'Muthoni', 'status' => 'active']);
        Membership::create(['account_id' => $account->id, 'user_id' => $landlord->id, 'role' => Role::Landlord->value]);

        app(CurrentAccount::class)->runAs($account, function () use ($landlord) {
            $property = Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN', 'water_rate_cents' => 15000, 'missing_reading_rule' => 'hold']);
            $a4 = Unit::create(['property_id' => $property->id, 'label' => 'A4', 'type' => '1BR', 'rent_cents' => 1500000, 'status' => 'occupied']);
            Unit::create(['property_id' => $property->id, 'label' => 'B1', 'type' => '1BR', 'rent_cents' => 1500000, 'status' => 'vacant']);
            $mary = User::create(['name' => 'Mary Wanjiku', 'phone' => '254722553908']);
            $lease = Lease::create(['unit_id' => $a4->id, 'tenant_id' => Tenant::create(['user_id' => $mary->id])->id, 'start_date' => now()->subMonths(3),
                'rent_cents' => 1500000, 'deposit_cents' => 0, 'billing_day' => 1, 'opening_reading' => 100, 'status' => 'active']);

            $period = now()->format('Y-m');
            app(WaterService::class)->record($a4, $period, 110, $landlord);
            app(BillingService::class)->generateForLease($lease, $period, notify: false); // 15,000 + 1,500 water
            app(PaymentService::class)->record($lease, 825000, 'cash', now()->toDateTimeString(), null, null, $landlord, needsApproval: false);
        });

        $this->actingAs($landlord)->get(route('landlord.analytics'))
            ->assertOk()
            ->assertSee('Billed vs collected')
            ->assertSee('50%')            // 8,250 of 16,500 paid; 1 of 2 units let
            ->assertSee('Mary Wanjiku')   // in "who owes the most"
            ->assertSee('8,250');

        $this->actingAs($landlord)->get(route('landlord.analytics', ['months' => 6, 'property' => 999]))->assertOk();
    }
}
