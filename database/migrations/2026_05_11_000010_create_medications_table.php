<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('generic_name', 150)->nullable();
            $table->string('manufacturer', 150)->nullable();
            $table->enum('form', ['tableta', 'capsula', 'jarabe', 'inyectable', 'crema', 'gotas']);
            $table->string('strength', 50)->nullable();
            $table->decimal('unit_price', 8, 2)->default(0);
            $table->boolean('requires_prescription')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};
