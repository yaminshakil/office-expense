<x-page title="Expenses">
    <x-slot name="actions">
        <a href="{{ route('expenses.create') }}" class="btn-primary">+ Add Expense</a>
    </x-slot>

    {{-- Filters --}}
    <form method="GET" class="card card-body mb-6 grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 items-end">
        <div>
            <label class="label">From</label>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input">
        </div>
        <div>
            <label class="label">To</label>
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input">
        </div>
        <div>
            <label class="label">Category</label>
            <select name="category_id" class="input">
                <option value="">All</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(($filters['category_id'] ?? '') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Payment</label>
            <select name="payment_method" class="input">
                <option value="">All</option>
                @foreach (\App\Models\Expense::PAYMENT_METHODS as $k => $v)
                    <option value="{{ $k }}" @selected(($filters['payment_method'] ?? '') == $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Status</label>
            <select name="status" class="input">
                <option value="">All</option>
                @foreach (\App\Models\Expense::STATUSES as $k => $v)
                    <option value="{{ $k }}" @selected(($filters['status'] ?? '') == $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        @if ($users->isNotEmpty())
            <div>
                <label class="label">Entered by</label>
                <select name="user_id" class="input">
                    <option value="">All</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(($filters['user_id'] ?? '') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="{{ $users->isNotEmpty() ? '' : 'lg:col-span-2' }}">
            <label class="label">Search</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Description / paid to" class="input">
        </div>
        <div class="col-span-2 md:col-span-4 lg:col-span-7 flex gap-2">
            <button class="btn-primary">Filter</button>
            <a href="{{ route('expenses.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="px-6 py-4 border-b flex justify-between items-center">
            <span class="text-sm text-gray-500">{{ $expenses->total() }} records</span>
            <span class="text-sm">Total (filtered, all statuses): <strong class="text-lg text-gray-900">{{ taka($total) }}</strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Paid To</th>
                        <th>Payment</th>
                        <th>Status</th>
                        @if (auth()->user()->isAdmin())<th>Entered By</th>@endif
                        <th class="text-right">Amount</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($expenses as $e)
                        <tr>
                            <td>{{ $e->expense_date->format('d M Y') }}</td>
                            <td><span class="badge bg-indigo-50 text-indigo-700">{{ $e->category->name }}</span></td>
                            <td class="max-w-xs truncate" title="{{ $e->description }}">
                                {{ \Illuminate\Support\Str::limit($e->description, 40) ?: '—' }}
                                @if ($e->receipt_path)<span title="Has receipt">📎</span>@endif
                            </td>
                            <td>{{ $e->paid_to ?: '—' }}</td>
                            <td>{{ $e->payment_method_label }}</td>
                            <td>
                                <span class="badge {{ $e->status_badge_class }}" title="{{ $e->rejection_reason }}">{{ ucfirst($e->status) }}</span>
                                @if ($e->recurring_expense_id)<span title="Recurring bill">🔁</span>@endif
                            </td>
                            @if (auth()->user()->isAdmin())<td>{{ $e->user->name }}</td>@endif
                            <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                            <td class="text-right space-x-2">
                                <a href="{{ route('expenses.show', $e) }}" class="link">View</a>
                                @if (auth()->user()->isAdmin() || ! $e->isApproved())
                                    <a href="{{ route('expenses.edit', $e) }}" class="link">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-10 text-gray-500">No expenses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $expenses->links() }}</div>
    </div>
</x-page>
