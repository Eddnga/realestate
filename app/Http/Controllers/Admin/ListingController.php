<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Area;
use App\Models\ListingEnquiry;
use App\Models\ListingPhoto;
use App\Models\ListingReport;
use App\Models\OnboardingVisit;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\Unit;
use App\Services\ListingService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Platform admin control over the public listings: what shows, quality, areas, reports, setup visits, rules. */
class ListingController extends Controller
{
    public function __construct(private ListingService $listings) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['listings', 'areas', 'reports', 'visits', 'settings'], true) ? $request->query('tab') : 'listings';
        $publicIds = $this->listings->publicQuery()->pluck('units.id')->flip();

        $data = [
            'tab' => $tab,
            'kpis' => [
                'live' => $publicIds->count(),
                'pending' => $this->listings->requiresApproval()
                    ? Property::withoutGlobalScope('account')->whereNull('listing_approved_at')->where('listings_enabled', true)->whereNotNull('area_id')->count() : 0,
                'hidden' => Unit::withoutGlobalScope('account')->whereNotNull('admin_hidden_at')->count()
                    + Property::withoutGlobalScope('account')->whereNotNull('admin_hidden_at')->count(),
                'reports' => ListingReport::where('status', 'open')->count(),
                'enquiries' => ListingEnquiry::withoutGlobalScope('account')->where('created_at', '>=', now()->subDays(30))->count(),
                'areas' => Area::where('is_live', true)->count(),
                'visits' => OnboardingVisit::whereIn('status', ['requested', 'scheduled'])->count(),
            ],
            'unresponsive' => $this->listings->unresponsive(),
            'requiresApproval' => $this->listings->requiresApproval(),
        ];

        return view('admin.listings.index', $data + match ($tab) {
            'listings' => $this->listingsTab($request, $publicIds),
            'areas' => ['areas' => Area::withCount('properties')->orderByDesc('is_live')->orderBy('name')->get()
                ->each(fn ($a) => $a->setAttribute('live_count', $this->listings->publicQuery()->where('properties.area_id', $a->id)->count()))],
            'reports' => ['reports' => ListingReport::with(['unit.property' => fn ($q) => $q->withoutGlobalScope('account'), 'account'])
                ->orderByRaw("status = 'open' desc")->latest()->paginate(40)->withQueryString(), 'reasons' => ListingReport::REASONS],
            'visits' => [
                'visits' => OnboardingVisit::with(['account', 'property'])->orderByRaw("status in ('requested', 'scheduled') desc")->orderBy('scheduled_for')->latest()->paginate(40),
                'accounts' => Account::orderBy('name')->get(['id', 'name']),
                'allProperties' => Property::withoutGlobalScope('account')->orderBy('name')->get(['id', 'name', 'account_id']),
            ],
            'settings' => ['staleDays' => $this->listings->staleDays()],
        });
    }

    private function listingsTab(Request $request, $publicIds): array
    {
        $f = $request->only(['status', 'area', 'account', 'q']);
        $status = $f['status'] ?? 'all';

        // Every unit that could be on the site: empty or on notice, plus anything the admin has hidden
        $units = Unit::withoutGlobalScope('account')
            ->with(['property' => fn ($q) => $q->withoutGlobalScope('account')->withCount(['listingPhotos' => fn ($p) => $p->withoutGlobalScope('account')]), 'property.area', 'account:id,name,status', 'unitType' => fn ($q) => $q->withoutGlobalScope('account')])
            ->where(fn ($q) => $q->whereNotExists(fn ($s) => $s->from('leases')->whereColumn('leases.unit_id', 'units.id')->where('leases.status', 'active'))
                ->orWhereNotNull('units.admin_hidden_at'))
            ->when($f['area'] ?? null, fn ($q, $a) => $q->whereHas('property', fn ($p) => $p->withoutGlobalScope('account')->where('area_id', $a)))
            ->when($f['account'] ?? null, fn ($q, $a) => $q->where('units.account_id', $a))
            ->when($f['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('units.code', 'like', "%{$s}%")
                ->orWhereHas('property', fn ($p) => $p->withoutGlobalScope('account')->where('name', 'like', "%{$s}%"))))
            ->when($status === 'live', fn ($q) => $q->whereIn('units.id', $publicIds->keys()->all() ?: [0]))
            ->when($status === 'hidden', fn ($q) => $q->where(fn ($w) => $w->whereNotNull('units.admin_hidden_at')
                ->orWhereHas('property', fn ($p) => $p->withoutGlobalScope('account')->whereNotNull('admin_hidden_at'))))
            ->when($status === 'not_public', fn ($q) => $q->whereNotIn('units.id', $publicIds->keys()->all() ?: [0]))
            ->when($status === 'pending', fn ($q) => $q->whereHas('property', fn ($p) => $p->withoutGlobalScope('account')->whereNull('listing_approved_at')))
            ->when($status === 'flagged', fn ($q) => $q->whereHas('property', fn ($p) => $p->withoutGlobalScope('account')
                ->where(fn ($w) => $w->whereNull('lat')->orWhereNull('area_id')->orWhereNull('directions')
                    ->orWhereDoesntHave('listingPhotos', fn ($ph) => $ph->withoutGlobalScope('account')))))
            ->orderByDesc('units.featured_until')->orderByDesc('units.listed_since')
            ->paginate(40)->withQueryString();

        $enquiries = ListingEnquiry::withoutGlobalScope('account')->whereIn('unit_id', $units->pluck('id'))
            ->where('created_at', '>=', now()->subDays(30))->selectRaw('unit_id, count(*) as n')->groupBy('unit_id')->pluck('n', 'unit_id');
        $reports = ListingReport::where('status', 'open')->whereIn('unit_id', $units->pluck('id'))->selectRaw('unit_id, count(*) as n')->groupBy('unit_id')->pluck('n', 'unit_id');

        return [
            'units' => $units,
            'publicIds' => $publicIds,
            'enquiryCounts' => $enquiries,
            'reportCounts' => $reports,
            'areas' => Area::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(['id', 'name']),
            'filters' => $f + ['status' => $status],
        ];
    }

    // ---- Listing actions ----

    public function hideUnit(Request $request, int $unit): RedirectResponse
    {
        $u = Unit::withoutGlobalScope('account')->findOrFail($unit);
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);
        $u->forceFill(['admin_hidden_at' => now(), 'admin_hidden_reason' => $data['reason']])->save();
        Audit::record('listing.unit_hidden', "RentDesk hid listing {$u->code}: {$data['reason']}", $u, accountId: $u->account_id);

        return back()->with('status', "{$u->code} is hidden. The landlord sees your reason.");
    }

    public function showUnit(int $unit): RedirectResponse
    {
        $u = Unit::withoutGlobalScope('account')->findOrFail($unit);
        $u->forceFill(['admin_hidden_at' => null, 'admin_hidden_reason' => null])->save();
        Audit::record('listing.unit_unhidden', "RentDesk allowed listing {$u->code} again", $u, accountId: $u->account_id);

        return back()->with('status', "{$u->code} can show again.");
    }

    public function hideProperty(Request $request, int $property): RedirectResponse
    {
        $p = Property::withoutGlobalScope('account')->findOrFail($property);
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);
        $p->forceFill(['admin_hidden_at' => now(), 'admin_hidden_reason' => $data['reason']])->save();
        Audit::record('listing.property_hidden', "RentDesk hid all listings of {$p->name}: {$data['reason']}", $p, accountId: $p->account_id);

        return back()->with('status', "All of {$p->name} is hidden.");
    }

    public function showProperty(int $property): RedirectResponse
    {
        $p = Property::withoutGlobalScope('account')->findOrFail($property);
        $p->forceFill(['admin_hidden_at' => null, 'admin_hidden_reason' => null])->save();

        return back()->with('status', "{$p->name} can show again.");
    }

    public function approveProperty(int $property): RedirectResponse
    {
        $p = Property::withoutGlobalScope('account')->findOrFail($property);
        $p->forceFill(['listing_approved_at' => $p->listing_approved_at ? null : now()])->save();
        Audit::record('listing.property_'.($p->listing_approved_at ? 'approved' : 'unapproved'), ($p->listing_approved_at ? 'RentDesk approved listings for ' : 'RentDesk withdrew approval for ').$p->name, $p, accountId: $p->account_id);

        return back()->with('status', $p->listing_approved_at ? "{$p->name} approved." : "Approval withdrawn for {$p->name}.");
    }

    public function feature(Request $request, int $unit): RedirectResponse
    {
        $u = Unit::withoutGlobalScope('account')->findOrFail($unit);
        $data = $request->validate(['until' => ['nullable', 'date', 'after:today']]);
        $u->forceFill(['featured_until' => $data['until'] ?? null])->save();
        Audit::record('listing.featured', $u->featured_until ? "Featured {$u->code} until ".$u->featured_until->format('j M') : "Stopped featuring {$u->code}", $u, accountId: Audit::PLATFORM);

        return back()->with('status', $u->featured_until ? "{$u->code} featured until ".$u->featured_until->format('j M Y').'.' : "{$u->code} is no longer featured.");
    }

    // ---- Areas ----

    public function storeArea(Request $request): RedirectResponse
    {
        $a = Area::create($this->areaData($request));

        return redirect()->route('admin.listings', ['tab' => 'areas'])->with('status', "{$a->label()} added".($a->is_live ? ' and open.' : '. Open it when it has enough houses.'));
    }

    public function updateArea(Request $request, int $area): RedirectResponse
    {
        $a = Area::findOrFail($area);
        $a->update($this->areaData($request));

        return back()->with('status', "Saved {$a->label()}.");
    }

    public function toggleArea(int $area): RedirectResponse
    {
        $a = Area::findOrFail($area);
        $a->update(['is_live' => ! $a->is_live]);

        return back()->with('status', $a->is_live ? "{$a->name} is open: its houses are public." : "{$a->name} is closed: its houses are hidden.");
    }

    public function destroyArea(int $area): RedirectResponse
    {
        $a = Area::withCount('properties')->findOrFail($area);
        if ($a->properties_count) {
            return back()->withErrors(['area' => "{$a->name} has properties in it. Move them to another area first."]);
        }
        $a->delete();

        return back()->with('status', "{$a->name} removed.");
    }

    private function areaData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'town' => ['nullable', 'string', 'max:80'],
            'is_live' => ['boolean'],
        ]);
        $data['is_live'] = $request->boolean('is_live');

        return $data;
    }

    // ---- Reports ----

    public function resolveReport(Request $request, int $report): RedirectResponse
    {
        $r = ListingReport::findOrFail($report);
        $data = $request->validate(['outcome' => ['required', Rule::in(['resolved', 'dismissed', 'hide'])]]);

        if ($data['outcome'] === 'hide' && $r->unit) {
            $u = $r->unit;
            $u->forceFill(['admin_hidden_at' => now(), 'admin_hidden_reason' => 'Reported by a house hunter: '.ListingReport::REASONS[$r->reason]])->save();
            Audit::record('listing.unit_hidden', "RentDesk hid listing {$u->code} after a report", $u, accountId: $u->account_id);
        }
        $r->update(['status' => $data['outcome'] === 'dismissed' ? 'dismissed' : 'resolved', 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);

        return back()->with('status', $data['outcome'] === 'hide' ? 'Listing hidden and report closed.' : 'Report '.$r->status.'.');
    }

    // ---- Setup visits ----

    public function storeVisit(Request $request): RedirectResponse
    {
        OnboardingVisit::create($this->visitData($request));

        return redirect()->route('admin.listings', ['tab' => 'visits'])->with('status', 'Visit added.');
    }

    public function updateVisit(Request $request, int $visit): RedirectResponse
    {
        $v = OnboardingVisit::findOrFail($visit);
        $v->update($this->visitData($request));

        return back()->with('status', 'Visit updated.');
    }

    private function visitData(Request $request): array
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'property_id' => ['nullable', 'integer', Rule::exists('properties', 'id')->where('account_id', $request->integer('account_id'))],
            'scheduled_for' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(OnboardingVisit::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['property_id.exists' => "That property isn't in the chosen account."]);

        foreach (['setup_done', 'shoot_done', 'pin_done'] as $k) {
            $data[$k] = $request->boolean($k);
        }
        if ($data['scheduled_for'] && $data['status'] === 'requested') {
            $data['status'] = 'scheduled';
        }

        return $data;
    }

    // ---- Rules ----

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate(['stale_days' => ['required', 'integer', 'between:3,365']]);
        PlatformSetting::put('listings_require_approval', $request->boolean('require_approval'));
        PlatformSetting::put('listings_stale_days', (int) $data['stale_days']);
        Audit::record('admin.listing_settings', 'Listing rules: approval '.($request->boolean('require_approval') ? 'on' : 'off').", hide after {$data['stale_days']} quiet days", accountId: Audit::PLATFORM);

        return back()->with('status', 'Listing rules saved.');
    }
}
