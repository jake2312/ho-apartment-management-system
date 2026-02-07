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
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->decimal('rent_amount', 10, 2);
            $table->unsignedTinyInteger('due_day')->default(5);
            $table->unsignedSmallInteger('contract_months')->nullable();
            $table->date('move_in_date');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->decimal('deposit', 10, 2)->default(0);
            $table->enum('status', ['active', 'ended'])->default('active');
            $table->unsignedTinyInteger('alert_days_before')->default(3);
            $table->boolean('alert_on_due')->default(true);
            $table->unsignedTinyInteger('alert_days_overdue')->default(3);
            $table->date('ended_at')->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_day']);
            $table->index(['tenant_id', 'status']);
            $table->index(['unit_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};
