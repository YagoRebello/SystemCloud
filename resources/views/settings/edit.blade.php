@extends('layouts.app')
@section('title', 'Configurações')
@section('subtitle', 'Preferências da sua conta')

@section('content')
    <div class="space-y-8">
        <form method="POST" action="{{ route('settings.update') }}" class="max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
            @csrf
            @method('PATCH')
            <h2 class="text-sm font-semibold text-slate-800">Minha conta</h2>
            <div>
                <label class="mb-1 block text-sm font-medium">Nome</label>
                <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">E-mail (login)</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-3 rounded-xl border border-slate-100 bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-600">Alterar senha (deixe em branco para manter)</p>
                <div>
                    <label class="mb-1 block text-sm font-medium">Senha atual</label>
                    <input type="password" name="current_password" autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Nova senha</label>
                    <input type="password" name="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Confirmar nova senha</label>
                    <input type="password" name="password_confirmation" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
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

        @if ($user->isAdmin())
            <section class="max-w-3xl space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-800">Cadastrar usuário</h2>
                <form method="POST" action="{{ route('settings.users.store') }}" class="grid gap-3 md:grid-cols-2">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium">Nome</label>
                        <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">E-mail</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Senha</label>
                        <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Confirmar senha</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Cargo</label>
                        <select name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">Criar usuário</button>
                    </div>
                </form>
            </section>

            <section class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-800">Usuários</h2>
                <div class="space-y-6">
                    @foreach ($users as $managedUser)
                        <form method="POST" action="{{ route('settings.users.update', $managedUser) }}" class="space-y-3 border-b border-slate-100 pb-6 last:border-0 last:pb-0">
                            @csrf
                            @method('PATCH')
                            <h3 class="text-sm font-medium text-slate-700">{{ $managedUser->name }}</h3>
                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Nome</label>
                                    <input name="name" value="{{ old('name', $managedUser->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-500">E-mail</label>
                                    <input type="email" name="email" value="{{ old('email', $managedUser->email) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Cargo</label>
                                    <select name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->value }}" @selected(old('role', $managedUser->role->value) === $role->value)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Nova senha (opcional)</label>
                                    <input type="password" name="password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Confirmar senha</label>
                                    <input type="password" name="password_confirmation" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button class="rounded-lg bg-blue-600 px-3 py-1.5 text-sm text-white">Salvar usuário</button>
                            </div>
                        </form>
                        @if ($managedUser->id !== auth()->id())
                            <form method="POST" action="{{ route('settings.users.destroy', $managedUser) }}" onsubmit="return confirm('Remover este usuário?');" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-rose-600">Excluir usuário</button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection