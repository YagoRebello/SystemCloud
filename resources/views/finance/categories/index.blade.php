@extends('layouts.app')
@section('title', 'Categorias')
@section('subtitle', 'Categorias do financeiro pessoal')

@section('content')
    @include('finance.partials.nav')

    <form method="POST" action="{{ route('finance.categories.store') }}" class="mb-4 grid max-w-2xl gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        @csrf
        <input name="name" placeholder="Nova categoria" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="kind" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach ($kinds as $kind)
                <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Cadastrar</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">Tipo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-4 py-3">{{ $category->name }}</td>
                        <td class="px-4 py-3">{{ $category->kind->label() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="px-4 py-8 text-center text-slate-500">Nenhuma categoria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
