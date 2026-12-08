<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Unit;
use App\Support\CurrentAccount;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Stage 1 dashboards: real counts from the database. The full screens (collection meter,
 * arrears list, water readings, pay button) arrive with stages 2–6.
 */
class DashboardController extends Controller
{
    public function landlord(): View
    {
        $period = now()->format('Y-m');
        $invoices = Invoice::where('period', $period)->whereNotIn('status', ['void', 'draft']);

        return view('dashboards.landlord', [
            'properties' => Property::withCount('units')->orderBy('name')->get(),
            'unitCount' => Unit::count(),
            'occupied' => Unit::where('status', 'occupied')->count(),
            'expected' => (int) (clone $invoices)->sum('total_cents'),
            'outstanding' => (int) (clone $invoices)->sum('balance_cents'),
            'unmatched' => Payment::where('status', 'unmatched')->count(),
            'openRepairs' => MaintenanceRequest::whereNotIn('status', ['closed'])->count(),
        ]);
    }

    public function caretaker(Request $request): View
    {
        $propertyIds = $request->user()->visiblePropertyIds(Role::Caretaker);

        return view('dashboards.caretaker', [
            'properties' => Property::visible($propertyIds)->withCount('units')->orderBy('name')->get(),
            'openRepairs' => MaintenanceRequest::whereHas('unit', fn ($q) => $q->whereIn('property_id', $propertyIds))
                ->whereNotIn('status', ['closed', 'resolved'])->count(),
        ]);
    }

    public function tenant(Request $request, CurrentAccount $current): View
    {
        $lease = Lease::with('unit.property')
            ->whereIn('status', ['active', 'notice'])
            ->whereHas('tenant', fn ($q) => $q->where('user_id', $request->user()->id))
            ->first();

        return view('dashboards.tenant', [
            'lease' => $lease,
            'balance' => $lease?->balanceCents() ?? 0,
            'account' => $current->account(),
        ]);
    }
}
