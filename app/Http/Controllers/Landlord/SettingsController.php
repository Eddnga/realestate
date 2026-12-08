<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private CurrentAccount $current) {}

    public function edit(): View
    {
        return view('settings.edit', ['account' => $this->current->account()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'paybill_display' => ['nullable', 'string', 'max:30'],
            'repair_approval_limit' => ['required', 'numeric', 'min:0'],
        ]);

        $this->current->account()->update([
            'name' => $data['name'],
            'paybill_display' => $data['paybill_display'] ?: null,
            'repair_approval_limit_cents' => Money::toCents($data['repair_approval_limit']),
        ]);

        return back()->with('status', 'Settings saved.');
    }
}
