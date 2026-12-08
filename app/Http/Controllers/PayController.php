<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Unit;
use App\Support\CurrentAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public pages behind the QR codes. No login. They show only the house, the amount due and
 * how to pay by Paybill: never the tenant's name, phone or history.
 * A "Pay with M-Pesa" prompt button is added here once Daraja is connected.
 */
class PayController extends Controller
{
    public function __construct(private CurrentAccount $current) {}

    /** House QR: straight to that house's bill. */
    public function unit(string $token): View
    {
        $unit = Unit::withoutGlobalScope('account')->with('property')->where('pay_token', $token)->firstOrFail();
        $account = Account::findOrFail($unit->account_id);

        return $this->current->runAs($account, fn () => view('pay.unit', $this->billFor($unit, $account) + ['fromProperty' => null]));
    }

    /** Property QR: asks for the house number first. */
    public function property(Request $request, string $token): View|RedirectResponse
    {
        $property = Property::withoutGlobalScope('account')->where('qr_token', $token)->firstOrFail();
        $account = Account::findOrFail($property->account_id);

        return $this->current->runAs($account, function () use ($request, $property, $account, $token) {
            $house = strtoupper(preg_replace('/\s+/', '', (string) $request->query('house')));

            if ($house === '') {
                return view('pay.property', ['property' => $property, 'account' => $account, 'error' => null, 'house' => '']);
            }

            $label = preg_replace('/^'.preg_quote($property->code_prefix, '/').'-?/', '', $house);
            $unit = Unit::with('property')->where('property_id', $property->id)->where('label', $label)->first();

            if (! $unit || ! $unit->activeLease()->exists()) {
                return view('pay.property', ['property' => $property, 'account' => $account, 'house' => $house,
                    'error' => "We couldn't find house {$house} here. Check the number on your door."]);
            }

            return view('pay.unit', $this->billFor($unit, $account) + ['fromProperty' => $token]);
        });
    }

    private function billFor(Unit $unit, Account $account): array
    {
        $lease = Lease::where('unit_id', $unit->id)->whereIn('status', ['active', 'notice'])->first();
        $invoices = $lease
            ? Invoice::with('items')->where('lease_id', $lease->id)->whereIn('status', ['open', 'partial'])->where('balance_cents', '>', 0)->orderBy('period')->get()
            : collect();

        return [
            'unit' => $unit,
            'account' => $account,
            'hasTenant' => (bool) $lease,
            'balance' => (int) $invoices->sum('balance_cents'),
            'latest' => $invoices->last(),
            'olderCount' => max(0, $invoices->count() - 1),
        ];
    }
}
