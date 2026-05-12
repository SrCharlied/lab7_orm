<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Prescription extends Model
{
    protected $fillable = [
        'medical_record_id', 'issued_at', 'valid_until', 'general_instructions',
    ];

    protected $casts = [
        'issued_at'   => 'date',
        'valid_until' => 'date',
    ];

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function medications(): BelongsToMany
    {
        return $this->belongsToMany(Medication::class, 'prescription_medication')
            ->withPivot(['dosage', 'frequency', 'duration_days', 'quantity'])
            ->withTimestamps();
    }
}
