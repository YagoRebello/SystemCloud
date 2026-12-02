@extends('layouts.app')
@section('title', 'Novo cliente')

@section('content')
    <form method="POST" action="{{ route('customers.store') }}" class="max-w-5xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        @include('customers._form')
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>
@endsection
