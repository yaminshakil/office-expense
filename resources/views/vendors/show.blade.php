<x-page :title="$vendor->name">
    <x-slot name="actions">
        <a href="{{ route('vendors.edit', $vendor) }}" class="btn-secondary">{{ __('Edit') }}</a>
        <a href="{{ route('reports.index', ['vendor_id' => $vendor->id, 'from' => now()->startOfYear()->toDateString(), 'to' => now()->toDateString()]) }}" class="btn-secondary">{{ __('Report') }}</a>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <x-stat-card :label="__('Total Paid')" :value="taka($stats['total'])" color="indigo" />
        <x-stat-card :label="__('This Year')" :value="taka($stats['year'])" color="emerald" />
        <x-stat-card :label="__('Payments')" :value="num($stats['count'])" color="sky" />
        <x-stat-card :label="__('Last Paid')" :value="$stats['last'] ? \Illuminate\Support\Carbon::parse($stats['last'])->localFormat('d M Y') : '—'" color="amber" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="card card-body text-sm space-y-2">
            <h3 class="font-semibold text-base mb-2">{{ __('Details') }}</h3>
            <div><span class="text-gray-500">{{ __('Contact:') }}</span> {{ $vendor->contact_person ?: '—' }}</div>
            <div><span class="text-gray-500">{{ __('Phone:') }}</span>
                @if ($vendor->phone)<a href="tel:{{ $vendor->phone }}" class="link">{{ $vendor->phone }}</a>@else — @endif</div>
            <div><span class="text-gray-500">{{ __('Email:') }}</span>
                @if ($vendor->email)<a href="mailto:{{ $vendor->email }}" class="link">{{ $vendor->email }}</a>@else — @endif</div>
            <div><span class="text-gray-500">{{ __('Address:') }}</span> {{ $vendor->address ?: '—' }}</div>
            @if ($vendor->note)<div class="whitespace-pre-line text-gray-600 pt-2 border-t">{{ $vendor->note }}</div>@endif
        </div>
        <div class="card card-body lg:col-span-2">
            <h3 class="font-semibold mb-3">{{ __('Spent by Category') }}</h3>
            @forelse ($byCategory as $name => $total)
                <div class="flex justify-between text-sm py-1 border-b border-gray-50">
                    <span>{{ t_name($name) }}</span><span class="font-semibold">{{ taka($total) }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('No approved payments yet.') }}</p>
            @endforelse
        </div>
    </div>

    <div class="card overflow-hidden">
        <h3 class="px-4 sm:px-6 py-4 border-b border-slate-100 font-semibold">{{ __('Payments') }}</h3>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Category') }}</th><th>{{ __('Description') }}</th><th class="col-xl">{{ __('By') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($expenses as $e)
                        <tr class="cursor-pointer" onclick="location='{{ route('expenses.show', $e) }}'">
                            <td>{{ $e->expense_date->localFormat('d M Y') }}</td>
                            <td>{{ t_name($e->category->name) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($e->description, 50) ?: '—' }}</td>
                            <td>{{ $e->user->name }}</td>
                            <td><span class="badge {{ $e->status_badge_class }}">{{ $e->status_label }}</span></td>
                            <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-10 text-gray-500">{{ __('No payments yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 sm:px-6 py-4">{{ $expenses->links() }}</div>
    </div>
</x-page>
