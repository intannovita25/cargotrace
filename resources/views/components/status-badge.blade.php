@props(['value', 'type' => 'status'])

@php
    $val = strtoupper((string) $value);
    $classes = match ($val) {
        'CREATED' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'BOOKED' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'PICKED_UP' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'IN_TRANSIT' => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
        'CUSTOMS' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'OUT_FOR_DELIVERY' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'DELIVERED', 'RESOLVED', 'NONE' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'CANCELLED' => 'bg-zinc-100 text-zinc-600 ring-zinc-300',
        'LOW' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'MEDIUM', 'INVESTIGATING' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'HIGH', 'CRITICAL', 'OPEN' => 'bg-rose-50 text-rose-700 ring-rose-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {$classes}"]) }}>
    {{ str_replace('_', ' ', $val) }}
</span>
