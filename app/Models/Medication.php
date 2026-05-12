<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Medication extends Model
{
    protected $fillable = [
        'name', 'generic_name', 'manufacturer', 'form',
        'strength', 'unit_price', 'requires_prescription',
    ];

    protected $casts = [
        'unit_price'            => 'decimal:2',
        'requires_prescription' => 'boolean',
    ];

    public function prescriptions(): BelongsToMany
    {
        return $this->belongsToMany(Prescription::class, 'prescription_medication')
            ->withPivot(['dosage', 'frequency', 'duration_days', 'quantity'])
            ->withTimestamps();
    }
}
