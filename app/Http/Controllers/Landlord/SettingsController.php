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
            'reminder_days_before' => ['required', 'integer', 'between:0,14'],
            'reminder_days_after' => ['nullable', 'regex:/^\s*\d{1,2}(\s*,\s*\d{1,2})*\s*$/'],
            'late_fee_type' => ['required', 'in:none,flat,percent'],
            'late_fee_value' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'late_fee_after_days' => ['required', 'integer', 'between:1,60'],
        ], ['reminder_days_after.regex' => 'Use numbers separated by commas, e.g. 1, 7, 14.']);

        if ($data['late_fee_type'] === 'percent' && (float) ($data['late_fee_value'] ?? 0) > 50) {
            return back()->withInput()->withErrors(['late_fee_value' => 'A late fee above 50% isn\'t allowed.']);
        }

        $this->current->account()->update([
            'name' => $data['name'],
            'paybill_display' => $data['paybill_display'] ?: null,
            'repair_approval_limit_cents' => Money::toCents($data['repair_approval_limit']),
            'reminder_days_before' => (int) $data['reminder_days_before'],
            'reminder_days_after' => preg_replace('/\s+/', '', (string) ($data['reminder_days_after'] ?? '')),
            'late_fee_type' => $data['late_fee_type'],
            // flat: cents; percent: percent x 100 (2.5% = 250)
            'late_fee_value' => (int) round(((float) ($data['late_fee_value'] ?? 0)) * 100),
            'late_fee_after_days' => (int) $data['late_fee_after_days'],
        ]);

        return back()->with('status', 'Settings saved.');
    }
}
