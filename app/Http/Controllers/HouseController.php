<?php

namespace App\Http\Controllers;

use App\Contracts\SmsSender;
use App\Models\Area;
use App\Models\ListingEnquiry;
use App\Models\ListingPhoto;
use App\Models\ListingReport;
use App\Models\Membership;
use App\Models\Unit;
use App\Services\ListingService;
use App\Support\CurrentAccount;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Public house listings: no login. Shows only houses that are empty right now (see ListingService). */
class HouseController extends Controller
{
    public function __construct(private ListingService $listings) {}

    public function index(Request $request): View
    {
        $f = $request->validate([
            'area' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:40'],
            'max' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'sort' => ['nullable', Rule::in(['new', 'cheap', 'near'])],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'saved' => ['nullable', 'string', 'max:600'], // listing keys saved on the phone, comma-separated
        ]);
        $saved = isset($f['saved']) ? collect(explode(',', $f['saved']))->filter(fn ($k) => preg_match('/^[a-z0-9]{10}$/', $k))->values() : null;

        $areas = Area::where('is_live', true)->orderBy('name')->get();
        $area = isset($f['area']) ? $areas->firstWhere('slug', $f['area']) : null;

        $query = $this->listings->publicQuery()
            ->when($saved !== null, fn ($q) => $q->whereIn('units.listing_key', $saved->all() ?: ['-']))
            ->when($area, fn ($q) => $q->where('properties.area_id', $area->id))
            ->when($f['max'] ?? null, fn ($q, $max) => $q->where('units.rent_cents', '<=', $max * 100));

        $all = $this->listings->hydrate($query->get());
        $types = $all->pluck('type_name')->unique()->sort()->values();
        $units = isset($f['type']) ? $all->where('type_name', $f['type'])->values() : $all;

        $lat = isset($f['lat']) ? (float) $f['lat'] : null;
        $lng = isset($f['lng']) ? (float) $f['lng'] : null;
        $units->each(fn ($u) => $u->setAttribute('km', ListingService::km($lat, $lng, $u->property->lat, $u->property->lng)));

        $sort = $f['sort'] ?? ($lat !== null ? 'near' : 'new');
        $units = match ($sort) {
            'cheap' => $units->sortBy('rent_cents'),
            'near' => $units->sortBy(fn ($u) => $u->km ?? 99999),
            default => $units->sortByDesc(fn ($u) => [$u->is_featured ? 1 : 0, $u->listed_since?->timestamp ?? 0]),
        };

        return view('houses.index', [
            'units' => $units->values(),
            'areas' => $areas,
            'area' => $area,
            'types' => $types,
            'filters' => $f + ['sort' => $sort],
            'savedMode' => $saved !== null,
        ]);
    }

    public function show(string $key): View
    {
        $unit = $this->findPublic($key);
        $p = $unit->property;

        $similar = $this->listings->hydrate($this->listings->publicQuery()
            ->where('properties.area_id', $p->area_id)->where('units.id', '!=', $unit->id)->limit(12)->get())
            ->sortBy(fn ($u) => [$u->property_id === $unit->property_id ? 0 : 1, abs($u->rent_cents - $unit->rent_cents)])->take(3)->values();

        return view('houses.show', [
            'unit' => $unit,
            'property' => $p,
            'similar' => $similar,
            'exact' => $p->location_mode !== 'approximate',
            'reasons' => ListingReport::REASONS,
        ]);
    }

    /** Listing photos: house pictures only, served by id so no storage link is needed. */
    public function photo(int $photo): Response
    {
        $ph = ListingPhoto::withoutGlobalScope('account')->findOrFail($photo);
        abort_unless(Storage::disk('local')->exists($ph->path), 404);

        return Storage::disk('local')->response($ph->path, null, ['Cache-Control' => 'public, max-age=604800']);
    }

    public function enquire(Request $request, string $key, SmsSender $sms): RedirectResponse
    {
        $unit = $this->findPublic($key);
        $request->merge(['phone' => Phone::normalize((string) $request->input('phone')) ?? $request->input('phone')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^254[17]\d{8}$/'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today', 'before:+3 months'],
            'message' => ['nullable', 'string', 'max:1000'],
            'website' => ['prohibited'], // honeypot
        ], ['phone.regex' => 'Enter a Kenyan mobile number, e.g. 0712 345 678.', 'website.prohibited' => 'Something went wrong.']);

        $account = $unit->account()->first();
        app(CurrentAccount::class)->runAs($account, function () use ($unit, $data, $request, $sms, $account) {
            ListingEnquiry::create($data + ['unit_id' => $unit->id, 'ip' => $request->ip()]);

            // Tell whoever handles viewings: the property's caretakers and the landlord(s)
            $phones = $unit->property->caretakers()->pluck('phone')
                ->merge(Membership::where('account_id', $account->id)->where('role', 'landlord')->with('user:id,phone')->get()->pluck('user.phone'))
                ->filter()->unique();
            $when = isset($data['preferred_date']) ? ' for '.\Carbon\Carbon::parse($data['preferred_date'])->format('D j M') : '';
            foreach ($phones as $phone) {
                $sms->send($phone, "RentDesk: {$data['name']} (".Phone::display($data['phone']).") wants to view {$unit->code}{$when}. Call them back soon.", $account->id, 'listing_enquiry');
            }
        });

        return redirect()->route('houses.show', $key)->with('enquired', true);
    }

    public function report(Request $request, string $key): RedirectResponse
    {
        $unit = $this->findPublic($key, allowHidden: true);
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(ListingReport::REASONS))],
            'details' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:20'],
            'website' => ['prohibited'],
        ]);

        ListingReport::create([
            'account_id' => $unit->account_id, 'unit_id' => $unit->id, 'reason' => $data['reason'],
            'details' => $data['details'] ?? null, 'phone' => isset($data['phone']) ? Phone::normalize($data['phone']) : null, 'ip' => $request->ip(),
        ]);

        return back()->with('reported', true);
    }

    private function findPublic(string $key, bool $allowHidden = false): Unit
    {
        $unit = $allowHidden
            ? Unit::withoutGlobalScope('account')->where('listing_key', $key)->first()
            : $this->listings->publicQuery()->where('units.listing_key', $key)->first();

        abort_unless($unit, 404, 'This house is no longer available.');

        return $this->listings->hydrate(new \Illuminate\Database\Eloquent\Collection([$unit]))->first();
    }
}
