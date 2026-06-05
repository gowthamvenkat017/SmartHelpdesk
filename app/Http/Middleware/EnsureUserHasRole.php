<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            // For custom tenant-scoped login routes, we'd redirect to appropriate login
            $tenant = app()->bound('tenant') ? app('tenant')->slug : null;
            if ($tenant) {
                return redirect()->route('tenant.login', ['tenant_slug' => $tenant]);
            }
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Super Admin bypass
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return $next($request);
            }
        }

        abort(403, 'Unauthorized access.');
    }
}
