<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UtilityCharge extends Model
{
    protected $fillable = [
        'utility_id',
        'tenant_id',
        'property_id',
        'unit_id',
        'name',
        'month',
        'year',
        'previous_reading',
        'current_reading',
        'measure',
        'rate',
        'amount',
        'recorded_by',
    ];

    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'previous_reading' => 'decimal:3',
        'current_reading' => 'decimal:3',
        'rate' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function utility()
    {
        return $this->belongsTo(Utility::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function scopeForPeriod($query, int $month, int $year)
    {
        return $query->where('month', $month)->where('year', $year);
    }

    public function scopeBeforePeriod($query, int $month, int $year)
    {
        return $query->where(fn ($q) => $q->where('year', '<', $year)
            ->orWhere(fn ($same) => $same->where('year', $year)->where('month', '<', $month)));
    }

    public function scopeAfterPeriod($query, int $month, int $year)
    {
        return $query->where(fn ($q) => $q->where('year', '>', $year)
            ->orWhere(fn ($same) => $same->where('year', $year)->where('month', '>', $month)));
    }

    public function isMetered(): bool
    {
        return $this->current_reading !== null;
    }

    public function consumption(): float
    {
        return round((float) $this->current_reading - (float) $this->previous_reading, 3);
    }

    public function periodLabel(): string
    {
        return date('F', mktime(0, 0, 0, $this->month, 1)).' '.$this->year;
    }

    public function calculationLabel(): string
    {
        if (! $this->isMetered()) {
            return 'Fixed monthly charge';
        }

        return sprintf(
            '%s to %s: %s %s at KES %s',
            self::formatReading($this->previous_reading),
            self::formatReading($this->current_reading),
            self::formatReading($this->consumption()),
            $this->measure ?: 'units',
            number_format((float) $this->rate, 2),
        );
    }

    public static function formatReading($value): string
    {
        $formatted = number_format((float) $value, 3, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }
}
