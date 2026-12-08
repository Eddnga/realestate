<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Unit;
use App\Support\CurrentAccount;
use App\Support\Money;
use App\Support\UnitLabels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class UnitController extends Controller
{
    private const TYPES = ['Bedsitter', 'Single room', 'Studio', '1BR', '2BR', '3BR', '4BR+', 'Shop', 'Office', 'Other'];

    public function __construct(private CurrentAccount $current) {}

    /** Add one unit, or many at once from a range like "A1-A6, B1-B6". */
    public function store(Request $request, int $property): RedirectResponse
    {
        $property = Property::findOrFail($property);

        $data = $request->validate([
            'labels' => ['required', 'string', 'max:2000'],
            'floor' => ['nullable', 'string', 'max:20'],
            'type' => ['required', Rule::in(self::TYPES)],
            'rent' => ['required', 'numeric', 'min:0'],
            'garbage_fee' => ['nullable', 'numeric', 'min:0'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
        ], ['labels.required' => 'Type the unit number(s), e.g. A4 or A1-A6.']);

        try {
            $labels = UnitLabels::expand($data['labels']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['labels' => $e->getMessage()]);
        }

        $existing = Unit::where('property_id', $property->id)->pluck('label')->all();
        $clash = array_values(array_intersect($labels, $existing));
        if ($clash) {
            return back()->withInput()->withErrors(['labels' => 'Already added: '.implode(', ', array_slice($clash, 0, 10)).(count($clash) > 10 ? '…' : '')]);
        }

        $account = $this->current->account();
        $max = $account->plan?->max_units;
        if ($max !== null && Unit::count() + count($labels) > $max) {
            return back()->withInput()->withErrors(['labels' => "Your {$account->plan->name} plan allows {$max} units. Upgrade to add more."]);
        }

        $rent = Money::toCents($data['rent']);

        DB::transaction(function () use ($labels, $property, $data, $rent) {
            foreach ($labels as $label) {
                Unit::create([
                    'property_id' => $property->id,
                    'label' => $label,
                    'floor' => $data['floor'] ?? null,
                    'type' => $data['type'],
                    'rent_cents' => $rent,
                    'garbage_fee_cents' => Money::toCents($data['garbage_fee'] ?? 0),
                    'deposit_cents' => isset($data['deposit']) && $data['deposit'] !== '' ? Money::toCents($data['deposit']) : $rent,
                    'status' => 'vacant',
                ]);
            }
        });

        $n = count($labels);

        return redirect()->route('landlord.properties.show', $property->id)
            ->with('status', $n === 1 ? "Unit {$labels[0]} added." : "{$n} units added (".reset($labels).' to '.end($labels).').');
    }

    public function edit(int $unit): View
    {
        $unit = Unit::with('property')->findOrFail($unit);

        return view('units.edit', ['unit' => $unit, 'types' => self::TYPES]);
    }

    public function update(Request $request, int $unit): RedirectResponse
    {
        $unit = Unit::findOrFail($unit);

        $data = $request->validate([
            'type' => ['required', Rule::in(self::TYPES)],
            'floor' => ['nullable', 'string', 'max:20'],
            'rent' => ['required', 'numeric', 'min:0'],
            'garbage_fee' => ['nullable', 'numeric', 'min:0'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'meter_no' => ['nullable', 'string', 'max:40'],
            'status' => ['required', Rule::in(['vacant', 'reserved', 'under_repair', 'occupied'])],
        ]);

        // Occupied is set by moving a tenant in, not by hand.
        $occupied = $unit->activeLease()->exists();
        if ($occupied && $data['status'] !== 'occupied') {
            return back()->withErrors(['status' => 'Move the tenant out first to change this unit\'s status.']);
        }
        if (! $occupied && $data['status'] === 'occupied') {
            return back()->withErrors(['status' => 'Use "Move in tenant" to make this unit occupied.']);
        }

        $unit->update([
            'type' => $data['type'],
            'floor' => $data['floor'] ?? null,
            'rent_cents' => Money::toCents($data['rent']),
            'garbage_fee_cents' => Money::toCents($data['garbage_fee'] ?? 0),
            'deposit_cents' => Money::toCents($data['deposit'] ?? 0),
            'meter_no' => $data['meter_no'] ?? null,
            'status' => $data['status'],
        ]);

        return redirect()->route('landlord.properties.show', $unit->property_id)
            ->with('status', "Unit {$unit->code} updated. New rent and garbage fee apply from the next invoice.");
    }

    public function destroy(int $unit): RedirectResponse
    {
        $unit = Unit::findOrFail($unit);

        if (Lease::where('unit_id', $unit->id)->exists()) {
            return back()->withErrors(['unit' => "Unit {$unit->code} has tenant history, so it can't be deleted. Mark it under repair instead."]);
        }

        $unit->delete();

        return back()->with('status', "Unit {$unit->code} deleted.");
    }

    public static function types(): array
    {
        return self::TYPES;
    }
}
