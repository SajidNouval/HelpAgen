<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! in_array($user->role, $roles, true)) {
            $dashboard = match ($user->role) {
                'admin' => 'admin.dashboard',
                'staff' => 'staff.dashboard',
                'customer' => 'customer.dashboard',
                default => null,
            };

            abort_if($dashboard === null, 403);

            return redirect()->route($dashboard);
        }

        return $next($request);
    }
}
