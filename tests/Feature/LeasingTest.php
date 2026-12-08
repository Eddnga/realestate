<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeasingTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private Property $property;
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();

        $test = $this;
        $this->app->instance(SmsSender::class, new class($test) implements SmsSender {
            public function __construct(private $test) {}

            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                $this->test->recordSms($phone, $message);

                return null;
            }
        });

        $this->account = Account::create(['name' => 'Muthoni Properties', 'status' => 'active']);
        $this->landlord = User::create(['name' => 'Jane', 'phone' => '254711000001', 'password' => 'password']);
        Membership::create(['account_id' => $this->account->id, 'user_id' => $this->landlord->id, 'role' => Role::Landlord->value]);
        $this->property = app(CurrentAccount::class)->runAs($this->account, fn () => Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN']));
    }

    public function recordSms(string $phone, string $message): void
    {
        $this->sms[] = compact('phone', 'message');
    }

    private function units(): \Illuminate\Support\Collection
    {
        return app(CurrentAccount::class)->runAs($this->account, fn () => Unit::orderBy('id')->get());
    }

    public function test_landlord_can_add_a_property(): void
    {
        $this->actingAs($this->landlord)->post('/landlord/properties', [
            'name' => 'Kijani Court', 'code_prefix' => 'kij', 'type' => 'residential',
            'water_rate' => '120', 'missing_reading_rule' => 'hold',
        ])->assertRedirect();

        $p = app(CurrentAccount::class)->runAs($this->account, fn () => Property::where('name', 'Kijani Court')->first());
        $this->assertSame('KIJ', $p->code_prefix);
        $this->assertSame(12000, $p->water_rate_cents);
    }

    public function test_bulk_add_units_from_a_range(): void
    {
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", [
            'labels' => 'A1-A3, B1', 'type' => '1BR', 'rent' => '15000', 'garbage_fee' => '200',
        ])->assertRedirect();

        $units = $this->units();
        $this->assertSame(['SUN-A1', 'SUN-A2', 'SUN-A3', 'SUN-B1'], $units->pluck('code')->all());
        $this->assertSame(1500000, $units->first()->rent_cents);
        $this->assertSame(20000, $units->first()->garbage_fee_cents);
        $this->assertSame(1500000, $units->first()->deposit_cents); // deposit defaults to one month's rent

        // Adding A2 again is refused
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", [
            'labels' => 'A2', 'type' => '1BR', 'rent' => '15000',
        ])->assertSessionHasErrors('labels');
    }

    public function test_move_in_and_move_out(): void
    {
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", ['labels' => 'A4', 'type' => '1BR', 'rent' => '15000']);
        $unit = $this->units()->first();
        $oldToken = $unit->pay_token;

        $this->actingAs($this->landlord)->post('/tenants', [
            'unit_id' => $unit->id, 'name' => 'Mary Wanjiku', 'phone' => '0722 553 908',
            'start_date' => '2026-12-01', 'rent' => '15000', 'deposit' => '15000', 'billing_day' => 5,
            'opening_reading' => 1240, 'send_sms' => '1',
        ])->assertRedirect();

        $mary = User::where('phone', '254722553908')->firstOrFail();
        $this->assertNotNull($mary->membershipFor($this->account->id, Role::Tenant));
        $this->assertSame('occupied', $unit->fresh()->status);
        $this->assertCount(1, $this->sms);
        $this->assertStringContainsString('SUN-A4', $this->units()->first()->code);

        // Can't move a second tenant into the same unit
        $this->actingAs($this->landlord)->post('/tenants', [
            'unit_id' => $unit->id, 'name' => 'Someone Else', 'phone' => '0733 000 000',
            'start_date' => '2026-12-01', 'rent' => '15000', 'billing_day' => 5,
        ])->assertSessionHasErrors('unit_id');

        $lease = app(CurrentAccount::class)->runAs($this->account, fn () => Lease::firstOrFail());

        $this->actingAs($this->landlord)->post("/tenants/leases/{$lease->id}/move-out", [
            'end_date' => '2027-03-31', 'closing_reading' => 1300, 'deposit_refund' => '13000',
        ])->assertRedirect();

        $lease->refresh();
        $unit->refresh();
        $this->assertSame('ended', $lease->status);
        $this->assertSame(1300000, $lease->deposit_refund_cents);
        $this->assertSame('vacant', $unit->status);
        $this->assertNotSame($oldToken, $unit->pay_token);
    }

    public function test_caretaker_needs_permission_to_add_tenants(): void
    {
        $peter = User::create(['name' => 'Peter', 'phone' => '254711000002']);
        $m = Membership::create(['account_id' => $this->account->id, 'user_id' => $peter->id, 'role' => Role::Caretaker->value,
            'permissions' => ['add_tenants' => false]]);
        $peter->caretakerProperties()->attach($this->property->id);

        $this->actingAs($peter)->get('/tenants')->assertOk();
        $this->actingAs($peter)->get('/tenants/move-in')->assertForbidden();

        $m->update(['permissions' => ['add_tenants' => true]]);
        $this->actingAs($peter)->get('/tenants/move-in')->assertOk();

        // Landlord-only pages stay closed
        $this->actingAs($peter)->get('/landlord/properties')->assertForbidden();
    }
}
