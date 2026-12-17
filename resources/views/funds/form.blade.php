<x-page :title="$fund->exists ? 'Edit Fund' : 'Add Money In'">
    <div class="card card-body max-w-3xl">
        <form method="POST" action="{{ $fund->exists ? route('funds.update', $fund) : route('funds.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf
            @if ($fund->exists) @method('PUT') @endif

            <div>
                <label class="label">Date *</label>
                <input type="date" name="fund_date" class="input" required max="{{ now()->toDateString() }}"
                       value="{{ old('fund_date', $fund->fund_date?->toDateString()) }}">
                <x-input-error :messages="$errors->get('fund_date')" class="mt-1" />
            </div>
            <div>
                <label class="label">Amount (৳) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" class="input" required value="{{ old('amount', $fund->amount) }}">
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>
            <div>
                <label class="label">Source *</label>
                <input type="text" name="source" class="input" required placeholder="e.g. Owner, Head office, Bank" value="{{ old('source', $fund->source) }}">
                <x-input-error :messages="$errors->get('source')" class="mt-1" />
            </div>
            <div>
                <label class="label">Received Via *</label>
                <select name="payment_method" class="input" required>
                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $k => $v)
                        <option value="{{ $k }}" @selected(old('payment_method', $fund->payment_method) == $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="label">Note</label>
                <textarea name="note" rows="3" class="input">{{ old('note', $fund->note) }}</textarea>
            </div>
            <div class="md:col-span-2 flex flex-col gap-2 sm:flex-row [&>*]:w-full sm:[&>*]:w-auto">
                <button class="btn-primary">{{ $fund->exists ? 'Update' : 'Save' }}</button>
                <a href="{{ route('funds.index') }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</x-page>
