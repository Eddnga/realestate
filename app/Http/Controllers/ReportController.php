<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Landlord reports and CSV exports. Statements and receipts are also open to the tenant they belong to.
 */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports, private CurrentAccount $current) {}

    public function index(): View
    {
        $period = BillingService::currentPeriod();
        $monthly = $this->reports->monthly();
        $last = $monthly->last();

        return view('reports.index', [
            'monthly' => $monthly,
            'ageing' => $this->reports->ageing(),
            'properties' => $this->reports->byProperty($period),
            'roll' => $this->reports->rentRoll(),
            'kpis' => [
                'collection_rate' => $last['billed'] ? (int) round($last['collected'] / $last['billed'] * 100) : 0,
                'year_collected' => $monthly->filter(fn ($m) => str_starts_with($m['period'], now()->format('Y')))->sum('collected'),
                'arrears' => array_sum($this->reports->ageing()),
            ],
        ]);
    }

    public function export(string $report, Request $request): StreamedResponse
    {
        [$filename, $headers, $rows] = match ($report) {
            'rent-roll' => [
                'rent-roll', ['Property', 'Unit', 'Type', 'Tenant', 'Phone', 'Since', 'Rent', 'Garbage', 'Deposit', 'Balance'],
                $this->reports->rentRoll()->map(fn ($r) => [$r['property'], $r['unit'], $r['type'], $r['tenant'], $r['phone'], $r['since'],
                    $r['rent'] / 100, $r['garbage'] / 100, $r['deposit'] / 100, $r['balance'] / 100]),
            ],
            'arrears' => [
                'arrears', ['Invoice', 'Month', 'Unit', 'Tenant', 'Phone', 'Due', 'Days late', 'Total', 'Balance'],
                Invoice::with('lease.unit', 'lease.tenant.user')->whereIn('status', ['open', 'partial'])->where('balance_cents', '>', 0)
                    ->orderBy('due_date')->get()
                    ->map(fn ($i) => ['INV-'.str_pad($i->id, 5, '0', STR_PAD_LEFT), $i->period, $i->lease->unit->code, $i->lease->tenant->user->name,
                        $i->lease->tenant->user->phone, $i->due_date->toDateString(), max(0, (int) $i->due_date->diffInDays(today(), false)),
                        $i->total_cents / 100, $i->balance_cents / 100]),
            ],
            'payments' => [
                'payments-'.$this->month($request), ['Date', 'Unit', 'Tenant', 'Method', 'Reference', 'Amount', 'Status'],
                $this->paymentsFor($this->month($request))->map(fn ($p) => [$p->paid_at->toDateString(), $p->lease?->unit->code,
                    $p->lease?->tenant->user->name, PaymentService::label($p->method), $p->mpesa_code ?? $p->account_ref, $p->amount_cents / 100, $p->status]),
            ],
            default => abort(404),
        };

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads it as UTF-8
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, "{$filename}-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function statement(Request $request, int $lease): View
    {
        $lease = Lease::with('unit.property', 'tenant.user')->findOrFail($lease);
        $this->authorizeTenantOrStaff($request, $lease);

        return view('reports.statement', [
            'lease' => $lease,
            'lines' => $this->reports->statement($lease),
            'account' => $this->current->account(),
        ]);
    }

    public function receipt(Request $request, int $payment): View
    {
        $payment = Payment::with('lease.unit.property', 'lease.tenant.user', 'recorder')->where('status', 'matched')->findOrFail($payment);
        abort_unless($payment->lease, 404);
        $this->authorizeTenantOrStaff($request, $payment->lease);

        return view('reports.receipt', [
            'payment' => $payment,
            'allocations' => $this->reports->allocations($payment),
            'account' => $this->current->account(),
            'balance' => (int) Invoice::where('lease_id', $payment->lease_id)->whereIn('status', ['open', 'partial'])->sum('balance_cents'),
        ]);
    }

    private function authorizeTenantOrStaff(Request $request, Lease $lease): void
    {
        $role = $this->current->role();

        if ($role === Role::Tenant) {
            abort_unless($lease->tenant->user_id === $request->user()->id, 404);
        } elseif ($role === Role::Caretaker) {
            abort_unless(in_array($lease->unit->property_id, $request->user()->visiblePropertyIds(Role::Caretaker), true), 404);
        }
    }

    private function month(Request $request): string
    {
        $m = (string) $request->query('month', BillingService::currentPeriod());

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : BillingService::currentPeriod();
    }

    private function paymentsFor(string $month)
    {
        [$y, $m] = explode('-', $month);

        return Payment::with('lease.unit', 'lease.tenant.user')->whereYear('paid_at', $y)->whereMonth('paid_at', $m)->orderBy('paid_at')->get();
    }
}
