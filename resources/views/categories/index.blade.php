<x-page title="Expense Types" subtitle="Groups like Tea & Snacks or Transport. Staff choose one for every expense.">
    <x-slot name="actions">
        <a href="{{ route('categories.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Expense Type</a>
    </x-slot>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr><th>Name</th><th>Description</th><th>Status</th><th class="text-right">Entries</th><th class="text-right">Total Spent</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($categories as $c)
                    <tr>
                        <td class="font-medium">{{ $c->name }}</td>
                        <td class="whitespace-normal">{{ $c->description ?: '—' }}</td>
                        <td>
                            @if ($c->is_active)
                                <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="badge bg-gray-100 text-gray-600">Inactive</span>
                            @endif
                        </td>
                        <td class="text-right">{{ $c->expenses_count }}</td>
                        <td class="text-right font-semibold">{{ taka($c->expenses_sum_amount ?? 0) }}</td>
                        <td class="text-right">
                            <div class="flex justify-end gap-3">
                                <a href="{{ route('categories.edit', $c) }}" class="link">Edit</a>
                                @if ($c->expenses_count === 0)
                                    <form method="POST" action="{{ route('categories.destroy', $c) }}" onsubmit="return confirm('Delete this category?')">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-10 text-gray-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
</x-page>
