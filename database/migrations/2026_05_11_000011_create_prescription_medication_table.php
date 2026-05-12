<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('prescription_medication', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('medication_id')->constrained('medications')->restrictOnDelete();
            $table->string('dosage', 60);
            $table->string('frequency', 60);
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
            $table->unique(['prescription_id', 'medication_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_medication');
    }
};
