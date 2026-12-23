<x-page :title="__('Activity History')" :subtitle="__('Who did what, and when.')">
    <x-filters grid="grid-cols-2 sm:grid-cols-3 xl:grid-cols-6" :reset="route('activity.index')">
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <div>
            <label class="label">{{ __('User') }}</label>
            <select name="user_id" class="input">
                <option value="">{{ __('All') }}</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">{{ __('Action') }}</label>
            <select name="action" class="input">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Models\ActivityLog::ACTIONS as $a)
                    <option value="{{ $a }}" @selected(request('action') == $a)>{{ __(ucfirst(str_replace('_', ' ', $a))) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">{{ __('Type') }}</label>
            <select name="subject_type" class="input">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Models\ActivityLog::SUBJECTS as $class => $label)
                    <option value="{{ $class }}" @selected(request('subject_type') == $class)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">{{ __('Search') }}</label><input type="text" name="search" value="{{ request('search') }}" class="input"></div>
    </x-filters>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('When') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('What') }}</th><th>{{ __('Changes') }}</th><th class="col-xl">IP</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td>
                                {{ $log->created_at->localFormat('d M Y') }}
                                <div class="text-xs text-gray-400">{{ $log->created_at->localFormat('h:i:s A') }}</div>
                            </td>
                            <td>{{ $log->user?->name ?? __('System') }}</td>
                            <td><span class="badge {{ $log->action_badge_class }}">{{ __(ucfirst(str_replace('_', ' ', $log->action))) }}</span></td>
                            <td class="whitespace-normal [overflow-wrap:anywhere]">
                                @if ($log->subject_type === \App\Models\Expense::class && $log->action !== 'deleted' && \App\Models\Expense::whereKey($log->subject_id)->exists())
                                    <a href="{{ route('expenses.show', $log->subject_id) }}" class="link">{{ $log->local_description }}</a>
                                @else
                                    {{ $log->local_description }}
                                @endif
                            </td>
                            <td class="whitespace-normal min-w-[9rem] xl:min-w-[16rem]">
                                @if (in_array($log->action, ['updated', 'approved', 'rejected']))
                                    <x-activity-changes :changes="$log->changes" />
                                @elseif ($log->changes)
                                    <details class="text-xs">
                                        <summary class="cursor-pointer text-gray-500">{{ __(':count field(s)', ['count' => num(count($log->changes))]) }}</summary>
                                        <x-activity-changes :changes="$log->changes" class="mt-1" />
                                    </details>
                                @endif
                            </td>
                            <td class="text-xs text-gray-400">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-10 text-gray-500">{{ __('No activity found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 sm:px-6 py-4">{{ $logs->links() }}</div>
    </div>
</x-page>
