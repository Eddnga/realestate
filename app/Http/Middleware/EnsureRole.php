<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Support\CurrentAccount;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage in routes: ->middleware('role:landlord') or 'role:landlord,caretaker' */
class EnsureRole
{
    public function __construct(private CurrentAccount $current) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $this->current->role();

        if (! $role || ! in_array($role, array_map(fn ($r) => Role::from($r), $roles), true)) {
            abort(403, 'You do not have access to this page.');
        }

        return $next($request);
    }
}
