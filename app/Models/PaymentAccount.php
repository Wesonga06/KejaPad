<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentAccount extends Model
{
    public const TYPE_MPESA_NUMBER = 'mpesa_number';

    public const TYPE_POCHI = 'pochi';

    public const TYPE_TILL = 'till';

    public const TYPE_PAYBILL = 'paybill';

    public const TYPE_BANK = 'bank';

    public const TYPES = [
        self::TYPE_MPESA_NUMBER => 'M-Pesa number (Send Money)',
        self::TYPE_POCHI => 'Pochi la Biashara',
        self::TYPE_TILL => 'M-Pesa till (Buy Goods)',
        self::TYPE_PAYBILL => 'M-Pesa paybill',
        self::TYPE_BANK => 'Bank account',
    ];

    protected $fillable = [
        'user_id',
        'property_id',
        'type',
        'account_name',
        'number',
        'account_reference',
        'bank_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function landlord()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function property()
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function scopeForProperty(Builder $query, Property $property): void
    {
        $query->where('user_id', $property->user_id)
            ->where(fn ($q) => $q->whereNull('property_id')->orWhere('property_id', $property->id));
    }

    public function scopePayable(Builder $query): void
    {
        $methods = (array) config('payments.methods_enabled', []);

        $query->where('is_active', true)
            ->when(! in_array('mpesa', $methods, true), fn ($q) => $q->where('type', self::TYPE_BANK))
            ->when(! in_array('bank_transfer', $methods, true), fn ($q) => $q->where('type', '!=', self::TYPE_BANK));
    }

    public function method(): string
    {
        return $this->type === self::TYPE_BANK ? 'bank_transfer' : 'mpesa';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function details(): string
    {
        return match ($this->type) {
            self::TYPE_POCHI => 'Pochi '.$this->number,
            self::TYPE_TILL => 'Till '.$this->number,
            self::TYPE_PAYBILL => 'Paybill '.$this->number.', account '.$this->account_reference,
            self::TYPE_BANK => $this->bank_name.', account '.$this->number,
            default => 'M-Pesa '.$this->number,
        };
    }

    public function summary(): string
    {
        return $this->details().' ('.$this->account_name.')';
    }
}
