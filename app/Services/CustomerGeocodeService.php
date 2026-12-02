<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\MapPoint;
use Illuminate\Support\Facades\DB;

class CustomerGeocodeService
{
    public function __construct(
        private GeocodingService $geocoding,
    ) {
    }

    /**
     * @return array{success: bool, message: string, latitude: ?float, longitude: ?float}
     */
    public function geocodeCustomer(Customer $customer): array
    {
        if ($customer->hasCoordinates()) {
            return [
                'success' => true,
                'message' => 'Cliente já possui coordenadas.',
                'latitude' => (float) $customer->latitude,
                'longitude' => (float) $customer->longitude,
            ];
        }

        $coords = $customer->effectiveCoordinates();
        if ($coords !== null) {
            $customer->update($coords);

            return [
                'success' => true,
                'message' => 'Coordenadas copiadas do ponto KML vinculado.',
                'latitude' => $coords['latitude'],
                'longitude' => $coords['longitude'],
            ];
        }

        $candidates = $customer->geocodeQueryCandidates();
        if ($candidates === []) {
            return [
                'success' => false,
                'message' => 'Cadastro sem endereço suficiente para geocodificar.',
                'latitude' => null,
                'longitude' => null,
            ];
        }

        $context = $customer->geocodeContext();
        $result = null;
        foreach ($candidates as $candidate) {
            $result = $this->geocoding->geocode($candidate, $context);
            if ($result !== null) {
                break;
            }
        }

        if ($result === null) {
            return [
                'success' => false,
                'message' => 'Geocodificação não retornou resultado para este endereço.',
                'latitude' => null,
                'longitude' => null,
            ];
        }

        DB::transaction(function () use ($customer, $result) {
            $customer->update([
                'latitude' => $result['latitude'],
                'longitude' => $result['longitude'],
            ]);

            MapPoint::query()
                ->where('customer_id', $customer->id)
                ->update([
                    'latitude' => $result['latitude'],
                    'longitude' => $result['longitude'],
                ]);
        });

        return [
            'success' => true,
            'message' => 'Coordenadas atualizadas.',
            'latitude' => $result['latitude'],
            'longitude' => $result['longitude'],
        ];
    }
}