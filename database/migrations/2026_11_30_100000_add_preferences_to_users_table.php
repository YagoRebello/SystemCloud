<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_navigator', 20)->default('waze')->after('password');
            $table->unsignedTinyInteger('default_radius_km')->default(5)->after('preferred_navigator');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['preferred_navigator', 'default_radius_km']);
        });
    }
};
