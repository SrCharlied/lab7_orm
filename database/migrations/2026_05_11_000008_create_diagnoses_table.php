<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->constrained('medical_records')->cascadeOnDelete();
            $table->string('icd10_code', 10);
            $table->string('description', 255);
            $table->enum('severity', ['leve', 'moderado', 'severo', 'critico'])->default('leve');
            $table->boolean('is_chronic')->default(false);
            $table->timestamps();
            $table->index('icd10_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnoses');
    }
};
