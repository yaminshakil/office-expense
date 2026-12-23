<x-page :title="$vendor->exists ? __('Edit Vendor') : __('Add Vendor')">
    <div class="card card-body max-w-3xl">
        <form method="POST" action="{{ $vendor->exists ? route('vendors.update', $vendor) : route('vendors.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf
            @if ($vendor->exists) @method('PUT') @endif

            <div class="md:col-span-2">
                <label class="label">{{ __('Name') }} *</label>
                <input type="text" name="name" class="input" required autofocus value="{{ old('name', $vendor->name) }}">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div>
                <label class="label">{{ __('Contact Person') }}</label>
                <input type="text" name="contact_person" class="input" value="{{ old('contact_person', $vendor->contact_person) }}">
            </div>
            <div>
                <label class="label">{{ __('Phone') }}</label>
                <input type="text" name="phone" class="input" value="{{ old('phone', $vendor->phone) }}" placeholder="01XXXXXXXXX">
                <x-input-error :messages="$errors->get('phone')" class="mt-1" />
            </div>
            <div>
                <label class="label">{{ __('Email') }}</label>
                <input type="email" name="email" class="input" value="{{ old('email', $vendor->email) }}">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>
            <div>
                <label class="label">{{ __('Address') }}</label>
                <input type="text" name="address" class="input" value="{{ old('address', $vendor->address) }}">
            </div>
            <div class="md:col-span-2">
                <label class="label">{{ __('Note') }}</label>
                <textarea name="note" rows="2" class="input">{{ old('note', $vendor->note) }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm md:col-span-2">
                <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand-600" @checked(old('is_active', $vendor->is_active))>
                {{ __('Active (suggested when entering expenses)') }}
            </label>
            <div class="md:col-span-2 flex flex-wrap gap-2">
                <button class="btn-primary">{{ $vendor->exists ? __('Update') : __('Save') }}</button>
                <a href="{{ $vendor->exists ? route('vendors.show', $vendor) : route('vendors.index') }}" class="btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
        @if ($vendor->exists)
            <form method="POST" action="{{ route('vendors.destroy', $vendor) }}" class="mt-6 pt-4 border-t" onsubmit="return confirm({{ Js::from(__('Delete this vendor?')) }})">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:text-red-800">{{ __('Delete vendor') }}</button>
                <span class="text-xs text-gray-400 ms-2">{{ __('Only possible when it has no expenses.') }}</span>
            </form>
        @endif
    </div>
</x-page>
