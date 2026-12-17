@props(['label', 'value', 'color' => 'brand', 'hint' => null, 'icon' => null])

@php
    $colors = [
        'brand' => ['bg-brand-50', 'text-brand-700'],
        'indigo' => ['bg-brand-50', 'text-brand-700'],
        'emerald' => ['bg-emerald-50', 'text-emerald-600'],
        'amber' => ['bg-gold-100', 'text-gold-700'],
        'rose' => ['bg-rose-50', 'text-rose-600'],
        'sky' => ['bg-sky-50', 'text-sky-600'],
    ];
    [$bg, $fg] = $colors[$color] ?? $colors['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'card p-3.5 sm:p-5 min-w-0']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-slate-500 truncate">{{ $label }}</div>
            <div class="mt-1 text-base font-bold text-slate-900 sm:text-xl xl:text-2xl whitespace-nowrap">{{ $value }}</div>
        </div>
        <span class="hidden sm:flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $bg }} {{ $fg }}">
            <x-icon :name="$icon ?? 'chart'" class="h-5 w-5" />
        </span>
    </div>
    @if ($hint)
        <div class="mt-2 text-xs text-slate-500">{{ $hint }}</div>
    @endif
</div>
