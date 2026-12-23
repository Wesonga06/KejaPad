<?php

namespace App\Notifications;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TenancyInvitationAnsweredNotification extends Notification
{
    use Queueable;

    public function __construct(public Tenant $tenant, public bool $accepted) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'tenancy_invitation_answered',
            'tenant_id' => $this->tenant->id,
            'title' => $this->accepted ? 'Invitation accepted' : 'Invitation declined',
            'message' => $this->tenant->full_name.($this->accepted ? ' accepted' : ' declined').' your invitation to link their account.',
            'url' => route('landlord.tenants.show', $this->tenant),
        ];
    }
}
