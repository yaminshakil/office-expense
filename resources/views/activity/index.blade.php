<x-page title="Activity History" subtitle="Who did what, and when.">
    <x-filters grid="grid-cols-2 sm:grid-cols-3 xl:grid-cols-6" :reset="route('activity.index')">
        <div><label class="label">From</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">To</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <div>
            <label class="label">User</label>
            <select name="user_id" class="input">
                <option value="">All</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Action</label>
            <select name="action" class="input">
                <option value="">All</option>
                @foreach (\App\Models\ActivityLog::ACTIONS as $a)
                    <option value="{{ $a }}" @selected(request('action') == $a)>{{ ucfirst(str_replace('_', ' ', $a)) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Type</label>
            <select name="subject_type" class="input">
                <option value="">All</option>
                @foreach (\App\Models\ActivityLog::SUBJECTS as $class => $label)
                    <option value="{{ $class }}" @selected(request('subject_type') == $class)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">Search</label><input type="text" name="search" value="{{ request('search') }}" class="input"></div>
    </x-filters>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>When</th><th>User</th><th>Action</th><th>What</th><th>Changes</th><th class="col-xl">IP</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td>
                                {{ $log->created_at->format('d M Y') }}
                                <div class="text-xs text-gray-400">{{ $log->created_at->format('h:i:s A') }}</div>
                            </td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="badge {{ $log->action_badge_class }}">{{ ucfirst(str_replace('_', ' ', $log->action)) }}</span></td>
                            <td class="whitespace-normal">
                                @if ($log->subject_type === \App\Models\Expense::class && $log->action !== 'deleted' && \App\Models\Expense::whereKey($log->subject_id)->exists())
                                    <a href="{{ route('expenses.show', $log->subject_id) }}" class="link">{{ $log->description }}</a>
                                @else
                                    {{ $log->description }}
                                @endif
                            </td>
                            <td class="whitespace-normal min-w-[12rem] xl:min-w-[16rem]">
                                @if (in_array($log->action, ['updated', 'approved', 'rejected']))
                                    <x-activity-changes :changes="$log->changes" />
                                @elseif ($log->changes)
                                    <details class="text-xs">
                                        <summary class="cursor-pointer text-gray-500">{{ count($log->changes) }} field(s)</summary>
                                        <x-activity-changes :changes="$log->changes" class="mt-1" />
                                    </details>
                                @endif
                            </td>
                            <td class="text-xs text-gray-400">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-10 text-gray-500">No activity found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 sm:px-6 py-4">{{ $logs->links() }}</div>
    </div>
</x-page>
