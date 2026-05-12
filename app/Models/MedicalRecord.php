<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MedicalRecord extends Model
{
    protected $fillable = [
        'appointment_id', 'chief_complaint', 'physical_exam', 'notes',
        'weight_kg', 'height_cm', 'heart_rate', 'blood_pressure',
    ];

    protected $casts = [
        'weight_kg'  => 'decimal:2',
        'height_cm'  => 'decimal:2',
        'heart_rate' => 'integer',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(Diagnosis::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }
}
