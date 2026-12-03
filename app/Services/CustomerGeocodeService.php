<?php

namespace App\Services;

use App\Enums\GeocodeStatus;
use App\Models\Customer;

class CustomerGeocodeService
{
    public function __construct(
        private GeocodingService $geocoding,
    ) {
    }

    /**
     * @return array{success: bool, skipped: bool, message: string, latitude: ?float, longitude: ?float, status: ?GeocodeStatus}
     */
    public function geocodeCustomer(Customer $customer, bool $force = false): array
    {
        $customer->address_geocode_hash ??= $customer->computeAddressGeocodeHash();

        if (
            ! $force
            && $customer->geocode_status === GeocodeStatus::Located
            && $customer->hasCoordinates()
        ) {
            return [
                'success' => true,
                'skipped' => true,
                'message' => 'Cliente já possui coordenadas.',
                'latitude' => (float) $customer->latitude,
                'longitude' => (float) $customer->longitude,
                'status' => GeocodeStatus::Located,
            ];
        }

        if (! $customer->hasGeocodableAddress()) {
            $this->applyGeocodeOutcome($customer, GeocodeStatus::Insufficient, null, null, 'Cadastro sem endereço suficiente para geocodificar.');

            return [
                'success' => false,
                'skipped' => false,
                'message' => 'Cadastro sem endereço suficiente para geocodificar.',
                'latitude' => null,
                'longitude' => null,
                'status' => GeocodeStatus::Insufficient,
            ];
        }

        $candidates = $customer->geocodeQueryCandidates();
        if ($candidates === []) {
            $this->applyGeocodeOutcome($customer, GeocodeStatus::Insufficient, null, null, 'Cadastro sem endereço suficiente para geocodificar.');

            return [
                'success' => false,
                'skipped' => false,
                'message' => 'Cadastro sem endereço suficiente para geocodificar.',
                'latitude' => null,
                'longitude' => null,
                'status' => GeocodeStatus::Insufficient,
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
            $this->applyGeocodeOutcome($customer, GeocodeStatus::Failed, null, null, 'Geocodificação não retornou resultado para este endereço.');

            return [
                'success' => false,
                'skipped' => false,
                'message' => 'Geocodificação não retornou resultado para este endereço.',
                'latitude' => null,
                'longitude' => null,
                'status' => GeocodeStatus::Failed,
            ];
        }

        $this->applyGeocodeOutcome(
            $customer,
            GeocodeStatus::Located,
            (float) $result['latitude'],
            (float) $result['longitude'],
            null,
        );

        return [
            'success' => true,
            'skipped' => false,
            'message' => 'Coordenadas atualizadas.',
            'latitude' => (float) $result['latitude'],
            'longitude' => (float) $result['longitude'],
            'status' => GeocodeStatus::Located,
        ];
    }

    protected function applyGeocodeOutcome(
        Customer $customer,
        GeocodeStatus $status,
        ?float $latitude,
        ?float $longitude,
        ?string $message,
    ): void {
        $customer->update([
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geocode_status' => $status,
            'geocode_message' => $message,
            'geocoded_at' => $status === GeocodeStatus::Located ? now() : null,
            'address_geocode_hash' => $customer->computeAddressGeocodeHash(),
        ]);
    }
}