<x-page :title="__('To Approve')" :subtitle="__('Staff expenses waiting for you. Approve them to count them, or send them back with a reason.')">
    <div x-data="{ selected: [], rejectId: null, rejectUrl: '', all: @js($expenses->pluck('id')) }"
         x-init="$watch('rejectId', v => v && setTimeout(() => { $refs.reason.value = ''; $refs.reason.focus() }, 50))">
        <div class="card overflow-hidden mb-8">
            <form method="POST" action="{{ route('approvals.bulk') }}">
                @csrf
                <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap justify-between items-center gap-3">
                    <span class="text-sm text-gray-600">
                        <strong>{{ num($expenses->count()) }}</strong> {{ __('waiting') }} · {{ __('Total') }} <strong>{{ taka($expenses->sum('amount')) }}</strong>
                    </span>
                    <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                    <button type="button" class="link text-sm lg:hidden" x-show="all.length"
                            @click="selected = selected.length === all.length ? [] : [...all]"
                            x-text="selected.length === all.length ? {{ Js::from(__('Unselect all')) }} : {{ Js::from(__('Select all')) }}">{{ __('Select all') }}</button>
                    <button class="btn-success" :disabled="selected.length === 0" :class="selected.length === 0 && 'opacity-50 cursor-not-allowed'">
                        ✓ {{ __('Approve selected') }} (<span x-text="selected.length.toLocaleString('{{ app()->getLocale() === 'bn' ? 'bn-BD' : 'en-US' }}')"></span>)
                    </button>
                </div>
            </form>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="w-8">
                                <input type="checkbox" class="rounded border-gray-300"
                                       @change="selected = $event.target.checked ? [...all] : []"
                                       :checked="all.length && selected.length === all.length">
                            </th>
                            <th>{{ __('Date') }}</th><th>{{ __('Submitted By') }}</th><th class="col-xl">{{ __('Category') }}</th><th>{{ __('Description') }}</th><th class="col-2xl">{{ __('Paid To') }}</th><th class="col-xl">{{ __('Receipt') }}</th>
                            <th class="text-right">{{ __('Amount') }}</th><th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($expenses as $e)
                            <tr>
                                <td><input type="checkbox" value="{{ $e->id }}" x-model.number="selected" class="rounded border-gray-300"></td>
                                <td>{{ $e->expense_date->localFormat('d M Y') }}</td>
                                <td class="font-medium">{{ $e->user->name }}</td>
                                <td><span class="badge bg-brand-50 text-brand-700">{{ t_name($e->category->name) }}</span></td>
                                <td class="whitespace-normal min-w-[10rem] max-w-[13rem] xl:max-w-xs">{{ $e->description ?: '—' }}</td>
                                <td>{{ $e->paid_to ?: '—' }}</td>
                                <td>
                                    @if ($e->receipt_path)
                                        <a href="{{ asset('storage/'.$e->receipt_path) }}" target="_blank" class="link">📎 {{ __('View') }}</a>
                                    @else
                                        <span class="text-gray-400">{{ __('None') }}</span>
                                    @endif
                                </td>
                                <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-2">
                                        <form method="POST" action="{{ route('approvals.approve', $e) }}">
                                            @csrf
                                            <button class="btn-success !px-3 !py-1.5">{{ __('Approve') }}</button>
                                        </form>
                                        <button type="button" class="btn-danger !px-3 !py-1.5"
                                                @click="rejectId = {{ $e->id }}; rejectUrl = '{{ route('approvals.reject', $e) }}'">{{ __('Reject') }}</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-12 text-gray-500">🎉 {{ __('Nothing waiting for approval.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Reject dialog --}}
        <div x-show="rejectId" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="rejectId = null">
            <form method="POST" :action="rejectUrl" class="card card-body w-full max-w-md space-y-4" @click.outside="rejectId = null">
                @csrf
                <h3 class="font-semibold text-lg">{{ __('Reject expense') }}</h3>
                <div>
                    <label class="label">{{ __('Reason (staff will see this)') }} *</label>
                    <textarea name="rejection_reason" rows="3" required maxlength="255" class="input" x-ref="reason"></textarea>
                    <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="rejectId = null">{{ __('Cancel') }}</button>
                    <button class="btn-danger">{{ __('Reject') }}</button>
                </div>
            </form>
        </div>
    </div>

    @if ($recent->isNotEmpty())
        <div class="card overflow-hidden">
            <h3 class="px-4 sm:px-6 py-4 border-b border-slate-100 font-semibold text-gray-800">{{ __('Recently Reviewed') }}</h3>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>{{ __('Reviewed') }}</th><th>{{ __('Submitted By') }}</th><th class="col-xl">{{ __('Category') }}</th><th>{{ __('Status') }}</th><th>{{ __('Reason') }}</th><th class="col-xl">{{ __('By') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($recent as $e)
                            <tr>
                                <td>{{ $e->approved_at?->localFormat('d M Y h:i A') }}</td>
                                <td>{{ $e->user->name }}</td>
                                <td>{{ t_name($e->category->name) }}</td>
                                <td><span class="badge {{ $e->status_badge_class }}">{{ $e->status_label }}</span></td>
                                <td class="whitespace-normal">{{ $e->rejection_reason ?: '—' }}</td>
                                <td>{{ $e->approver?->name }}</td>
                                <td class="text-right font-semibold">{{ taka($e->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-page>
