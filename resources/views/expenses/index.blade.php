<x-page title="Expenses">
    <x-slot name="actions">
        <a href="{{ route('expenses.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Expense</a>
    </x-slot>

    <x-filters grid="grid-cols-2 sm:grid-cols-3 xl:grid-cols-4" :reset="route('expenses.index')">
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
        <div class="col-span-2 sm:col-span-1 {{ $users->isNotEmpty() ? 'xl:col-span-2' : 'xl:col-span-3' }}">
            <label class="label">Search</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Description / paid to" class="input">
        </div>
    </x-filters>

    <div class="card overflow-hidden">
        <div class="card-header">
            <span class="text-sm text-slate-500">{{ $expenses->total() }} records</span>
            <span class="text-sm text-slate-600">Total <span class="hidden sm:inline">(all statuses)</span>: <strong class="text-base sm:text-lg text-slate-900">{{ taka($total) }}</strong></span>
        </div>

        {{-- Phone: card list --}}
        <ul class="divide-y divide-slate-100 md:hidden">
            @forelse ($expenses as $e)
                <li>
                    <a href="{{ route('expenses.show', $e) }}" class="flex items-start gap-3 px-4 py-3.5 active:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="truncate font-medium text-slate-900">{{ $e->description ?: $e->category->name }}</span>
                                @if ($e->receipt_path)<x-icon name="paperclip" class="h-3.5 w-3.5 shrink-0 text-slate-400" />@endif
                                @if ($e->recurring_expense_id)<x-icon name="repeat" class="h-3.5 w-3.5 shrink-0 text-slate-400" />@endif
                            </div>
                            <div class="mt-0.5 truncate text-xs text-slate-500">
                                {{ $e->expense_date->format('d M Y') }} · {{ $e->category->name }}{{ $e->paid_to ? ' · '.$e->paid_to : '' }}
                                @if (auth()->user()->isAdmin()) · {{ $e->user->name }}@endif
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <div class="font-semibold text-slate-900">{{ taka($e->amount) }}</div>
                            <span class="badge mt-1 {{ $e->status_badge_class }}">{{ ucfirst($e->status) }}</span>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-slate-500">No expenses found.</li>
            @endforelse
        </ul>

        {{-- Tablet & desktop: table --}}
        <div class="hidden overflow-x-auto md:block">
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
                            <td><span class="badge bg-brand-50 text-brand-700">{{ $e->category->name }}</span></td>
                            <td class="max-w-xs truncate" title="{{ $e->description }}">
                                {{ \Illuminate\Support\Str::limit($e->description, 40) ?: '—' }}
                                @if ($e->receipt_path)<x-icon name="paperclip" class="inline h-3.5 w-3.5 text-slate-400" />@endif
                            </td>
                            <td>{{ $e->paid_to ?: '—' }}</td>
                            <td>{{ $e->payment_method_label }}</td>
                            <td>
                                <span class="badge {{ $e->status_badge_class }}" title="{{ $e->rejection_reason }}">{{ ucfirst($e->status) }}</span>
                                @if ($e->recurring_expense_id)<x-icon name="repeat" class="inline h-3.5 w-3.5 text-slate-400" />@endif
                            </td>
                            @if (auth()->user()->isAdmin())<td>{{ $e->user->name }}</td>@endif
                            <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('expenses.show', $e) }}" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-700" title="View"><x-icon name="eye" class="h-4 w-4" /></a>
                                    @if (auth()->user()->isAdmin() || ! $e->isApproved())
                                        <a href="{{ route('expenses.edit', $e) }}" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-700" title="Edit"><x-icon name="edit" class="h-4 w-4" /></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-10 text-gray-500">No expenses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 sm:px-6">{{ $expenses->links() }}</div>
    </div>
</x-page>
