<x-page :title="__('Reports')" :subtitle="__('Choose a time period, then download as PDF or Excel.')">
    <x-slot name="actions">
        <a href="{{ route('reports.pdf', request()->query()) }}" class="btn-danger"><x-icon name="download" class="h-4 w-4" /> PDF</a>
        <a href="{{ route('reports.excel', request()->query()) }}" class="btn-success"><x-icon name="download" class="h-4 w-4" /> Excel</a>
    </x-slot>

    @php
        $presets = [
            'This Month' => [now()->startOfMonth(), now()],
            'Last Month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'Last 3 Months' => [now()->subMonthsNoOverflow(2)->startOfMonth(), now()],
            'This Year' => [now()->startOfYear(), now()],
        ];
    @endphp

    <form method="GET" class="card card-body mb-6 space-y-4">
        <div class="flex flex-wrap gap-2 text-sm">
            <span class="text-gray-500 self-center">{{ __('Quick:') }}</span>
            @foreach ($presets as $label => [$f, $t])
                <a href="{{ route('reports.index', ['from' => $f->toDateString(), 'to' => $t->toDateString()]) }}"
                   class="px-3 py-1 rounded-full border {{ $filters['from'] == $f->toDateString() && $filters['to'] == $t->toDateString() ? 'bg-brand-600 text-white border-brand-600' : 'border-gray-300 hover:bg-gray-50' }}">{{ __($label) }}</a>
            @endforeach
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
            <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ $filters['from'] }}" class="input"></div>
            <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ $filters['to'] }}" class="input"></div>
            <div>
                <label class="label">{{ __('Category') }}</label>
                <select name="category_id" class="input">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(($filters['category_id'] ?? '') == $c->id)>{{ t_name($c->name) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">{{ __('Payment') }}</label>
                <select name="payment_method" class="input">
                    <option value="">{{ __('All') }}</option>
                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $k => $v)
                        <option value="{{ $k }}" @selected(($filters['payment_method'] ?? '') == $k)>{{ __($v) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">{{ __('Vendor') }}</label>
                <select name="vendor_id" class="input">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($vendors as $v)
                        <option value="{{ $v->id }}" @selected(($filters['vendor_id'] ?? '') == $v->id)>{{ $v->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">{{ __('Entered by') }}</label>
                <select name="user_id" class="input">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(($filters['user_id'] ?? '') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <x-input-error :messages="$errors->get('to')" />
        <div class="flex gap-2">
            <button class="btn-primary">{{ __('Generate') }}</button>
            <a href="{{ route('reports.index') }}" class="btn-secondary">{{ __('Reset') }}</a>
        </div>
    </form>

    @if ($pending->c > 0)
        <div class="mb-4 border border-amber-200 bg-amber-50 text-amber-800 rounded-md px-4 py-3 text-sm">
            ⏳ {{ __(':count pending expense(s) worth :amount in this period are not included.', ['count' => num($pending->c), 'amount' => taka($pending->s)]) }}
            <a href="{{ route('approvals.index') }}" class="underline font-medium">{{ __('Review approvals') }}</a>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-stat-card :label="__('Total Expense (approved)')" :value="taka($total)" color="rose" :hint="__(':count entries', ['count' => num($expenses->count())])" />
        <x-stat-card :label="__('Fund Received (period)')" :value="taka($fundIn)" color="emerald" />
        <x-stat-card :label="__('Net (Fund − Expense)')" :value="taka($fundIn - $total)" :color="$fundIn - $total < 0 ? 'rose' : 'indigo'" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
        @foreach (['By Category' => $byCategory, 'By Payment Method' => $byMethod, 'Top Vendors' => $byVendor] as $title => $rows)
            <div class="card overflow-hidden">
                <h3 class="px-4 py-3 border-b font-semibold text-gray-800">{{ __($title) }}</h3>
                <table class="table">
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($rows as $name => $r)
                            <tr>
                                <td>{{ t_name($name) }} <span class="text-xs text-gray-400">({{ num($r['count']) }})</span></td>
                                <td class="text-right font-semibold">{{ taka($r['total']) }}</td>
                                <td class="text-right text-xs text-gray-500 w-14">{{ num($total > 0 ? $r['total'] / $total * 100 : 0, 1) }}%</td>
                            </tr>
                        @empty
                            <tr><td class="text-gray-500">{{ __('No data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach
        <div class="card overflow-hidden">
            <h3 class="px-4 py-3 border-b font-semibold text-gray-800">{{ __('By Month') }}</h3>
            <table class="table">
                <tbody class="divide-y divide-gray-100">
                    @forelse ($byMonth as $r)
                        <tr>
                            <td>{{ $r['label'] }} <span class="text-xs text-gray-400">({{ num($r['count']) }})</span></td>
                            <td class="text-right font-semibold">{{ taka($r['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="text-gray-500">{{ __('No data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card overflow-hidden">
        <h3 class="px-4 sm:px-6 py-4 border-b border-slate-100 font-semibold text-gray-800">{{ __('Details') }}</h3>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th class="col-xl">#</th><th>{{ __('Date') }}</th><th>{{ __('Category') }}</th><th>{{ __('Description') }}</th><th class="col-xl">{{ __('Paid To') }}</th><th class="col-xl">{{ __('Payment') }}</th><th class="col-xl">{{ __('By') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($expenses as $i => $e)
                        <tr>
                            <td>{{ num($i + 1) }}</td>
                            <td>{{ $e->expense_date->localFormat('d M Y') }}</td>
                            <td>{{ t_name($e->category->name) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($e->description, 40) ?: '—' }}</td>
                            <td>{{ $e->paid_to ?: '—' }}</td>
                            <td>{{ $e->payment_method_label }}</td>
                            <td>{{ $e->user->name }}</td>
                            <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-10 text-gray-500">{{ __('No expenses in this period.') }}</td></tr>
                    @endforelse
                </tbody>
                @if ($expenses->isNotEmpty())
                    <tfoot><tr class="bg-gray-50 font-bold"><td colspan="7" class="px-4 py-3 text-right">{{ __('Total') }}</td><td class="px-4 py-3 text-right">{{ taka($total) }}</td></tr></tfoot>
                @endif
            </table>
        </div>
    </div>
</x-page>
