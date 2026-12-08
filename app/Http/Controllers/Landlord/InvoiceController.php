<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Charge;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Property;
use App\Services\BillingService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $request): View
    {
        $period = (string) $request->input('period', BillingService::currentPeriod());
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            $period = BillingService::currentPeriod();
        }
        $status = $request->query('status', 'all');
        $propertyFilter = $request->integer('property') ?: null;

        $base = Invoice::where('period', $period)
            ->when($propertyFilter, fn ($q) => $q->whereHas('lease.unit', fn ($u) => $u->where('property_id', $propertyFilter)));

        $invoices = (clone $base)
            ->with('lease.unit', 'lease.tenant.user')
            ->when($status === 'unpaid', fn ($q) => $q->whereIn('status', ['open', 'partial']))
            ->when(in_array($status, ['paid', 'draft', 'void'], true), fn ($q) => $q->where('status', $status))
            ->get()->sortBy(fn ($i) => $i->lease->unit->code)->values();

        $live = (clone $base)->whereNotIn('status', ['void', 'draft']);

        return view('invoices.index', [
            'invoices' => $invoices,
            'period' => $period,
            'periodLabel' => CarbonImmutable::createFromFormat('Y-m-d', $period.'-01')->format('F Y'),
            'status' => $status,
            'properties' => Property::orderBy('name')->get(['id', 'name']),
            'propertyFilter' => $propertyFilter,
            'totals' => [
                'billed' => (int) (clone $live)->sum('total_cents'),
                'outstanding' => (int) (clone $live)->sum('balance_cents'),
                'drafts' => (clone $base)->where('status', 'draft')->count(),
            ],
            'isCurrent' => $period === BillingService::currentPeriod(),
        ]);
    }

    public function show(int $invoice): View
    {
        $invoice = Invoice::with(['items', 'lease.unit.property', 'lease.tenant.user', 'lease.charges'])->findOrFail($invoice);
        $allocations = \App\Models\PaymentAllocation::with('payment')->where('invoice_id', $invoice->id)->get();

        return view('invoices.show', [
            'invoice' => $invoice,
            'allocations' => $allocations,
            'credit' => $this->billing->creditCents($invoice->lease),
        ]);
    }

    /** "Generate now": bill every active lease for this month that has no invoice yet. */
    public function generate(Request $request): RedirectResponse
    {
        $n = $this->billing->generateDue(BillingService::currentPeriod(), all: true, notify: $request->boolean('notify', true));

        return back()->with('status', $n ? "{$n} ".str('invoice')->plural($n).' created'.($request->boolean('notify', true) ? ' and sent by SMS.' : '.') : 'Every tenant already has an invoice for this month.');
    }

    /** Add a one-off charge (e.g. a repair the tenant caused) to an invoice. */
    public function addItem(Request $request, int $invoice): RedirectResponse
    {
        $invoice = Invoice::whereNotIn('status', ['void'])->findOrFail($invoice);
        $data = $request->validate([
            'description' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'not_in:0'],
            'type' => ['required', Rule::in(['charge', 'penalty', 'adjustment'])],
            'recurring' => ['boolean'],
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id, 'type' => $data['type'],
            'description' => $data['description'], 'amount_cents' => Money::toCents($data['amount']),
        ]);

        if ($request->boolean('recurring') && $data['type'] === 'charge' && $data['amount'] > 0) {
            Charge::create(['lease_id' => $invoice->lease_id, 'name' => $data['description'], 'amount_cents' => Money::toCents($data['amount']), 'recurring' => true]);
        }

        $this->billing->recalculate($invoice);
        $this->billing->applyCredit($invoice->lease);

        return back()->with('status', 'Line added.'.($request->boolean('recurring') ? ' It will be on every month\'s invoice.' : ''));
    }

    public function removeItem(int $invoice, int $item): RedirectResponse
    {
        $invoice = Invoice::whereNotIn('status', ['void'])->findOrFail($invoice);
        $line = InvoiceItem::where('invoice_id', $invoice->id)->whereIn('type', ['charge', 'penalty', 'adjustment'])->findOrFail($item);
        $line->delete();
        $this->billing->recalculate($invoice);

        return back()->with('status', 'Line removed.');
    }

    public function void(int $invoice): RedirectResponse
    {
        $invoice = Invoice::where('status', '!=', 'void')->findOrFail($invoice);
        $this->billing->void($invoice);

        return back()->with('status', 'Invoice voided. Any payments on it moved to the tenant\'s credit.');
    }

    /** Send a draft without waiting for the water reading. */
    public function release(int $invoice): RedirectResponse
    {
        $invoice = Invoice::where('status', 'draft')->findOrFail($invoice);
        $invoice->update(['status' => 'open']);
        $this->billing->recalculate($invoice);
        $this->billing->applyCredit($invoice->lease);

        return back()->with('status', 'Invoice sent without water. Water will be added when the reading is recorded.');
    }
}
