<?php

namespace App\Notifications;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentWaitingNotification extends Notification
{
    use Queueable;

    public function __construct(public Tenant $tenant, public float $amount, public string $url) {}

    public function via(object $notifiable): array
    {
        return empty($notifiable->email) ? ['database'] : ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting('Hello '.($notifiable->name ?? '').',')
            ->line($this->message())
            ->action('View payments', $this->url)
            ->salutation('KejaPad');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_waiting',
            'tenant_id' => $this->tenant->id,
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->url,
        ];
    }

    private function title(): string
    {
        return 'Payment still waiting for you';
    }

    private function message(): string
    {
        return 'KES '.number_format($this->amount, 2).' from '.$this->tenant->full_name.' is waiting for you to confirm or reject. Overdue rent reminders to them are on hold until you do.';
    }
}
