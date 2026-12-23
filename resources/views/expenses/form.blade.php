<x-page :title="$expense->exists ? __('Edit Expense') : __('Add Expense')">
    @php
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $date = old('expense_date', $expense->expense_date?->toDateString() ?? $today);
        $categoryId = (string) old('category_id', $expense->category_id);
        $method = old('payment_method', $expense->payment_method ?? 'cash');
    @endphp

    <div class="mx-auto max-w-2xl">
        @if ($expense->isRejected())
            <div class="mb-4 flex gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <x-icon name="alert" class="h-5 w-5 shrink-0" />
                <div>
                    <div class="font-semibold">{{ __('This expense was not approved') }}</div>
                    <div>{{ __('Reason') }}: {{ $expense->rejection_reason }}</div>
                    <div class="mt-1 text-red-700">{{ __('Fix it below and press "Send again".') }}</div>
                </div>
            </div>
        @elseif (! auth()->user()->isAdmin())
            <div class="mb-4 flex gap-3 rounded-xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-900">
                <x-icon name="clock" class="h-5 w-5 shrink-0 text-brand-600" />
                <div>{{ __('This expense will be checked first. It is counted after it is approved.') }}</div>
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data"
              action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}"
              class="card divide-y divide-slate-100"
              x-data="{ date: '{{ $date }}', fileName: '' }">
            @csrf
            @if ($expense->exists) @method('PUT') @endif

            {{-- 1. Amount --}}
            <div class="p-4 sm:p-6">
                <label for="amount" class="label text-base">{{ __('How much did you spend?') }}</label>
                <div class="relative mt-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-2xl font-semibold text-slate-400">৳</span>
                    <input id="amount" type="number" step="0.01" min="0.01" name="amount" required inputmode="decimal"
                           @unless ($expense->exists) autofocus @endunless placeholder="0"
                           value="{{ old('amount', $expense->amount) }}"
                           class="input !py-3 !pl-11 !text-2xl font-semibold">
                </div>
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>

            {{-- 2. What for --}}
            <div class="p-4 sm:p-6">
                <label for="description" class="label text-base">{{ __('What was it for?') }}</label>
                <textarea id="description" name="description" rows="2" class="input mt-1"
                          placeholder="{{ __('Example: Tea and biscuits for the client meeting') }}">{{ old('description', $expense->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </div>

            {{-- 3. Category --}}
            <fieldset class="p-4 sm:p-6">
                <legend class="label text-base">{{ __('Type of expense') }}</legend>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($categories as $c)
                        <label class="cursor-pointer">
                            <input type="radio" name="category_id" value="{{ $c->id }}" class="peer sr-only" required
                                   @checked($categoryId === (string) $c->id)>
                            <span class="flex h-full items-center rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:border-brand-400
                                         peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                {{ t_name($c->name) }}
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
            </fieldset>

            {{-- 4. Date --}}
            <div class="p-4 sm:p-6">
                <label for="expense_date" class="label text-base">{{ __('When?') }}</label>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <button type="button" @click="date = '{{ $today }}'"
                            :class="date === '{{ $today }}' ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-slate-700 border-slate-300'"
                            class="rounded-lg border px-4 py-2 text-sm font-medium">{{ __('Today') }}</button>
                    <button type="button" @click="date = '{{ $yesterday }}'"
                            :class="date === '{{ $yesterday }}' ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-slate-700 border-slate-300'"
                            class="rounded-lg border px-4 py-2 text-sm font-medium">{{ __('Yesterday') }}</button>
                    <input id="expense_date" type="date" name="expense_date" required max="{{ $today }}" x-model="date"
                           value="{{ $date }}" class="input !w-auto">
                </div>
                <x-input-error :messages="$errors->get('expense_date')" class="mt-1" />
            </div>

            {{-- 5. Payment method --}}
            <fieldset class="p-4 sm:p-6">
                <legend class="label text-base">{{ __('How did you pay?') }}</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $k => $v)
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="{{ $k }}" class="peer sr-only" required @checked($method === $k)>
                            <span class="block rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:border-brand-400
                                         peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                {{ __($v) }}
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('payment_method')" class="mt-1" />
            </fieldset>

            {{-- 6. Paid to --}}
            <div class="p-4 sm:p-6">
                <label class="label text-base">{{ __('Who did you pay?') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                <div class="mt-1"><x-vendor-input :value="old('paid_to', $expense->paid_to)" /></div>
                <x-input-error :messages="$errors->get('paid_to')" class="mt-1" />
            </div>

            {{-- 7. Receipt --}}
            <div class="p-4 sm:p-6">
                <span class="label text-base">{{ __('Receipt') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></span>
                <label class="mt-1 flex cursor-pointer items-center gap-3 rounded-lg border-2 border-dashed border-slate-300 px-4 py-4 text-sm text-slate-600 hover:border-brand-400 hover:bg-slate-50">
                    <x-icon name="paperclip" class="h-6 w-6 shrink-0 text-slate-400" />
                    <span class="min-w-0">
                        <span class="block font-medium text-slate-800 truncate" x-text="fileName || {{ Js::from(__('Take a photo or choose a file')) }}">{{ __('Take a photo or choose a file') }}</span>
                        <span class="block text-xs text-slate-500">{{ __('Photo or PDF, up to 5 MB') }}</span>
                    </span>
                    <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only"
                           @change="fileName = $event.target.files[0]?.name || ''">
                </label>
                <x-input-error :messages="$errors->get('receipt')" class="mt-1" />
                @if ($expense->receipt_path)
                    <div class="mt-2 flex items-center gap-4 text-sm">
                        <a href="{{ asset('storage/'.$expense->receipt_path) }}" target="_blank" class="link">{{ __('See current receipt') }}</a>
                        <label class="flex items-center gap-1 text-red-600">
                            <input type="checkbox" name="remove_receipt" value="1" class="rounded border-slate-300"> {{ __('Remove it') }}
                        </label>
                    </div>
                @endif
            </div>

            {{-- Buttons --}}
            <div class="flex flex-col gap-2 bg-slate-50 p-4 sm:flex-row sm:p-6 rounded-b-xl">
                <button class="btn-primary !py-3 !text-base sm:flex-1">
                    <x-icon name="check" class="h-5 w-5" />
                    {{ $expense->isRejected() && ! auth()->user()->isAdmin() ? __('Send again') : ($expense->exists ? __('Save changes') : __('Save expense')) }}
                </button>
                @unless ($expense->exists)
                    <button name="add_another" value="1" class="btn-secondary !py-3">{{ __('Save and add another') }}</button>
                @endunless
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('expenses.index') }}" class="btn-secondary !py-3 sm:!px-6">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-page>
