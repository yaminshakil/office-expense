<x-page title="Users" subtitle="People who can sign in. Staff add expenses; admins approve and manage everything.">
    <x-slot name="actions">
        <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add User</a>
    </x-slot>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-right">Expenses</th><th class="text-right">Total</th><th></th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($users as $u)
                    <tr>
                        <td class="font-medium">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge {{ $u->isAdmin() ? 'bg-purple-50 text-purple-700' : 'bg-sky-50 text-sky-700' }}">{{ ucfirst($u->role) }}</span></td>
                        <td>
                            @if ($u->is_active)
                                <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="badge bg-gray-100 text-gray-600">Inactive</span>
                            @endif
                        </td>
                        <td class="text-right">{{ $u->expenses_count }}</td>
                        <td class="text-right font-semibold">{{ taka($u->expenses_sum_amount ?? 0) }}</td>
                        <td class="text-right"><a href="{{ route('users.edit', $u) }}" class="link">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
</x-page>
