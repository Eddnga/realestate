<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\Membership;
use App\Support\CurrentAccount;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Works out which landlord account + role the signed-in user is acting as, from the session,
 * and checks they really hold that membership. Runs on every web request.
 */
class SetCurrentAccount
{
    public function __construct(private CurrentAccount $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $membership = null;
        $membershipId = $request->session()->get('membership_id');

        if ($membershipId) {
            $membership = Membership::with('account')->where('user_id', $user->id)->find($membershipId);

            if (! $membership) {
                $request->session()->forget('membership_id');
            }
        }

        if (! $membership) {
            $all = Membership::with('account')->where('user_id', $user->id)->get();

            if ($all->count() === 1) {
                $membership = $all->first();
                $request->session()->put('membership_id', $membership->id);
            } elseif ($all->count() > 1 && ! $request->routeIs('workspace.*', 'logout')) {
                return redirect()->route('workspace.choose');
            } elseif ($all->isEmpty() && ! $user->is_platform_admin && ! $request->routeIs('logout')) {
                Auth::logout();
                $request->session()->invalidate();

                return redirect()->route('login')->withErrors(['phone' => 'Your account is not linked to any property yet. Ask your landlord to add you.']);
            }
        }

        if ($membership) {
            $this->current->set($membership->account, Role::from($membership->role));
            View::share('currentMembership', $membership);
        }

        View::share('currentAccount', $this->current->account());
        View::share('currentRole', $this->current->role());

        return $next($request);
    }
}
