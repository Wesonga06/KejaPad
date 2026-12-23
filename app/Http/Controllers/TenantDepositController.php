<?php

namespace App\Http\Controllers;

use App\Services\DepositService;

class TenantDepositController extends Controller
{
    public function show(DepositService $service)
    {
        $tenant = auth()->user()->tenantProfile()
            ->with(['property', 'unit'])
            ->firstOrFail();

        if (! $tenant->is_active && ! $tenant->securityDeposit) {
            return redirect()->route('tenant.dashboard')->with('error', 'No security deposit is on record for this tenancy.');
        }

        $deposit = $tenant->securityDeposit ?? $service->ensureForTenant($tenant);

        $this->authorize('view', $deposit);

        $deposit->load(['transactions' => fn ($q) => $q->latest()]);

        $moveOut = $tenant->activeMoveOutRequest()->first();

        return view('tenant.deposit.show', compact('tenant', 'deposit', 'moveOut'));
    }
}
