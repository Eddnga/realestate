<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitType;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The kinds of units in a property (Bedsitter, 1 Bedroom...) and their prices. */
class UnitTypeController extends Controller
{
    public function store(Request $request, int $property): RedirectResponse
    {
        $property = Property::findOrFail($property);
        $data = $this->validated($request, $property->id);

        $type = UnitType::create([
            'property_id' => $property->id,
            'name' => $data['name'],
            'rent_cents' => Money::toCents($data['rent']),
            'garbage_fee_cents' => Money::toCents($data['garbage_fee'] ?? 0),
            'deposit_cents' => $this->deposit($data),
            'description' => $data['description'] ?? null,
            'sort' => (int) UnitType::where('property_id', $property->id)->max('sort') + 1,
        ]);

        return redirect()->route('landlord.properties.show', $property->id)
            ->with('status', "{$type->name} added at ".Money::format($type->rent_cents).'. Now add its rooms.')
            ->with('openAddRooms', $type->id);
    }

    /**
     * Change a type's prices. apply_to: "new" (only rooms added later), "vacant" (also empty rooms),
     * "all" (also occupied rooms; current tenants pay the new rent from their next invoice).
     */
    public function update(Request $request, int $type): RedirectResponse
    {
        $type = UnitType::findOrFail($type);
        $data = $this->validated($request, $type->property_id, $type->id) + $request->validate([
            'apply_to' => ['required', Rule::in(['new', 'vacant', 'all'])],
        ]);

        $rent = Money::toCents($data['rent']);
        $garbage = Money::toCents($data['garbage_fee'] ?? 0);
        $deposit = $this->deposit($data);
        $changed = 0;

        DB::transaction(function () use ($type, $data, $rent, $garbage, $deposit, &$changed) {
            $type->update([
                'name' => $data['name'], 'rent_cents' => $rent, 'garbage_fee_cents' => $garbage,
                'deposit_cents' => $deposit, 'description' => $data['description'] ?? null,
            ]);

            if ($data['apply_to'] === 'new') {
                Unit::where('unit_type_id', $type->id)->update(['type' => $type->name]);

                return;
            }

            $units = Unit::where('unit_type_id', $type->id)
                ->when($data['apply_to'] === 'vacant', fn ($q) => $q->where('status', '!=', 'occupied'));

            $ids = (clone $units)->pluck('id');
            $changed = $ids->count();
            Unit::whereIn('id', $ids)->update([
                'type' => $type->name, 'rent_cents' => $rent, 'garbage_fee_cents' => $garbage, 'deposit_cents' => $deposit,
            ]);
            Unit::where('unit_type_id', $type->id)->update(['type' => $type->name]);

            if ($data['apply_to'] === 'all') {
                Lease::whereIn('unit_id', $ids)->whereIn('status', ['active', 'notice'])->update(['rent_cents' => $rent]);
            }
        });

        $msg = match ($data['apply_to']) {
            'new' => 'Prices saved for rooms you add from now on.',
            'vacant' => "Prices saved and applied to {$changed} empty ".str('room')->plural($changed).'.',
            'all' => "Prices saved and applied to all {$changed} ".str('room')->plural($changed).'. Current tenants pay the new rent from their next invoice.',
        };

        return redirect()->route('landlord.properties.show', $type->property_id)->with('status', $msg);
    }

    public function destroy(int $type): RedirectResponse
    {
        $type = UnitType::withCount('units')->findOrFail($type);

        if ($type->units_count > 0) {
            return back()->withErrors(['unit_type' => "{$type->name} still has {$type->units_count} ".str('room')->plural($type->units_count).'. Move or delete them first.']);
        }

        $type->delete();

        return back()->with('status', "{$type->name} removed.");
    }

    private function validated(Request $request, int $propertyId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60',
                Rule::unique('unit_types')->where('property_id', $propertyId)->ignore($ignoreId)],
            'rent' => ['required', 'numeric', 'min:0'],
            'garbage_fee' => ['nullable', 'numeric', 'min:0'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['name.unique' => 'This property already has that unit type.']);
    }

    /** Deposit defaults to one month's rent. */
    private function deposit(array $data): int
    {
        return isset($data['deposit']) && $data['deposit'] !== '' && $data['deposit'] !== null
            ? Money::toCents($data['deposit'])
            : Money::toCents($data['rent']);
    }
}
