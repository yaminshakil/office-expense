@props(['row'])

@php
    $bar = match ($row['level']) {
        'over' => 'bg-red-500',
        'warning' => 'bg-amber-500',
        default => 'bg-emerald-500',
    };
    $text = match ($row['level']) {
        'over' => 'text-red-700',
        'warning' => 'text-amber-700',
        default => 'text-gray-500',
    };
@endphp

<div {{ $attributes }}>
    <div class="flex justify-between text-sm mb-1 gap-2">
        <span class="font-medium {{ $row['category_id'] === null ? 'text-gray-900' : 'text-gray-700' }}">
            {{ t_name($row['label']) }}
            @if ($row['level'] === 'over') <span class="badge bg-red-50 text-red-700 ms-1">{{ __('Over budget') }}</span>@endif
        </span>
        <span class="whitespace-nowrap {{ $text }}">
            {{ taka($row['spent']) }} / {{ taka($row['budget']) }}
            <span class="font-semibold">({{ num($row['percent'], 0) }}%)</span>
        </span>
    </div>
    <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
        <div class="h-full rounded-full {{ $bar }}" style="width: {{ min(100, $row['percent']) }}%"></div>
    </div>
    <div class="text-xs mt-0.5 {{ $row['remaining'] < 0 ? 'text-red-600' : 'text-gray-400' }}">
        {{ $row['remaining'] < 0 ? __('Over by :amount', ['amount' => taka(abs($row['remaining']))]) : __(':amount left', ['amount' => taka($row['remaining'])]) }}
    </div>
</div>
