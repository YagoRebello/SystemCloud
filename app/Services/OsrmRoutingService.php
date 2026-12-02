<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OsrmRoutingService
{
    /**
     * @param  list<array{0: float, 1: float}>  $points  lat,lng pairs
     * @return array{distance_meters: int, duration_seconds: int, geometry: array<string, mixed>}|null
     */
    public function route(array $points): ?array
    {
        if (count($points) < 2) {
            return null;
        }

        $coords = collect($points)
            ->map(fn (array $point) => $point[1].','.$point[0])
            ->implode(';');

        $url = rtrim((string) config('systemcloud.osrm_base_url'), '/').'/route/v1/driving/'.$coords;

        try {
            $response = Http::timeout((int) config('systemcloud.osrm_timeout', 12))
                ->acceptJson()
                ->get($url, [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                ]);
        } catch (\Throwable) {
            throw new RuntimeException('Não foi possível calcular a rota. O serviço de roteamento está indisponível.');
        }

        if (! $response->ok()) {
            throw new RuntimeException('Não foi possível calcular a rota. O serviço de roteamento recusou a solicitação.');
        }

        $json = $response->json();
        $route = $json['routes'][0] ?? null;

        if (! is_array($route) || ! isset($route['distance'], $route['duration'], $route['geometry'])) {
            throw new RuntimeException('O serviço de roteamento não retornou um trajeto válido.');
        }

        return [
            'distance_meters' => (int) round($route['distance']),
            'duration_seconds' => (int) round($route['duration']),
            'geometry' => $route['geometry'],
        ];
    }
}
