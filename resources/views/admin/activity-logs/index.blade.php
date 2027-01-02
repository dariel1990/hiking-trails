@extends('layouts.admin')

@section('title', 'Activity Log')
@section('page-title', 'Activity Log')

@section('content')
@php
    use App\Services\ActivityLogReportService as Report;

    $timezone = config('app.local_timezone');
    $isSubscriptions = $filters['log'] === 'subscriptions';
    $isFiltered = collect($filters)->except('log')->filter()->isNotEmpty();
    $heading = 'h-11 px-4 text-left align-middle text-xs font-semibold uppercase tracking-wider text-gray-400';
@endphp
<div class="space-y-6">

    {{-- Page header --}}
    <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-gray-400 mb-1">Management</p>
        <h2 class="text-2xl font-bold tracking-tight text-gray-900" style="font-family: 'Inter', sans-serif;">Activity log</h2>
        <p class="mt-1 text-sm text-gray-500">
            {{ $isSubscriptions
                ? 'Every subscription change. Kept without names after an account is deleted.'
                : 'Sign-ins and account changes. Deleted automatically after '.\App\Models\UserActivityLog::RETENTION_MONTHS.' months.' }}
        </p>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <input type="hidden" name="log" value="{{ $filters['log'] }}">
        @if($filters['user'])
            <input type="hidden" name="user" value="{{ $filters['user'] }}">
        @endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @include('admin.partials.filter-input', ['name' => 'search', 'label' => 'Search', 'value' => $filters['search'], 'placeholder' => 'Name or email'])
            @include('admin.partials.filter-select', ['name' => 'event', 'label' => 'Event', 'options' => $events, 'value' => $filters['event'], 'all' => 'All events'])
            @include('admin.partials.filter-select', ['name' => 'source', 'label' => $isSubscriptions ? 'Platform' : 'Where', 'options' => $sources, 'value' => $filters['source'], 'all' => 'All'])
            @include('admin.partials.filter-input', ['name' => 'from', 'label' => 'From', 'type' => 'date', 'value' => $filters['from']])
            @include('admin.partials.filter-input', ['name' => 'to', 'label' => 'To', 'type' => 'date', 'value' => $filters['to']])
        </div>
        @include('admin.partials.filter-actions', ['clearUrl' => route('admin.activity-logs.index', ['log' => $filters['log']]), 'isFiltered' => $isFiltered])
    </form>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">{{ Report::LOGS[$filters['log']] }}</h3>
                <p class="text-xs text-gray-400 mt-0.5">{{ $logs->total() }} {{ Str::plural('record', $logs->total()) }} {{ $isFiltered ? 'found' : 'total' }}</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1 rounded-lg border border-gray-200 bg-gray-50 p-1">
                    @foreach(Report::LOGS as $value => $label)
                        <a href="{{ route('admin.activity-logs.index', ['log' => $value]) }}"
                            class="rounded-md px-3 py-1 text-xs font-medium transition-colors {{ $filters['log'] === $value ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-800' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
                @include('admin.partials.export-button', ['url' => route('admin.activity-logs.export', array_filter($filters))])
            </div>
        </div>

        <div class="relative w-full overflow-auto">
            <table class="w-full caption-bottom text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/60">
                        <th class="h-11 px-6 text-left align-middle text-xs font-semibold uppercase tracking-wider text-gray-400">User</th>
                        <th class="{{ $heading }}">Event</th>
                        <th class="{{ $heading }}">{{ $isSubscriptions ? 'Platform' : 'Where' }}</th>
                        <th class="{{ $heading }}">{{ $isSubscriptions ? 'Plan' : 'Device' }}</th>
                        <th class="{{ $heading }}">{{ $isSubscriptions ? 'Price' : 'IP address' }}</th>
                        <th class="{{ $heading }}">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($logs as $log)
                        <tr class="group transition-colors hover:bg-gray-50/70">
                            <td class="py-4 pl-6 pr-4 align-middle">
                                @if($log->user)
                                    <a href="{{ route('admin.users.show', $log->user) }}" class="font-semibold text-gray-900 hover:underline">{{ $log->user->name }}</a>
                                    <div class="mt-0.5 font-mono text-xs text-gray-400">{{ $log->user->email }}</div>
                                @else
                                    <span class="text-sm text-gray-400">Deleted user</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <div class="text-sm font-medium text-gray-900">{{ $log->eventLabel() }}</div>
                                @if($log->detailsLabel() || $log->actor)
                                    <div class="mt-0.5 text-xs text-gray-400">{{ collect([$log->detailsLabel(), $log->actor ? 'by '.$log->actor->name : null])->filter()->implode(' · ') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4 align-middle text-sm text-gray-500">{{ $isSubscriptions ? $log->platformLabel() : $log->channelLabel() }}</td>
                            <td class="px-4 py-4 align-middle text-sm text-gray-500">{{ ($isSubscriptions ? $log->planLabel() : $log->deviceLabel()) ?? '—' }}</td>
                            <td class="px-4 py-4 align-middle text-sm tabular-nums text-gray-500">{{ ($isSubscriptions ? $log->priceLabel() : $log->ip_address) ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-4 align-middle text-sm tabular-nums text-gray-500">{{ $log->created_at->timezone($timezone)->format('M j, Y g:ia') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-20 text-center">
                                <h3 class="text-base font-semibold text-gray-900">{{ $isFiltered ? 'No matching activity' : 'No activity yet' }}</h3>
                                <p class="mt-1 text-sm text-gray-400">{{ $isFiltered ? 'Try changing or clearing the filters.' : 'New activity will appear here as it happens.' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($logs->hasPages())
            <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50/50 px-6 py-3">
                <p class="text-xs text-gray-400 tabular-nums">
                    Showing <span class="font-semibold text-gray-600">{{ $logs->firstItem() }}</span>–<span class="font-semibold text-gray-600">{{ $logs->lastItem() }}</span> of <span class="font-semibold text-gray-600">{{ $logs->total() }}</span>
                </p>
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
