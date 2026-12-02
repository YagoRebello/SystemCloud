@extends('layouts.app')
@section('title', 'Confirmar importação')

@section('content')
    <p class="mb-4 text-sm text-slate-600">{{ count($records) }} registros prontos. {{ $duplicates }} já existem no cadastro. Nada será gravado até você confirmar.</p>
    <div class="mb-4 max-h-96 overflow-auto rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Linha</th>
                    <th class="px-3 py-2">Código</th>
                    <th class="px-3 py-2">Cliente</th>
                    <th class="px-3 py-2">Situação</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr class="border-t">
                        <td class="px-3 py-2">{{ $record['_row'] }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $record['code'] ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $record['_display'] }}</td>
                        <td class="px-3 py-2 text-xs">{{ implode(', ', $record['_flags'] ?: ['Novo']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <form method="POST" action="{{ route('imports.excel.confirm') }}" class="flex flex-wrap items-center gap-3">
        @csrf
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="update_existing" value="1">
            Atualizar clientes existentes (não sobrescreve sem esta confirmação)
        </label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Confirmar importação</button>
    </form>
    <form method="POST" action="{{ route('imports.excel.cancel') }}" class="mt-3">
        @csrf
        <button class="text-sm text-slate-500">Cancelar operação</button>
    </form>
@endsection
