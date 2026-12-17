<x-page title="Shops & Vendors" subtitle="Places and people the office pays. Pick one when adding an expense.">
    <x-slot name="actions">
        <a href="{{ route('vendors.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Vendor</a>
    </x-slot>

    <form method="GET" class="card card-body mb-6 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[12rem]">
            <label class="label">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, phone or contact" class="input">
        </div>
        <button class="btn-primary">Search</button>
        <a href="{{ route('vendors.index') }}" class="btn-secondary">Reset</a>
    </form>

    <div class="card overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Vendor</th><th class="col-xl">Contact</th><th class="col-xl">Phone</th><th>Status</th><th class="text-right">Payments</th><th>Last Paid</th><th class="text-right">Total Paid</th><th></th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($vendors as $v)
                        <tr>
                            <td><a href="{{ route('vendors.show', $v) }}" class="link">{{ $v->name }}</a></td>
                            <td>{{ $v->contact_person ?: '—' }}</td>
                            <td>{{ $v->phone ?: '—' }}</td>
                            <td>
                                @if ($v->is_active)
                                    <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                                @else
                                    <span class="badge bg-gray-100 text-gray-600">Inactive</span>
                                @endif
                            </td>
                            <td class="text-right">{{ $v->expenses_count }}</td>
                            <td>{{ $v->expenses_max_expense_date ? \Illuminate\Support\Carbon::parse($v->expenses_max_expense_date)->format('d M Y') : '—' }}</td>
                            <td class="text-right font-semibold">{{ taka($v->expenses_sum_amount ?? 0) }}</td>
                            <td class="text-right"><a href="{{ route('vendors.edit', $v) }}" class="link">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-10 text-gray-500">No vendors found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($unlinked->isNotEmpty())
        <div class="card overflow-hidden">
            <h3 class="px-4 sm:px-6 py-4 border-b border-slate-100 font-semibold text-gray-800">Payees not yet saved as vendors</h3>
            <table class="table">
                <tbody class="divide-y divide-gray-100">
                    @foreach ($unlinked as $u)
                        <tr>
                            <td>{{ $u->paid_to }} <span class="text-xs text-gray-400">({{ $u->c }})</span></td>
                            <td class="text-right font-semibold">{{ taka($u->s) }}</td>
                            <td class="text-right"><a href="{{ route('vendors.create', ['name' => $u->paid_to]) }}" class="link">+ Save as vendor</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-page>
