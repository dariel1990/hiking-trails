{{-- Expects $emails (email log rows) --}}
@php($timezone = config('app.local_timezone'))
<ul class="divide-y divide-gray-50">
    @forelse($emails as $email)
        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
            <div class="min-w-0">
                <p class="text-sm font-medium text-gray-900">{{ $email->subject ?: $email->typeLabel() }}</p>
                <p class="mt-0.5 text-xs {{ $email->status === \App\Models\EmailLog::STATUS_FAILED ? 'font-medium text-red-600' : 'text-gray-400' }}">{{ ucfirst($email->status) }}</p>
            </div>
            <span class="shrink-0 text-xs tabular-nums text-gray-500">{{ $email->created_at->timezone($timezone)->format('M j, Y g:ia') }}</span>
        </li>
    @empty
        <li class="px-6 py-5 text-sm text-gray-400">No emails sent.</li>
    @endforelse
</ul>
