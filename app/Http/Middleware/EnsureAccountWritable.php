<?php

namespace App\Http\Middleware;

use App\Support\CurrentAccount;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** After the grace period the account is read-only: pages load, but changes are refused. */
class EnsureAccountWritable
{
    public function __construct(private CurrentAccount $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $account = $this->current->account();

        if ($account && ! $request->isMethodSafe() && ! $account->isWritable()
            && ! $request->routeIs('logout', 'workspace.*', 'billing.*')) {
            return back()->withErrors(['account' => 'Your subscription has expired. Renew to make changes; tenants can still pay rent.']);
        }

        return $next($request);
    }
}
