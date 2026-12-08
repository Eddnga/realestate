<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Property;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(): View
    {
        $period = now()->format('Y-m');

        $properties = Property::with('caretakers')
            ->withCount(['units', 'units as occupied_count' => fn ($q) => $q->where('status', 'occupied')])
            ->orderBy('name')->get();

        $owing = Invoice::where('invoices.period', $period)
            ->join('leases', 'leases.id', '=', 'invoices.lease_id')
            ->join('units', 'units.id', '=', 'leases.unit_id')
            ->groupBy('units.property_id')
            ->selectRaw('units.property_id as pid, SUM(invoices.balance_cents) as owing')
            ->pluck('owing', 'pid');

        return view('properties.index', compact('properties', 'owing'));
    }

    public function create(): View
    {
        return view('properties.form', ['property' => new Property(['type' => 'residential', 'missing_reading_rule' => 'hold'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $property = new Property;
        $this->fill($property, $request);
        $property->save();

        return redirect()->route('landlord.properties.show', $property->id)
            ->with('status', "{$property->name} added. Now add its units.");
    }

    public function show(int $property): View
    {
        $property = Property::with(['caretakers', 'unitTypes' => fn ($q) => $q->withCount([
            'units', 'units as occupied_count' => fn ($u) => $u->where('status', 'occupied'),
        ])])->findOrFail($property);

        $units = $property->units()
            ->with(['activeLease.tenant.user', 'unitType'])
            ->orderBy('code')->get();

        $balances = Invoice::whereIn('lease_id', $units->pluck('activeLease.id')->filter())
            ->whereNotIn('status', ['void', 'draft'])
            ->groupBy('lease_id')->selectRaw('lease_id, SUM(balance_cents) as bal')->pluck('bal', 'lease_id');

        return view('properties.show', compact('property', 'units', 'balances'));
    }

    public function edit(int $property): View
    {
        return view('properties.form', ['property' => Property::findOrFail($property)]);
    }

    public function update(Request $request, int $property): RedirectResponse
    {
        $property = Property::findOrFail($property);
        $this->fill($property, $request);
        $property->save();

        return redirect()->route('landlord.properties.show', $property->id)->with('status', 'Property updated.');
    }

    public function destroy(int $property): RedirectResponse
    {
        $property = Property::findOrFail($property);

        $hasHistory = Lease::whereIn('unit_id', $property->units()->pluck('id'))->exists();
        if ($hasHistory) {
            return back()->withErrors(['property' => 'This property has tenants or lease history, so it can\'t be deleted.']);
        }

        if ($property->photo_path) {
            Storage::disk('public')->delete($property->photo_path);
        }
        $property->units()->delete();
        $property->delete();

        return redirect()->route('landlord.properties')->with('status', "{$property->name} deleted.");
    }

    private function fill(Property $property, Request $request): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code_prefix' => [
                Rule::requiredIf(! $property->exists), 'nullable', 'alpha_num', 'max:6',
                Rule::unique('properties')->where('account_id', app(\App\Support\CurrentAccount::class)->id())->ignore($property->id),
            ],
            'location' => ['nullable', 'string', 'max:160'],
            'type' => ['required', Rule::in(['residential', 'commercial', 'mixed'])],
            'water_rate' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'water_min_charge' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'missing_reading_rule' => ['required', Rule::in(['hold', 'average'])],
            'photo' => ['nullable', 'image', 'max:4096'],
        ], [
            'code_prefix.unique' => 'Another property already uses this code.',
            'code_prefix.alpha_num' => 'Letters and numbers only, e.g. SUN.',
        ]);

        $property->fill([
            'name' => $data['name'],
            'location' => $data['location'] ?? null,
            'type' => $data['type'],
            'water_rate_cents' => Money::toCents($data['water_rate'] ?? 0),
            'water_min_charge_cents' => Money::toCents($data['water_min_charge'] ?? 0),
            'missing_reading_rule' => $data['missing_reading_rule'],
        ]);

        // The code prefix is part of every unit's Paybill account number, so it can't change once set.
        if (! $property->exists) {
            $property->code_prefix = strtoupper($data['code_prefix']);
        }

        if ($request->hasFile('photo')) {
            if ($property->photo_path) {
                Storage::disk('public')->delete($property->photo_path);
            }
            $property->photo_path = $request->file('photo')->store('properties', 'public');
        }
    }
}
