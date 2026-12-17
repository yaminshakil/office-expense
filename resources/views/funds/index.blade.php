<x-page title="Money In" subtitle="Money given to the office for spending. Balance = money in − approved expenses.">
    <x-slot name="actions">
        <a href="{{ route('funds.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Money In</a>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-stat-card label="Total Fund Received" :value="taka($totalIn)" color="emerald" />
        <x-stat-card label="Total Expense" :value="taka($totalOut)" color="rose" />
        <x-stat-card label="Current Balance" :value="taka($balance)" :color="$balance < 0 ? 'rose' : 'indigo'" />
    </div>

    <form method="GET" class="card card-body mb-6 flex flex-wrap gap-3 items-end">
        <div><label class="label">From</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">To</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <button class="btn-primary">Filter</button>
        <a href="{{ route('funds.index') }}" class="btn-secondary">Reset</a>
    </form>

    <div class="card overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap gap-2 justify-between text-sm">
            <span class="text-gray-500">{{ $funds->total() }} records</span>
            <span>Total: <strong class="text-lg">{{ taka($filteredTotal) }}</strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Date</th><th>Source</th><th class="col-xl">Method</th><th>Note</th><th class="col-xl">Added By</th><th class="text-right">Amount</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($funds as $f)
                        <tr>
                            <td>{{ $f->fund_date->format('d M Y') }}</td>
                            <td class="font-medium">{{ $f->source }}</td>
                            <td>{{ $f->payment_method_label }}</td>
                            <td class="max-w-xs truncate">{{ $f->note ?: '—' }}</td>
                            <td>{{ $f->user->name }}</td>
                            <td class="text-right font-semibold text-emerald-700">{{ taka($f->amount) }}</td>
                            <td class="text-right">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('funds.edit', $f) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('funds.destroy', $f) }}" onsubmit="return confirm('Delete this fund entry?')">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-10 text-gray-500">No fund entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 sm:px-6 py-4">{{ $funds->links() }}</div>
    </div>
</x-page>
