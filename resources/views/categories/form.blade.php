<x-page :title="$category->exists ? __('Edit Expense Type') : __('Add Expense Type')">
    <div class="card card-body max-w-xl">
        <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" class="space-y-5">
            @csrf
            @if ($category->exists) @method('PUT') @endif

            <div>
                <label class="label">{{ __('Name') }} *</label>
                <input type="text" name="name" class="input" required autofocus value="{{ old('name', $category->name) }}">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div>
                <label class="label">{{ __('Description') }}</label>
                <input type="text" name="description" class="input" value="{{ old('description', $category->description) }}">
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand-600"
                       @checked(old('is_active', $category->is_active))>
                {{ __('Active (shown when adding expenses)') }}
            </label>
            <div class="flex flex-col gap-2 sm:flex-row [&>*]:w-full sm:[&>*]:w-auto">
                <button class="btn-primary">{{ $category->exists ? __('Update') : __('Save') }}</button>
                <a href="{{ route('categories.index') }}" class="btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-page>
