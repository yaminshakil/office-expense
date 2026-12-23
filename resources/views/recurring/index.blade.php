<x-page :title="__('Regular Bills')" :subtitle="__('Bills that come again and again, like rent or internet. You get a reminder when one is due.')">
    <x-slot name="actions">
        <a href="{{ route('recurring.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('Add Regular Bill') }}</a>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-stat-card :label="__('Active Bills')" :value="num($items->where('is_active', true)->count())" color="indigo" />
        <x-stat-card :label="__('Monthly Commitment (approx.)')" :value="taka($monthly)" color="amber" />
        <x-stat-card :label="__('Due / Overdue Now')" :value="num($items->filter(fn ($i) => $i->is_active && $i->next_due_date->lte(today()))->count())" color="rose" />
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr><th>{{ __('Title') }}</th><th class="col-xl">{{ __('Category') }}</th><th class="col-xl">{{ __('Frequency') }}</th><th>{{ __('Next Due') }}</th><th class="col-2xl">{{ __('Mode') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Amount') }}</th><th class="text-right">{{ __('Action') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $i)
                        @php $due = $i->is_active && $i->next_due_date->lte(today()); @endphp
                        <tr class="{{ $due ? 'bg-amber-50/50' : '' }}">
                            <td>
                                <div class="font-medium">{{ $i->title }}</div>
                                <div class="text-xs text-gray-400">{{ $i->paid_to }} · {{ __(':count paid', ['count' => num($i->expenses_count)]) }}</div>
                            </td>
                            <td>{{ t_name($i->category->name) }}</td>
                            <td>{{ $i->frequency_label }}</td>
                            <td>
                                @if ($i->is_active)
                                    {{ $i->next_due_date->localFormat('d M Y') }}
                                    @if ($i->isOverdue())
                                        <span class="badge bg-red-50 text-red-700">{{ __('Overdue') }}</span>
                                    @elseif ($due)
                                        <span class="badge bg-amber-50 text-amber-700">{{ __('Due today') }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $i->auto_create ? __('Auto') : __('Manual') }}</td>
                            <td>
                                @if ($i->is_active)
                                    <span class="badge bg-emerald-50 text-emerald-700">{{ __('Active') }}</span>
                                @else
                                    <span class="badge bg-gray-100 text-gray-600">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="text-right font-semibold">{{ taka($i->amount) }}</td>
                            <td class="text-right">
                                <div class="flex justify-end items-center gap-3">
                                    @if ($i->is_active)
                                        <form method="POST" action="{{ route('recurring.pay', $i) }}"
                                              onsubmit="return confirm({{ Js::from(__('Record :amount for :title dated :date?', ['amount' => taka($i->amount), 'title' => $i->title, 'date' => $i->next_due_date->localFormat('d M Y')])) }})">
                                            @csrf
                                            <button class="btn-success !px-3 !py-1.5">{{ __('Pay now') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('recurring.skip', $i) }}" onsubmit="return confirm({{ Js::from(__('Skip this due date?')) }})">
                                            @csrf
                                            <button class="text-gray-500 hover:text-gray-800 font-medium">{{ __('Skip') }}</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('recurring.edit', $i) }}" class="link">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('recurring.destroy', $i) }}" onsubmit="return confirm({{ Js::from(__('Delete this regular bill? Past expenses are kept.')) }})">
                                        @csrf @method('DELETE')
                                        <button class="text-red-600 hover:text-red-800 font-medium">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-10 text-gray-500">{{ __('No recurring expenses. Add rent, internet, salary etc.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-4 text-xs text-gray-500">
        <strong>{{ __('Auto') }}:</strong> {{ __('recorded automatically on the due date (approved).') }}
        <strong>{{ __('Manual') }}:</strong> {{ __('shown on the dashboard until you press "Pay now" or "Skip".') }}
    </p>
</x-page>
