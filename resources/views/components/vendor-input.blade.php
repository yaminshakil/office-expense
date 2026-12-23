@props(['value' => null])

@php $vendors = \App\Models\Vendor::active()->orderBy('name')->pluck('name'); @endphp

<input type="text" name="paid_to" list="vendor-list" autocomplete="off" maxlength="150"
       value="{{ $value }}" {{ $attributes->merge(['class' => 'input']) }}>
<datalist id="vendor-list">
    @foreach ($vendors as $name)
        <option value="{{ $name }}"></option>
    @endforeach
</datalist>
<p class="text-xs text-gray-500 mt-1">{{ __('Pick a saved vendor or type a new name.') }}</p>
