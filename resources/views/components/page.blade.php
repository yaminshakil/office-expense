@props(['title', 'actions' => null])

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $title }}</h2>
            @if ($actions)
                <div class="flex flex-wrap gap-2">{{ $actions }}</div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash />
            {{ $slot }}
        </div>
    </div>
</x-app-layout>
