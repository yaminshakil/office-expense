<x-page :title="$item->exists ? 'Edit Regular Bill' : 'Add Regular Bill'">
    <div class="card card-body max-w-3xl">
        <form method="POST" action="{{ $item->exists ? route('recurring.update', $item) : route('recurring.store') }}"
              class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf
            @if ($item->exists) @method('PUT') @endif

            <div class="md:col-span-2">
                <label class="label">Title *</label>
                <input type="text" name="title" class="input" required placeholder="e.g. Office Rent, Internet Bill"
                       value="{{ old('title', $item->title) }}">
                <x-input-error :messages="$errors->get('title')" class="mt-1" />
            </div>
            <div>
                <label class="label">Amount (৳) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" class="input" required value="{{ old('amount', $item->amount) }}">
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>
            <div>
                <label class="label">Category *</label>
                <select name="category_id" class="input" required>
                    <option value="">-- Select --</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $item->category_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
            </div>
            <div>
                <label class="label">Frequency *</label>
                <select name="frequency" class="input" required>
                    @foreach (\App\Models\RecurringExpense::FREQUENCIES as $k => $v)
                        <option value="{{ $k }}" @selected(old('frequency', $item->frequency) == $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Payment Method *</label>
                <select name="payment_method" class="input" required>
                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $k => $v)
                        <option value="{{ $k }}" @selected(old('payment_method', $item->payment_method) == $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Start / First Due Date *</label>
                <input type="date" name="start_date" class="input" required value="{{ old('start_date', $item->start_date?->toDateString()) }}">
                <p class="text-xs text-gray-500 mt-1">Monthly bills repeat on this day of the month.</p>
                <x-input-error :messages="$errors->get('start_date')" class="mt-1" />
            </div>
            <div>
                <label class="label">End Date (optional)</label>
                <input type="date" name="end_date" class="input" value="{{ old('end_date', $item->end_date?->toDateString()) }}">
                <x-input-error :messages="$errors->get('end_date')" class="mt-1" />
            </div>
            @if ($item->exists)
                <div>
                    <label class="label">Next Due Date *</label>
                    <input type="date" name="next_due_date" class="input" required value="{{ old('next_due_date', $item->next_due_date?->toDateString()) }}">
                    <x-input-error :messages="$errors->get('next_due_date')" class="mt-1" />
                </div>
            @endif
            <div class="{{ $item->exists ? '' : 'md:col-span-2' }}">
                <label class="label">Paid To</label>
                <x-vendor-input :value="old('paid_to', $item->paid_to)" />
            </div>
            <div class="md:col-span-2">
                <label class="label">Note</label>
                <textarea name="note" rows="2" class="input">{{ old('note', $item->note) }}</textarea>
            </div>
            <div class="md:col-span-2 space-y-2">
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="auto_create" value="1" class="mt-0.5 rounded border-gray-300 text-brand-600"
                           @checked(old('auto_create', $item->auto_create))>
                    <span><strong>Auto-create</strong> — record the expense automatically on each due date (good for fixed bills like rent).
                    Otherwise it appears on the dashboard as a reminder.</span>
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand-600"
                           @checked(old('is_active', $item->is_active))>
                    Active
                </label>
            </div>
            <div class="md:col-span-2 flex flex-col gap-2 sm:flex-row [&>*]:w-full sm:[&>*]:w-auto">
                <button class="btn-primary">{{ $item->exists ? 'Update' : 'Save' }}</button>
                <a href="{{ route('recurring.index') }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</x-page>
