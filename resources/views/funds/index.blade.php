<x-page :title="__('Money In')" :subtitle="__('Money given to the office for spending. Balance = money in − approved expenses.')">
    @if (auth()->user()->isAdmin())
        <x-slot name="actions">
            <a href="{{ route('funds.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('Add Money In') }}</a>
        </x-slot>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-stat-card :label="__('Total Fund Received')" :value="taka($totalIn)" color="emerald" />
        <x-stat-card :label="__('Total Expense')" :value="taka($totalOut)" color="rose" />
        <x-stat-card :label="__('Current Balance')" :value="taka($balance)" :color="$balance < 0 ? 'rose' : 'indigo'" />
    </div>

    <form method="GET" class="card card-body mb-6 flex flex-wrap gap-3 items-end">
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
        <a href="{{ route('funds.index') }}" class="btn-secondary">{{ __('Reset') }}</a>
    </form>

    <div class="card overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap gap-2 justify-between text-sm">
            <span class="text-gray-500">{{ __(':count records', ['count' => num($funds->total())]) }}</span>
            <span>{{ __('Total:') }} <strong class="text-lg">{{ taka($filteredTotal) }}</strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Source') }}</th><th class="col-xl">{{ __('Method') }}</th><th>{{ __('Note') }}</th><th class="col-xl">{{ __('Added By') }}</th><th class="text-right">{{ __('Amount') }}</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($funds as $f)
                        <tr>
                            <td>{{ $f->fund_date->localFormat('d M Y') }}</td>
                            <td class="font-medium">{{ $f->source }}</td>
                            <td>{{ $f->payment_method_label }}</td>
                            <td class="max-w-xs truncate">{{ $f->note ?: '—' }}</td>
                            <td>{{ $f->user->name }}</td>
                            <td class="text-right font-semibold text-emerald-700">{{ taka($f->amount) }}</td>
                            @if (auth()->user()->isAdmin())
                            <td class="text-right">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('funds.edit', $f) }}" class="link">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('funds.destroy', $f) }}" onsubmit="return confirm({{ Js::from(__('Delete this entry?')) }})">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 hover:text-red-800 font-medium">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-10 text-gray-500">{{ __('No fund entries.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 sm:px-6 py-4">{{ $funds->links() }}</div>
    </div>
</x-page>
