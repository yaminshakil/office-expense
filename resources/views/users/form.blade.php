<x-page :title="$user->exists ? __('Edit User') : __('Add User')">
    @php $isSelf = $user->exists && $user->is(auth()->user()); @endphp
    <div class="card card-body max-w-3xl">
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            <div>
                <label class="label">{{ __('Name') }} *</label>
                <input type="text" name="name" class="input" required value="{{ old('name', $user->name) }}">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div>
                <label class="label">{{ __('Email') }} *</label>
                <input type="email" name="email" class="input" required value="{{ old('email', $user->email) }}">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>
            <div>
                <label class="label">{{ __('Role') }} *</label>
                <select name="role" class="input" @disabled($isSelf)>
                    @foreach (\App\Models\User::ROLES as $k => $v)
                        <option value="{{ $k }}" @selected(old('role', $user->role) == $k)>{{ __($v) }}</option>
                    @endforeach
                </select>
                @if ($isSelf)<input type="hidden" name="role" value="admin">@endif
                <p class="text-xs text-gray-500 mt-1">{{ __('Admin: everything. Manager: approve staff expenses, bills, vendors and reports. Staff: add & see own expenses only.') }}</p>
            </div>
            <div class="flex items-center">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand-600"
                           @checked(old('is_active', $user->is_active)) @disabled($isSelf)>
                    {{ __('Active (can log in)') }}
                </label>
                @if ($isSelf)<input type="hidden" name="is_active" value="1">@endif
            </div>
            <div>
                <label class="label">{{ __('Password') }} {{ $user->exists ? __('(leave blank to keep)') : '*' }}</label>
                <input type="password" name="password" class="input" autocomplete="new-password" @required(! $user->exists)>
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>
            <div>
                <label class="label">{{ __('Confirm Password') }}</label>
                <input type="password" name="password_confirmation" class="input" autocomplete="new-password">
            </div>
            <div class="md:col-span-2 flex flex-col gap-2 sm:flex-row [&>*]:w-full sm:[&>*]:w-auto">
                <button class="btn-primary">{{ $user->exists ? __('Update') : __('Create') }}</button>
                <a href="{{ route('users.index') }}" class="btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-page>
