@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $latest = $user->notifications()->take(6)->get();
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" @click="open = ! open" class="relative p-2 rounded-full text-gray-500 hover:text-gray-700 hover:bg-gray-100" aria-label="{{ __('Notifications') }}">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>
        @if ($unread > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center">{{ $unread > 9 ? num(9).'+' : num($unread) }}</span>
        @endif
    </button>

    <div x-show="open" x-transition x-cloak class="fixed inset-x-3 top-16 z-50 bg-white rounded-lg shadow-lg ring-1 ring-black/5 sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-80">
        <div class="px-4 py-3 border-b flex justify-between items-center">
            <span class="font-semibold text-sm">{{ __('Notifications') }}</span>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="text-xs link">{{ __('Mark all read') }}</button>
                </form>
            @endif
        </div>
        <ul class="max-h-96 overflow-y-auto divide-y divide-gray-100">
            @forelse ($latest as $n)
                <li>
                    <a href="{{ route('notifications.open', $n->id) }}" class="flex gap-3 px-4 py-3 hover:bg-gray-50 {{ $n->read_at ? '' : 'bg-brand-50/50' }}">
                        <span>{{ $n->data['icon'] ?? '🔔' }}</span>
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-gray-900">{{ \App\Notifications\AppNotification::text($n, 'title') }}</div>
                            <div class="text-xs text-gray-600 line-clamp-2">{{ \App\Notifications\AppNotification::text($n, 'message') }}</div>
                            <div class="text-[11px] text-gray-400 mt-0.5">{{ num($n->created_at->diffForHumans()) }}</div>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-gray-500">{{ __('You\'re all caught up.') }}</li>
            @endforelse
        </ul>
        <a href="{{ route('notifications.index') }}" class="block text-center text-sm link py-2 border-t">{{ __('View all') }}</a>
    </div>
</div>
