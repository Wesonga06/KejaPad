<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitTransfer extends Model
{
    protected $fillable = [
        'tenant_id',
        'from_unit_id',
        'to_unit_id',
        'moved_on',
        'old_rent',
        'new_rent',
        'starting_readings',
        'moved_by',
    ];

    protected $casts = [
        'moved_on' => 'date',
        'old_rent' => 'decimal:2',
        'new_rent' => 'decimal:2',
        'starting_readings' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function fromUnit()
    {
        return $this->belongsTo(Unit::class, 'from_unit_id');
    }

    public function toUnit()
    {
        return $this->belongsTo(Unit::class, 'to_unit_id');
    }
}
