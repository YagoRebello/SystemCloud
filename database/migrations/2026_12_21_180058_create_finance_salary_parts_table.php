<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_salary_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_plan_id')->constrained('finance_salary_plans')->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->unsignedBigInteger('amount_cents')->nullable();
            $table->boolean('is_remainder')->default(false);
            $table->string('label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_salary_parts');
    }
};
