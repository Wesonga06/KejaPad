<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenancyIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->hasActiveTenancy()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Your tenancy has ended.');
        }

        return redirect()->route('tenant.dashboard')
            ->with('error', 'Your tenancy has ended, so that page is no longer available.');
    }
}
