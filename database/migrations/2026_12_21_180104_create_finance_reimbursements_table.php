<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_reimbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->constrained('finance_transactions')->cascadeOnDelete();
            $table->string('kind');
            $table->unsignedBigInteger('expense_cents');
            $table->unsignedBigInteger('expected_cents')->default(0);
            $table->unsignedBigInteger('received_cents')->default(0);
            $table->date('expected_on')->nullable();
            $table->date('received_on')->nullable();
            $table->string('status')->default('pending');
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_reimbursements');
    }
};
