<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Diagnosis extends Model
{
    protected $table = 'diagnoses';

    protected $fillable = [
        'medical_record_id', 'icd10_code', 'description', 'severity', 'is_chronic',
    ];

    protected $casts = [
        'is_chronic' => 'boolean',
    ];

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }
}
