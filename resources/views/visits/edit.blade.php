@extends('layouts.app')
@section('title', 'Editar visita')
@section('subtitle', $visit->customer->displayName())

@section('content')
    <form method="POST" action="{{ route('visits.update', $visit) }}" class="max-w-5xl space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        @method('PATCH')
        @include('visits._form')
        <div class="flex gap-2">
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Atualizar</button>
            <a href="{{ route('visits.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Voltar</a>
        </div>
    </form>
@endsection

@push('scripts')
    @vite('resources/js/visit-customer-picker.js')
@endpush