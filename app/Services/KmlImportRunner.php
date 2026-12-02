<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\MapPoint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KmlImportRunner
{
    public const DEFAULT_BATCH_SIZE = 20;

    public function __construct(
        private KmlParser $parser,
        private CustomerMatchingService $matching,
        private GeocodingService $geocoding,
    ) {
    }

    /**
     * @return array{import_id: string, total: int, needs_geocode: int, duplicates: int}
     */
    public function startFromPath(string $absolutePath, string $sourceFilename): array
    {
        if (! is_file($absolutePath)) {
            throw new \InvalidArgumentException('Arquivo KML não encontrado: '.$absolutePath);
        }

        $points = $this->parser->parse($absolutePath);
        if ($points === []) {
            throw new \RuntimeException('Nenhum ponto encontrado no KML.');
        }

        return $this->beginImport($absolutePath, $sourceFilename, $points, false);
    }

    /**
     * @return array{import_id: string, total: int, needs_geocode: int, duplicates: int}
     */
    public function startFromStoragePath(string $storagePath, string $sourceFilename): array
    {
        $absolutePath = Storage::path($storagePath);
        $points = $this->parser->parse($absolutePath);
        if ($points === []) {
            throw new \RuntimeException('Nenhum ponto encontrado no KML.');
        }

        return $this->beginImport($storagePath, $sourceFilename, $points, true);
    }

    /**
     * @param  list<array<string, mixed>>  $points
     * @return array{import_id: string, total: int, needs_geocode: int, duplicates: int}
     */
    private function beginImport(string $path, string $sourceFilename, array $points, bool $pathIsStorageRelative): array
    {
        $existing = MapPoint::query()
            ->whereIn('fingerprint', collect($points)->pluck('fingerprint'))
            ->get()
            ->keyBy('fingerprint');

        $annotated = $this->matching->suggest($points);

        foreach ($annotated as $index => $point) {
            $annotated[$index]['already_imported'] = $existing->has($point['fingerprint']);
            $annotated[$index]['existing_id'] = $existing->get($point['fingerprint'])?->id;
            $annotated[$index]['existing_customer_id'] = $existing->get($point['fingerprint'])?->customer_id;
        }

        $importId = (string) Str::uuid();
        $this->saveImportData($importId, [
            'path' => $path,
            'path_is_storage' => $pathIsStorageRelative,
            'filename' => $sourceFilename,
            'points' => $annotated,
        ]);
        $this->saveImportState($importId, [
            'next_offset' => 0,
            'stats' => $this->emptyStats(),
        ]);

        return [
            'import_id' => $importId,
            'total' => count($annotated),
            'needs_geocode' => collect($annotated)->where('needs_geocode', true)->count(),
            'duplicates' => collect($annotated)->where('already_imported', true)->count(),
        ];
    }

    /**
     * @return array{done: bool, processed: int, total: int, batch: array<string, int>, totals: array<string, int>}
     */
    public function runBatch(string $importId, int $batchSize = self::DEFAULT_BATCH_SIZE): array
    {
        $import = $this->loadImportById($importId);
        if ($import === null) {
            throw new \RuntimeException('Importação não encontrada: '.$importId);
        }

        $offset = (int) ($import['next_offset'] ?? 0);
        $slice = array_slice($import['points'], $offset, $batchSize);
        $batchStats = $this->emptyStats();

        foreach ($slice as $index => $point) {
            $resolved = $this->resolveCoordinates($point, $batchStats);
            if ($resolved === null) {
                continue;
            }
            $slice[$index]['latitude'] = $resolved['latitude'];
            $slice[$index]['longitude'] = $resolved['longitude'];
        }

        DB::transaction(function () use ($slice, &$batchStats, $import) {
            foreach ($slice as $point) {
                if ($point['latitude'] === null || $point['longitude'] === null) {
                    continue;
                }
                $this->persistPoint($point, $import['filename'], null, $batchStats);
            }
        });

        $import['next_offset'] = $offset + count($slice);
        foreach (array_keys($this->emptyStats()) as $key) {
            $import['stats'][$key] = ($import['stats'][$key] ?? 0) + $batchStats[$key];
        }
        $this->saveImportState($importId, [
            'next_offset' => $import['next_offset'],
            'stats' => $import['stats'],
        ]);

        $total = count($import['points']);
        $done = $import['next_offset'] >= $total;

        if ($done) {
            $this->finishImport($importId, $import);
        }

        return [
            'done' => $done,
            'processed' => $import['next_offset'],
            'total' => $total,
            'batch' => $batchStats,
            'totals' => $import['stats'],
        ];
    }

    /**
     * @param  (callable(int, int, array<string, int>): void)|null  $onProgress
     * @return array<string, int>
     */
    public function runAll(string $importId, int $batchSize = self::DEFAULT_BATCH_SIZE, ?callable $onProgress = null): array
    {
        set_time_limit(0);

        do {
            $result = $this->runBatch($importId, $batchSize);
            if ($onProgress !== null) {
                $onProgress($result['processed'], $result['total'], $result['totals']);
            }
        } while (! $result['done']);

        return $result['totals'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function loadImportById(string $id): ?array
    {
        $dataPath = $this->importDataPath($id);
        if (is_file($dataPath)) {
            $data = json_decode((string) file_get_contents($dataPath), true);
        } else {
            $data = $this->readLegacyImportData($id);
        }

        if (! is_array($data)) {
            return null;
        }

        return $this->mergeImportState($id, $data);
    }

    public function cancel(string $importId): void
    {
        $import = $this->loadImportById($importId);
        if ($import !== null) {
            $this->deleteStoredKmlIfAny($import);
        }
        $this->deleteImportFiles($importId);
    }

    /**
     * @param  array<string, mixed>  $import
     */
    private function finishImport(string $importId, array $import): void
    {
        $this->deleteStoredKmlIfAny($import);
        $this->deleteImportFiles($importId);
    }

    /**
     * @param  array<string, mixed>  $import
     */
    private function deleteStoredKmlIfAny(array $import): void
    {
        if (empty($import['path_is_storage']) || empty($import['path'])) {
            return;
        }

        Storage::delete((string) $import['path']);
    }

    /**
     * @return array<string, int>
     */
    private function emptyStats(): array
    {
        return [
            'created' => 0,
            'linked' => 0,
            'skipped' => 0,
            'geocode_failed' => 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $point
     * @param  array<string, int>  $stats
     * @return array{latitude: float, longitude: float}|null
     */
    private function resolveCoordinates(array $point, array &$stats): ?array
    {
        if (! empty($point['already_imported'])) {
            $stats['skipped']++;

            return null;
        }

        $existing = MapPoint::query()->where('fingerprint', $point['fingerprint'])->exists();
        if ($existing) {
            $stats['skipped']++;

            return null;
        }

        if ($point['latitude'] !== null && $point['longitude'] !== null) {
            return [
                'latitude' => (float) $point['latitude'],
                'longitude' => (float) $point['longitude'],
            ];
        }

        if (! empty($point['suggested_customer_id'])) {
            $customer = Customer::query()->find($point['suggested_customer_id']);
            if ($customer?->hasCoordinates()) {
                return [
                    'latitude' => (float) $customer->latitude,
                    'longitude' => (float) $customer->longitude,
                ];
            }
        }

        $query = (string) ($point['address'] ?? '');
        $geoContext = [];
        $candidates = [$query];

        if (! empty($point['suggested_customer_id'])) {
            $customer = Customer::query()->find($point['suggested_customer_id']);
            if ($customer) {
                $geoContext = $customer->geocodeContext();
                $candidates = array_values(array_unique(array_filter([
                    ...$customer->geocodeQueryCandidates(),
                    $query,
                ])));
            }
        }

        $geocoded = null;
        foreach ($candidates as $candidate) {
            $geocoded = $this->geocoding->geocode($candidate, $geoContext);
            if ($geocoded !== null) {
                break;
            }
        }
        if ($geocoded === null) {
            $stats['geocode_failed']++;

            return null;
        }

        return [
            'latitude' => $geocoded['latitude'],
            'longitude' => $geocoded['longitude'],
        ];
    }

    /**
     * @param  array<string, mixed>  $point
     * @param  array<string, int>  $stats
     */
    private function persistPoint(array $point, string $filename, mixed $linkOverride, array &$stats): void
    {
        $latitude = $point['latitude'];
        $longitude = $point['longitude'];

        if ($latitude === null || $longitude === null) {
            return;
        }

        $customerId = $linkOverride;
        if ($customerId === null && ! empty($point['auto_link']) && ! empty($point['suggested_customer_id'])) {
            $customerId = $point['suggested_customer_id'];
        }
        if ($customerId === '' || $customerId === 'none' || $customerId === 'auto') {
            $customerId = null;
        }

        $mapPoint = MapPoint::query()->create([
            'customer_id' => $customerId,
            'name' => $point['name'],
            'description' => $point['description'] ?: ($point['address'] ?? null),
            'folder_path' => $point['folder_path'],
            'latitude' => $latitude,
            'longitude' => $longitude,
            'fingerprint' => $point['fingerprint'],
            'source_filename' => $filename,
            'match_confidence' => $point['match_confidence'],
            'match_confirmed' => (bool) $customerId,
        ]);

        $stats['created']++;

        if ($customerId) {
            $customer = Customer::query()->find($customerId);
            if ($customer && ! $customer->hasCoordinates()) {
                $customer->update([
                    'latitude' => $mapPoint->latitude,
                    'longitude' => $mapPoint->longitude,
                ]);
            }
            $stats['linked']++;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function saveImportData(string $id, array $payload): void
    {
        $path = $this->importDataPath($id);
        $this->ensurePendingDir();
        file_put_contents($path, json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param  array{next_offset: int, stats: array<string, int>}  $state
     */
    private function saveImportState(string $id, array $state): void
    {
        $path = $this->importStatePath($id);
        $this->ensurePendingDir();
        file_put_contents($path, json_encode($state, JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readLegacyImportData(string $id): ?array
    {
        $path = storage_path('app/imports/kml/pending/'.$id.'.json');
        if (! is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function mergeImportState(string $id, array $data): array
    {
        $statePath = $this->importStatePath($id);
        if (is_file($statePath)) {
            $state = json_decode((string) file_get_contents($statePath), true);
            if (is_array($state)) {
                $data['next_offset'] = (int) ($state['next_offset'] ?? 0);
                $data['stats'] = is_array($state['stats'] ?? null) ? $state['stats'] : $this->emptyStats();

                return $data;
            }
        }

        $data['next_offset'] = (int) ($data['next_offset'] ?? 0);
        $data['stats'] = is_array($data['stats'] ?? null) ? $data['stats'] : $this->emptyStats();

        return $data;
    }

    private function deleteImportFiles(string $id): void
    {
        @unlink($this->importDataPath($id));
        @unlink($this->importStatePath($id));
        @unlink(storage_path('app/imports/kml/pending/'.$id.'.json'));
    }

    private function ensurePendingDir(): void
    {
        $dir = storage_path('app/imports/kml/pending');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }

    private function importDataPath(string $id): string
    {
        return storage_path('app/imports/kml/pending/'.$id.'.data.json');
    }

    private function importStatePath(string $id): string
    {
        return storage_path('app/imports/kml/pending/'.$id.'.state.json');
    }
}