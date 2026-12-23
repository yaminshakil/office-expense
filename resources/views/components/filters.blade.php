@props(['grid' => 'grid-cols-2 sm:grid-cols-3 xl:grid-cols-6', 'reset' => null])

@php
    // Count filters in use so the mobile toggle can show it.
    $active = collect(request()->except(['page']))->filter(fn ($v) => $v !== null && $v !== '')->count();
@endphp

<form method="GET" {{ $attributes->merge(['class' => 'card mb-6']) }} x-data="{ open: {{ $active ? 'true' : 'false' }} }">
    <button type="button" @click="open = ! open" class="flex w-full items-center justify-between px-4 py-3 text-sm font-semibold text-slate-700 md:hidden">
        <span class="flex items-center gap-2">
            <x-icon name="filter" class="h-4 w-4 text-slate-400" /> {{ __('Filters') }}
            @if ($active)<span class="badge bg-brand-100 text-brand-800">{{ num($active) }}</span>@endif
        </span>
        <x-icon name="chevron-down" class="h-4 w-4 transition" ::class="open && 'rotate-180'" />
    </button>

    <div :class="open ? 'block' : 'hidden md:block'" class="border-t border-slate-100 p-4 sm:p-5 md:border-t-0">
        {{ $before ?? '' }}
        <div class="grid {{ $grid }} gap-3 items-end">
            {{ $slot }}
        </div>
        <div class="mt-4 flex gap-2">
            <button class="btn-primary flex-1 sm:flex-none"><x-icon name="search" class="h-4 w-4" /> {{ __('Apply') }}</button>
            <a href="{{ $reset ?? url()->current() }}" class="btn-secondary flex-1 sm:flex-none">{{ __('Reset') }}</a>
        </div>
    </div>
</form>
