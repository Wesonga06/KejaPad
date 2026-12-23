<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\InviteTenantRequest;
use App\Models\Tenant;
use App\Services\TenantInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TenantInvitationController extends Controller
{
    public function __construct(protected TenantInvitationService $invitations) {}

    public function store(InviteTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        try {
            $this->invitations->invite($tenant, $request->validated('email'), $request->user());
        } catch (ValidationException $exception) {
            throw $exception->errorBag('invitation');
        }

        return back()->with('success', 'Invitation sent. The account is linked once the tenant accepts.');
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('update', $tenant);

        try {
            $this->invitations->cancel($tenant, $request->user());
        } catch (ValidationException $exception) {
            throw $exception->errorBag('invitation');
        }

        return back()->with('success', 'Invitation cancelled.');
    }

    public function accept(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('answerInvitation', $tenant);
        $this->invitations->accept($tenant, $request->user());

        return redirect()->route('tenant.dashboard')->with('success', 'Your account is now linked to your unit.');
    }

    public function decline(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('answerInvitation', $tenant);
        $this->invitations->decline($tenant, $request->user());

        return redirect()->route('tenant.dashboard')->with('success', 'Invitation declined.');
    }
}
