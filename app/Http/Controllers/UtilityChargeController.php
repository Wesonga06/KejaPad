<?php

namespace App\Http\Controllers;

use App\Http\Requests\Utility\RecordUtilityChargesRequest;
use App\Http\Requests\Utility\UtilityPeriodRequest;
use App\Models\Property;
use App\Models\UtilityCharge;
use App\Services\AuditService;
use App\Services\UtilityBillingService;

class UtilityChargeController extends Controller
{
    public function __construct(protected UtilityBillingService $billing) {}

    public function index(UtilityPeriodRequest $request)
    {
        $properties = Property::where('user_id', auth()->id())->withCount('utilities')->orderBy('name')->get();
        $property = $request->filled('property_id')
            ? $properties->firstWhere('id', $request->integer('property_id')) ?? abort(404)
            : $properties->sortByDesc(fn ($item) => $item->utilities_count > 0)->first();
        $lines = $property ? $this->billing->lines($property, $request->month(), $request->year()) : collect();
        $period = $request->period();

        return view('landlord.utilities.index', compact('properties', 'property', 'lines', 'period'));
    }

    public function store(RecordUtilityChargesRequest $request, Property $property)
    {
        $billed = $this->billing->record(
            $property,
            $request->month(),
            $request->year(),
            $request->validated('readings') ?? [],
            $request->validated('fixed') ?? [],
            $request->user(),
        );

        return redirect()
            ->route('landlord.utilities.index', ['property_id' => $property->id, 'period' => $request->period()])
            ->with($billed > 0 ? 'success' : 'error', $billed > 0
                ? $billed.' '.str('charge')->plural($billed).' billed.'
                : 'Nothing was billed. Enter a reading or tick a fixed charge.');
    }

    public function destroy(UtilityCharge $charge, AuditService $audit)
    {
        $this->authorize('delete', $charge);

        if ($this->billing->hasLaterReading($charge)) {
            return back()->with('error', 'Remove the later readings for this unit first.');
        }

        $audit->record(
            'utility_charge_removed',
            $charge->name.' charge for '.$charge->periodLabel().' removed.',
            $charge->only(['utility_id', 'tenant_id', 'previous_reading', 'current_reading', 'rate', 'amount']),
            [],
            $charge
        );
        $charge->delete();

        return back()->with('success', $charge->name.' charge for '.$charge->periodLabel().' removed.');
    }
}
