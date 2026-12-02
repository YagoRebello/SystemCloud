<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('leg_distance_meters')->nullable();
            $table->unsignedInteger('leg_duration_seconds')->nullable();
            $table->timestamps();

            $table->unique(['route_plan_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_stops');
    }
};
