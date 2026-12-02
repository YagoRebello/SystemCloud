<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeocodingService
{
    /**
     * @param  array{city?: ?string, state?: ?string, neighborhood?: ?string}  $context
     * @return array{latitude: float, longitude: float, display_name: string}|null
     */
    public function geocode(string $address, array $context = []): ?array
    {
        $address = trim($address);
        if ($address === '') {
            return null;
        }

        $query = $this->buildQuery($address, $context);
        $cacheKey = 'geocode:'.hash('sha256', mb_strtolower($query));
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        usleep((int) config('systemcloud.geocode_delay_microseconds', 1_100_000));

        $params = [
            'q' => $query,
            'format' => 'json',
            'limit' => 3,
            'countrycodes' => 'br',
        ];

        $attempts = [$params];
        $viewBox = $this->viewBoxForCity($context['city'] ?? null);
        if ($viewBox) {
            $attempts[] = array_merge($params, ['viewbox' => $viewBox, 'bounded' => '1']);
        }

        foreach ($attempts as $attempt) {
            $result = $this->pickResult($this->fetchResults($attempt), $context, $query);
            if ($result !== null) {
                Cache::forever($cacheKey, $result);

                return $result;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return list<array<string, mixed>>
     */
    private function fetchResults(array $params): array
    {
        try {
            $response = Http::timeout(20)
                ->retry(2, 500, throw: false)
                ->withHeaders([
                    'User-Agent' => (string) config('systemcloud.geocode_user_agent', 'SystemCloud/1.0 (local dev)'),
                    'Accept' => 'application/json',
                ])
                ->get('https://nominatim.openstreetmap.org/search', $params);
        } catch (\Throwable) {
            return [];
        }

        if (! $response->ok()) {
            return [];
        }

        return is_array($response->json()) ? $response->json() : [];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array{city?: ?string, state?: ?string, neighborhood?: ?string}  $context
     * @return array{latitude: float, longitude: float, display_name: string}|null
     */
    private function pickResult(array $items, array $context, string $query): ?array
    {
        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['lat'], $item['lon'])) {
                continue;
            }

            $latitude = (float) $item['lat'];
            $longitude = (float) $item['lon'];

            if (! $this->matchesContext($latitude, $longitude, $context)) {
                continue;
            }

            return [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'display_name' => (string) ($item['display_name'] ?? $query),
            ];
        }

        return null;
    }

    public function forgetCacheForQuery(string $address, array $context = []): void
    {
        $query = $this->buildQuery(trim($address), $context);
        Cache::forget('geocode:'.hash('sha256', mb_strtolower($query)));
    }

    /**
     * @param  array{city?: ?string, state?: ?string, neighborhood?: ?string}  $context
     */
    private function buildQuery(string $address, array $context): string
    {
        $parts = [$address];

        foreach (['neighborhood', 'city', 'state'] as $field) {
            $value = isset($context[$field]) ? trim((string) $context[$field]) : '';
            if ($value !== '' && ! str_contains(mb_strtolower($address), mb_strtolower($value))) {
                $parts[] = $value;
            }
        }

        $parts[] = 'Brasil';

        return implode(', ', array_filter($parts));
    }

  private function viewBoxForCity(?string $city): ?string
    {
        if ($city === null) {
            return null;
        }

        $normalized = preg_replace('/\s+/', ' ', mb_strtolower(trim($city)));

        return match ($normalized) {
            'sao paulo', 'são paulo' => '-46.95,-23.35,-46.35,-23.80',
            'guarulhos' => '-46.60,-23.35,-46.40,-23.55',
            default => null,
        };
    }

    /**
     * @param  array{city?: ?string, state?: ?string, neighborhood?: ?string}  $context
     */
    private function matchesContext(float $latitude, float $longitude, array $context): bool
    {
        $neighborhood = isset($context['neighborhood']) ? mb_strtoupper(trim((string) $context['neighborhood'])) : '';
        if ($neighborhood !== '' && str_contains($neighborhood, 'PIRITUBA') && $longitude > -46.66) {
            return false;
        }

        $city = isset($context['city']) ? mb_strtolower(trim((string) $context['city'])) : '';
        if (in_array($city, ['sao paulo', 'são paulo'], true)) {
            if ($latitude < -24.2 || $latitude > -23.2 || $longitude < -47.05 || $longitude > -46.30) {
                return false;
            }
        }

        return true;
    }
}