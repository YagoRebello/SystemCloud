<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\MapPoint;
use App\Services\CustomerMatchingService;
use App\Services\GeocodingService;
use App\Services\KmlParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KmlImportController extends Controller
{
    private const BATCH_SIZE = 20;

    public function __construct(
        private KmlParser $parser,
        private CustomerMatchingService $matching,
        private GeocodingService $geocoding,
    ) {
    }

    public function create(): View
    {
        return view('imports.kml.create');
    }

    public function storeFile(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:kml,xml', 'max:65536'],
        ]);

        $original = $request->file('file')->getClientOriginalName();
        $extension = strtolower($request->file('file')->getClientOriginalExtension());
        if ($extension === 'kmz') {
            return back()->withErrors(['file' => 'Arquivos KMZ ainda não são suportados. Exporte o mapa em KML.']);
        }

        $path = $request->file('file')->store('imports/kml');
        $points = $this->parser->parse(Storage::path($path));
        if ($points === []) {
            Storage::delete($path);

            return back()->withErrors(['file' => 'Nenhum ponto foi encontrado no KML. Verifique se o arquivo contém Placemarks com coordenadas ou endereço.']);
        }

        $existing = MapPoint::query()->whereIn('fingerprint', collect($points)->pluck('fingerprint'))->get()->keyBy('fingerprint');
        $annotated = $this->matching->suggest($points);

        foreach ($annotated as $index => $point) {
            $annotated[$index]['already_imported'] = $existing->has($point['fingerprint']);
            $annotated[$index]['existing_id'] = $existing->get($point['fingerprint'])?->id;
            $annotated[$index]['existing_customer_id'] = $existing->get($point['fingerprint'])?->customer_id;
        }

        $importId = (string) Str::uuid();
        $this->saveImportData($importId, [
            'path' => $path,
            'filename' => $original,
            'points' => $annotated,
        ]);
        $this->saveImportState($importId, [
            'next_offset' => 0,
            'stats' => [
                'created' => 0,
                'linked' => 0,
                'skipped' => 0,
                'geocode_failed' => 0,
            ],
        ]);

        session(['kml_import_id' => $importId]);

        return redirect()->route('imports.kml.preview');
    }

    public function preview(): View|RedirectResponse
    {
        $import = $this->loadImport();
        if (! $import) {
            return redirect()->route('imports.kml.create');
        }

        $points = $import['points'];
        $needsGeocode = collect($points)->where('needs_geocode', true)->count();
        $withAutoLink = collect($points)->where('auto_link', true)->count();

        $total = count($points);
        $processed = (int) ($import['next_offset'] ?? 0);

        return view('imports.kml.preview', [
            'filename' => $import['filename'],
            'points' => array_slice($points, 0, 120),
            'totalPoints' => $total,
            'duplicates' => collect($points)->where('already_imported', true)->count(),
            'needsGeocode' => $needsGeocode,
            'withAutoLink' => $withAutoLink,
            'importProcessed' => $processed,
            'importInProgress' => $processed > 0 && $processed < $total,
            'batchSize' => self::BATCH_SIZE,
        ]);
    }

    public function confirmBatch(Request $request): JsonResponse
    {
        set_time_limit(300);

        try {
            $import = $this->loadImport();
            abort_unless($import, 404);

            $offset = (int) ($import['next_offset'] ?? 0);
            $slice = array_slice($import['points'], $offset, self::BATCH_SIZE);
            $batchStats = ['created' => 0, 'linked' => 0, 'skipped' => 0, 'geocode_failed' => 0];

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
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'error' => 'Falha ao processar o lote: '.$e->getMessage(),
            ], 500);
        }

        $import['next_offset'] = $offset + count($slice);
        foreach (['created', 'linked', 'skipped', 'geocode_failed'] as $key) {
            $import['stats'][$key] = ($import['stats'][$key] ?? 0) + $batchStats[$key];
        }
        $this->saveImportState((string) session('kml_import_id'), [
            'next_offset' => $import['next_offset'],
            'stats' => $import['stats'],
        ]);

        $total = count($import['points']);
        $done = $import['next_offset'] >= $total;

        if ($done) {
            Storage::delete($import['path']);
            $stats = $import['stats'];
            session()->flash('import_stats', $stats);
            session()->flash(
                'status',
                sprintf(
                    'Importação KML concluída: %d pontos criados, %d vinculados a clientes, %d ignorados, %d endereços sem geocodificação.',
                    (int) ($stats['created'] ?? 0),
                    (int) ($stats['linked'] ?? 0),
                    (int) ($stats['skipped'] ?? 0),
                    (int) ($stats['geocode_failed'] ?? 0),
                ),
            );
            $this->deleteImportFiles((string) session('kml_import_id'));
            session()->forget('kml_import_id');
        }

        return response()->json([
            'done' => $done,
            'processed' => $import['next_offset'],
            'total' => $total,
            'batch' => $batchStats,
            'totals' => $import['stats'],
            'redirect' => $done ? route('map.index') : null,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        return redirect()->route('imports.kml.preview');
    }

    public function cancel(): RedirectResponse
    {
        $import = $this->loadImport();
        if ($import && ! empty($import['path'])) {
            Storage::delete($import['path']);
        }
        $id = session('kml_import_id');
        if ($id) {
            $this->deleteImportFiles((string) $id);
        }
        session()->forget('kml_import_id');

        return redirect()->route('map.index')->with('status', 'Importação KML cancelada.');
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
    private function loadImport(): ?array
    {
        $id = session('kml_import_id');
        if (! $id) {
            return null;
        }

        $dataPath = $this->importDataPath((string) $id);
        if (is_file($dataPath)) {
            $data = json_decode((string) file_get_contents($dataPath), true);
        } else {
            $data = $this->readLegacyImportData((string) $id);
        }

        if (! is_array($data)) {
            return null;
        }

        return $this->mergeImportState((string) $id, $data);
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
                $data['stats'] = is_array($state['stats'] ?? null) ? $state['stats'] : [];

                return $data;
            }
        }

        $data['next_offset'] = (int) ($data['next_offset'] ?? 0);
        $data['stats'] = is_array($data['stats'] ?? null) ? $data['stats'] : [
            'created' => 0,
            'linked' => 0,
            'skipped' => 0,
            'geocode_failed' => 0,
        ];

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