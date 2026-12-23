<?php

namespace App\Http\Controllers;

use App\Http\Requests\Passport\AcknowledgeUnitInspectionRequest;
use App\Models\MaintenanceRequest;
use App\Models\Unit;
use App\Models\UnitConditionAssessment;
use App\Models\UnitDocument;
use App\Models\UnitInspection;
use App\Services\UnitInspectionService;
use App\Services\UnitPassportService;
use App\Services\UnitTimelineService;
use Illuminate\Http\Request;

class TenantPassportController extends Controller
{
    public function __construct(
        protected UnitPassportService $passport,
        protected UnitTimelineService $timeline,
        protected UnitInspectionService $inspections,
    ) {}

    // The tenant's own unit passport, limited to tenancy-related information.
    public function show(Request $request)
    {
        $tenant = $request->user()->tenantProfile;

        if ($tenant === null) {
            abort(404);
        }

        $unit = $tenant->unit;

        if ($unit === null) {
            abort(404);
        }

        $this->authorize('viewPassport', $unit);

        $viewer = $request->user();

        $filters = [
            'category' => $request->string('category')->toString() ?: null,
            'from' => $request->string('from')->toString() ?: null,
            'to' => $request->string('to')->toString() ?: null,
        ];

        // Tenants only see documents explicitly shared with them.
        $documents = UnitDocument::whereIn('unit_id', $tenant->stays()->pluck('unit_id'))
            ->where('visibility', UnitDocument::VISIBILITY_TENANT)
            ->with(['uploadedBy', 'unit'])
            ->latest()
            ->get()
            ->filter(fn (UnitDocument $document) => $tenant->canSeeDocument($document))
            ->values();

        $inspections = UnitInspection::where(function ($query) use ($tenant, $unit) {
            $query->where('tenant_id', $tenant->id)
                ->when($tenant->is_active, fn ($query) => $query->orWhere(fn ($own) => $own->whereNull('tenant_id')->where('unit_id', $unit->id)));
        })
            ->with(['inspectedBy', 'unit'])
            ->latest('inspection_date')
            ->get();

        $tab = $request->string('tab')->toString() ?: 'overview';
        $ended = ! $tenant->is_active;

        if ($ended && $tab !== 'documents') {
            $tab = 'inspections';
        }

        return view('passport.show', [
            'mode' => 'tenant',
            'ended' => $ended,
            'property' => $unit->property,
            'unit' => $unit,
            'overview' => $ended ? [] : $this->passport->overview($unit),
            'condition' => $ended ? [] : $this->passport->conditionSummary($unit),
            'comparison' => [],
            'timeline' => $ended ? collect() : $this->timeline->build($unit, $filters, $viewer),
            'recentActivity' => $ended ? collect() : $this->passport->recentActivity($unit, $viewer, 6),
            'inspections' => $inspections,
            'documents' => $documents,
            'maintenance' => MaintenanceRequest::where('tenant_id', $tenant->id)->latest()->get(),
            'assessments' => collect(),
            'filters' => $filters,
            'tab' => $tab,
            'tenants' => collect([$tenant]),
            'documentTypes' => UnitDocument::types(),
            'documentVisibilities' => UnitDocument::visibilities(),
            'conditionRatings' => UnitConditionAssessment::ratings(),
            'inspectionTypes' => [],
        ]);
    }

    public function acknowledge(AcknowledgeUnitInspectionRequest $request, UnitInspection $inspection)
    {
        $this->inspections->acknowledge($inspection, $request->user(), $request->validated());

        return redirect()
            ->route('tenant.passport.show', ['tab' => 'inspections'])
            ->with('success', 'Thank you. Your acknowledgement has been recorded. This confirms receipt only and does not waive any rights.');
    }
}
