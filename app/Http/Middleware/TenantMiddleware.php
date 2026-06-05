<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Company;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Resolve tenant from logged-in user if available
        if (auth()->check()) {
            $user = auth()->user();
            if ($user->company_id) {
                $company = $user->company;
                app()->instance('tenant', $company);
                view()->share('tenant', $company);
            }
        }

        // 2. Override or set tenant from route parameter tenant_slug if present
        $tenantSlug = $request->route('tenant_slug');
        if ($tenantSlug) {
            $company = Company::where('slug', $tenantSlug)->first();
            if (!$company) {
                abort(404, 'Company not found');
            }
            app()->instance('tenant', $company);
            view()->share('tenant', $company);
        }

        return $next($request);
    }
}
