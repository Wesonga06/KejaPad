<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\CloseTenancyRequest;
use App\Models\Tenant;
use App\Services\TenancyClosingService;
use App\Services\UtilityBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;

class TenancyClosingController extends Controller
{
    public function create(Tenant $tenant, TenancyClosingService $closing, UtilityBillingService $utilities)
    {
        $this->authorize('deactivate', $tenant);

        if ($redirect = $this->toOpenNotice($tenant)) {
            return $redirect;
        }

        if (! $tenant->is_active) {
            return redirect()->route('landlord.tenants.show', $tenant)->with('error', $closing->blocker($tenant));
        }

        $date = old('moved_out_on');

        if (Validator::make(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()) {
            $date = today()->toDateString();
        }

        $review = $closing->review($tenant, $date);

        return view('landlord.tenants.close', [
            'tenant' => $tenant,
            'date' => $date,
            'review' => $review,
            'blocker' => $closing->blocker($tenant),
            'meters' => $utilities->meters($tenant, $tenant->unit, $review->date->month, $review->date->year),
        ]);
    }

    public function store(CloseTenancyRequest $request, Tenant $tenant, TenancyClosingService $closing)
    {
        if ($redirect = $this->toOpenNotice($tenant)) {
            return $redirect;
        }

        $review = $closing->close($tenant, $request->validated(), $request->user());

        return redirect()->route('landlord.tenants.show', $tenant)->with('success', $review->vacated
            ? 'Tenancy ended and unit marked as vacant.'
            : 'Tenancy ended. The unit remains assigned to another active tenancy.');
    }

    private function toOpenNotice(Tenant $tenant): ?RedirectResponse
    {
        $notice = $tenant->is_active ? $tenant->activeMoveOutRequest()->first() : null;

        return $notice
            ? redirect()->route('landlord.move-outs.show', $notice)->with('error', $tenant->full_name.' has an open notice to vacate. End the tenancy from here, or reject or cancel the notice first.')
            : null;
    }
}
