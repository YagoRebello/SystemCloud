<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_transactions', function (Blueprint $table) {
            $table->foreign('transfer_id')->references('id')->on('finance_transfers')->nullOnDelete();
            $table->foreign('invoice_payment_id')->references('id')->on('finance_invoice_payments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('finance_transactions', function (Blueprint $table) {
            $table->dropForeign(['transfer_id']);
            $table->dropForeign(['invoice_payment_id']);
        });
    }
};
