<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Charge;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Membership;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private User $caretaker;
    private User $tenant;
    private User $otherTenant;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(SmsSender::class, new class implements SmsSender {
            public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
            {
                return null;
            }
        });

        $this->account = Account::create(['name' => 'Test', 'status' => 'active', 'repair_approval_limit_cents' => 500000]);
        $member = function (string $name, string $phone, Role $role) {
            $u = User::create(['name' => $name, 'phone' => $phone, 'password' => 'password']);
            Membership::create(['account_id' => $this->account->id, 'user_id' => $u->id, 'role' => $role->value]);

            return $u;
        };
        $this->landlord = $member('Jane', '254711000001', Role::Landlord);
        $this->caretaker = $member('Peter', '254711000002', Role::Caretaker);
        $this->tenant = $member('Mary', '254722553908', Role::Tenant);
        $this->otherTenant = $member('Kevin', '254733118220', Role::Tenant);

        app(CurrentAccount::class)->runAs($this->account, function () {
            $p = Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN']);
            $this->caretaker->caretakerProperties()->attach($p->id);
            $this->unit = Unit::create(['property_id' => $p->id, 'label' => 'A4', 'rent_cents' => 1500000, 'status' => 'occupied']);
            $other = Unit::create(['property_id' => $p->id, 'label' => 'B1', 'rent_cents' => 2200000, 'status' => 'occupied']);
            foreach ([[$this->tenant, $this->unit], [$this->otherTenant, $other]] as [$user, $unit]) {
                $t = Tenant::create(['user_id' => $user->id]);
                Lease::create(['unit_id' => $unit->id, 'tenant_id' => $t->id, 'start_date' => now()->subMonths(3),
                    'rent_cents' => $unit->rent_cents, 'billing_day' => 5, 'status' => 'active']);
            }
        });
    }

    private function report(): MaintenanceRequest
    {
        $this->actingAs($this->tenant)->post('/repairs', [
            'unit_id' => $this->unit->id, 'title' => 'Sink leaking', 'category' => 'plumbing', 'priority' => 'medium',
        ])->assertRedirect();

        return app(CurrentAccount::class)->runAs($this->account, fn () => MaintenanceRequest::latest('id')->firstOrFail());
    }

    public function test_full_flow_tenant_reports_caretaker_fixes_tenant_confirms(): void
    {
        $r = $this->report();
        $this->assertSame('assigned', $r->status);
        $this->assertSame($this->caretaker->id, $r->assigned_to); // the property's caretaker

        $this->actingAs($this->caretaker)->post("/repairs/{$r->id}/start")->assertRedirect();
        $this->actingAs($this->caretaker)->post("/repairs/{$r->id}/resolve", ['cost' => '1200', 'charge_to' => 'landlord'])->assertRedirect();
        $this->assertSame('resolved', $r->fresh()->status); // under the KES 5,000 limit

        $this->actingAs($this->tenant)->post("/repairs/{$r->id}/confirm")->assertRedirect();
        $this->assertSame('closed', $r->fresh()->status);
        $this->assertSame(4, $r->updates()->count()); // reported, started, fixed, confirmed
    }

    public function test_cost_over_limit_needs_landlord_approval(): void
    {
        $r = $this->report();
        $this->actingAs($this->caretaker)->post("/repairs/{$r->id}/resolve", ['cost' => '7500', 'charge_to' => 'landlord']);
        $this->assertSame('awaiting_approval', $r->fresh()->status);

        $this->actingAs($this->caretaker)->post("/repairs/{$r->id}/approve")->assertForbidden();
        $this->actingAs($this->landlord)->post("/repairs/{$r->id}/approve")->assertRedirect();
        $this->assertSame('resolved', $r->fresh()->status);
    }

    public function test_damage_charged_to_tenant_goes_on_their_bill(): void
    {
        $r = $this->report();
        $this->actingAs($this->landlord)->post("/repairs/{$r->id}/resolve", ['cost' => '2000', 'charge_to' => 'tenant']);

        $charge = app(CurrentAccount::class)->runAs($this->account, fn () => Charge::first());
        $this->assertNotNull($charge);
        $this->assertSame(200000, $charge->amount_cents);
        $this->assertFalse($charge->recurring);
    }

    public function test_tenants_only_see_their_own_house(): void
    {
        $r = $this->report();

        $this->actingAs($this->otherTenant)->get("/repairs/{$r->id}")->assertNotFound();
        $this->actingAs($this->tenant)->get("/repairs/{$r->id}")->assertOk();
        $this->actingAs($this->otherTenant)->post('/repairs', [
            'unit_id' => $this->unit->id, 'title' => 'Not my house', 'category' => 'other', 'priority' => 'low',
        ])->assertForbidden();
    }

    public function test_not_fixed_reopens(): void
    {
        $r = $this->report();
        $this->actingAs($this->caretaker)->post("/repairs/{$r->id}/resolve", ['cost' => '0', 'charge_to' => 'landlord']);
        $this->actingAs($this->tenant)->post("/repairs/{$r->id}/reopen", ['reason' => 'Still dripping'])->assertRedirect();
        $this->assertSame('in_progress', $r->fresh()->status);
    }

    public function test_pages_load_for_each_role(): void
    {
        $r = $this->report();
        foreach ([$this->landlord, $this->caretaker, $this->tenant] as $u) {
            $this->actingAs($u)->get('/repairs')->assertOk();
            $this->actingAs($u)->get("/repairs/{$r->id}")->assertOk();
        }
    }
}
