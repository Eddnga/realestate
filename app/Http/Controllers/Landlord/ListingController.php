<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Lease;
use App\Models\ListingEnquiry;
use App\Models\ListingPhoto;
use App\Models\OnboardingVisit;
use App\Models\Property;
use App\Models\Unit;
use App\Services\ListingService;
use App\Support\Audit;
use App\Support\CurrentAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Landlord side of listings: where each property stands, location, photos, and which units show. */
class ListingController extends Controller
{
    public function __construct(private ListingService $listings, private CurrentAccount $current) {}

    public function index(): View
    {
        $properties = Property::with(['area', 'unitTypes', 'listingPhotos', 'units' => fn ($q) => $q->with('unitType')->orderBy('code')])->orderBy('name')->get();
        $publicIds = $this->listings->publicQuery()->where('units.account_id', $this->current->id())->pluck('units.id')->flip();
        $leases = Lease::whereIn('status', ['active', 'notice'])->get(['unit_id', 'status'])->keyBy('unit_id');
        $enquiries = ListingEnquiry::selectRaw('unit_id, count(*) as n')->where('status', 'new')->groupBy('unit_id')->pluck('n', 'unit_id');
        $openVisits = OnboardingVisit::where('account_id', $this->current->id())->whereIn('status', ['requested', 'scheduled'])->get()->keyBy('property_id');

        $cards = $properties->map(fn (Property $p) => [
            'property' => $p,
            'status' => $this->listings->propertyStatus($p, $p->listingPhotos->count()),
            'public' => $p->units->filter(fn ($u) => isset($publicIds[$u->id]))->count(),
            'visit' => $openVisits[$p->id] ?? null,
            'units' => $p->units->map(fn (Unit $u) => [
                'unit' => $u,
                'public' => isset($publicIds[$u->id]),
                'lease' => $leases[$u->id]->status ?? null,
                'enquiries' => (int) ($enquiries[$u->id] ?? 0),
            ]),
        ]);

        return view('listings.index', [
            'cards' => $cards,
            'areas' => Area::orderBy('name')->get(),
            'newEnquiries' => (int) $enquiries->sum(),
        ]);
    }

    public function update(Request $request, int $property): RedirectResponse
    {
        $p = Property::findOrFail($property);
        if ($request->input('area_id') === 'other') {
            $request->merge(['area_id' => null]);
        }
        $data = $request->validate([
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'new_area' => ['nullable', 'string', 'max:80'],
            'new_town' => ['nullable', 'string', 'max:80'],
            'lat' => ['nullable', 'numeric', 'between:-5,5'],      // Kenya sits between about 5°S and 5°N
            'lng' => ['nullable', 'numeric', 'between:33,42.5'],
            'directions' => ['nullable', 'string', 'max:300'],
            'location_mode' => ['required', Rule::in(['exact', 'approximate'])],
            'listing_description' => ['nullable', 'string', 'max:2000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', Rule::in(Property::AMENITIES)],
            'listings_enabled' => ['boolean'],
        ], ['lat.between' => 'That pin is outside Kenya.', 'lng.between' => 'That pin is outside Kenya.']);

        // An estate that isn't on the list yet: add it (closed until the RentDesk team opens it)
        if (! empty($data['new_area'])) {
            $area = Area::whereRaw('lower(name) = ?', [mb_strtolower(trim($data['new_area']))])->first()
                ?? Area::create(['name' => trim($data['new_area']), 'town' => $data['new_town'] ?? null, 'is_live' => false]);
            $data['area_id'] = $area->id;
        }
        unset($data['new_area'], $data['new_town']);
        $data['listings_enabled'] = $request->boolean('listings_enabled');
        $data['amenities'] = array_values($data['amenities'] ?? []);

        $p->update($data);

        return back()->with('status', "Listing details saved for {$p->name}.");
    }

    public function photos(Request $request, int $property): RedirectResponse
    {
        $p = Property::findOrFail($property);
        $data = $request->validate([
            'unit_type_id' => ['nullable', 'integer', Rule::exists('unit_types', 'id')->where('property_id', $p->id)],
            'photos' => ['required', 'array', 'max:12'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            '_modal' => ['nullable'],
        ], ['photos.*.max' => 'Each photo can be up to 8 MB.']);

        $sort = (int) ListingPhoto::where('property_id', $p->id)->where('unit_type_id', $data['unit_type_id'] ?? null)->max('sort');
        foreach ($request->file('photos') as $file) {
            ListingPhoto::create([
                'property_id' => $p->id,
                'unit_type_id' => $data['unit_type_id'] ?? null,
                'path' => $file->store("listing-photos/{$this->current->id()}/{$p->id}", 'local'),
                'sort' => ++$sort,
            ]);
        }
        Audit::record('listing.photos_added', 'Added '.count($request->file('photos')).' listing photos to '.$p->name, $p);

        return back()->with('status', count($request->file('photos')).' photos added.');
    }

    public function cover(int $photo): RedirectResponse
    {
        $ph = ListingPhoto::findOrFail($photo);
        ListingPhoto::where('property_id', $ph->property_id)->where('unit_type_id', $ph->unit_type_id)->increment('sort');
        $ph->update(['sort' => 0]);

        return back()->with('status', 'Cover photo set.');
    }

    public function deletePhoto(int $photo): RedirectResponse
    {
        $ph = ListingPhoto::findOrFail($photo);
        Storage::disk('local')->delete($ph->path);
        $ph->delete();
        Audit::record('listing.photo_removed', 'Removed a listing photo', $ph->property()->first());

        return back()->with('status', 'Photo removed.');
    }

    public function toggleUnit(int $unit): RedirectResponse
    {
        $u = Unit::findOrFail($unit);
        $u->update(['listing_enabled' => ! $u->listing_enabled]);

        return back()->with('status', $u->listing_enabled ? "{$u->code} will show on the site when it's empty." : "{$u->code} is kept off the site.");
    }

    /** Ask the RentDesk team for a setup visit (set-up, photo shoot, map pin). */
    public function requestVisit(Request $request, int $property): RedirectResponse
    {
        $p = Property::findOrFail($property);
        $visit = OnboardingVisit::firstOrCreate(
            ['account_id' => $this->current->id(), 'property_id' => $p->id, 'status' => 'requested'],
            ['notes' => $request->input('notes')]
        );

        return back()->with('status', $visit->wasRecentlyCreated
            ? "Setup visit requested for {$p->name}. The RentDesk team will call you to agree a date."
            : "A visit for {$p->name} is already requested.");
    }
}
