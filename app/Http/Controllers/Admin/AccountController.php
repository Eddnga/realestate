<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\View\View;

/** Platform admin: every landlord account, its plan, status and size. */
class AccountController extends Controller
{
    public function index(): View
    {
        $accounts = Account::with('plan')
            ->withCount(['properties', 'units', 'memberships'])
            ->latest()
            ->paginate(30);

        return view('admin.accounts', compact('accounts'));
    }
}
