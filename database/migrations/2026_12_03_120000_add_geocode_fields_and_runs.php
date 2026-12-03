<?php

use App\Enums\GeocodeStatus;
use App\Support\CustomerAddressGeocodeHash;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('geocode_status', 32)->nullable()->after('longitude');
            $table->string('geocode_message')->nullable()->after('geocode_status');
            $table->timestamp('geocoded_at')->nullable()->after('geocode_message');
            $table->string('address_geocode_hash', 64)->nullable()->after('geocoded_at');

            $table->index('geocode_status');
            $table->index(['geocode_status', 'id']);
        });

        Schema::create('geocode_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 32);
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('processed')->default(0);
            $table->unsignedInteger('located')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedInteger('insufficient')->default(0);
            $table->boolean('reprocess_failed')->default(false);
            $table->json('meta')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        DB::table('customers')->orderBy('id')->chunkById(200, function ($customers) {
            foreach ($customers as $row) {
                $hash = CustomerAddressGeocodeHash::compute([
                    'address' => $row->address,
                    'number' => $row->number,
                    'zip_code' => $row->zip_code,
                    'city' => $row->city,
                    'state' => $row->state,
                    'neighborhood' => $row->neighborhood,
                ]);

                $hasAddress = filled($row->address) || filled($row->zip_code)
                    || (filled($row->city) && filled($row->neighborhood));

                if ($row->latitude !== null && $row->longitude !== null) {
                    $status = GeocodeStatus::Located->value;
                } elseif ($hasAddress) {
                    $status = GeocodeStatus::Pending->value;
                } else {
                    $status = GeocodeStatus::Insufficient->value;
                }

                DB::table('customers')->where('id', $row->id)->update([
                    'geocode_status' => $status,
                    'address_geocode_hash' => $hash,
                    'geocoded_at' => $status === GeocodeStatus::Located->value ? now() : null,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geocode_runs');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['geocode_status']);
            $table->dropIndex(['geocode_status', 'id']);
            $table->dropColumn([
                'geocode_status',
                'geocode_message',
                'geocoded_at',
                'address_geocode_hash',
            ]);
        });
    }
};