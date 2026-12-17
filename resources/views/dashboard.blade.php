<x-page title="Dashboard">
    <x-slot name="actions">
        <a href="{{ route('expenses.create') }}" class="btn-primary">+ Add Expense</a>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('funds.create') }}" class="btn-success">+ Add Fund</a>
        @endif
    </x-slot>

    @php
        $diff = $stats['last_month'] > 0 ? (($stats['month'] - $stats['last_month']) / $stats['last_month']) * 100 : null;
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $balance !== null ? 'lg:grid-cols-5' : 'lg:grid-cols-4' }} gap-4 mb-6">
        @if ($balance !== null)
            <x-stat-card label="Current Balance" :value="taka($balance)" :color="$balance < 0 ? 'rose' : 'emerald'"
                         :hint="$balance < 0 ? 'Fund is negative!' : 'Funds minus expenses'" />
        @endif
        <x-stat-card label="Today" :value="taka($stats['today'])" color="sky" />
        <x-stat-card label="This Month" :value="taka($stats['month'])" color="indigo"
                     :hint="$diff === null ? null : (($diff >= 0 ? '▲ ' : '▼ ').number_format(abs($diff), 1).'% vs last month')" />
        <x-stat-card label="Last Month" :value="taka($stats['last_month'])" color="amber" />
        <x-stat-card label="This Year" :value="taka($stats['year'])" color="rose" />
    </div>

    {{-- Pending approvals --}}
    @if ($pending->c > 0)
        <div class="mb-6 border border-amber-200 bg-amber-50 text-amber-900 rounded-md px-4 py-3 text-sm flex flex-wrap justify-between items-center gap-2">
            <span>
                ⏳ <strong>{{ $pending->c }}</strong> {{ auth()->user()->isAdmin() ? 'expense(s) waiting for your approval' : 'of your expense(s) waiting for approval' }}
                ({{ taka($pending->s) }}). Not counted in totals yet.
            </span>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('approvals.index') }}" class="btn-primary">Review now</a>
            @else
                <a href="{{ route('expenses.index', ['status' => 'pending']) }}" class="link">View</a>
            @endif
        </div>
    @endif

    {{-- Staff: rejected expenses --}}
    @if ($rejected->isNotEmpty())
        <div class="mb-6 card overflow-hidden border border-red-200">
            <h3 class="px-6 py-3 border-b bg-red-50 font-semibold text-red-800">Rejected — please fix and resubmit</h3>
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($rejected as $e)
                    <li class="px-6 py-3 flex flex-wrap justify-between gap-2">
                        <span>{{ $e->expense_date->format('d M') }} · {{ taka($e->amount) }} — <span class="text-red-700">{{ $e->rejection_reason }}</span></span>
                        <a href="{{ route('expenses.edit', $e) }}" class="link">Fix &amp; resubmit</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Admin: budget + bills --}}
    @if (auth()->user()->isAdmin())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="card card-body">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-semibold text-gray-800">Budget — {{ now()->format('F Y') }}</h3>
                    <a href="{{ route('budgets.index') }}" class="link text-sm">Manage &rarr;</a>
                </div>
                @forelse ($budgetUsage->take(6) as $row)
                    <x-budget-bar :row="$row" class="mb-3" />
                @empty
                    <p class="text-sm text-gray-500 py-6 text-center">
                        No budget set for this month. <a href="{{ route('budgets.index') }}" class="link">Set budget</a>
                    </p>
                @endforelse
            </div>
            <div class="card overflow-hidden">
                <div class="px-6 py-4 border-b flex justify-between items-center">
                    <h3 class="font-semibold text-gray-800">Bills Due (next 7 days)</h3>
                    <a href="{{ route('recurring.index') }}" class="link text-sm">All &rarr;</a>
                </div>
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($dueBills as $b)
                        <li class="px-6 py-3 flex flex-wrap justify-between items-center gap-2">
                            <div>
                                <div class="font-medium">{{ $b->title }} <span class="text-gray-400 font-normal">· {{ $b->category->name }}</span></div>
                                <div class="text-xs {{ $b->isOverdue() ? 'text-red-600' : 'text-gray-500' }}">
                                    {{ $b->isOverdue() ? 'Overdue since' : 'Due' }} {{ $b->next_due_date->format('d M Y') }}
                                    @if ($b->auto_create) · auto @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold">{{ taka($b->amount) }}</span>
                                <form method="POST" action="{{ route('recurring.pay', $b) }}"
                                      onsubmit="return confirm('Record {{ taka($b->amount) }} for {{ addslashes($b->title) }}?')">
                                    @csrf
                                    <button class="btn-success !px-3 !py-1.5">Pay</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-gray-500">No bills due. 👍</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="card card-body lg:col-span-2">
            <h3 class="font-semibold text-gray-800 mb-4">Monthly Expense (last 12 months)</h3>
            <div class="h-72"><canvas id="monthlyChart"></canvas></div>
        </div>
        <div class="card card-body">
            <h3 class="font-semibold text-gray-800 mb-4">This Month by Category</h3>
            @if ($byCategory->isEmpty())
                <p class="text-sm text-gray-500 py-16 text-center">No expenses this month yet.</p>
            @else
                <div class="h-72"><canvas id="categoryChart"></canvas></div>
            @endif
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-6 py-4 border-b flex justify-between items-center">
            <h3 class="font-semibold text-gray-800">Recent Expenses</h3>
            <a href="{{ route('expenses.index') }}" class="link text-sm">View all &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>By</th><th>Status</th><th class="text-right">Amount</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($recent as $e)
                        <tr class="cursor-pointer" onclick="location='{{ route('expenses.show', $e) }}'">
                            <td>{{ $e->expense_date->format('d M Y') }}</td>
                            <td><span class="badge bg-indigo-50 text-indigo-700">{{ $e->category->name }}</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($e->description, 50) ?: '—' }}</td>
                            <td>{{ $e->user->name }}</td>
                            <td><span class="badge {{ $e->status_badge_class }}">{{ ucfirst($e->status) }}</span></td>
                            <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-10 text-gray-500">No expenses yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const fmt = v => '৳ ' + Number(v).toLocaleString('en-IN');
            const palette = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#0ea5e9', '#8b5cf6', '#ec4899', '#14b8a6', '#84cc16', '#64748b'];

            new Chart(document.getElementById('monthlyChart'), {
                type: 'bar',
                data: {
                    labels: @json($monthly->keys()),
                    datasets: [{ label: 'Expense', data: @json($monthly->values()), backgroundColor: '#6366f1', borderRadius: 4 }],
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
                        labels: @json($byCategory->keys()),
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
