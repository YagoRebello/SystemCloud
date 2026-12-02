@extends('layouts.app')
@section('title', 'Configurações')
@section('subtitle', 'Preferências da sua conta')

@section('content')
    <form method="POST" action="{{ route('settings.update') }}" class="max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        @method('PATCH')
        <div>
            <label class="mb-1 block text-sm font-medium">Nome</label>
            <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Navegador preferido</label>
            <select name="preferred_navigator" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($navigators as $navigator)
                    <option value="{{ $navigator->value }}" @selected(old('preferred_navigator', $user->preferred_navigator?->value) === $navigator->value)>{{ $navigator->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Raio padrão para clientes próximos (km)</label>
            <input type="number" name="default_radius_km" min="1" max="50" value="{{ old('default_radius_km', $user->default_radius_km ?? 5) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('default_radius_km') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>
@endsection