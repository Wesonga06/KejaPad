<?php

namespace App\Http\Controllers;

use App\Http\Requests\Utility\SaveUtilityRequest;
use App\Models\Property;
use App\Models\Utility;
use Illuminate\Support\Facades\DB;

class UtilityController extends Controller
{
    public function index(Property $property)
    {
        $this->authorize('manage', [Utility::class, $property]);

        $utilities = $property->utilities()
            ->with('units')
            ->withCount('charges')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15);
        $units = $this->units($property);

        return view('landlord.utilities.setup', compact('property', 'utilities', 'units'));
    }

    public function store(SaveUtilityRequest $request, Property $property)
    {
        DB::transaction(function () use ($request, $property) {
            $utility = $property->utilities()->create($request->utilityData());
            $utility->units()->sync($request->validated('units') ?? []);
        });

        return redirect()->route('landlord.properties.utilities.index', $property)
            ->with('success', $request->name.' added.');
    }

    public function edit(Utility $utility)
    {
        $this->authorize('update', $utility);

        $property = $utility->property;
        $units = $this->units($property);
        $billed = $utility->charges()->exists();

        return view('landlord.utilities.edit', compact('utility', 'property', 'units', 'billed'));
    }

    public function update(SaveUtilityRequest $request, Utility $utility)
    {
        DB::transaction(function () use ($request, $utility) {
            $utility->update($request->utilityData());
            $utility->units()->sync($request->validated('units') ?? []);
        });

        return redirect()->route('landlord.properties.utilities.index', $utility->property_id)
            ->with('success', $utility->name.' updated. Charges already billed did not change.');
    }

    public function destroy(Utility $utility)
    {
        $this->authorize('delete', $utility);

        if ($utility->charges()->exists()) {
            return back()->with('error', $utility->name.' has billed charges, so it cannot be deleted. Turn it off instead.');
        }

        $utility->delete();

        return redirect()->route('landlord.properties.utilities.index', $utility->property_id)
            ->with('success', $utility->name.' deleted.');
    }

    private function units(Property $property)
    {
        return $property->units()->get()->sortBy('unit_number', SORT_NATURAL)->values();
    }
}
