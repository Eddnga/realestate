<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Membership;
use App\Support\CurrentAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** For people with more than one role, e.g. a caretaker who is also a tenant, or a landlord with two businesses. */
class WorkspaceController extends Controller
{
    public function choose(Request $request): View
    {
        return view('workspace.choose', ['workspaces' => $request->user()->workspaces()]);
    }

    public function switch(Request $request): RedirectResponse
    {
        $membership = Membership::where('user_id', $request->user()->id)
            ->findOrFail($request->integer('membership_id'));

        $request->session()->put('membership_id', $membership->id);

        return redirect()->route(Role::from($membership->role)->home());
    }

    /** Sends each person to the right dashboard after login. */
    public function home(Request $request, CurrentAccount $current): RedirectResponse
    {
        if ($current->role()) {
            return redirect()->route($current->role()->home());
        }

        if ($request->user()->is_platform_admin) {
            return redirect()->route('admin.accounts');
        }

        return redirect()->route('workspace.choose');
    }
}
