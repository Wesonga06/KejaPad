<?php

namespace App\Http\Controllers;

use App\Models\Announcement;

class TenantAnnouncementController extends Controller
{
    public function index()
    {
        $tenant = auth()->user()->tenantProfile()->firstOrFail();

        $announcements = Announcement::where('is_published', true)
            ->where(function ($q) use ($tenant) {
                $q->where('property_id', $tenant->property_id)
                    ->orWhereNull('property_id');
            })
            ->whereIn('audience', ['all', 'tenants'])
            ->latest()
            ->paginate(15);

        return view('tenant.announcements.index', compact('announcements'));
    }
}
