<x-page :title="auth()->user()->isAdmin() ? __('Expenses') : __('My Expenses')" :subtitle="__('Every expense entered. Tap one to see details.')">
    <x-slot name="actions">
        <a href="{{ route('expenses.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('Add Expense') }}</a>
    </x-slot>

    <x-filters grid="grid-cols-2 sm:grid-cols-3 xl:grid-cols-4" :reset="route('expenses.index')">
        <div>
            <label class="label">{{ __('From') }}</label>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input">
        </div>
        <div>
            <label class="label">{{ __('To') }}</label>
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input">
        </div>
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
            <label class="label">{{ __('Status') }}</label>
            <select name="status" class="input">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Models\Expense::STATUSES as $k => $v)
                    <option value="{{ $k }}" @selected(($filters['status'] ?? '') == $k)>{{ __($v) }}</option>
                @endforeach
            </select>
        </div>
        @if ($users->isNotEmpty())
            <div>
                <label class="label">{{ __('Entered by') }}</label>
                <select name="user_id" class="input">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(($filters['user_id'] ?? '') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-span-2 sm:col-span-1 {{ $users->isNotEmpty() ? 'xl:col-span-2' : 'xl:col-span-3' }}">
            <label class="label">{{ __('Search') }}</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Description / paid to') }}" class="input">
        </div>
    </x-filters>

    <div class="card overflow-hidden">
        <div class="card-header">
            <span class="text-sm text-slate-500">{{ __(':count records', ['count' => num($expenses->total())]) }}</span>
            <span class="text-sm text-slate-600">{{ __('Total') }} <span class="hidden sm:inline">{{ __('(all statuses)') }}</span>: <strong class="text-base sm:text-lg text-slate-900">{{ taka($total) }}</strong></span>
        </div>

        {{-- Phone: card list --}}
        <x-expense-cards :expenses="$expenses" class="lg:hidden" />

        {{-- Tablet & desktop: table --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th class="col-2xl">{{ __('Paid To') }}</th>
                        <th class="col-2xl">{{ __('Payment') }}</th>
                        <th>{{ __('Status') }}</th>
                        @if (auth()->user()->isAdmin())<th class="col-xl">{{ __('Entered By') }}</th>@endif
                        <th class="text-right">{{ __('Amount') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($expenses as $e)
                        <tr>
                            <td>{{ $e->expense_date->localFormat('d M Y') }}</td>
                            <td><span class="badge bg-brand-50 text-brand-700">{{ t_name($e->category->name) }}</span></td>
                            <td class="max-w-[11rem] xl:max-w-xs truncate" title="{{ $e->description }}">
                                {{ \Illuminate\Support\Str::limit($e->description, 40) ?: '—' }}
                                @if ($e->receipt_path)<x-icon name="paperclip" class="inline h-3.5 w-3.5 text-slate-400" />@endif
                            </td>
                            <td>{{ $e->paid_to ?: '—' }}</td>
                            <td>{{ $e->payment_method_label }}</td>
                            <td>
                                <span class="badge {{ $e->status_badge_class }}" title="{{ $e->rejection_reason }}">{{ $e->status_label }}</span>
                                @if ($e->recurring_expense_id)<x-icon name="repeat" class="inline h-3.5 w-3.5 text-slate-400" />@endif
                            </td>
                            @if (auth()->user()->isAdmin())<td>{{ $e->user->name }}</td>@endif
                            <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('expenses.show', $e) }}" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-700" title="{{ __('View') }}"><x-icon name="eye" class="h-4 w-4" /></a>
                                    @if (auth()->user()->isAdmin() || ! $e->isApproved())
                                        <a href="{{ route('expenses.edit', $e) }}" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-700" title="{{ __('Edit') }}"><x-icon name="edit" class="h-4 w-4" /></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-10 text-gray-500">{{ __('No expenses found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 sm:px-6">{{ $expenses->links() }}</div>
    </div>
</x-page>
