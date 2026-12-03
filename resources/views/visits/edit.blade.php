@extends('layouts.app')
@section('title', 'Editar visita')
@section('subtitle', $visit->customer->displayName())

@section('content')
    <form method="POST" action="{{ route('visits.update', $visit) }}" class="max-w-5xl space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        @method('PATCH')
        @include('visits._list-context', ['listFilters' => $listFilters ?? []])
        @include('visits._form')
        <div class="flex flex-wrap gap-2">
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Atualizar</button>
            <a href="{{ route('visits.index', $listFilters ?? []) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Voltar</a>
            @if ($visit->user_id === auth()->id())
                <form method="POST" action="{{ route('visits.destroy', $visit) }}" onsubmit="return confirm('Excluir esta visita?');" class="inline">
                    @csrf
                    @method('DELETE')
                    @include('visits._list-context', ['listFilters' => $listFilters ?? []])
                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">Apagar visita</button>
                </form>
            @endif
        </div>
    </form>
@endsection

@push('scripts')
    @vite(['resources/js/visit-customer-picker.js', 'resources/js/visit-form-datetime.js'])
@endpush