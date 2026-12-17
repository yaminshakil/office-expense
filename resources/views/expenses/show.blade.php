<x-page title="Expense Details">
    <x-slot name="actions">
        @if (auth()->user()->isAdmin() && $expense->isPending())
            <form method="POST" action="{{ route('approvals.approve', $expense) }}">
                @csrf
                <button class="btn-success">✓ Approve</button>
            </form>
            <a href="{{ route('approvals.index') }}" class="btn-secondary">Review in Approvals</a>
        @endif
        @if (auth()->user()->isAdmin() || ! $expense->isApproved())
            <a href="{{ route('expenses.edit', $expense) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense?')">
                @csrf @method('DELETE')
                <button class="btn-danger">Delete</button>
            </form>
        @endif
    </x-slot>

    @if ($expense->isRejected())
        <div class="mb-6 border border-red-200 bg-red-50 text-red-800 rounded-md px-4 py-3 text-sm">
            <strong>Not approved</strong> by {{ $expense->approver?->name }} on {{ $expense->approved_at?->format('d M Y') }}.
            Reason: {{ $expense->rejection_reason }}
            @unless (auth()->user()->isAdmin())
                <br>Press <strong>Edit</strong>, fix it, and it will be sent to the admin again.
            @endunless
        </div>
    @elseif ($expense->isPending())
        <div class="mb-6 border border-amber-200 bg-amber-50 text-amber-800 rounded-md px-4 py-3 text-sm">
            Waiting for an admin to approve. It is not counted in the totals yet.
        </div>
    @endif

    <div class="grid md:grid-cols-3 gap-6">
        <div class="card card-body md:col-span-2">
            <dl class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                <div><dt class="text-gray-500">Date</dt><dd class="font-medium">{{ $expense->expense_date->format('d M Y') }}</dd></div>
                <div><dt class="text-gray-500">Amount</dt><dd class="text-xl font-bold">{{ taka($expense->amount) }}</dd></div>
                <div><dt class="text-gray-500">Category</dt><dd class="font-medium">{{ $expense->category->name }}</dd></div>
                <div><dt class="text-gray-500">Payment Method</dt><dd class="font-medium">{{ $expense->payment_method_label }}</dd></div>
                <div><dt class="text-gray-500">Paid To</dt><dd class="font-medium">
                    @if ($expense->vendor && auth()->user()->isAdmin())
                        <a href="{{ route('vendors.show', $expense->vendor) }}" class="link">{{ $expense->paid_to }}</a>
                    @else
                        {{ $expense->paid_to ?: '—' }}
                    @endif
                </dd></div>
                <div><dt class="text-gray-500">Entered By</dt><dd class="font-medium">{{ $expense->user->name }}</dd></div>
                <div>
                    <dt class="text-gray-500">Status</dt>
                    <dd><span class="badge {{ $expense->status_badge_class }}">{{ $expense->status_label }}</span></dd>
                </div>
                <div>
                    <dt class="text-gray-500">{{ $expense->isRejected() ? 'Rejected By' : 'Approved By' }}</dt>
                    <dd class="font-medium">
                        {{ $expense->approver?->name ?? '—' }}
                        @if ($expense->approved_at)<span class="text-xs text-gray-400">{{ $expense->approved_at->format('d M Y h:i A') }}</span>@endif
                    </dd>
                </div>
                @if ($expense->recurringExpense)
                    <div class="col-span-2"><dt class="text-gray-500">Recurring Bill</dt><dd class="font-medium">🔁 {{ $expense->recurringExpense->title }}</dd></div>
                @endif
                <div class="col-span-2"><dt class="text-gray-500">Description</dt><dd class="whitespace-pre-line">{{ $expense->description ?: '—' }}</dd></div>
                <div class="col-span-2 text-xs text-gray-400">
                    Created {{ $expense->created_at->format('d M Y h:i A') }} · Updated {{ $expense->updated_at->format('d M Y h:i A') }}
                </div>
            </dl>
        </div>
        <div class="card card-body">
            <h3 class="font-semibold mb-3">Receipt</h3>
            @if ($expense->receipt_path)
                @if (\Illuminate\Support\Str::endsWith(strtolower($expense->receipt_path), '.pdf'))
                    <a href="{{ asset('storage/'.$expense->receipt_path) }}" target="_blank" class="btn-secondary w-full">Open PDF</a>
                @else
                    <a href="{{ asset('storage/'.$expense->receipt_path) }}" target="_blank">
                        <img src="{{ asset('storage/'.$expense->receipt_path) }}" alt="Receipt" class="rounded border w-full">
                    </a>
                @endif
            @else
                <p class="text-sm text-gray-500">No receipt uploaded.</p>
            @endif
        </div>
    </div>
    @if ($history->isNotEmpty())
        <div class="card card-body mt-6">
            <h3 class="font-semibold mb-4">History</h3>
            <ol class="relative border-s border-gray-200 ms-2 space-y-5">
                @foreach ($history as $h)
                    <li class="ms-5">
                        <span class="absolute -start-1.5 mt-1.5 h-3 w-3 rounded-full border-2 border-white {{ str_contains($h->action_badge_class, 'red') ? 'bg-red-500' : (str_contains($h->action_badge_class, 'emerald') ? 'bg-emerald-500' : 'bg-sky-500') }}"></span>
                        <div class="text-sm">
                            <span class="font-medium">{{ ucfirst($h->action) }}</span> by {{ $h->user?->name ?? 'System' }}
                            <span class="text-xs text-gray-400">· {{ $h->created_at->format('d M Y h:i A') }}</span>
                        </div>
                        @if ($h->action !== 'created')
                            <x-activity-changes :changes="$h->changes" class="mt-1" />
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    <div class="mt-6"><a href="{{ route('expenses.index') }}" class="link">&larr; Back to list</a></div>
</x-page>
