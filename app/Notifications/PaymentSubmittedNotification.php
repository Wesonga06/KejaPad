<?php

namespace App\Notifications;

use App\Models\PaymentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public PaymentSubmission $submission) {}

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
            ->action('View payments', route('landlord.payment-submissions.index'))
            ->salutation('KejaPad');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_submitted',
            'payment_submission_id' => $this->submission->id,
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => route('landlord.payment-submissions.index'),
        ];
    }

    private function title(): string
    {
        return 'Payment to confirm';
    }

    private function message(): string
    {
        return $this->submission->tenant->full_name.' says they paid KES '.number_format((float) $this->submission->amount, 2).' (code '.$this->submission->reference.'). Check your account, then confirm or reject it.';
    }
}
