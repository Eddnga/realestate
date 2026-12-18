<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Area;
use App\Models\Lease;
use App\Models\ListingEnquiry;
use App\Models\ListingReport;
use App\Models\Membership;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;
    private User $landlord;
    private User $admin;
    private Area $ruaka;
    private Property $property;
    private Unit $vacant;
    private Unit $occupied;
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
        Membership::create(['account_id' => $this->account->id, 'user_id' => $this->landlord->id, 'role' => Role::Landlord->value]);
        $this->admin = User::create(['name' => 'Admin', 'phone' => '254700000000', 'password' => 'password']);
        $this->admin->forceFill(['is_platform_admin' => true])->save();

        $this->ruaka = Area::create(['name' => 'Ruaka', 'town' => 'Kiambu', 'is_live' => true]);

        app(CurrentAccount::class)->runAs($this->account, function () {
            $this->property = Property::create(['name' => 'Sunrise', 'code_prefix' => 'SUN', 'area_id' => $this->ruaka->id,
                'lat' => -1.2058, 'lng' => 36.7789, 'directions' => 'Opposite Naivas', 'listings_enabled' => true]);
            $this->vacant = Unit::create(['property_id' => $this->property->id, 'label' => 'A1', 'type' => '1 Bedroom', 'rent_cents' => 1500000, 'status' => 'vacant']);
            $this->occupied = Unit::create(['property_id' => $this->property->id, 'label' => 'A2', 'type' => '1 Bedroom', 'rent_cents' => 1500000, 'status' => 'occupied']);
            $mary = User::create(['name' => 'Mary Wanjiku', 'phone' => '254722553908']);
            Lease::create(['unit_id' => $this->occupied->id, 'tenant_id' => Tenant::create(['user_id' => $mary->id])->id, 'start_date' => now()->subMonths(3),
                'rent_cents' => 1500000, 'deposit_cents' => 0, 'billing_day' => 1, 'opening_reading' => 0, 'status' => 'active']);
        });

        $this->landlord->forceFill(['last_login_at' => now()])->save();
    }

    public function test_only_empty_houses_are_listed_and_no_tenant_details_leak(): void
    {
        $this->get(route('houses.index'))->assertOk()->assertSee('1 house')->assertSee('Ruaka');
        $this->get($this->vacant->listingUrl())->assertOk()->assertSee('1 Bedroom in Ruaka')->assertSee('Opposite Naivas')->assertDontSee('Mary');
        $this->get($this->occupied->fresh()->listingUrl())->assertNotFound();
    }

    public function test_landing_page_shows_live_empty_houses_and_plans(): void
    {
        \App\Models\Plan::create(['name' => 'Growth', 'slug' => 'growth', 'max_units' => 50, 'price_cents' => 350000]);

        $this->get('/')->assertOk()
            ->assertSee('Rent collected.')
            ->assertSee('1 house empty right now')
            ->assertSee($this->vacant->listingUrl(), false)
            ->assertDontSee($this->occupied->listingUrl(), false)
            ->assertSee('Most popular')
            ->assertSee('KES 3,500');

        config(['market.current' => 'zm']);
        $this->get('/')->assertOk()->assertSee('K3,500')->assertSee('MTN MoMo');
    }

    public function test_saved_houses_list_shows_only_saved_ones_that_are_still_empty(): void
    {
        $key = $this->vacant->listing_key;
        $this->get(route('houses.index', ['saved' => $key.',zzzzzzzzzz']))->assertOk()->assertSee('Saved houses')->assertSee($this->vacant->listingUrl(), false);
        $this->get(route('houses.index', ['saved' => 'none']))->assertOk()->assertSee('No saved houses');
    }

    public function test_a_house_disappears_when_someone_moves_in_and_tenant_on_notice_shows_available_from(): void
    {
        $lease = app(CurrentAccount::class)->runAs($this->account, fn () => Lease::create(['unit_id' => $this->vacant->id,
            'tenant_id' => Tenant::create(['user_id' => User::create(['name' => 'Peter', 'phone' => '254733000111'])->id])->id,
            'start_date' => now(), 'rent_cents' => 1500000, 'deposit_cents' => 0, 'billing_day' => 1, 'opening_reading' => 0, 'status' => 'active']));
        $this->get($this->vacant->listingUrl())->assertNotFound();

        // Mary gives notice: her house can be shown with the date it frees up
        app(CurrentAccount::class)->runAs($this->account, fn () => Lease::where('unit_id', $this->occupied->id)->first()
            ->update(['status' => 'notice', 'notice_given_on' => now(), 'notice_days' => 30]));
        $this->get($this->occupied->fresh()->listingUrl())->assertOk()->assertSee('Available from');
    }

    public function test_rules_that_hide_listings(): void
    {
        $url = $this->vacant->listingUrl();

        $this->ruaka->update(['is_live' => false]);
        $this->get($url)->assertNotFound();
        $this->ruaka->update(['is_live' => true]);

        $this->account->update(['status' => 'read_only']);
        $this->get($url)->assertNotFound();
        $this->account->update(['status' => 'active']);

        PlatformSetting::put('listings_require_approval', true);
        $this->get($url)->assertNotFound();
        $this->actingAs($this->admin)->post(route('admin.listings.properties.approve', $this->property->id))->assertRedirect();
        auth()->logout();
        $this->get($url)->assertOk();

        // Nobody active for longer than the stale window
        $this->landlord->forceFill(['last_login_at' => now()->subDays(40)])->save();
        $this->account->forceFill(['created_at' => now()->subDays(90)])->save();
        \App\Models\AuditLog::query()->update(['created_at' => now()->subDays(40)]);
        $this->get($url)->assertNotFound();
    }

    public function test_landlord_controls_and_admin_hide(): void
    {
        $url = $this->vacant->listingUrl();

        $this->actingAs($this->landlord)->post(route('landlord.listings.unit', $this->vacant->id))->assertRedirect();
        $this->get(route('landlord.listings'))->assertOk()->assertSee('Kept off');
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->actingAs($this->landlord)->post(route('landlord.listings.unit', $this->vacant->id));
        auth()->logout();
        $this->get($url)->assertOk();

        $this->actingAs($this->admin)->post(route('admin.listings.units.hide', $this->vacant->id), ['reason' => 'Photos do not match'])->assertRedirect();
        $this->get(route('admin.listings', ['status' => 'hidden']))->assertOk()->assertSee('Photos do not match');
        auth()->logout();
        $this->get($url)->assertNotFound();

        $this->actingAs($this->landlord)->get(route('landlord.listings'))->assertSee('Hidden by RentDesk')->assertSee('Photos do not match');
    }

    public function test_viewing_request_reaches_landlord_by_sms_and_list(): void
    {
        $this->post(route('houses.enquire', $this->vacant->listing_key), [
            'name' => 'Brian Otieno', 'phone' => '0712 999 888', 'preferred_date' => now()->addDay()->toDateString(),
        ])->assertRedirect($this->vacant->listingUrl());

        $e = ListingEnquiry::withoutGlobalScope('account')->firstOrFail();
        $this->assertSame($this->account->id, $e->account_id);
        $this->assertSame('254712999888', $e->phone);
        $this->assertNotEmpty(array_filter($this->sent, fn ($s) => $s[0] === '254711000001' && str_contains($s[1], 'Brian Otieno')));

        $this->actingAs($this->landlord)->get(route('enquiries.index'))->assertOk()->assertSee('Brian Otieno');
        $this->put(route('enquiries.update', $e->id), ['status' => 'viewing'])->assertRedirect();
        $this->assertSame('viewing', $e->fresh()->status);

        // Honeypot blocks bots
        auth()->logout();
        $this->post(route('houses.enquire', $this->vacant->listing_key), ['name' => 'Bot', 'phone' => '0712999888', 'website' => 'x'])->assertSessionHasErrors('website');
    }

    public function test_report_goes_to_admin_who_can_hide_the_listing(): void
    {
        $this->post(route('houses.report', $this->vacant->listing_key), ['reason' => 'taken', 'details' => 'Someone lives there'])->assertRedirect();
        $r = ListingReport::firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.listings', ['tab' => 'reports']))->assertOk()->assertSee('Someone lives there');
        $this->post(route('admin.listings.reports.resolve', $r->id), ['outcome' => 'hide'])->assertRedirect();
        $this->assertNotNull($this->vacant->fresh()->admin_hidden_at);
        $this->assertSame('resolved', $r->fresh()->status);
    }

    public function test_approximate_location_never_sends_the_exact_pin(): void
    {
        $this->property->forceFill(['location_mode' => 'approximate'])->save();
        $this->get($this->vacant->listingUrl())->assertOk()->assertDontSee('-1.2058')->assertDontSee('Opposite Naivas')->assertSee('-1.21');
    }

    public function test_admin_pages_and_area_controls_are_admin_only(): void
    {
        foreach (['listings', 'areas', 'reports', 'visits', 'settings'] as $tab) {
            $this->actingAs($this->admin)->get(route('admin.listings', ['tab' => $tab]))->assertOk();
        }
        $this->post(route('admin.listings.areas.store'), ['name' => 'Kilimani', 'town' => 'Nairobi'])->assertRedirect();
        $this->assertFalse(Area::where('name', 'Kilimani')->firstOrFail()->is_live);
        $this->post(route('admin.listings.settings'), ['stale_days' => 14, 'require_approval' => 1])->assertRedirect();
        $this->assertSame(14, (int) PlatformSetting::get('listings_stale_days'));

        $this->actingAs($this->landlord)->get(route('admin.listings'))->assertForbidden();
        $this->actingAs($this->landlord)->post(route('admin.listings.units.hide', $this->vacant->id), ['reason' => 'x'])->assertForbidden();
    }

    public function test_landlord_sets_location_and_can_add_a_new_area_which_starts_closed(): void
    {
        $this->actingAs($this->landlord)->put(route('landlord.listings.update', $this->property->id), [
            'area_id' => 'other', 'new_area' => 'Kahawa Sukari', 'new_town' => 'Nairobi', 'lat' => -1.19, 'lng' => 36.93,
            'directions' => 'Behind the mall', 'location_mode' => 'exact', 'listings_enabled' => 1, 'amenities' => ['Borehole', 'Parking'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $p = $this->property->fresh();
        $this->assertSame('Kahawa Sukari', $p->area->name);
        $this->assertFalse($p->area->is_live);
        $this->assertSame(['Borehole', 'Parking'], $p->amenities);
        auth()->logout();
        $this->get($this->vacant->listingUrl())->assertNotFound(); // new area isn't open yet

        $this->actingAs($this->landlord)->put(route('landlord.listings.update', $this->property->id), ['location_mode' => 'exact', 'lat' => 51.5, 'lng' => -0.1])
            ->assertSessionHasErrors(['lat', 'lng']);
    }
}
