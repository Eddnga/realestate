<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Unit;
use App\Services\BillingService;
use App\Services\WaterService;
use App\Support\CurrentAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/** Caretakers (their properties) and landlords record each occupied house's meter once a month. */
class WaterReadingController extends Controller
{
    public function __construct(private CurrentAccount $current, private WaterService $water) {}

    public function index(Request $request): View
    {
        $period = $this->period($request);
        $ids = $request->user()->visiblePropertyIds($this->current->role());
        $propertyFilter = $request->integer('property') ?: null;

        $units = Unit::with(['property', 'activeLease.tenant.user'])
            ->where('status', 'occupied')
            ->when($ids !== null, fn ($q) => $q->whereIn('property_id', $ids))
            ->when($propertyFilter, fn ($q) => $q->where('property_id', $propertyFilter))
            ->orderBy('code')->get();

        $readings = MeterReading::whereIn('unit_id', $units->pluck('id'))->where('period', $period)->get()->keyBy('unit_id');

        $rows = $units->map(fn (Unit $u) => [
            'unit' => $u,
            'previous' => $this->water->previousReading($u, $period),
            'average' => $this->water->averageUsage($u, $period),
            'reading' => $readings[$u->id] ?? null,
        ]);

        return view('water.index', [
            'rows' => $rows,
            'period' => $period,
            'periodLabel' => CarbonImmutable::createFromFormat('Y-m-d', $period.'-01')->format('F Y'),
            'properties' => Property::visible($ids)->orderBy('name')->get(['id', 'name']),
            'propertyFilter' => $propertyFilter,
            'done' => $readings->count(),
            'isLandlord' => $this->current->is(Role::Landlord),
        ]);
    }

    /** Save all the readings typed on the page at once. */
    public function store(Request $request): RedirectResponse
    {
        $period = $this->period($request);
        $request->validate([
            'readings' => ['required', 'array'],
            'readings.*' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'photos.*' => ['nullable', 'image', 'max:5120'],
        ]);

        $ids = $request->user()->visiblePropertyIds($this->current->role());
        $saved = 0;
        $flagged = 0;
        $errors = [];

        foreach ($request->input('readings', []) as $unitId => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $unit = Unit::with('property')->find((int) $unitId);
            if (! $unit || ($ids !== null && ! in_array($unit->property_id, $ids, true))) {
                continue;
            }

            try {
                $reading = $this->water->record($unit, $period, (int) $value, $request->user(), $request->file("photos.{$unitId}"));
                $saved++;
                $flagged += $reading->status === 'flagged' ? 1 : 0;
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        $message = $saved ? "{$saved} ".str('reading')->plural($saved).' saved. Water charges are on the invoices.' : 'Nothing to save.';
        if ($flagged) {
            $message .= " {$flagged} unusually high ".str('reading')->plural($flagged).' sent to the landlord to confirm.';
        }

        return redirect()->route('water.index', array_filter(['period' => $period, 'property' => $request->integer('property') ?: null]))
            ->with('status', $message)
            ->withErrors($errors ? ['readings' => implode(' ', $errors)] : []);
    }

    public function confirm(int $reading): RedirectResponse
    {
        abort_unless($this->current->is(Role::Landlord), 403);
        $reading = MeterReading::with('unit')->where('status', 'flagged')->findOrFail($reading);
        $this->water->confirm($reading);

        return back()->with('status', "Reading for {$reading->unit->code} confirmed and billed.");
    }

    private function period(Request $request): string
    {
        $p = (string) $request->input('period', BillingService::currentPeriod());

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p) && $p <= BillingService::currentPeriod() ? $p : BillingService::currentPeriod();
    }
}
