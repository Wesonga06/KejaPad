<?php

namespace App\Notifications;

use App\Models\PaymentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReviewedNotification extends Notification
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
            ->action('View payments', route('tenant.payments'))
            ->salutation('KejaPad');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_reviewed',
            'payment_submission_id' => $this->submission->id,
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => route('tenant.payments'),
        ];
    }

    private function title(): string
    {
        return $this->submission->status === PaymentSubmission::STATUS_CONFIRMED ? 'Payment confirmed' : 'Payment rejected';
    }

    private function message(): string
    {
        return 'Your payment of KES '.number_format((float) $this->submission->amount, 2).' (code '.$this->submission->reference.') was '.$this->submission->status.' by your landlord.'
            .($this->submission->rejection_reason ? ' Reason: '.$this->submission->rejection_reason : '');
    }
}
