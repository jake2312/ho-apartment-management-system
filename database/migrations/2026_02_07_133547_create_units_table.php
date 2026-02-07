<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('building');
            $table->string('floor')->nullable();
            $table->string('unit_number');
            $table->decimal('monthly_rent', 10, 2);
            $table->enum('status', ['vacant', 'occupied'])->default('vacant');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['building', 'unit_number']);
            $table->index(['status', 'building', 'unit_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
