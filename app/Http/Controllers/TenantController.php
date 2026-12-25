<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\UpdateTenantProfileRequest;
use App\Models\PaymentSubmission;
use App\Models\RentRecord;
use App\Services\PaymentBehaviourService;
use App\Services\RentStatusService;
use Illuminate\Support\Facades\Hash;

class TenantController extends Controller
{
    public function dashboard(RentStatusService $status, PaymentBehaviourService $behaviour)
    {
        $tenant = auth()->user()->tenantProfile()
            ->with(['property', 'unit'])
            ->first();

        if (! $tenant) {
            return view('tenant.no-profile');
        }

        if (! $tenant->is_active) {
            return view('tenant.former', [
                'tenant' => $tenant,
                'rentStatus' => $status->summary($tenant),
                'deposit' => $tenant->securityDeposit,
            ]);
        }

        // Current month rent record
        $currentRent = RentRecord::where('tenant_id', $tenant->id)
            ->where('month', date('n'))
            ->where('year', date('Y'))
            ->first();

        $utilityCharges = $tenant->utilityCharges()->forPeriod((int) date('n'), (int) date('Y'))->orderBy('name')->get();

        // Recent payment history
        $recentPayments = RentRecord::where('tenant_id', $tenant->id)
            ->whereIn('status', ['paid', 'partial', 'overdue'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->take(5)
            ->get();

        // Outstanding balance across all records
        $totalOutstanding = RentRecord::where('tenant_id', $tenant->id)
            ->get()
            ->sum(fn ($r) => $r->balance());

        // Derived, colour-coded status + payment behaviour (never rely on stored status)
        $rentStatus = $status->summary($tenant);
        $behaviour = $behaviour->indicators($tenant, now()->subMonths(6));

        // Tenancy lifecycle: security deposit and any open notice-to-vacate.
        $deposit = $tenant->securityDeposit;
        $activeMoveOut = $tenant->moveOutRequests()->whereNotIn('status', ['completed', 'rejected', 'cancelled'])->latest('submitted_at')->first();

        return view('tenant.dashboard', compact(
            'tenant',
            'currentRent',
            'utilityCharges',
            'recentPayments',
            'totalOutstanding',
            'rentStatus',
            'behaviour',
            'deposit',
            'activeMoveOut'
        ));
    }

    public function paymentHistory(RentStatusService $status, PaymentBehaviourService $behaviour)
    {
        $tenant = auth()->user()->tenantProfile()->firstOrFail();

        $base = RentRecord::where('tenant_id', $tenant->id);

        $totalRecords = (clone $base)->count();
        $paidCount = (clone $base)->where('status', 'paid')->count();
        $pendingCount = (clone $base)->whereIn('status', ['pending', 'partial', 'overdue'])->count();

        $summary = $status->summary($tenant);
        $totalBalance = $summary['outstanding'];
        $ledger = $status->breakdown($tenant);
        $payments = $tenant->payments()->latest('payment_date')->latest('id')->paginate(15);
        $submissions = PaymentSubmission::where('tenant_id', $tenant->id)
            ->where('status', '!=', PaymentSubmission::STATUS_CONFIRMED)
            ->with('rentRecord')
            ->latest('id')
            ->take(10)
            ->get();
        $utilityCharges = $tenant->utilityCharges()->orderByDesc('year')->orderByDesc('month')->orderBy('name')->paginate(15, ['*'], 'utilities_page')->withQueryString();
        $behaviour = $behaviour->indicators($tenant, now()->subMonths(6));

        return view('tenant.payments', compact(
            'tenant',
            'submissions',
            'utilityCharges',
            'payments',
            'totalRecords',
            'paidCount',
            'pendingCount',
            'totalBalance',
            'summary',
            'ledger',
            'behaviour'
        ));
    }

    public function profile()
    {
        $tenant = auth()->user()->tenantProfile()
            ->with(['property', 'unit'])
            ->first();

        return view('tenant.profile', compact('tenant'));
    }

    public function updateProfile(UpdateTenantProfileRequest $request)
    {
        auth()->user()->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        if ($request->filled('current_password')) {
            if (! Hash::check($request->current_password, auth()->user()->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.']);
            }

            auth()->user()->update([
                'password' => Hash::make($request->new_password),
            ]);
        }

        return back()->with('success', 'Profile updated successfully.');
    }
}
