@extends('layouts.app')
@section('title', 'Editar visita')
@section('subtitle', $visit->customer->displayName())

@section('content')
    <form method="POST" action="{{ route('visits.update', $visit) }}" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        @method('PATCH')
        <p class="text-sm text-slate-600">Registrada em {{ $visit->visited_at->format('d/m/Y H:i') }}</p>
        <div>
            <label class="mb-1 block text-sm font-medium">Situação</label>
            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($visitStatuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $visit->status->value) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Quem atendeu</label>
            <input name="attended_by" value="{{ old('attended_by', $visit->attended_by) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Motivo (se não visitado)</label>
            <input name="skip_reason" value="{{ old('skip_reason', $visit->skip_reason) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @error('skip_reason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Observações</label>
            <textarea name="notes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $visit->notes) }}</textarea>
        </div>
        <div class="flex gap-2">
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Atualizar</button>
            <a href="{{ route('customers.show', $visit->customer) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Voltar ao cliente</a>
        </div>
    </form>
@endsection