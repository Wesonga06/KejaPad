<?php

namespace App\Services;

use App\Models\MpesaPayment;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\PaymentSubmission;
use App\Models\RentRecord;
use App\Models\User;
use App\Notifications\PaymentReviewedNotification;
use App\Notifications\PaymentSubmittedNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentSubmissionService
{
    public function __construct(protected RentAllocationService $allocation) {}

    public function submit(RentRecord $rent, PaymentAccount $account, float $amount, string $reference, string $paymentDate): PaymentSubmission
    {
        $used = Payment::whereRaw('UPPER(reference) = ?', [$reference])->exists()
            || MpesaPayment::where('mpesa_receipt_number', $reference)->exists()
            || PaymentSubmission::where('active_reference', $reference)->exists();

        if ($used) {
            $this->referenceTaken();
        }

        try {
            $submission = PaymentSubmission::create([
                'tenant_id' => $rent->tenant_id,
                'rent_record_id' => $rent->id,
                'payment_account_id' => $account->id,
                'method' => $account->method(),
                'paid_to' => $account->summary(),
                'amount' => $amount,
                'reference' => $reference,
                'active_reference' => $reference,
                'payment_date' => $paymentDate,
                'status' => PaymentSubmission::STATUS_PENDING,
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->referenceTaken();
        }

        $account->landlord->notify(new PaymentSubmittedNotification($submission));

        return $submission;
    }

    public function confirm(PaymentSubmission $submission, User $reviewer): Payment
    {
        $payment = DB::transaction(function () use ($submission, $reviewer) {
            $locked = $this->lockPending($submission);

            $payment = $this->allocation->recordPayment($locked->tenant, (float) $locked->amount, [
                'payment_date' => $locked->payment_date->toDateString(),
                'reference' => $locked->reference,
                'method' => $locked->method,
                'source' => 'tenant',
                'recorded_by' => $reviewer->id,
                'notes' => 'Paid to '.$locked->paid_to.'. Confirmed by landlord.',
            ]);

            $locked->update([
                'status' => PaymentSubmission::STATUS_CONFIRMED,
                'payment_id' => $payment->id,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            return $payment;
        }, 3);

        $this->notifyTenant($submission);

        return $payment;
    }

    public function reject(PaymentSubmission $submission, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($submission, $reviewer, $reason) {
            $this->lockPending($submission)->update([
                'status' => PaymentSubmission::STATUS_REJECTED,
                'active_reference' => null,
                'rejection_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        }, 3);

        $this->notifyTenant($submission);
    }

    private function lockPending(PaymentSubmission $submission): PaymentSubmission
    {
        $locked = PaymentSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

        if (! $locked->isPending()) {
            throw ValidationException::withMessages([
                'payment' => 'This payment has already been '.$locked->status.'.',
            ]);
        }

        return $locked;
    }

    private function notifyTenant(PaymentSubmission $submission): void
    {
        $submission->refresh()->tenant->user?->notify(new PaymentReviewedNotification($submission));
    }

    private function referenceTaken(): never
    {
        throw ValidationException::withMessages([
            'reference' => 'This payment code has already been submitted or recorded.',
        ]);
    }
}
