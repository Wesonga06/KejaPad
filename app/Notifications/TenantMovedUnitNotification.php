<?php

namespace App\Notifications;

use App\Models\UnitTransfer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantMovedUnitNotification extends Notification
{
    use Queueable;

    public function __construct(public UnitTransfer $transfer) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your unit has changed on KejaPad')
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message())
            ->action('Open KejaPad', route('tenant.dashboard'))
            ->salutation('KejaPad');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'tenant_moved_unit',
            'tenant_id' => $this->transfer->tenant_id,
            'title' => 'Your unit has changed',
            'message' => $this->message(),
            'url' => route('tenant.dashboard'),
        ];
    }

    protected function message(): string
    {
        $to = $this->transfer->toUnit;

        return "Your landlord moved you from Unit {$this->transfer->fromUnit->unit_number} to {$to->property->name}, Unit {$to->unit_number}. "
            .'Rent of KES '.number_format((float) $this->transfer->new_rent, 2).' applies from '
            .$this->transfer->moved_on->copy()->startOfMonth()->addMonth()->format('j F Y').'.';
    }
}
