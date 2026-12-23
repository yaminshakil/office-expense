<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#04103f">

        <title>{{ config('app.name') }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" href="{{ asset('images/favicon-32.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|hind-siliguri:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="flex min-h-screen">
            {{-- Brand panel (large screens) --}}
            <div class="relative hidden w-1/2 overflow-hidden bg-brand-950 lg:flex lg:flex-col lg:justify-between p-12 text-white">
                <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-brand-800/40"></div>
                <div class="absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-gold-400/10"></div>

                <div class="relative flex items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-white p-2">
                        <img src="{{ asset('images/ruvanta-mark.png') }}" alt="" class="h-full w-auto">
                    </span>
                    <span class="text-xl font-bold tracking-wide">Ruvanta <span class="text-gold-400">Office</span></span>
                </div>

                <div class="relative max-w-md">
                    <h2 class="text-3xl font-bold leading-tight xl:text-4xl">{{ __('Every taka of office spending,') }} <span class="text-gold-400">{{ __('in one place.') }}</span></h2>
                    <p class="mt-4 text-brand-200">{{ __('Record expenses with receipts, approve them, track budgets and recurring bills, and export reports — from any device.') }}</p>
                    <ul class="mt-8 space-y-3 text-sm text-brand-100">
                        @foreach ([__('Approval workflow & activity log'), __('Monthly budgets with alerts'), __('PDF & Excel reports')] as $f)
                            <li class="flex items-center gap-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gold-400 text-brand-950"><x-icon name="check" class="h-4 w-4" /></span>
                                {{ $f }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative text-xs text-brand-300">© {{ num(date('Y')) }} Ruvanta Holdings Ltd.</div>
            </div>

            {{-- Form --}}
            <div class="flex w-full flex-col items-center justify-center bg-slate-50 px-4 py-10 sm:px-6 lg:w-1/2">
                <div class="w-full max-w-md">
                    <x-language-switch class="mb-6 flex justify-end" />
                    <div class="mb-8 flex flex-col items-center text-center">
                        <img src="{{ asset('images/ruvanta-logo.png') }}" alt="Ruvanta Holdings Ltd." class="h-14 w-auto sm:h-16">
                        <div class="mt-3 text-sm font-semibold uppercase tracking-[0.2em] text-brand-700">{{ __('Office Expense') }}</div>
                    </div>

                    <div class="card px-5 py-6 sm:px-8 sm:py-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-6 text-center text-xs text-slate-400 lg:hidden">© {{ num(date('Y')) }} Ruvanta Holdings Ltd.</p>
                </div>
            </div>
        </div>
    </body>
</html>
