<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('finance_categories')->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('finance_accounts')->nullOnDelete();
            $table->foreignId('card_id')->nullable()->constrained('finance_cards')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('finance_invoices')->nullOnDelete();
            $table->foreignId('recurrence_id')->nullable()->constrained('finance_recurrences')->nullOnDelete();
            $table->foreignId('salary_plan_id')->nullable()->constrained('finance_salary_plans')->nullOnDelete();
            $table->foreignId('salary_part_id')->nullable()->constrained('finance_salary_parts')->nullOnDelete();
            $table->unsignedBigInteger('transfer_id')->nullable();
            $table->unsignedBigInteger('invoice_payment_id')->nullable();
            $table->string('type');
            $table->string('description');
            $table->unsignedBigInteger('amount_cents');
            $table->date('occurred_on');
            $table->string('payment_method')->nullable();
            $table->string('income_source')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('installment_group')->nullable();
            $table->unsignedSmallInteger('installment_number')->nullable();
            $table->unsignedSmallInteger('installment_count')->nullable();
            $table->unsignedSmallInteger('period_year')->nullable();
            $table->unsignedTinyInteger('period_month')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'type', 'occurred_on']);
            $table->unique(['user_id', 'recurrence_id', 'period_year', 'period_month'], 'finance_tx_recurrence_period_unique');
            $table->unique(['user_id', 'salary_part_id', 'period_year', 'period_month'], 'finance_tx_salary_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_transactions');
    }
};
