{{-- One button that shows the other language, in that language. --}}
@php $other = app()->getLocale() === 'bn' ? 'en' : 'bn'; @endphp
<form method="POST" action="{{ route('language') }}" {{ $attributes }}>
    @csrf
    <button name="locale" value="{{ $other }}" lang="{{ $other }}"
            class="whitespace-nowrap rounded-full border border-slate-300 bg-white px-2.5 py-1.5 text-sm sm:px-3 font-semibold text-brand-800 hover:bg-slate-100">@if ($other === 'en')<span class="sm:hidden" aria-hidden="true">EN</span><span class="sr-only sm:not-sr-only">English</span>@else{{ \App\Models\User::LOCALES[$other] }}@endif</button>
</form>
