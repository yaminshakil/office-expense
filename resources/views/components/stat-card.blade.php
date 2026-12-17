@props(['label', 'value', 'color' => 'indigo', 'hint' => null])

@php
    $colors = [
        'indigo' => 'border-indigo-500',
        'emerald' => 'border-emerald-500',
        'amber' => 'border-amber-500',
        'rose' => 'border-rose-500',
        'sky' => 'border-sky-500',
    ];
@endphp

<div class="card border-l-4 {{ $colors[$color] ?? $colors['indigo'] }}">
    <div class="p-5">
        <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</div>
        <div class="mt-1 text-xl xl:text-2xl font-bold text-gray-900 whitespace-nowrap">{{ $value }}</div>
        @if ($hint)
            <div class="mt-1 text-xs text-gray-500">{{ $hint }}</div>
        @endif
    </div>
</div>
