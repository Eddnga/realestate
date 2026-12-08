<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaretakerPasswordAuditTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(SmsSender::class, new class implements SmsSender {
            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                return null;
            }
        });

        $this->account = Account::create(['name' => 'Muthoni Properties', 'status' => 'active']);
        $this->landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        Membership::create(['account_id' => $this->account->id, 'user_id' => $this->landlord->id, 'role' => Role::Landlord->value]);
        $this->property = app(CurrentAccount::class)->runAs($this->account, fn () => Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN']));
    }

    private function addPeter(string $password = 'Simba-Twiga-42'): void
    {
        $this->actingAs($this->landlord)->post(route('landlord.caretakers.store'), [
            'name' => 'Peter Otieno', 'phone' => '0711 000 002', 'password' => $password,
            'property_ids' => [$this->property->id], 'record_cash' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        auth()->logout();
    }

    public function test_landlord_sets_password_and_caretaker_must_change_it_on_first_login(): void
    {
        $this->addPeter();
        $peter = User::where('phone', '254711000002')->firstOrFail();
        $this->assertTrue($peter->must_change_password);

        $this->post(route('login.password'), ['login' => '0711 000 002', 'password' => 'Simba-Twiga-42'])->assertRedirect();
        $this->assertAuthenticatedAs($peter);

        // Every page sends them to choose a password first
        $this->get(route('caretaker.dashboard'))->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk();

        // Can't keep the landlord's password
        $this->put(route('password.change.update'), ['password' => 'Simba-Twiga-42', 'password_confirmation' => 'Simba-Twiga-42'])->assertSessionHasErrors('password');

        $this->put(route('password.change.update'), ['password' => 'my-own-pass-9', 'password_confirmation' => 'my-own-pass-9'])->assertRedirect(route('home'));
        $this->assertFalse($peter->fresh()->must_change_password);
        $this->get(route('caretaker.dashboard'))->assertOk();
    }

    public function test_landlord_can_reset_a_forgotten_password(): void
    {
        $this->addPeter();
        $peter = User::where('phone', '254711000002')->firstOrFail();
        $peter->forceFill(['password' => 'his-own-pass', 'must_change_password' => false])->save();
        $m = Membership::where('user_id', $peter->id)->firstOrFail();

        $this->actingAs($this->landlord)->put(route('landlord.caretakers.password', $m->id), ['password' => 'Tembo-Jua-17'])->assertSessionHasNoErrors();

        $this->assertTrue($peter->fresh()->must_change_password);
        $this->assertTrue(AuditLog::where('account_id', $this->account->id)->where('action', 'caretaker.password_set')->exists());
    }

    public function test_landlord_cannot_change_the_password_of_someone_who_uses_another_account(): void
    {
        $other = Account::create(['name' => 'Other Landlord', 'status' => 'active']);
        $shared = User::create(['name' => 'Peter Otieno', 'phone' => '254711000002', 'password' => 'his-own-pass']);
        Membership::create(['account_id' => $other->id, 'user_id' => $shared->id, 'role' => Role::Caretaker->value]);

        $this->addPeter('Simba-Twiga-42');

        // Joined this account, but the other landlord's login is untouched
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('his-own-pass', $shared->fresh()->password));
        $this->assertFalse($shared->fresh()->must_change_password);

        $m = Membership::where('user_id', $shared->id)->where('account_id', $this->account->id)->firstOrFail();
        $this->actingAs($this->landlord)->put(route('landlord.caretakers.password', $m->id), ['password' => 'Tembo-Jua-17'])->assertSessionHasErrors('password');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('his-own-pass', $shared->fresh()->password));
    }

    public function test_actions_are_audited_and_landlords_see_only_their_own_log(): void
    {
        $this->addPeter();
        $this->post(route('login.password'), ['login' => '0711000001', 'password' => 'password']);

        $logs = AuditLog::where('account_id', $this->account->id)->pluck('action');
        $this->assertContains('caretaker.membership_created', $logs);
        $this->assertContains('caretaker.password_set', $logs);
        $this->assertContains('auth.login', $logs);

        $this->get(route('landlord.audit'))->assertOk()->assertSee('Set a temporary password for Peter Otieno')->assertDontSee('Simba-Twiga-42');

        // Another landlord's actions never show up here
        $other = Account::create(['name' => 'Other', 'status' => 'active']);
        AuditLog::create(['account_id' => $other->id, 'action' => 'payment.payment_created', 'description' => 'Secret other landlord thing']);
        $this->get(route('landlord.audit'))->assertDontSee('Secret other landlord thing');

        // Changes to secrets are logged without their values
        app(CurrentAccount::class)->runAs($this->account, fn () => $this->property->forceFill(['qr_token' => 'NEWTOKEN123'])->save());
        $line = AuditLog::where('action', 'property.property_updated')->latest('id')->firstOrFail();
        $this->assertSame(['(hidden)', '(changed)'], $line->changes['qr_token']);
    }

    public function test_seeded_admin_must_change_the_default_password(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('email', 'admin@rentdesk.test')->firstOrFail();

        $this->assertTrue($admin->is_platform_admin);
        $this->assertTrue($admin->must_change_password);
    }
}
