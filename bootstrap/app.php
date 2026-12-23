<?php

use App\Http\Middleware\EnsureLandlordApproved;
use App\Http\Middleware\EnsureTenancyIsActive;
use App\Http\Middleware\EnsureTenantHasTenancy;
use App\Http\Middleware\HideAdminArea;
use App\Http\Middleware\KeepOutOfSearch;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(KeepOutOfSearch::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, HideAdminArea::class);

        $middleware->alias([
            'admin.hidden' => HideAdminArea::class,
            'role' => RoleMiddleware::class,
            'landlord.approved' => EnsureLandlordApproved::class,
            'tenant.active' => EnsureTenancyIsActive::class,
            'tenant.linked' => EnsureTenantHasTenancy::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/mpesa/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
