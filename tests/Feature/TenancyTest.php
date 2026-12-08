<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Membership;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private function landlord(string $name, string $phone): array
    {
        $account = Account::create(['name' => $name, 'status' => 'active']);
        $user = User::create(['name' => $name, 'phone' => $phone, 'password' => 'password']);
        Membership::create(['account_id' => $account->id, 'user_id' => $user->id, 'role' => Role::Landlord->value]);

        return [$account, $user];
    }

    public function test_each_landlord_only_sees_their_own_properties(): void
    {
        [$a] = $this->landlord('A', '254711000001');
        [$b] = $this->landlord('B', '254711000002');
        $current = app(CurrentAccount::class);

        $current->runAs($a, fn () => Property::create(['name' => 'A Flats', 'code_prefix' => 'AF']));
        $current->runAs($b, fn () => Property::create(['name' => 'B Flats', 'code_prefix' => 'BF']));

        $this->assertSame(['A Flats'], $current->runAs($a, fn () => Property::pluck('name')->all()));
        $this->assertSame(['B Flats'], $current->runAs($b, fn () => Property::pluck('name')->all()));
    }

    public function test_records_cannot_be_created_without_an_account(): void
    {
        $this->expectException(LogicException::class);
        Property::create(['name' => 'Orphan', 'code_prefix' => 'OR']);
    }

    public function test_landlord_dashboard_shows_only_their_properties(): void
    {
        [$a, $userA] = $this->landlord('A', '254711000001');
        [$b] = $this->landlord('B', '254711000002');
        app(CurrentAccount::class)->runAs($a, fn () => Property::create(['name' => 'Alpha Court', 'code_prefix' => 'AC']));
        app(CurrentAccount::class)->runAs($b, fn () => Property::create(['name' => 'Beta Court', 'code_prefix' => 'BC']));

        $this->actingAs($userA)->get('/landlord')
            ->assertOk()
            ->assertSee('Alpha Court')
            ->assertDontSee('Beta Court');
    }

    public function test_caretaker_cannot_open_landlord_pages(): void
    {
        [$account] = $this->landlord('A', '254711000001');
        $caretaker = User::create(['name' => 'Peter', 'phone' => '254711000009']);
        Membership::create(['account_id' => $account->id, 'user_id' => $caretaker->id, 'role' => Role::Caretaker->value]);

        $this->actingAs($caretaker)->get('/landlord')->assertForbidden();
        $this->actingAs($caretaker)->get('/caretaker')->assertOk();
    }

    public function test_user_with_two_roles_must_choose_and_cannot_switch_into_someone_elses(): void
    {
        [$a] = $this->landlord('A', '254711000001');
        [$b, $userB] = $this->landlord('B', '254711000002');
        $person = User::create(['name' => 'Two Hats', 'phone' => '254711000003']);
        Membership::create(['account_id' => $a->id, 'user_id' => $person->id, 'role' => Role::Caretaker->value]);
        Membership::create(['account_id' => $a->id, 'user_id' => $person->id, 'role' => Role::Tenant->value]);

        $this->actingAs($person)->get('/home')->assertRedirect(route('workspace.choose'));

        $notMine = Membership::where('user_id', $userB->id)->first();
        $this->actingAs($person)->post('/workspace', ['membership_id' => $notMine->id])->assertNotFound();
    }
}
