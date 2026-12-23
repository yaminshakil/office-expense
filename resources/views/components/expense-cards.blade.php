@props(['expenses', 'empty' => 'No expenses found.'])

{{-- Expense list as tappable cards (used on phones). --}}
<ul {{ $attributes->merge(['class' => 'divide-y divide-slate-100']) }}>
    @forelse ($expenses as $e)
        <li>
            <a href="{{ route('expenses.show', $e) }}" class="flex items-start gap-3 px-4 py-3.5 active:bg-slate-50">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="truncate font-medium text-slate-900">{{ $e->description ?: t_name($e->category->name) }}</span>
                        @if ($e->receipt_path)<x-icon name="paperclip" class="h-3.5 w-3.5 shrink-0 text-slate-400" />@endif
                        @if ($e->recurring_expense_id)<x-icon name="repeat" class="h-3.5 w-3.5 shrink-0 text-slate-400" />@endif
                    </div>
                    <div class="mt-0.5 truncate text-xs text-slate-500">
                        {{ $e->expense_date->localFormat('d M Y') }} · {{ t_name($e->category->name) }}{{ $e->paid_to ? ' · '.$e->paid_to : '' }}
                        @if (auth()->user()->canManage()) · {{ $e->user->name }}@endif
                    </div>
                </div>
                <div class="shrink-0 text-right">
                    <div class="font-semibold text-slate-900">{{ taka($e->amount) }}</div>
                    <span class="badge mt-1 {{ $e->status_badge_class }}">{{ $e->status_label }}</span>
                </div>
            </a>
        </li>
    @empty
        <li class="px-4 py-10 text-center text-sm text-slate-500">{{ $empty }}</li>
    @endforelse
</ul>
