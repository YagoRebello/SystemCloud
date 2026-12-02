<?php

namespace App\Http\Controllers;

use App\Services\CustomerMatchingService;
use App\Services\GeocodingService;
use App\Services\KmlImportRunner;
use App\Services\KmlParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KmlImportController extends Controller
{
    public function __construct(
        private KmlImportRunner $importRunner,
        private KmlParser $parser,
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

        try {
            $meta = $this->importRunner->startFromStoragePath($path, $original);
        } catch (\Throwable $e) {
            Storage::delete($path);

            return back()->withErrors(['file' => $e->getMessage()]);
        }

        session(['kml_import_id' => $meta['import_id']]);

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
            'batchSize' => KmlImportRunner::DEFAULT_BATCH_SIZE,
        ]);
    }

    public function confirmBatch(Request $request): JsonResponse
    {
        set_time_limit(300);

        $importId = session('kml_import_id');
        if (! $importId) {
            return response()->json(['error' => 'Sessão de importação expirada.'], 404);
        }

        try {
            $result = $this->importRunner->runBatch((string) $importId, KmlImportRunner::DEFAULT_BATCH_SIZE);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'error' => 'Falha ao processar o lote: '.$e->getMessage(),
            ], 500);
        }

        if ($result['done']) {
            $stats = $result['totals'];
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
            session()->forget('kml_import_id');
        }

        return response()->json([
            'done' => $result['done'],
            'processed' => $result['processed'],
            'total' => $result['total'],
            'batch' => $result['batch'],
            'totals' => $result['totals'],
            'redirect' => $result['done'] ? route('map.index') : null,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        return redirect()->route('imports.kml.preview');
    }

    public function cancel(): RedirectResponse
    {
        $id = session('kml_import_id');
        if ($id) {
            $this->importRunner->cancel((string) $id);
        }
        session()->forget('kml_import_id');

        return redirect()->route('map.index')->with('status', 'Importação KML cancelada.');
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

        return $this->importRunner->loadImportById((string) $id);
    }
}