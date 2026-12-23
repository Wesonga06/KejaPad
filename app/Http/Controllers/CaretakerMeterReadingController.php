<?php

namespace App\Http\Controllers;

use App\Http\Requests\Utility\RecordUtilityChargesRequest;
use App\Http\Requests\Utility\UtilityPeriodRequest;
use App\Models\Property;
use App\Models\Utility;
use App\Services\UtilityBillingService;

class CaretakerMeterReadingController extends Controller
{
    public function __construct(protected UtilityBillingService $billing) {}

    public function index(UtilityPeriodRequest $request)
    {
        $properties = auth()->user()->caretakerProperties()
            ->whereHas('utilities', fn ($query) => $query->where('is_active', true)->where('billing_type', Utility::TYPE_METERED))
            ->orderBy('name')
            ->get();
        $property = $request->filled('property_id')
            ? $properties->firstWhere('id', $request->integer('property_id')) ?? abort(404)
            : $properties->first();
        $lines = $property ? $this->billing->lines($property, $request->month(), $request->year(), true) : collect();
        $period = $request->period();

        return view('caretaker.meter-readings.index', compact('properties', 'property', 'lines', 'period'));
    }

    public function store(RecordUtilityChargesRequest $request, Property $property)
    {
        $recorded = $this->billing->record(
            $property,
            $request->month(),
            $request->year(),
            $request->validated('readings') ?? [],
            [],
            $request->user(),
        );

        return redirect()
            ->route('caretaker.meter-readings.index', ['property_id' => $property->id, 'period' => $request->period()])
            ->with($recorded > 0 ? 'success' : 'error', $recorded > 0
                ? $recorded.' '.str('reading')->plural($recorded).' saved.'
                : 'Nothing was saved. Enter at least one new reading.');
    }
}
