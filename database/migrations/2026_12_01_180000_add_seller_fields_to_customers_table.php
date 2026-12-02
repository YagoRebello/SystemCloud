<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('seller_code', 20)->nullable()->after('region');
            $table->string('seller_name')->nullable()->after('seller_code');
            $table->index('seller_code');
            $table->index('seller_name');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['seller_code']);
            $table->dropIndex(['seller_name']);
            $table->dropColumn(['seller_code', 'seller_name']);
        });
    }
};