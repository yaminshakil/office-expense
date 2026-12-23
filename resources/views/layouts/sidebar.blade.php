@php
    $user = auth()->user();
    $sections = [
        null => [
            ['dashboard', 'dashboard', 'home', 'Dashboard'],
            ['expenses.index', 'expenses.*', 'receipt', $user->canManage() ? 'Expenses' : 'My Expenses'],
        ],
    ];
    if ($user->canManage()) {
        $sections[null][] = ['approvals.index', 'approvals.*', 'check-circle', 'To Approve', $pendingApprovals];
        $sections['Money'] = [
            ['funds.index', 'funds.*', 'wallet', 'Money In'],
            ['budgets.index', 'budgets.*', 'target', 'Budgets'],
            ['recurring.index', 'recurring.*', 'repeat', 'Regular Bills'],
        ];
        $sections['Manage'] = [
            ['vendors.index', 'vendors.*', 'store', 'Shops & Vendors'],
        ];
        $sections['Insights'] = [
            ['reports.index', 'reports.*', 'chart', 'Reports'],
        ];
        if ($user->isAdmin()) {
            $sections['Manage'][] = ['categories.index', 'categories.*', 'tag', 'Expense Types'];
            $sections['Manage'][] = ['users.index', 'users.*', 'users', 'Users'];
            $sections['Insights'][] = ['activity.index', 'activity.*', 'activity', 'Activity History'];
        }
    }
    $sections['Account'] = [
        ['notifications.index', 'notifications.*', 'bell', 'Notifications', $user->unreadNotifications()->count()],
        ['profile.edit', 'profile.*', 'user', 'My Profile'],
    ];
@endphp

<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-72 lg:w-64 flex-col bg-brand-950 text-brand-100 transition-transform duration-200 ease-out lg:translate-x-0"
       :class="sidebar ? 'translate-x-0 shadow-2xl' : '-translate-x-full'"
       aria-label="{{ __('Main navigation') }}">
    {{-- Brand --}}
    <div class="flex items-center justify-between gap-2 px-4 h-16 border-b border-white/10 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white p-1.5">
                <img src="{{ asset('images/ruvanta-mark.png') }}" alt="" class="h-full w-auto">
            </span>
            <span class="leading-tight min-w-0">
                <span class="block font-bold text-white tracking-wide truncate">Ruvanta <span class="text-gold-400">Office</span></span>
                <span class="block text-[11px] text-brand-300 truncate">{{ __('Expense Management') }}</span>
            </span>
        </a>
        <button type="button" @click="sidebar = false" class="lg:hidden rounded-md p-1.5 text-brand-200 hover:bg-white/10 hover:text-white" aria-label="{{ __('Close menu') }}">
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    {{-- Links --}}
    <nav class="flex-1 overflow-y-auto px-3 pb-4">
        @foreach ($sections as $heading => $links)
            @if ($heading)
                <div class="nav-section">{{ __($heading) }}</div>
            @else
                <div class="pt-3"></div>
            @endif
            <div class="space-y-0.5">
                @foreach ($links as $link)
                    @php [$route, $pattern, $icon, $label] = $link; $count = $link[4] ?? 0; $active = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}" @class(['nav-item', 'nav-item-active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$icon" class="h-5 w-5 shrink-0 {{ $active ? 'text-gold-400' : 'text-brand-300' }}" />
                        <span class="flex-1 truncate">{{ __($label) }}</span>
                        @if ($count > 0)
                            <span class="min-w-[1.25rem] rounded-full bg-gold-400 px-1.5 text-center text-[11px] font-bold leading-5 text-brand-950">{{ $count > 99 ? num(99).'+' : num($count) }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    {{-- User --}}
    <div class="border-t border-white/10 p-3 shrink-0">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gold-400 font-bold text-brand-950">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div class="min-w-0 flex-1 leading-tight">
                <div class="truncate text-sm font-semibold text-white">{{ $user->name }}</div>
                <div class="truncate text-xs text-brand-300">{{ __(ucfirst($user->role)) }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-md p-1.5 text-brand-300 hover:bg-white/10 hover:text-white" title="{{ __('Log out') }}" aria-label="{{ __('Log out') }}">
                    <x-icon name="logout" class="h-5 w-5" />
                </button>
            </form>
        </div>
        <div class="px-2 pt-1 text-[10px] text-brand-400">© {{ num(date('Y')) }} Ruvanta Holdings Ltd.</div>
    </div>
</aside>

{{-- Mobile backdrop --}}
<div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-40 bg-brand-950/50 backdrop-blur-[1px] lg:hidden"></div>
