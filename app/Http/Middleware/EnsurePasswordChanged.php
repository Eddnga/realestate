<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Someone logging in with a password their landlord set must choose their own before doing anything else. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && ! $request->routeIs('password.change', 'password.change.update', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Change your password first.'], 403)
                : redirect()->route('password.change');
        }

        return $next($request);
    }
}
