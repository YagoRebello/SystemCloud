@extends('layouts.app')
@section('title', 'Registrar visita')
@section('subtitle', 'Associe a visita a um cliente')

@section('content')
    <form method="POST" action="{{ route('visits.store') }}" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium">Cliente</label>
            <select name="customer_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Selecione</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $selectedCustomerId) == $customer->id)>{{ $customer->displayName() }}</option>
                @endforeach
            </select>
            @error('customer_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Data e hora</label>
                <input type="datetime-local" name="visited_at" value="{{ old('visited_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('visited_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Situação</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($visitStatuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $selectedStatus) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Quem atendeu</label>
            <input name="attended_by" value="{{ old('attended_by') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Motivo (se não visitado)</label>
            <input name="skip_reason" value="{{ old('skip_reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('skip_reason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Observações</label>
            <textarea name="notes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        </div>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar visita</button>
    </form>
@endsection