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

    private function addType(string $name = '1 Bedroom', string $rent = '15000', string $garbage = '200'): int
    {
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/unit-types", [
            'name' => $name, 'rent' => $rent, 'garbage_fee' => $garbage,
        ])->assertRedirect();

        return app(CurrentAccount::class)->runAs($this->account, fn () => \App\Models\UnitType::where('name', $name)->value('id'));
    }

    public function test_bulk_add_units_from_a_range(): void
    {
        $typeId = $this->addType();
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", [
            'labels' => 'A1-A3, B1', 'unit_type_id' => $typeId,
        ])->assertRedirect();

        $units = $this->units();
        $this->assertSame(['SUN-A1', 'SUN-A2', 'SUN-A3', 'SUN-B1'], $units->pluck('code')->all());
        $this->assertSame(1500000, $units->first()->rent_cents);
        $this->assertSame(20000, $units->first()->garbage_fee_cents);
        $this->assertSame(1500000, $units->first()->deposit_cents); // deposit defaults to one month's rent

        // Adding A2 again is refused
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", [
            'labels' => 'A2', 'unit_type_id' => $typeId,
        ])->assertSessionHasErrors('labels');
    }

    public function test_move_in_and_move_out(): void
    {
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", ['labels' => 'A4', 'unit_type_id' => $this->addType()]);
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

    public function test_unit_types_set_prices_and_price_changes_reach_empty_rooms(): void
    {
        $bed = $this->addType('Bedsitter', '8500', '150');
        $two = $this->addType('2 Bedroom', '22000', '300');
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", ['labels' => 'G1-G2', 'unit_type_id' => $bed]);
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", ['labels' => 'B1', 'unit_type_id' => $two]);

        $units = $this->units()->keyBy('label');
        $this->assertSame(850000, $units['G1']->rent_cents);
        $this->assertSame('Bedsitter', $units['G1']->type);
        $this->assertSame(2200000, $units['B1']->rent_cents);
        $this->assertSame(30000, $units['B1']->garbage_fee_cents);

        // Raise the bedsitter price; G1 is occupied, G2 is empty
        app(CurrentAccount::class)->runAs($this->account, fn () => $units['G1']->update(['status' => 'occupied']));
        $this->actingAs($this->landlord)->put("/landlord/unit-types/{$bed}", [
            'name' => 'Bedsitter', 'rent' => '9000', 'garbage_fee' => '150', 'apply_to' => 'vacant',
        ])->assertRedirect();

        $units = $this->units()->keyBy('label');
        $this->assertSame(850000, $units['G1']->rent_cents); // occupied: unchanged
        $this->assertSame(900000, $units['G2']->rent_cents); // empty: new price
    }

    public function test_property_and_room_pages_load(): void
    {
        $typeId = $this->addType();
        $this->actingAs($this->landlord)->post("/landlord/properties/{$this->property->id}/units", ['labels' => 'A1-A2', 'unit_type_id' => $typeId]);
        $unit = $this->units()->first();

        foreach (['/landlord/properties', "/landlord/properties/{$this->property->id}", "/landlord/units/{$unit->id}/edit",
            "/landlord/properties/{$this->property->id}/edit", '/tenants', '/tenants/move-in'] as $url) {
            $this->actingAs($this->landlord)->get($url)->assertOk();
        }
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
