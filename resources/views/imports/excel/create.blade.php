@extends('layouts.app')
@section('title', 'Importar planilha')
@section('subtitle', 'Mapeamento genérico de colunas — os nomes reais serão ajustados quando a planilha da empresa for fornecida')

@section('content')
    <form method="POST" action="{{ route('imports.excel.store') }}" enctype="multipart/form-data" class="max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        <p class="text-sm text-slate-600">Selecione um arquivo .xlsx, .xls ou .csv. Na etapa seguinte você escolhe a aba (por exemplo Clientes) e mapeia as colunas.</p>
        <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="block w-full text-sm">
        @error('file') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Continuar</button>
    </form>
@endsection
