<x-page :title="__('Notifications')" :subtitle="__('Updates about your expenses, approvals and bills.')">
    <x-slot name="actions">
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn-secondary">{{ __('Mark all as read') }}</button>
            </form>
        @endif
        <a href="{{ route('profile.edit') }}" class="btn-secondary">{{ __('Email settings') }}</a>
    </x-slot>

    <div class="card overflow-hidden">
        <ul class="divide-y divide-gray-100">
            @forelse ($notifications as $n)
                <li>
                    <a href="{{ route('notifications.open', $n->id) }}" class="flex gap-4 px-4 sm:px-6 py-4 hover:bg-gray-50 {{ $n->read_at ? '' : 'bg-brand-50/40' }}">
                        <span class="text-xl">{{ $n->data['icon'] ?? '🔔' }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between gap-3">
                                <span class="font-medium {{ $n->read_at ? 'text-gray-700' : 'text-gray-900' }}">{{ \App\Notifications\AppNotification::text($n, 'title') ?: __('Notification') }}</span>
                                <span class="text-xs text-gray-400 whitespace-nowrap">{{ num($n->created_at->diffForHumans()) }}</span>
                            </div>
                            <p class="text-sm text-gray-600">{{ \App\Notifications\AppNotification::text($n, 'message') }}</p>
                        </div>
                        @unless ($n->read_at)<span class="mt-2 h-2 w-2 rounded-full bg-brand-600 shrink-0"></span>@endunless
                    </a>
                </li>
            @empty
                <li class="px-4 sm:px-6 py-12 text-center text-gray-500">{{ __('No notifications yet.') }}</li>
            @endforelse
        </ul>
        <div class="px-4 sm:px-6 py-4">{{ $notifications->links() }}</div>
    </div>
</x-page>
