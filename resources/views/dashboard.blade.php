<x-page :title="__('Dashboard')" :subtitle="__('Hello, :name! Here is your spending at a glance.', ['name' => auth()->user()->name])">
    @if (auth()->user()->canManage())
        <x-slot name="actions">
            <a href="{{ route('expenses.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('Add Expense') }}</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('funds.create') }}" class="btn-accent"><x-icon name="wallet" class="h-4 w-4" /> {{ __('Add Money In') }}</a>
            @endif
        </x-slot>
    @else
        {{-- Staff: the one thing they come here to do --}}
        <a href="{{ route('expenses.create') }}"
           class="mb-6 flex items-center gap-4 rounded-xl bg-brand-900 p-5 text-white shadow-sm transition hover:bg-brand-800 sm:p-6">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gold-400 text-brand-950">
                <x-icon name="plus" class="h-7 w-7" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-lg font-bold">{{ __('Add an expense') }}</span>
                <span class="block text-sm text-brand-200">{{ __('Spent money for the office? Enter it here. It takes less than a minute.') }}</span>
            </span>
            <x-icon name="chevron-right" class="hidden h-6 w-6 text-brand-300 sm:block" />
        </a>
    @endif

    @php
        $diff = $stats['last_month'] > 0 ? (($stats['month'] - $stats['last_month']) / $stats['last_month']) * 100 : null;
    @endphp

    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 {{ $balance !== null ? '2xl:grid-cols-5' : 'xl:grid-cols-4' }} mb-6">
        @if ($balance !== null)
            <x-stat-card :label="__('Current Balance')" :value="taka($balance)" :color="$balance < 0 ? 'rose' : 'emerald'" icon="wallet"
                         class="col-span-2 md:col-span-1 {{ $balance < 0 ? '!border-rose-300' : '' }}"
                         :hint="$balance < 0 ? (auth()->user()->isAdmin() ? __('Not enough money — add Money In') : __('Not enough money')) : __('Money in minus approved expenses')" />
        @endif
        <x-stat-card :label="$balance === null ? __('My spending today') : __('Today')" :value="taka($stats['today'])" color="sky" icon="clock" />
        <x-stat-card :label="$balance === null ? __('My spending this month') : __('This Month')" :value="taka($stats['month'])" color="brand" icon="calendar"
                     :hint="$diff === null ? null : (($diff >= 0 ? '▲ ' : '▼ ').__(':percent% vs last month', ['percent' => num(abs($diff), 1)]))" />
        <x-stat-card :label="__('Last Month')" :value="taka($stats['last_month'])" color="amber" icon="calendar" />
        <x-stat-card :label="__('This Year')" :value="taka($stats['year'])" color="rose" icon="chart" />
    </div>

    {{-- Pending approvals --}}
    @if ($pending->c > 0)
        <div class="mb-6 border border-gold-300 bg-gold-50 text-brand-900 rounded-xl px-4 py-3 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="flex items-start gap-2">
                <x-icon name="clock" class="h-5 w-5 shrink-0 text-gold-600" />
                <span>{{ __(auth()->user()->canManage() ? ':count expense(s) waiting for your approval (:amount).' : ':count of your expense(s) waiting for approval (:amount).', ['count' => num($pending->c), 'amount' => taka($pending->s)]) }}
                {{ __('Not counted in totals yet.') }}</span>
            </span>
            @if (auth()->user()->canManage())
                <a href="{{ route('approvals.index') }}" class="btn-primary">{{ __('Review now') }}</a>
            @else
                <a href="{{ route('expenses.index', ['status' => 'pending']) }}" class="link">{{ __('View') }}</a>
            @endif
        </div>
    @endif

    {{-- Own rejected expenses --}}
    @if ($rejected->isNotEmpty())
        <div class="mb-6 card overflow-hidden border border-red-200">
            <h3 class="px-4 sm:px-6 py-3 border-b border-slate-100 bg-red-50 font-semibold text-red-800">{{ __('Not approved — please fix and send again') }}</h3>
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($rejected as $e)
                    <li class="px-4 sm:px-6 py-3 flex flex-wrap justify-between gap-2">
                        <span>{{ $e->expense_date->localFormat('d M') }} · {{ taka($e->amount) }} — <span class="text-red-700">{{ $e->rejection_reason }}</span></span>
                        <a href="{{ route('expenses.edit', $e) }}" class="link">{{ __('Fix and send again') }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Office view: budget + bills --}}
    @if (auth()->user()->canManage())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="card card-body">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-semibold text-gray-800">{{ __('Budget') }} — {{ now()->localFormat('F Y') }}</h3>
                    <a href="{{ route('budgets.index') }}" class="link text-sm">{{ auth()->user()->isAdmin() ? __('Manage') : __('View') }} &rarr;</a>
                </div>
                @forelse ($budgetUsage->take(6) as $row)
                    <x-budget-bar :row="$row" class="mb-3" />
                @empty
                    <p class="text-sm text-gray-500 py-6 text-center">
                        {{ __('No budget set for this month.') }} @if (auth()->user()->isAdmin())<a href="{{ route('budgets.index') }}" class="link">{{ __('Set budget') }}</a>@endif
                    </p>
                @endforelse
            </div>
            <div class="card overflow-hidden">
                <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap gap-2 justify-between items-center">
                    <h3 class="font-semibold text-gray-800">{{ __('Bills Due (next 7 days)') }}</h3>
                    <a href="{{ route('recurring.index') }}" class="link text-sm">{{ __('All') }} &rarr;</a>
                </div>
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($dueBills as $b)
                        <li class="px-4 sm:px-6 py-3 flex flex-wrap justify-between items-center gap-2">
                            <div>
                                <div class="font-medium">{{ $b->title }} <span class="text-gray-400 font-normal">· {{ t_name($b->category->name) }}</span></div>
                                <div class="text-xs {{ $b->isOverdue() ? 'text-red-600' : 'text-gray-500' }}">
                                    {{ $b->isOverdue() ? __('Overdue since') : __('Due') }} {{ $b->next_due_date->localFormat('d M Y') }}
                                    @if ($b->auto_create) · {{ __('Auto') }} @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold">{{ taka($b->amount) }}</span>
                                <form method="POST" action="{{ route('recurring.pay', $b) }}"
                                      onsubmit="return confirm({{ Js::from(__('Record :amount for :title?', ['amount' => taka($b->amount), 'title' => $b->title])) }})">
                                    @csrf
                                    <button class="btn-success !px-3 !py-1.5">{{ __('Pay') }}</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 sm:px-6 py-8 text-center text-gray-500">{{ __('No bills due. 👍') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    @if (auth()->user()->canManage())
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="card card-body lg:col-span-2">
            <h3 class="font-semibold text-gray-800 mb-4">{{ __('Monthly Expense (last 12 months)') }}</h3>
            <div class="h-72"><canvas id="monthlyChart"></canvas></div>
        </div>
        <div class="card card-body">
            <h3 class="font-semibold text-gray-800 mb-4">{{ __('This Month by Category') }}</h3>
            @if ($byCategory->isEmpty())
                <p class="text-sm text-gray-500 py-16 text-center">{{ __('No expenses this month yet.') }}</p>
            @else
                <div class="h-72"><canvas id="categoryChart"></canvas></div>
            @endif
        </div>
    </div>

    @endif

    <div class="card overflow-hidden">
        <div class="card-header">
            <h3 class="card-title">{{ auth()->user()->canManage() ? __('Latest expenses') : __('My latest expenses') }}</h3>
            <a href="{{ route('expenses.index') }}" class="link text-sm">{{ __('See all') }} &rarr;</a>
        </div>
        <x-expense-cards :expenses="$recent" class="lg:hidden"
                         :empty="auth()->user()->canManage() ? __('No expenses yet.') : __('You have not added any expenses yet.')" />
        <div class="hidden overflow-x-auto lg:block">
            <table class="table">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Category') }}</th><th>{{ __('Description') }}</th><th class="col-xl">{{ __('By') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recent as $e)
                        <tr class="cursor-pointer" onclick="location='{{ route('expenses.show', $e) }}'">
                            <td>{{ $e->expense_date->localFormat('d M Y') }}</td>
                            <td><span class="badge bg-brand-50 text-brand-700">{{ t_name($e->category->name) }}</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($e->description, 50) ?: '—' }}</td>
                            <td>{{ $e->user->name }}</td>
                            <td><span class="badge {{ $e->status_badge_class }}">{{ $e->status_label }}</span></td>
                            <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-10 text-gray-500">{{ __('No expenses yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (! document.getElementById('monthlyChart')) return;
            const fmt = v => '৳ ' + Number(v).toLocaleString(@json(app()->getLocale() === 'bn' ? 'bn-BD' : 'en-IN'));
            const palette = ['#19296b', '#fbcc42', '#f59e0b', '#ef4444', '#0ea5e9', '#8b5cf6', '#ec4899', '#14b8a6', '#84cc16', '#64748b'];

            new Chart(document.getElementById('monthlyChart'), {
                type: 'bar',
                data: {
                    labels: @json($monthly->keys()),
                    datasets: [{ label: @json(__('Expense')), data: @json($monthly->values()), backgroundColor: '#223681', borderRadius: 4 }],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => fmt(c.raw) } } },
                    scales: { y: { beginAtZero: true, ticks: { callback: fmt } } },
                },
            });

            const catEl = document.getElementById('categoryChart');
            if (catEl) {
                new Chart(catEl, {
                    type: 'doughnut',
                    data: {
                        labels: @json($byCategory->keys()->map(fn ($n) => t_name($n))),
                        datasets: [{ data: @json($byCategory->values()), backgroundColor: palette }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12 } },
                            tooltip: { callbacks: { label: c => c.label + ': ' + fmt(c.raw) } },
                        },
                    },
                });
            }
        });
    </script>
</x-page>
