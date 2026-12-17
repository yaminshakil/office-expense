<x-page :title="$expense->exists ? 'Edit Expense' : 'Add Expense'">
    @if ($expense->isRejected())
        <div class="mb-4 max-w-3xl border border-red-200 bg-red-50 text-red-800 rounded-md px-4 py-3 text-sm">
            Rejected: {{ $expense->rejection_reason }}
        </div>
    @endif
    @unless (auth()->user()->isAdmin())
        <p class="mb-4 text-sm text-gray-600">ℹ Your expense will be counted after an admin approves it.</p>
    @endunless
    <div class="card card-body max-w-3xl">
        <form method="POST" enctype="multipart/form-data"
              action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}"
              class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf
            @if ($expense->exists) @method('PUT') @endif

            <div>
                <label class="label">Date *</label>
                <input type="date" name="expense_date" class="input" required max="{{ now()->toDateString() }}"
                       value="{{ old('expense_date', $expense->expense_date?->toDateString()) }}">
                <x-input-error :messages="$errors->get('expense_date')" class="mt-1" />
            </div>

            <div>
                <label class="label">Amount (৳) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" class="input" required autofocus
                       value="{{ old('amount', $expense->amount) }}">
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>

            <div>
                <label class="label">Category *</label>
                <select name="category_id" class="input" required>
                    <option value="">-- Select --</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $expense->category_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
            </div>

            <div>
                <label class="label">Payment Method *</label>
                <select name="payment_method" class="input" required>
                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $k => $v)
                        <option value="{{ $k }}" @selected(old('payment_method', $expense->payment_method) == $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('payment_method')" class="mt-1" />
            </div>

            <div class="md:col-span-2">
                <label class="label">Paid To (vendor / person)</label>
                <x-vendor-input :value="old('paid_to', $expense->paid_to)" />
                <x-input-error :messages="$errors->get('paid_to')" class="mt-1" />
            </div>

            <div class="md:col-span-2">
                <label class="label">Description</label>
                <textarea name="description" rows="3" class="input">{{ old('description', $expense->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </div>

            <div class="md:col-span-2">
                <label class="label">Receipt / Voucher (jpg, png, pdf — max 5MB)</label>
                <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf"
                       class="block w-full text-sm text-gray-600 file:me-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                <x-input-error :messages="$errors->get('receipt')" class="mt-1" />
                @if ($expense->receipt_path)
                    <div class="mt-2 text-sm flex items-center gap-4">
                        <a href="{{ asset('storage/'.$expense->receipt_path) }}" target="_blank" class="link">View current receipt</a>
                        <label class="flex items-center gap-1 text-red-600">
                            <input type="checkbox" name="remove_receipt" value="1" class="rounded border-gray-300"> Remove
                        </label>
                    </div>
                @endif
            </div>

            <div class="md:col-span-2 flex flex-wrap gap-2 pt-2">
                <button class="btn-primary">{{ $expense->exists ? 'Update' : 'Save' }}</button>
                @unless ($expense->exists)
                    <button name="add_another" value="1" class="btn-secondary">Save &amp; Add Another</button>
                @endunless
                <a href="{{ route('expenses.index') }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</x-page>
