<?php

namespace App\Http\Controllers;

use App\Services\ColumnMapper;
use App\Services\ExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CustomerImportController extends Controller
{
    public function __construct(private ExcelImportService $excel)
    {
    }

    public function create(): View
    {
        return view('imports.excel.create');
    }

    public function storeFile(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:131072'],
        ]);

        $path = $request->file('file')->store('imports/excel');
        $fullPath = Storage::path($path);
        $sheets = $this->excel->sheetNames($fullPath);
        $defaultSheet = $this->excel->defaultClientesSheet($fullPath);

        $import = [
            'path' => $path,
            'filename' => $request->file('file')->getClientOriginalName(),
            'sheets' => $sheets,
        ];

        if ($defaultSheet) {
            $import['sheet'] = $defaultSheet;
        }

        session(['excel_import' => $import]);

        if ($defaultSheet) {
            return redirect()->route('imports.excel.mapping');
        }

        return redirect()->route('imports.excel.sheet');
    }

    public function sheet(): View|RedirectResponse
    {
        $import = session('excel_import');
        if (! $import) {
            return redirect()->route('imports.excel.create');
        }

        $suggested = collect($import['sheets'])->first(fn ($name) => ColumnMapper::normalize($name) === 'clientes');

        return view('imports.excel.sheet', [
            'filename' => $import['filename'],
            'sheets' => $import['sheets'],
            'suggested' => $suggested,
        ]);
    }

    public function storeSheet(Request $request): RedirectResponse
    {
        $import = session('excel_import');
        abort_unless($import, 404);

        $request->validate([
            'sheet' => ['required', 'string', 'in:'.implode(',', $import['sheets'])],
        ]);

        $import['sheet'] = $request->string('sheet')->toString();
        session(['excel_import' => $import]);

        return redirect()->route('imports.excel.mapping');
    }

    public function mapping(): View|RedirectResponse
    {
        $import = session('excel_import');
        if (! $import || empty($import['sheet'])) {
            return redirect()->route('imports.excel.create');
        }

        $preview = $this->excel->previewSheet(Storage::path($import['path']), $import['sheet']);

        return view('imports.excel.mapping', [
            'filename' => $import['filename'],
            'sheet' => $import['sheet'],
            'headers' => $preview['headers'],
            'rows' => $preview['rows'],
            'total' => $preview['total'],
            'mapping' => ColumnMapper::guess($preview['headers']),
            'fields' => ColumnMapper::fieldLabels(),
        ]);
    }

    public function storeMapping(Request $request): RedirectResponse
    {
        $import = session('excel_import');
        abort_unless($import && ! empty($import['sheet']), 404);

        $mapping = $request->input('mapping', []);
        $import['mapping'] = $mapping;
        $records = $this->excel->mappedRows(Storage::path($import['path']), $import['sheet'], $mapping);
        $records = $this->excel->enrichFromWorkbook(Storage::path($import['path']), $records);
        $import['records'] = $this->excel->annotateDuplicates($records);
        session(['excel_import' => $import]);

        return redirect()->route('imports.excel.preview');
    }

    public function preview(): View|RedirectResponse
    {
        $import = session('excel_import');
        if (! $import || empty($import['records'])) {
            return redirect()->route('imports.excel.create');
        }

        return view('imports.excel.preview', [
            'filename' => $import['filename'],
            'sheet' => $import['sheet'],
            'records' => $import['records'],
            'duplicates' => collect($import['records'])->filter(fn ($row) => ! empty($row['_existing_id']))->count(),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $import = session('excel_import');
        abort_unless($import && ! empty($import['records']), 404);

        $request->validate([
            'update_existing' => ['sometimes', 'boolean'],
        ]);

        $stats = $this->excel->commit($import['records'], $request->boolean('update_existing'));
        Storage::delete($import['path']);
        session()->forget('excel_import');

        return redirect()->route('customers.index')->with('import_stats', $stats);
    }

    public function cancel(): RedirectResponse
    {
        $import = session('excel_import');
        if ($import && ! empty($import['path'])) {
            Storage::delete($import['path']);
        }
        session()->forget('excel_import');

        return redirect()->route('customers.index')->with('status', 'Importação cancelada. Nenhum registro foi alterado.');
    }
}
