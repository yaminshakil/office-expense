<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#04103f">

        <title>{{ isset($title) && trim($title) !== '' ? html_entity_decode(trim(strip_tags($title))).' · ' : '' }}{{ config('app.name') }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" href="{{ asset('images/favicon-32.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|hind-siliguri:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased" x-data="{ sidebar: false }" :class="sidebar && 'overflow-hidden lg:overflow-auto'"
          @keydown.escape.window="sidebar = false">
        @include('layouts.sidebar')

        <div class="lg:pl-64 min-h-screen flex flex-col">
            {{-- Top bar --}}
            <header class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-slate-200 sm:gap-3 bg-white/90 px-4 backdrop-blur sm:px-6">
                <button type="button" @click="sidebar = true" class="-ms-1 rounded-md p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="{{ __('Open menu') }}">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>
                <img src="{{ asset('images/ruvanta-mark.png') }}" alt="" class="h-8 w-auto max-[399px]:hidden sm:hidden">
                <h1 class="min-w-0 flex-1 truncate text-base font-semibold text-slate-900 sm:text-lg">
                    {{ $title ?? config('app.name') }}
                </h1>

                <div class="flex items-center gap-1 sm:gap-2">
                    <x-language-switch />
                    <x-notification-bell />

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = ! open" class="flex items-center gap-2 rounded-full p-1 sm:pe-2 hover:bg-slate-100" aria-label="{{ __('Account menu') }}">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-800 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                            <span class="hidden text-left leading-tight md:block">
                                <span class="block text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</span>
                                <span class="block text-xs text-slate-500">{{ __(ucfirst(Auth::user()->role)) }}</span>
                            </span>
                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 md:block" />
                        </button>
                        <div x-show="open" x-cloak x-transition class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-lg bg-white shadow-lg ring-1 ring-slate-200">
                            <div class="border-b px-4 py-3 text-sm">
                                <div class="font-semibold text-slate-800 truncate">{{ Auth::user()->name }}</div>
                                <div class="text-xs text-slate-500 truncate">{{ Auth::user()->email }}</div>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-slate-50"><x-icon name="key" class="h-4 w-4 text-slate-400" /> {{ __('Profile & Password') }}</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-red-600 hover:bg-red-50"><x-icon name="logout" class="h-4 w-4" /> {{ __('Log out') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
                @isset($header)
                    <div class="mb-6">{{ $header }}</div>
                @endisset
                {{ $slot }}
            </main>

            {{-- Phones: quick "add expense" button always within thumb reach --}}
            @unless (request()->routeIs('expenses.create', 'expenses.edit'))
                <a href="{{ route('expenses.create') }}"
                   class="fixed bottom-5 right-5 z-30 flex h-14 items-center gap-2 rounded-full bg-gold-400 pl-4 pr-5 font-semibold text-brand-950 shadow-lg ring-4 ring-white/70 active:scale-95 lg:hidden"
                   aria-label="{{ __('Add expense') }}">
                    <x-icon name="plus" class="h-6 w-6" /> {{ __('Add') }}
                </a>
            @endunless

            <footer class="px-4 pt-4 pb-24 text-center text-xs text-slate-400 sm:px-6 lg:pb-4 lg:px-8">
                {{ config('app.name') }} · Ruvanta Holdings Ltd.
            </footer>
        </div>
    </body>
</html>
