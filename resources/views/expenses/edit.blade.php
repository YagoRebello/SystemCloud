@extends('layouts.app')
@section('title', 'Editar relatório de despesas')
@section('subtitle', 'Período '.$report->period_from->format('d/m/Y').' – '.$report->period_to->format('d/m/Y'))

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('expenses.pdf', $report) }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Gerar PDF</a>
        <a href="{{ route('expenses.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700">Voltar</a>
    </div>

    @if (session('status'))
        <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @include('expenses._form', [
        'action' => route('expenses.update', $report),
        'method' => 'PUT',
    ])
@endsection