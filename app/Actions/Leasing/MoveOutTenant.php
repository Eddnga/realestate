<?php

namespace App\Actions\Leasing;

use App\Models\Lease;
use Illuminate\Support\Facades\DB;

/**
 * Ends a lease: records the move-out date, final meter reading and deposit refund,
 * frees the unit and gives it a new QR pay link so the old tenant's link stops working.
 */
class MoveOutTenant
{
    public function handle(Lease $lease, string $endDate, ?int $closingReading, ?int $depositRefundCents, ?string $note): Lease
    {
        return DB::transaction(function () use ($lease, $endDate, $closingReading, $depositRefundCents, $note) {
            $lease->update([
                'end_date' => $endDate,
                'closing_reading' => $closingReading,
                'deposit_refund_cents' => $depositRefundCents,
                'move_out_note' => $note,
                'status' => 'ended',
            ]);

            $unit = $lease->unit;
            $unit->update(['status' => 'vacant']);
            $unit->resetPayToken();

            return $lease;
        });
    }
}
