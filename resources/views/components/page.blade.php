@props(['title', 'actions' => null, 'subtitle' => null])

<x-app-layout>
    <x-slot name="title">{{ $title }}</x-slot>

    <div class="mx-auto max-w-7xl">
        @if ($actions || $subtitle)
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-sm text-slate-500">{{ $subtitle }}</div>
                @if ($actions)
                    <div class="flex flex-wrap gap-2 [&>*]:flex-1 sm:[&>*]:flex-none">{{ $actions }}</div>
                @endif
            </div>
        @endif

        <x-flash />
        {{ $slot }}
    </div>
</x-app-layout>
