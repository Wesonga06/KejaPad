<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantHasTenancy
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->route()->parameters() !== [] || $request->user()->tenantProfile()->exists()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Your account is not linked to a unit yet.');
        }

        return $request->isMethod('GET')
            ? response()->view('tenant.no-profile')
            : redirect()->route('tenant.dashboard');
    }
}
