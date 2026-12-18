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
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaretakerMoveOutTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private User $peter;
    private Membership $peterMembership;
    private Lease $lease;
    private Lease $otherLease;
    public array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        $test = $this;
        $this->app->instance(SmsSender::class, new class($test) implements SmsSender {
            public function __construct(private $test) {}
            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                $this->test->sent[] = [$phone, $message];
                return null;
            }
        });

        $this->account = Account::create(['name' => 'Muthoni Properties', 'status' => 'active']);
        $this->landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        $this->peter = User::create(['name' => 'Peter Otieno', 'phone' => '254711000002', 'password' => 'password']);
        Membership::create(['account_id' => $this->account->id, 'user_id' => $this->landlord->id, 'role' => Role::Landlord->value]);
        $this->peterMembership = Membership::create(['account_id' => $this->account->id, 'user_id' => $this->peter->id, 'role' => Role::Caretaker->value, 'permissions' => ['move_out' => true]]);

        app(CurrentAccount::class)->runAs($this->account, function () {
            $sun = Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN']);
            $kij = Property::create(['name' => 'Kijani', 'code_prefix' => 'KIJ']);
            $sun->caretakers()->attach($this->peter->id);

            $make = function (Property $p, string $label, string $name, string $phone) {
                $unit = Unit::create(['property_id' => $p->id, 'label' => $label, 'type' => '1BR', 'rent_cents' => 1500000, 'status' => 'occupied']);
                $user = User::create(['name' => $name, 'phone' => $phone]);
                return Lease::create(['unit_id' => $unit->id, 'tenant_id' => Tenant::create(['user_id' => $user->id])->id, 'start_date' => now()->subYear(),
                    'rent_cents' => 1500000, 'deposit_cents' => 1500000, 'billing_day' => 5, 'opening_reading' => 100, 'status' => 'active']);
            };
            $this->lease = $make($sun, 'A4', 'Mary Wanjiku', '254722553908');
            $this->otherLease = $make($kij, 'B1', 'Ali Hassan', '254722000111');
        });
    }

    public function test_caretaker_with_permission_moves_a_tenant_out_and_the_landlord_settles_the_deposit(): void
    {
        $this->actingAs($this->peter)->get(route('tenants.show', $this->lease->tenant_id))->assertOk()->assertSee('Move out')->assertDontSee('Deposit refunded (');

        $this->post(route('tenants.move-out', $this->lease->id), [
            'end_date' => now()->toDateString(), 'closing_reading' => 160, 'deposit_refund' => 15000, 'note' => 'Broken window',
        ])->assertRedirect();

        $lease = $this->lease->fresh();
        $this->assertSame('ended', $lease->status);
        $this->assertSame(160, (int) $lease->closing_reading);
        $this->assertNull($lease->deposit_refund_cents); // caretakers never decide the deposit
        $this->assertSame('vacant', $lease->unit->status);
        $this->assertNotEmpty(array_filter($this->sent, fn ($s) => $s[0] === '254711000001' && str_contains($s[1], 'Peter Otieno moved Mary Wanjiku out')));

        // Landlord settles it afterwards
        $this->actingAs($this->landlord)->post(route('tenants.deposit', $lease->id), ['deposit_refund' => 13000])->assertRedirect();
        $this->assertSame(1300000, $lease->fresh()->deposit_refund_cents);
    }

    public function test_caretaker_cannot_move_out_without_permission_or_outside_their_properties(): void
    {
        $this->actingAs($this->peter)->post(route('tenants.move-out', $this->otherLease->id), ['end_date' => now()->toDateString()])->assertNotFound();

        $this->peterMembership->update(['permissions' => ['move_out' => false]]);
        $this->actingAs($this->peter)->post(route('tenants.move-out', $this->lease->id), ['end_date' => now()->toDateString()])->assertForbidden();
        $this->assertSame('active', $this->lease->fresh()->status);

        $this->actingAs($this->peter)->post(route('tenants.deposit', $this->lease->id), ['deposit_refund' => 1])->assertForbidden();
    }
}
