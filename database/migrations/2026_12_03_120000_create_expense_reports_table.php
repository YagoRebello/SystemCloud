<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('collaborator');
            $table->string('company');
            $table->string('job_title');
            $table->date('period_from');
            $table->date('period_to');
            $table->decimal('initial_advance', 12, 2)->default(0);
            $table->decimal('advance_b', 12, 2)->nullable();
            $table->string('car')->nullable();
            $table->string('license_plate')->nullable();
            $table->decimal('rate_per_km', 12, 2)->nullable();
            $table->text('expense_reason')->nullable();
            $table->json('grid');
            $table->json('computed_totals');
            $table->timestamps();

            $table->index(['user_id', 'period_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_reports');
    }
};