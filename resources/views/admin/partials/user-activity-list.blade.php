{{-- Expects $activity (user activity log rows) --}}
@php($timezone = config('app.local_timezone'))
<ul class="divide-y divide-gray-50">
    @forelse($activity as $log)
        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
            <div class="min-w-0">
                <p class="text-sm font-medium text-gray-900">{{ $log->eventLabel() }}</p>
                <p class="mt-0.5 break-words text-xs text-gray-400">
                    {{ collect([$log->channelLabel(), $log->deviceLabel(), $log->ip_address, $log->detailsLabel(), $log->actor ? 'by '.$log->actor->name : null])->filter()->implode(' · ') }}
                </p>
            </div>
            <span class="shrink-0 text-xs tabular-nums text-gray-500">{{ $log->created_at->timezone($timezone)->format('M j, Y g:ia') }}</span>
        </li>
    @empty
        <li class="px-6 py-5 text-sm text-gray-400">Nothing recorded yet.</li>
    @endforelse
</ul>
