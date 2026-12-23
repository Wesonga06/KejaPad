<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\MoveTenantRequest;
use App\Models\Tenant;
use App\Models\Unit;
use App\Services\UnitTransferService;
use App\Services\UtilityBillingService;
use Illuminate\Http\Request;

class UnitTransferController extends Controller
{
    public function create(Request $request, Tenant $tenant, UnitTransferService $transfers, UtilityBillingService $utilities)
    {
        $this->authorize('update', $tenant);

        if ($blocker = $transfers->blocker($tenant)) {
            return redirect()->route('landlord.tenants.show', $tenant)->with('error', $blocker);
        }

        $units = Unit::where('status', 'vacant')
            ->whereHas('property', fn ($query) => $query->where('user_id', $request->user()->id)->where('status', 'active')->withoutTrashed())
            ->with('property')
            ->get()
            ->sortBy(fn ($unit) => $unit->property->name.' '.$unit->unit_number, SORT_NATURAL)
            ->values();
        $target = $units->firstWhere('id', $request->integer('unit_id'));

        return view('landlord.tenants.move', [
            'tenant' => $tenant,
            'units' => $units,
            'target' => $target,
            'earliest' => $transfers->earliestDate($tenant),
            'finalMeters' => $target ? $utilities->meters($tenant, $tenant->unit) : collect(),
            'startingMeters' => $target ? $utilities->meters($tenant, $target) : collect(),
        ]);
    }

    public function store(MoveTenantRequest $request, Tenant $tenant, UnitTransferService $transfers)
    {
        $transfer = $transfers->move($tenant, Unit::findOrFail($request->validated('unit_id')), $request->validated(), $request->user());

        return redirect()->route('landlord.tenants.show', $tenant)
            ->with('success', $tenant->full_name.' moved to unit '.$transfer->toUnit->unit_number.'. Unit '.$transfer->fromUnit->unit_number.' is now '.$transfer->fromUnit->fresh()->status.'.');
    }
}
