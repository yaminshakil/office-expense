@foreach (['success' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'error' => 'bg-red-50 text-red-800 border-red-200'] as $key => $classes)
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             class="mb-4 border rounded-md px-4 py-3 text-sm flex justify-between {{ $classes }}">
            <span>{{ session($key) }}</span>
            <button type="button" @click="show = false" class="ms-4 font-bold">&times;</button>
        </div>
    @endif
@endforeach

{{-- Budget warnings stay until dismissed. --}}
@if (! empty(session('warning')))
    <div x-data="{ show: true }" x-show="show" class="mb-4 border rounded-md px-4 py-3 text-sm flex justify-between bg-amber-50 text-amber-900 border-amber-300">
        <div>
            <div class="font-semibold">⚠ {{ __('Budget alert') }}</div>
            <ul class="list-disc ms-5">
                @foreach ((array) session('warning') as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" @click="show = false" class="ms-4 font-bold self-start">&times;</button>
    </div>
@endif
