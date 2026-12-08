<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /** Captures SMS instead of sending them. */
    private function fakeSms(): object
    {
        $fake = new class implements SmsSender {
            public array $sent = [];

            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                $this->sent[] = compact('phone', 'message');

                return null;
            }
        };
        $this->app->instance(SmsSender::class, $fake);

        return $fake;
    }

    public function test_landlord_can_register_and_gets_a_trial_account(): void
    {
        Plan::create(['name' => 'Starter', 'slug' => 'starter', 'max_units' => 10, 'price_cents' => 100000]);

        $this->post('/register', [
            'name' => 'Jane Muthoni', 'business_name' => 'Muthoni Properties', 'phone' => '0712 345 678',
            'email' => 'jane@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('landlord.dashboard'));

        $user = User::where('phone', '254712345678')->firstOrFail();
        $account = Account::firstOrFail();
        $this->assertSame('trial', $account->status);
        $this->assertTrue($account->trial_ends_at->isFuture());
        $this->assertTrue($user->membershipFor($account->id, Role::Landlord) !== null);
        $this->assertAuthenticatedAs($user);
    }

    public function test_tenant_logs_in_with_phone_otp(): void
    {
        $sms = $this->fakeSms();
        $account = Account::create(['name' => 'A', 'status' => 'active']);
        $mary = User::create(['name' => 'Mary', 'phone' => '254722553908']);
        Membership::create(['account_id' => $account->id, 'user_id' => $mary->id, 'role' => Role::Tenant->value]);

        $this->post('/login/otp', ['phone' => '0722 553 908'])->assertRedirect(route('login.otp'));
        $this->assertCount(1, $sms->sent);
        preg_match('/\b(\d{6})\b/', $sms->sent[0]['message'], $m);

        $this->post('/login/otp/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/login/otp/verify', ['code' => $m[1]])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($mary);
    }

    public function test_unknown_number_gets_the_same_reply_but_no_sms(): void
    {
        $sms = $this->fakeSms();

        $this->post('/login/otp', ['phone' => '0799 999 999'])->assertRedirect(route('login.otp'));
        $this->assertCount(0, $sms->sent);
    }

    public function test_landlord_logs_in_with_password_by_phone(): void
    {
        $account = Account::create(['name' => 'A', 'status' => 'active']);
        $jane = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        Membership::create(['account_id' => $account->id, 'user_id' => $jane->id, 'role' => Role::Landlord->value]);

        $this->post('/login', ['login' => '0711 000 001', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '0711 000 001', 'password' => 'password'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($jane);
    }
}
