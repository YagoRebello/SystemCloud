@props(['status'])
@php
    $color = method_exists($status, 'color') ? $status->color() : 'slate';
    $classes = [
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'emerald' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'rose' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'sky' => 'bg-sky-50 text-sky-800 ring-sky-200',
    ][$color] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $classes }}">
    {{ $status->label() }}
</span>
