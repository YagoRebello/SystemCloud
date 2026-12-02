@extends('layouts.app')
@section('title', 'Mapear colunas')

@section('content')
    <form method="POST" action="{{ route('imports.excel.mapping.store') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-slate-600">Aba <strong>{{ $sheet }}</strong> · {{ $total }} linhas de dados. Ajuste o mapeamento se o palpite automático estiver incorreto.</p>
        <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 md:grid-cols-2">
            @foreach ($fields as $field => $label)
                <div>
                    <label class="mb-1 block text-sm font-medium">{{ $label }}</label>
                    <select name="mapping[{{ $field }}]" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Não importar</option>
                        @foreach ($headers as $index => $header)
                            <option value="{{ $index }}" @selected(($mapping[$field] ?? null) === $index)>{{ $header }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <table class="min-w-full text-left text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        @foreach ($headers as $header)
                            <th class="px-3 py-2">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t">
                            @foreach ($row as $cell)
                                <td class="px-3 py-2 whitespace-nowrap">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Gerar prévia</button>
    </form>
@endsection
