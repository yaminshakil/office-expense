<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">{{ __('Sign in') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Welcome back. Please enter your details.') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" inputmode="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a class="text-sm link" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
                @endif
            </div>
            <div class="relative mt-1">
                <x-text-input id="password" class="pe-16" x-bind:type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" />
                <button type="button" @click="show = ! show" class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-slate-500 hover:text-slate-700" x-text="show ? {{ Js::from(__('Hide')) }} : {{ Js::from(__('Show')) }}">{{ __('Show') }}</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex items-center gap-2">
            <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-brand-700 shadow-sm focus:ring-brand-500" name="remember">
            <span class="text-sm text-slate-600">{{ __('Remember me') }}</span>
        </label>

        <x-primary-button class="w-full !py-2.5 !text-base">
            {{ __('Sign in') }}
        </x-primary-button>
    </form>
</x-guest-layout>
