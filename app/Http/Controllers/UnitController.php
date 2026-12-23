<?php

namespace App\Http\Controllers;

use App\Http\Requests\Unit\StoreUnitRequest;
use App\Http\Requests\Unit\UpdateUnitRequest;
use App\Models\Property;
use App\Models\Unit;
use App\Services\AuditService;
use App\Services\UnitCapacityService;

class UnitController extends Controller
{
    public function __construct(
        protected AuditService $audit,
        protected UnitCapacityService $capacity,
    ) {}

    // List all units for a property
    public function index(Property $property)
    {
        $this->authorize('viewAny', [Unit::class, $property]);

        $base = $property->units();

        $totalUnits = (clone $base)->count();
        $vacantCount = (clone $base)->where('status', 'vacant')->count();
        $occupiedCount = (clone $base)->where('status', 'occupied')->count();
        $reservedCount = (clone $base)->where('status', 'reserved')->count();
        $remainingCapacity = max(0, (int) $property->total_units - $totalUnits);

        $units = $base->latest()->paginate(12);

        return view('landlord.units.index', compact(
            'property',
            'units',
            'totalUnits',
            'vacantCount',
            'occupiedCount',
            'reservedCount',
            'remainingCapacity',
        ));
    }

    // Show create form
    public function create(Property $property)
    {
        $this->authorize('create', [Unit::class, $property]);

        $registeredUnits = $property->units()->count();
        $remainingCapacity = max(0, (int) $property->total_units - $registeredUnits);

        return view('landlord.units.create', compact('property', 'registeredUnits', 'remainingCapacity'));
    }

    // Store new unit
    public function store(StoreUnitRequest $request, Property $property)
    {
        $this->capacity->createUnit($property, [
            'unit_number' => $request->unit_number,
            'rent_amount' => $request->rent_amount,
            'status' => $request->status,
            'description' => $request->description,
        ]);

        return redirect()->route('landlord.units.index', $property)
            ->with('success', 'Unit added successfully.');
    }

    // Show edit form
    public function edit(Property $property, Unit $unit)
    {
        abort_if($unit->property_id !== $property->id, 404);
        $this->authorize('update', $unit);

        return view('landlord.units.edit', compact('property', 'unit'));
    }

    // Update unit
    public function update(UpdateUnitRequest $request, Property $property, Unit $unit)
    {
        abort_if($unit->property_id !== $property->id, 404);
        $this->authorize('update', $unit);

        // Check for duplicate unit number excluding current unit
        $exists = $property->units()
            ->where('unit_number', $request->unit_number)
            ->where('id', '!=', $unit->id)
            ->exists();
        if ($exists) {
            return back()->withErrors(['unit_number' => 'This unit number already exists in this property.'])->withInput();
        }

        $oldStatus = $unit->status;

        $unit->update([
            'unit_number' => $request->unit_number,
            'rent_amount' => $request->rent_amount,
            'status' => $request->status,
            'description' => $request->description,
        ]);

        // Record an authorised unit-status change in the passport timeline.
        if ($oldStatus !== $unit->status) {
            $this->audit->record(
                'unit_status_changed',
                'Unit '.$unit->unit_number.' status changed from '.ucfirst($oldStatus).' to '.ucfirst($unit->status).'.',
                ['status' => $oldStatus],
                ['status' => $unit->status],
                $unit
            );
        }

        return redirect()->route('landlord.units.index', $property)
            ->with('success', 'Unit updated successfully.');
    }

    // Delete unit
    public function destroy(Property $property, Unit $unit)
    {
        abort_if($unit->property_id !== $property->id, 404);
        $this->authorize('delete', $unit);

        if ($unit->occupants()->exists() || $unit->rentRecords()->exists()) {
            return back()->with('error', "Unit {$unit->unit_number} has tenant and payment records, so it cannot be deleted.");
        }

        $unit->delete();

        return back()->with('success', 'Unit deleted successfully.');
    }
}
