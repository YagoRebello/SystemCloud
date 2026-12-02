@extends('layouts.app')
@section('title', 'Selecionar aba')

@section('content')
    <div class="max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        <form method="POST" action="{{ route('imports.excel.sheet.store') }}" class="space-y-4">
            @csrf
            <p class="text-sm text-slate-600">Arquivo: <strong>{{ $filename }}</strong></p>
            <select name="sheet" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($sheets as $sheet)
                    <option value="{{ $sheet }}" @selected($suggested === $sheet)>{{ $sheet }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Ler colunas</button>
        </form>
        <form method="POST" action="{{ route('imports.excel.cancel') }}">
            @csrf
            <button class="text-sm text-slate-500">Cancelar</button>
        </form>
    </div>
@endsection
