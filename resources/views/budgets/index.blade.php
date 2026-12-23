<x-page :title="__('Monthly Budget')" :subtitle="__('Set a spending limit for each month. You get a warning at 80% and an alert when it goes over.')">
    @php
        $prev = $month->copy()->subMonth()->format('Y-m');
        $next = $month->copy()->addMonth()->format('Y-m');
    @endphp

    <div class="card card-body mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <span class="w-full text-lg font-semibold sm:order-last sm:ms-2 sm:w-auto">{{ $month->localFormat('F Y') }}</span>
            <a href="{{ route('budgets.index', ['month' => $prev]) }}" class="btn-secondary" aria-label="{{ __('Previous month') }}">&larr;</a>
            <form method="GET" class="min-w-0 flex-1 sm:flex-none">
                <input type="month" name="month" value="{{ $month->format('Y-m') }}" class="input" onchange="this.form.submit()">
            </form>
            <a href="{{ route('budgets.index', ['month' => $next]) }}" class="btn-secondary" aria-label="{{ __('Next month') }}">&rarr;</a>
        </div>
        @if ($hasPrevious && auth()->user()->isAdmin())
            <form method="POST" action="{{ route('budgets.copy') }}"
                  onsubmit="return confirm({{ Js::from(__("Replace this month's budget with the one from :month?", ['month' => $month->copy()->subMonth()->localFormat('F Y')])) }})">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <button class="btn-secondary w-full sm:w-auto">⧉ {{ __('Copy from :month', ['month' => $month->copy()->subMonth()->localFormat('M Y')]) }}</button>
            </form>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 {{ auth()->user()->isAdmin() ? 'lg:grid-cols-2' : '' }}">
        @if (auth()->user()->isAdmin())
        <div class="card card-body">
            <h3 class="font-semibold text-gray-800 mb-1">{{ __('Set Budget') }}</h3>
            <p class="text-xs text-gray-500 mb-4">{{ __('Leave blank (or 0) for no budget. Alerts show at :percent% and when exceeded.', ['percent' => num(\App\Models\Budget::WARNING_PERCENT)]) }}</p>
            <form method="POST" action="{{ route('budgets.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">

                <div class="flex items-center gap-3 pb-3 border-b">
                    <label class="w-1/2 shrink-0 text-sm font-semibold">{{ __('Overall (all categories)') }}</label>
                    <input type="number" step="0.01" min="0" name="overall" class="input"
                           value="{{ old('overall', $budgets['overall']->amount ?? '') }}" placeholder="৳">
                </div>
                @foreach ($categories as $c)
                    <div class="flex items-center gap-3">
                        <label class="w-1/2 text-sm">{{ t_name($c->name) }} @unless ($c->is_active)<span class="text-xs text-gray-400">{{ __('(inactive)') }}</span>@endunless</label>
                        <input type="number" step="0.01" min="0" name="amounts[{{ $c->id }}]" class="input"
                               value="{{ old('amounts.'.$c->id, $budgets[$c->id]->amount ?? '') }}" placeholder="৳">
                    </div>
                @endforeach
                <x-input-error :messages="$errors->all()" class="mt-1" />
                <div class="pt-2"><button class="btn-primary">{{ __('Save Budget') }}</button></div>
            </form>
        </div>
        @endif

        <div class="card card-body">
            <h3 class="font-semibold text-gray-800 mb-4">{{ __('Budget vs Actual (approved expenses)') }}</h3>
            @forelse ($usage as $row)
                <x-budget-bar :row="$row" class="mb-4" />
            @empty
                <p class="text-sm text-gray-500 py-10 text-center">{{ __('No budget set for :month.', ['month' => $month->localFormat('F Y')]) }}</p>
            @endforelse
        </div>
    </div>
</x-page>
