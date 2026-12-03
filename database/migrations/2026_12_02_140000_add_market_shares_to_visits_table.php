<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->json('exhaust_shares')->nullable()->after('skip_reason');
            $table->json('catalyst_shares')->nullable()->after('exhaust_shares');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn(['exhaust_shares', 'catalyst_shares']);
        });
    }
};