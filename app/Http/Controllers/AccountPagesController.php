<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Unit;
use App\Services\ReminderService;
use App\Support\CurrentAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Smaller pages for each role: tenant's payments and receipts, caretaker's unpaid list,
 * landlord's plan, and everyone's profile.
 */
class AccountPagesController extends Controller
{
    public function __construct(private CurrentAccount $current) {}

    /** Tenant: every payment with a receipt, and statements for each house they've rented. */
    public function tenantPayments(Request $request): View
    {
        $leases = Lease::with('unit.property')
            ->whereHas('tenant', fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderByDesc('start_date')->get();

        return view('tenant.payments', [
            'leases' => $leases,
            'payments' => Payment::with('lease.unit')->whereIn('lease_id', $leases->pluck('id'))
                ->where('status', 'matched')->latest('paid_at')->get(),
            'invoices' => Invoice::with('lease.unit')->whereIn('lease_id', $leases->pluck('id'))
                ->whereNotIn('status', ['void', 'draft'])->orderByDesc('period')->limit(12)->get(),
        ]);
    }

    /** Caretaker: who still owes on their properties, with a reminder button. */
    public function unpaid(Request $request): View
    {
        $ids = $request->user()->visiblePropertyIds(Role::Caretaker);

        return view('caretaker.unpaid', [
            'invoices' => Invoice::with('lease.unit', 'lease.tenant.user')
                ->whereIn('status', ['open', 'partial'])->where('balance_cents', '>', 0)
                ->whereHas('lease.unit', fn ($q) => $q->whereIn('property_id', $ids))
                ->orderBy('due_date')->get(),
        ]);
    }

    public function remind(Request $request, int $invoice, ReminderService $reminders): RedirectResponse
    {
        $ids = $request->user()->visiblePropertyIds($this->current->role());
        $invoice = Invoice::with('lease.unit', 'lease.tenant.user')->findOrFail($invoice);
        abort_if($ids !== null && ! in_array($invoice->lease->unit->property_id, $ids, true), 404);

        return back()->with('status', $reminders->remindNow($invoice)
            ? "Reminder sent to {$invoice->lease->tenant->user->name}."
            : 'Nothing to remind: no phone number or nothing owed.');
    }

    /** Landlord: plan, limits, trial and how to renew. */
    public function plan(): View
    {
        $account = $this->current->account()->fresh('plan');

        return view('plan.show', [
            'account' => $account,
            'units' => Unit::count(),
            'plans' => Plan::where('is_active', true)->orderBy('price_cents')->get(),
            'history' => Subscription::with('plan')->where('account_id', $account->id)->latest()->limit(12)->get(),
        ]);
    }

    public function profile(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email,'.$user->id],
        ]);
        $user->update(['name' => $data['name'], 'email' => $data['email'] ? strtolower($data['email']) : null]);

        return back()->with('status', 'Profile saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $rules = ['password' => ['required', 'confirmed', Password::min(8)]];
        if ($user->password) {
            $rules['current_password'] = ['required', 'current_password'];
        }
        $data = $request->validate($rules, ['current_password.current_password' => 'Your current password is wrong.']);

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        \App\Support\Audit::forUser($user, 'auth.password_changed', "{$user->name} changed their password");

        return back()->with('status', $user->wasChanged('password') ? 'Password changed.' : 'Password saved.');
    }
}
