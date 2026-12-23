@props(['changes'])

@php
    // Readable values for a few known fields.
    $fmt = function ($key, $value) {
        if ($value === null || $value === '') return '—';
        if (in_array($key, ['amount'])) return taka($value);
        if (in_array($key, ['is_active', 'auto_create'])) return $value ? __('Yes') : __('No');
        if ($key === 'category_id') return t_name(\App\Models\Category::find($value)?->name ?? "#{$value}");
        if ($key === 'status') return __(\App\Models\Expense::STATUSES[$value] ?? $value);
        if ($key === 'payment_method') return __(\App\Models\Expense::PAYMENT_METHODS[$value] ?? $value);
        if ($key === 'frequency') return __(\App\Models\RecurringExpense::FREQUENCIES[$value] ?? $value);
        if ($key === 'role') return __(\App\Models\User::ROLES[$value] ?? $value);
        if ($key === 'vendor_id') return \App\Models\Vendor::find($value)?->name ?? "#{$value}";
        if (in_array($key, ['user_id', 'approved_by'])) return \App\Models\User::find($value)?->name ?? "#{$value}";
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}( 00:00:00)?$/', $value)) return \Illuminate\Support\Carbon::parse($value)->localFormat('d M Y');
        return \Illuminate\Support\Str::limit(is_scalar($value) ? (string) $value : json_encode($value), 80);
    };
@endphp

@if (! empty($changes))
    <dl {{ $attributes->merge(['class' => 'text-xs grid grid-cols-[auto,1fr] gap-x-3 gap-y-0.5']) }}>
        @foreach ($changes as $key => $c)
            <dt class="text-gray-500">{{ t_name(str_replace('_', ' ', \Illuminate\Support\Str::replaceLast('_id', '', $key))) }}</dt>
            <dd class="text-gray-800">
                @if (($c['old'] ?? null) !== null)
                    <span class="line-through text-red-600">{{ $fmt($key, $c['old']) }}</span> →
                @endif
                <span class="text-emerald-700">{{ $fmt($key, $c['new'] ?? null) }}</span>
            </dd>
        @endforeach
    </dl>
@endif
