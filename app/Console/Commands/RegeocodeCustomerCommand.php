<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\MapPoint;
use App\Services\GeocodingService;
use App\Support\CustomerCode;
use Illuminate\Console\Command;

class RegeocodeCustomerCommand extends Command
{
    protected $signature = 'customers:regeocode
        {--code= : Código do cliente}
        {--id= : ID interno do cliente}
        {--suspect-pirituba : Reprocessa só Pirituba com longitude fora do bairro}';

    protected $description = 'Recalcula latitude/longitude de cliente(s) sem apagar o banco.';

    public function handle(GeocodingService $geocoding): int
    {
        if ($this->option('suspect-pirituba')) {
            $customers = Customer::query()
                ->whereNotNull('latitude')
                ->whereRaw('UPPER(neighborhood) LIKE ?', ['%PIRITUBA%'])
                ->where('longitude', '>', -46.66)
                ->get();
        } else {
            $customer = null;
            if ($id = $this->option('id')) {
                $customer = Customer::query()->find($id);
            } elseif ($code = $this->option('code')) {
                $normalized = CustomerCode::normalize((string) $code);
                $customer = Customer::query()->where('code', $normalized)->first();
            }

            if (! $customer) {
                $this->error('Informe --code ou --id, ou use --suspect-pirituba.');

                return self::FAILURE;
            }

            $customers = collect([$customer]);
        }

        if ($customers->isEmpty()) {
            $this->info('Nenhum cliente encontrado.');

            return self::SUCCESS;
        }

        foreach ($customers as $customer) {
            $context = $customer->geocodeContext();
            $candidates = $customer->geocodeQueryCandidates();
            if ($candidates === []) {
                $this->warn("Cliente #{$customer->id}: sem endereço.");

                continue;
            }

            $result = null;
            foreach ($candidates as $query) {
                $geocoding->forgetCacheForQuery($query, $context);
                $result = $geocoding->geocode($query, $context);
                if ($result !== null) {
                    break;
                }
            }

            if ($result === null) {
                $this->warn("Cliente #{$customer->id} ({$customer->code}): geocoder não retornou resultado.");

                continue;
            }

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

            $this->info(sprintf(
                'Cliente %s (%s): %.6f, %.6f',
                $customer->code ?? $customer->id,
                $customer->displayName(),
                $result['latitude'],
                $result['longitude'],
            ));
        }

        return self::SUCCESS;
    }
}