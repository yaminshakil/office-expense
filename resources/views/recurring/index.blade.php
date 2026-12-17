<x-page title="Regular Bills" subtitle="Bills that come again and again, like rent or internet. You get a reminder when one is due.">
    <x-slot name="actions">
        <a href="{{ route('recurring.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Regular Bill</a>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-stat-card label="Active Bills" :value="$items->where('is_active', true)->count()" color="indigo" />
        <x-stat-card label="Monthly Commitment (approx.)" :value="taka($monthly)" color="amber" />
        <x-stat-card label="Due / Overdue Now" :value="$items->filter(fn ($i) => $i->is_active && $i->next_due_date->lte(today()))->count()" color="rose" />
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr><th>Title</th><th class="col-xl">Category</th><th class="col-xl">Frequency</th><th>Next Due</th><th class="col-2xl">Mode</th><th>Status</th><th class="text-right">Amount</th><th class="text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $i)
                        @php $due = $i->is_active && $i->next_due_date->lte(today()); @endphp
                        <tr class="{{ $due ? 'bg-amber-50/50' : '' }}">
                            <td>
                                <div class="font-medium">{{ $i->title }}</div>
                                <div class="text-xs text-gray-400">{{ $i->paid_to }} · {{ $i->expenses_count }} paid</div>
                            </td>
                            <td>{{ $i->category->name }}</td>
                            <td>{{ $i->frequency_label }}</td>
                            <td>
                                @if ($i->is_active)
                                    {{ $i->next_due_date->format('d M Y') }}
                                    @if ($i->isOverdue())
                                        <span class="badge bg-red-50 text-red-700">Overdue</span>
                                    @elseif ($due)
                                        <span class="badge bg-amber-50 text-amber-700">Due today</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $i->auto_create ? 'Auto' : 'Manual' }}</td>
                            <td>
                                @if ($i->is_active)
                                    <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                                @else
                                    <span class="badge bg-gray-100 text-gray-600">Inactive</span>
                                @endif
                            </td>
                            <td class="text-right font-semibold">{{ taka($i->amount) }}</td>
                            <td class="text-right">
                                <div class="flex justify-end items-center gap-3">
                                    @if ($i->is_active)
                                        <form method="POST" action="{{ route('recurring.pay', $i) }}"
                                              onsubmit="return confirm('Record {{ taka($i->amount) }} for {{ addslashes($i->title) }} dated {{ $i->next_due_date->format('d M Y') }}?')">
                                            @csrf
                                            <button class="btn-success !px-3 !py-1.5">Pay now</button>
                                        </form>
                                        <form method="POST" action="{{ route('recurring.skip', $i) }}" onsubmit="return confirm('Skip this due date?')">
                                            @csrf
                                            <button class="text-gray-500 hover:text-gray-800 font-medium">Skip</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('recurring.edit', $i) }}" class="link">Edit</a>
                                    <form method="POST" action="{{ route('recurring.destroy', $i) }}" onsubmit="return confirm('Delete this recurring expense? Past expenses are kept.')">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-10 text-gray-500">No recurring expenses. Add rent, internet, salary etc.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-4 text-xs text-gray-500">
        <strong>Auto</strong> bills are recorded automatically on their due date (approved). <strong>Manual</strong> bills show on the dashboard until you press <em>Pay now</em> or <em>Skip</em>.
    </p>
</x-page>
