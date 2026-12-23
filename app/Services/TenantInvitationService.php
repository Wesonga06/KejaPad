<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TenancyInvitationAnsweredNotification;
use App\Notifications\TenancyInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantInvitationService
{
    public function __construct(protected AuditService $audit) {}

    public function invite(Tenant $tenant, string $email, User $landlord): Tenant
    {
        return DB::transaction(function () use ($tenant, $email, $landlord) {
            $user = User::where('email', strtolower($email))->lockForUpdate()->first();
            $tenant = $this->lock($tenant);

            if (! $tenant->is_active) {
                $this->fail('This tenancy has ended, so it cannot be linked to an account.');
            }

            if ($tenant->user_id) {
                $this->fail('This tenant already has a linked account.');
            }

            if (! $user) {
                $this->fail('No KejaPad account uses this email. Ask the tenant to register first.');
            }

            if (! $user->isTenant()) {
                $this->fail('This email belongs to an account that is not a tenant account.');
            }

            if (! $user->is_active) {
                $this->fail('This tenant account is deactivated. Ask an administrator to reactivate it first.');
            }

            if ($this->hasActiveTenancy($user)) {
                $this->fail('This account is already linked to an active tenancy.');
            }

            if ($tenant->invited_user_id === $user->id) {
                $this->fail('This account has already been invited and has not answered yet.');
            }

            $tenant->update(['invited_user_id' => $user->id, 'invitation_declined_at' => null]);
            $this->audit->record('tenant_invitation.sent', 'Tenant account invited to a tenancy.', [], [
                'invited_user_id' => $user->id,
            ], $tenant, $landlord);

            DB::afterCommit(fn () => $user->notify(new TenancyInvitationNotification($tenant)));

            return $tenant;
        });
    }

    public function accept(Tenant $tenant, User $user): Tenant
    {
        return DB::transaction(function () use ($tenant, $user) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $tenant = $this->lockPending($tenant, $user);

            if (! $tenant->is_active) {
                $this->fail('This tenancy has ended, so the invitation is no longer valid.');
            }

            if ($this->hasActiveTenancy($user)) {
                $this->fail('Your account is already linked to an active tenancy.');
            }

            $tenant->update([
                'user_id' => $user->id,
                'invited_user_id' => null,
                'invitation_declined_at' => null,
            ]);
            $this->audit->record('tenant_invitation.accepted', 'Tenancy invitation accepted.', [], [
                'user_id' => $user->id,
            ], $tenant, $user);
            $this->notifyLandlord($tenant, true);

            return $tenant;
        });
    }

    public function decline(Tenant $tenant, User $user): Tenant
    {
        return DB::transaction(function () use ($tenant, $user) {
            $tenant = $this->lockPending($tenant, $user);
            $tenant->update(['invited_user_id' => null, 'invitation_declined_at' => now()]);
            $this->audit->record('tenant_invitation.declined', 'Tenancy invitation declined.', [], [
                'user_id' => $user->id,
            ], $tenant, $user);
            $this->notifyLandlord($tenant, false);

            return $tenant;
        });
    }

    public function cancel(Tenant $tenant, User $landlord): Tenant
    {
        return DB::transaction(function () use ($tenant, $landlord) {
            $tenant = $this->lock($tenant);

            if (! $tenant->invited_user_id) {
                $this->fail('This invitation has already been answered or cancelled.');
            }

            $invitedUserId = $tenant->invited_user_id;
            $tenant->update(['invited_user_id' => null]);
            $this->audit->record('tenant_invitation.cancelled', 'Tenancy invitation cancelled.', [
                'invited_user_id' => $invitedUserId,
            ], [], $tenant, $landlord);

            return $tenant;
        });
    }

    protected function lock(Tenant $tenant): Tenant
    {
        return Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
    }

    protected function lockPending(Tenant $tenant, User $user): Tenant
    {
        $tenant = $this->lock($tenant);

        if ($tenant->invited_user_id !== $user->id) {
            $this->fail('This invitation is no longer available.');
        }

        return $tenant;
    }

    protected function hasActiveTenancy(User $user): bool
    {
        return Tenant::where('user_id', $user->id)->where('is_active', true)->exists();
    }

    protected function notifyLandlord(Tenant $tenant, bool $accepted): void
    {
        DB::afterCommit(fn () => $tenant->property->landlord?->notify(
            new TenancyInvitationAnsweredNotification($tenant, $accepted)
        ));
    }

    protected function fail(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
