<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Utility extends Model
{
    public const TYPE_FIXED = 'fixed';

    public const TYPE_METERED = 'metered';

    protected $fillable = [
        'property_id',
        'name',
        'billing_type',
        'rate',
        'measure',
        'is_active',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function units()
    {
        return $this->belongsToMany(Unit::class)->withTimestamps();
    }

    public function charges()
    {
        return $this->hasMany(UtilityCharge::class);
    }

    public function isMetered(): bool
    {
        return $this->billing_type === self::TYPE_METERED;
    }

    public function rateLabel(): string
    {
        return 'KES '.number_format((float) $this->rate, 2).($this->isMetered() ? ' per '.($this->measure ?: 'unit') : ' a month');
    }
}
