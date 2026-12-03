@extends('layouts.app')
@section('title', 'Registrar visita')
@section('subtitle', 'Cadastro do cliente e participação de mercado')

@section('content')
    <form method="POST" action="{{ route('visits.store') }}" class="max-w-5xl space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        @include('visits._form', ['visit' => null])
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar visita</button>
    </form>
@endsection

@push('scripts')
    @vite(['resources/js/visit-customer-picker.js', 'resources/js/visit-form-datetime.js'])
@endpush