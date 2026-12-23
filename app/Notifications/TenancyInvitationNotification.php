<?php

namespace App\Notifications;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenancyInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public Tenant $tenant) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your tenancy on KejaPad')
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message())
            ->line('Sign in to check the details, then accept or decline.')
            ->action('Review invitation', route('tenant.dashboard'))
            ->salutation('KejaPad');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'tenancy_invitation',
            'tenant_id' => $this->tenant->id,
            'title' => 'Tenancy invitation',
            'message' => $this->message(),
            'url' => route('tenant.dashboard'),
        ];
    }

    protected function message(): string
    {
        return "Your landlord invited you to link your account to {$this->tenant->property->name}, Unit {$this->tenant->unit->unit_number}.";
    }
}
