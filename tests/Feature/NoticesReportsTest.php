<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\MessageLog;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Services\ReminderService;
use App\Services\SubscriptionService;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Uses the real SMS stack (credits + log sender), so credit use is checked too. */
class NoticesReportsTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private User $mary;
    private User $kevin;
    private Lease $maryLease;
    private Lease $kevinLease;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.africastalking.api_key' => null]);

        $this->account = Account::create(['name' => 'Test', 'status' => 'active', 'sms_balance' => 100, 'paybill_display' => '522533']);
        $this->landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        Membership::create(['account_id' => $this->account->id, 'user_id' => $this->landlord->id, 'role' => Role::Landlord->value]);
        app(CurrentAccount::class)->set($this->account, Role::Landlord);

        $p = Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN']);
        $mk = function (string $label, string $name, string $phone) use ($p) {
            $u = User::create(['name' => $name, 'phone' => $phone]);
            Membership::create(['account_id' => $this->account->id, 'user_id' => $u->id, 'role' => Role::Tenant->value]);
            $unit = Unit::create(['property_id' => $p->id, 'label' => $label, 'rent_cents' => 1000000, 'status' => 'occupied']);
            $lease = Lease::create(['unit_id' => $unit->id, 'tenant_id' => Tenant::create(['user_id' => $u->id])->id,
                'start_date' => now()->subMonths(3), 'rent_cents' => 1000000, 'billing_day' => 5, 'status' => 'active']);

            return [$u, $lease];
        };
        [$this->mary, $this->maryLease] = $mk('A4', 'Mary Wanjiku', '254722553908');
        [$this->kevin, $this->kevinLease] = $mk('B1', 'Kevin Kiprop', '254733118220');
    }

    private function invoice(Lease $lease, string $due): Invoice
    {
        $inv = app(BillingService::class)->generateForLease($lease, now()->format('Y-m'), notify: false);
        $inv->update(['due_date' => $due]);

        return $inv->fresh();
    }

    public function test_notice_goes_to_chosen_tenants_and_uses_credits(): void
    {
        $this->invoice($this->maryLease, today()->toDateString()); // Mary owes, Kevin has no invoice

        $this->actingAs($this->landlord)->post('/notices', ['audience' => 'owing', 'body' => 'Hi {name}, please clear {unit}.'])->assertRedirect();

        $this->assertSame(1, MessageLog::where('template', 'notice')->count());
        $this->assertSame('Hi Mary, please clear SUN-A4.', MessageLog::where('template', 'notice')->value('body'));
        $this->assertSame(99, $this->account->fresh()->sms_balance);

        $this->actingAs($this->landlord)->post('/notices', ['audience' => 'all', 'body' => 'Water off Saturday.'])->assertRedirect();
        $this->assertSame(3, MessageLog::where('template', 'notice')->count());
    }

    public function test_no_credits_means_not_sent(): void
    {
        $this->account->update(['sms_balance' => 1]);

        $this->actingAs($this->landlord)->post('/notices', ['audience' => 'all', 'body' => 'Hello'])
            ->assertSessionHasErrors('body'); // needs 2 credits, has 1

        $this->account->update(['sms_balance' => 0]);
        app(\App\Contracts\SmsSender::class)->send('254722553908', 'Test', $this->account->id, 'x');
        $this->assertSame('skipped', MessageLog::latest('id')->value('status'));
    }

    public function test_reminders_before_and_after_due_and_late_fee_once(): void
    {
        $this->account->update(['reminder_days_before' => 3, 'reminder_days_after' => '1,7', 'late_fee_type' => 'flat',
            'late_fee_value' => 50000, 'late_fee_after_days' => 5]);
        $soon = $this->invoice($this->maryLease, today()->addDays(3)->toDateString());
        $late = $this->invoice($this->kevinLease, today()->subDays(7)->toDateString());
        $reminders = app(ReminderService::class);

        $r = $reminders->run($this->account->fresh());
        $this->assertSame(2, $r['reminders']);   // Mary 3 days before, Kevin 7 days after
        $this->assertSame(1, $r['late_fees']);   // Kevin is past 5 days
        $this->assertSame(1000000 + 50000, $late->fresh()->total_cents);

        $again = $reminders->run($this->account->fresh());
        $this->assertSame(0, $again['reminders'] + $again['late_fees']); // never twice
        $this->assertSame(['before'], $soon->fresh()->reminders_sent);
    }

    public function test_reports_exports_statement_and_receipt(): void
    {
        $this->invoice($this->maryLease, today()->toDateString());
        $pay = app(PaymentService::class)->record($this->maryLease, 400000, 'mpesa', now()->toDateTimeString(), 'QLTEST1234', null, $this->landlord, needsApproval: false);

        $this->actingAs($this->landlord)->get('/reports')->assertOk()->assertSee('Rent roll');
        foreach (['rent-roll', 'arrears', 'payments'] as $r) {
            $res = $this->actingAs($this->landlord)->get("/reports/export/{$r}")->assertOk();
            $this->assertStringContainsString('SUN-A4', $res->streamedContent());
        }
        $this->actingAs($this->landlord)->get("/statements/{$this->maryLease->id}")->assertOk()->assertSee('Statement');
        $this->actingAs($this->landlord)->get("/receipts/{$pay->id}")->assertOk()->assertSee('QLTEST1234');

        // Tenants see their own, not someone else's
        $this->actingAs($this->mary)->get("/statements/{$this->maryLease->id}")->assertOk();
        $this->actingAs($this->mary)->get("/receipts/{$pay->id}")->assertOk();
        $this->actingAs($this->kevin)->get("/statements/{$this->maryLease->id}")->assertNotFound();
        $this->actingAs($this->kevin)->get("/receipts/{$pay->id}")->assertNotFound();
        $this->actingAs($this->mary)->get('/my-payments')->assertOk()->assertSee('QLTEST1234');
    }

    public function test_trial_ends_then_grace_then_read_only_and_admin_renews(): void
    {
        $plan = Plan::create(['name' => 'Growth', 'slug' => 'growth', 'max_units' => 50, 'price_cents' => 350000]);
        $this->account->update(['status' => 'trial', 'trial_ends_at' => now()->subHour()]);
        $subs = app(SubscriptionService::class);

        $subs->sweep();
        $this->assertSame('grace', $this->account->fresh()->status);

        $this->account->update(['grace_ends_at' => now()->subMinute()]);
        $subs->sweep();
        $this->assertSame('read_only', $this->account->fresh()->status);

        $admin = User::create(['name' => 'Admin', 'phone' => '254700000000', 'password' => 'password']);
        $admin->forceFill(['is_platform_admin' => true])->save();
        $this->actingAs($admin)->put("/admin/accounts/{$this->account->id}", ['action' => 'renew', 'plan_id' => $plan->id, 'months' => 3])->assertRedirect();

        $a = $this->account->fresh();
        $this->assertSame('active', $a->status);
        $this->assertTrue($a->renews_at->isAfter(now()->addMonths(2)));
    }

    public function test_profile_and_password(): void
    {
        $this->actingAs($this->mary)->put('/profile/password', ['password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])->assertRedirect();
        $this->assertTrue(Hash::check('new-secret-1', $this->mary->fresh()->password));

        $this->actingAs($this->landlord)->put('/profile/password', ['current_password' => 'wrong', 'password' => 'x12345678', 'password_confirmation' => 'x12345678'])
            ->assertSessionHasErrors('current_password');
    }

    public function test_every_new_page_loads(): void
    {
        $inv = $this->invoice($this->maryLease, today()->toDateString());
        $peter = User::create(['name' => 'Peter', 'phone' => '254711000002']);
        Membership::create(['account_id' => $this->account->id, 'user_id' => $peter->id, 'role' => Role::Caretaker->value]);
        $peter->caretakerProperties()->attach(Property::first()->id);

        foreach (['/notices', '/sms', '/reports', '/plan', '/settings', '/profile'] as $url) {
            $this->actingAs($this->landlord)->get($url)->assertOk();
        }
        $this->actingAs($peter)->get('/unpaid')->assertOk()->assertSee('SUN-A4');
        $this->actingAs($peter)->post("/invoices/{$inv->id}/remind")->assertRedirect();
        $this->actingAs($this->mary)->get('/my-payments')->assertOk();
    }
}
