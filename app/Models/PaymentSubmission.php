<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSubmission extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'tenant_id',
        'rent_record_id',
        'payment_account_id',
        'payment_id',
        'method',
        'paid_to',
        'amount',
        'reference',
        'active_reference',
        'payment_date',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function rentRecord()
    {
        return $this->belongsTo(RentRecord::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'Confirmed by landlord',
            self::STATUS_REJECTED => 'Rejected',
            default => 'Waiting for landlord',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'kp-badge-success',
            self::STATUS_REJECTED => 'kp-badge-danger',
            default => 'kp-badge-warning',
        };
    }
}
