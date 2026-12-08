<?php

namespace App\Services;

use App\Models\Lease;
use App\Models\MeterReading;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/** Monthly water meter readings: usage, charge, and a check for unusually high usage. */
class WaterService
{
    public const HIGH_USAGE_FACTOR = 2; // more than double the recent average gets flagged

    public function __construct(private BillingService $billing) {}

    /** Last month's reading, or the move-in reading for a new tenant. */
    public function previousReading(Unit $unit, string $period): ?int
    {
        $last = MeterReading::where('unit_id', $unit->id)->where('period', '<', $period)->orderByDesc('period')->value('current');

        if ($last !== null) {
            return (int) $last;
        }

        return Lease::where('unit_id', $unit->id)->whereIn('status', ['active', 'notice'])->value('opening_reading');
    }

    public function averageUsage(Unit $unit, string $beforePeriod): ?float
    {
        $usages = MeterReading::where('unit_id', $unit->id)->where('period', '<', $beforePeriod)
            ->orderByDesc('period')->limit(3)->pluck('usage');

        return $usages->isEmpty() ? null : (float) $usages->avg();
    }

    public function record(Unit $unit, string $period, int $current, ?User $by = null, ?UploadedFile $photo = null): MeterReading
    {
        $unit->loadMissing('property');
        $previous = $this->previousReading($unit, $period) ?? $current;

        if ($current < $previous) {
            throw new InvalidArgumentException("{$unit->code}: {$current} is lower than last month's reading ({$previous}).");
        }

        $existing = MeterReading::where('unit_id', $unit->id)->where('period', $period)->first();
        if ($existing?->status === 'billed' && $existing->current === $current) {
            return $existing; // nothing changed
        }

        $usage = $current - $previous;
        $rate = $unit->property->water_rate_cents;
        $amount = max($usage * $rate, $unit->property->water_min_charge_cents);

        $avg = $this->averageUsage($unit, $period);
        $flagged = $avg !== null && $avg > 0 && $usage > $avg * self::HIGH_USAGE_FACTOR;

        $reading = MeterReading::updateOrCreate(
            ['unit_id' => $unit->id, 'period' => $period],
            [
                'previous' => $previous, 'current' => $current, 'usage' => $usage,
                'rate_cents' => $rate, 'amount_cents' => $amount,
                'recorded_by' => $by?->id,
                'status' => $flagged ? 'flagged' : 'recorded',
                'photo_path' => $photo ? $photo->store('meter-photos', 'public') : $existing?->photo_path,
            ],
        );

        $this->billing->applyReading($reading);

        return $reading->fresh();
    }

    /** Landlord accepts a flagged (unusually high) reading. */
    public function confirm(MeterReading $reading): void
    {
        $reading->update(['status' => 'confirmed']);
        $this->billing->applyReading($reading);
    }
}
