<x-page :title="__('Users')" :subtitle="__('People who can sign in. Staff add expenses, managers approve them, admins manage everything.')">
    <x-slot name="actions">
        <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('Add User') }}</a>
    </x-slot>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Expenses') }}</th><th class="text-right">{{ __('Total') }}</th><th></th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($users as $u)
                    <tr>
                        <td class="font-medium">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge {{ ['admin' => 'bg-purple-50 text-purple-700', 'manager' => 'bg-amber-50 text-amber-700'][$u->role] ?? 'bg-sky-50 text-sky-700' }}">{{ __(ucfirst($u->role)) }}</span></td>
                        <td>
                            @if ($u->is_active)
                                <span class="badge bg-emerald-50 text-emerald-700">{{ __('Active') }}</span>
                            @else
                                <span class="badge bg-gray-100 text-gray-600">{{ __('Inactive') }}</span>
                            @endif
                        </td>
                        <td class="text-right">{{ num($u->expenses_count) }}</td>
                        <td class="text-right font-semibold">{{ taka($u->expenses_sum_amount ?? 0) }}</td>
                        <td class="text-right"><a href="{{ route('users.edit', $u) }}" class="link">{{ __('Edit') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
</x-page>
