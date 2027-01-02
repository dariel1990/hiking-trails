@extends('layouts.admin')

@section('title', 'Subscriptions')
@section('page-title', 'Subscriptions')

@section('content')
@php
    use App\Services\SubscriptionReportService as Report;

    $timezone = config('app.local_timezone');
    $isFiltered = collect($filters)->except(['date_field', 'sort', 'dir', 'private_emails'])->filter()->isNotEmpty();
    $shown = array_filter(['private_emails' => $filters['private_emails']]);
@endphp
<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-gray-400 mb-1">Management</p>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900" style="font-family: 'Inter', sans-serif;">Subscriptions</h2>
            <p class="mt-1 text-sm text-gray-500">Monitor active Pro subscribers across all platforms.</p>
        </div>
    </div>

    {{-- Stats: each card opens the list it counts --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

        {{-- Total Active --}}
        <a href="{{ route('admin.subscriptions.index', ['status' => 'current'] + $shown) }}" class="relative block overflow-hidden rounded-xl border border-emerald-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50">
                    <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <span class="text-xs font-medium text-emerald-400 uppercase tracking-wider">Active</span>
            </div>
            <p class="mt-4 text-3xl font-bold tabular-nums text-emerald-700">{{ $stats['active'] }}</p>
            <p class="mt-1 text-sm text-gray-500">active Pro subscribers</p>
            <div class="absolute bottom-0 left-0 h-0.5 w-full bg-emerald-400"></div>
        </a>

        {{-- iPhone --}}
        <a href="{{ route('admin.subscriptions.index', ['status' => 'current', 'platform' => 'ios'] + $shown) }}" class="relative block overflow-hidden rounded-xl border border-slate-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-50">
                    <svg class="h-5 w-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
                <span class="text-xs font-medium text-slate-400 uppercase tracking-wider">iPhone</span>
            </div>
            <p class="mt-4 text-3xl font-bold tabular-nums text-slate-700">{{ $stats['ios'] }}</p>
            <p class="mt-1 text-sm text-gray-500">via App Store</p>
            <div class="absolute bottom-0 left-0 h-0.5 w-full bg-slate-400"></div>
        </a>

        {{-- Android --}}
        <a href="{{ route('admin.subscriptions.index', ['status' => 'current', 'platform' => 'android'] + $shown) }}" class="relative block overflow-hidden rounded-xl border border-blue-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50">
                    <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
                <span class="text-xs font-medium text-blue-400 uppercase tracking-wider">Android</span>
            </div>
            <p class="mt-4 text-3xl font-bold tabular-nums text-blue-700">{{ $stats['android'] }}</p>
            <p class="mt-1 text-sm text-gray-500">via Google Play</p>
            <div class="absolute bottom-0 left-0 h-0.5 w-full bg-blue-400"></div>
        </a>

        {{-- Web --}}
        <a href="{{ route('admin.subscriptions.index', ['status' => 'current', 'platform' => 'web'] + $shown) }}" class="relative block overflow-hidden rounded-xl border border-violet-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-violet-50">
                    <svg class="h-5 w-5 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <span class="text-xs font-medium text-violet-400 uppercase tracking-wider">Web</span>
            </div>
            <p class="mt-4 text-3xl font-bold tabular-nums text-violet-700">{{ $stats['web'] }}</p>
            <p class="mt-1 text-sm text-gray-500">via Stripe</p>
            <div class="absolute bottom-0 left-0 h-0.5 w-full bg-violet-400"></div>
        </a>

        {{-- On trial --}}
        <a href="{{ route('admin.subscriptions.index', ['status' => 'current', 'type' => 'trial'] + $shown) }}" class="relative block overflow-hidden rounded-xl border border-sky-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50">
                    <svg class="h-5 w-5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/>
                    </svg>
                </div>
                <span class="text-xs font-medium text-sky-400 uppercase tracking-wider">On trial</span>
            </div>
            <p class="mt-4 text-3xl font-bold tabular-nums text-sky-700">{{ $stats['trial'] }}</p>
            <p class="mt-1 text-sm text-gray-500">in a free trial now</p>
            <div class="absolute bottom-0 left-0 h-0.5 w-full bg-sky-400"></div>
        </a>

        {{-- Expiring Soon --}}
        <a href="{{ route('admin.subscriptions.index', ['status' => 'expiring_soon'] + $shown) }}" class="relative block overflow-hidden rounded-xl border border-amber-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50">
                    <svg class="h-5 w-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <span class="text-xs font-medium text-amber-400 uppercase tracking-wider">Expiring</span>
            </div>
            <p class="mt-4 text-3xl font-bold tabular-nums text-amber-700">{{ $stats['expiring_soon'] }}</p>
            <p class="mt-1 text-sm text-gray-500">end or renew within {{ setting('grace_period_days') }} days</p>
            <div class="absolute bottom-0 left-0 h-0.5 w-full bg-amber-400"></div>
        </a>

    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        @if($filters['private_emails'])
            <input type="hidden" name="private_emails" value="{{ $filters['private_emails'] }}">
        @endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                @include('admin.partials.filter-input', ['name' => 'search', 'label' => 'Search', 'value' => $filters['search'], 'placeholder' => 'Name, email or transaction ID'])
            </div>
            @include('admin.partials.filter-select', ['name' => 'status', 'label' => 'Status', 'options' => Report::STATUSES, 'value' => $filters['status'], 'all' => 'All statuses'])
            @include('admin.partials.filter-select', ['name' => 'platform', 'label' => 'Platform', 'options' => Report::PLATFORMS, 'value' => $filters['platform'], 'all' => 'All platforms'])
            @include('admin.partials.filter-select', ['name' => 'plan', 'label' => 'Plan', 'options' => Report::PLANS, 'value' => $filters['plan'], 'all' => 'All plans'])
            @include('admin.partials.filter-select', ['name' => 'type', 'label' => 'Trial or paid', 'options' => Report::TYPES, 'value' => $filters['type'], 'all' => 'Trial and paid'])
            @include('admin.partials.filter-select', ['name' => 'renewal', 'label' => 'Auto-renew', 'options' => Report::RENEWALS, 'value' => $filters['renewal'], 'all' => 'On and off'])
            @include('admin.partials.filter-select', ['name' => 'purchase', 'label' => 'Real or test', 'options' => Report::PURCHASES, 'value' => $filters['purchase'], 'all' => 'Real and test'])
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
            @include('admin.partials.filter-select', ['name' => 'date_field', 'label' => 'Date', 'options' => Report::DATE_FIELDS, 'value' => $filters['date_field']])
            @include('admin.partials.filter-input', ['name' => 'from', 'label' => 'From', 'type' => 'date', 'value' => $filters['from']])
            @include('admin.partials.filter-input', ['name' => 'to', 'label' => 'To', 'type' => 'date', 'value' => $filters['to']])
        </div>
        @include('admin.partials.filter-actions', ['clearUrl' => route('admin.subscriptions.index', $shown), 'isFiltered' => $isFiltered])
    </form>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">{{ $isFiltered ? 'Filtered subscriptions' : 'All subscriptions' }}</h3>
                <p class="text-xs text-gray-400 mt-0.5">{{ $subscriptions->total() }} {{ Str::plural('record', $subscriptions->total()) }} {{ $isFiltered ? 'found' : 'total' }}</p>
                @include('admin.partials.private-email-notice', ['count' => $privateEmailCount, 'noun' => 'subscription'])
            </div>
            @include('admin.partials.export-button', ['url' => route('admin.subscriptions.export', array_filter($filters))])
        </div>

        <div class="relative w-full overflow-auto">
            <table class="w-full caption-bottom text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/60">
                        @include('admin.partials.sort-heading', ['key' => 'name', 'label' => 'User', 'padding' => 'px-6'])
                        <th class="h-11 px-4 text-left align-middle text-xs font-semibold uppercase tracking-wider text-gray-400">Platform</th>
                        <th class="h-11 px-4 text-left align-middle text-xs font-semibold uppercase tracking-wider text-gray-400">Plan</th>
                        <th class="h-11 px-4 text-left align-middle text-xs font-semibold uppercase tracking-wider text-gray-400">Status</th>
                        @include('admin.partials.sort-heading', ['key' => 'created_at', 'label' => 'Started'])
                        @include('admin.partials.sort-heading', ['key' => 'expires_at', 'label' => 'Expires'])
                        <th class="h-11 px-6 text-right align-middle text-xs font-semibold uppercase tracking-wider text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($subscriptions as $subscription)
                        @php
                            $colors = ['from-violet-500 to-purple-600','from-blue-500 to-cyan-600','from-emerald-500 to-teal-600','from-orange-400 to-rose-500','from-pink-500 to-fuchsia-600','from-amber-400 to-orange-500'];
                            $avatarGradient = $colors[($subscription->user?->id ?? 0) % count($colors)];

                            $platformLabel = $subscription->platformLabel();
                            $isMonthly = str_contains($subscription->product_id, 'monthly');

                            $expiresAt = $subscription->expires_at?->timezone($timezone);
                            $isExpiringSoon = $subscription->isExpiringSoon();
                            $priceLabel = $subscription->priceLabel();
                        @endphp
                        <tr class="group transition-colors hover:bg-gray-50/70">

                            {{-- User --}}
                            <td class="py-4 pl-6 pr-4 align-middle">
                                <div class="flex items-center gap-3.5">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br {{ $avatarGradient }} text-xs font-bold text-white shadow-sm">
                                        {{ $subscription->user?->initials ?? '?' }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-gray-900 leading-none">{{ $subscription->user?->name ?? 'Deleted user' }}</div>
                                        <div class="mt-0.5 max-w-[15rem] truncate text-xs text-gray-400 font-mono" title="{{ $subscription->user?->email }}">{{ $subscription->user?->email ?? '—' }}</div>
                                    </div>
                                </div>
                            </td>

                            {{-- Platform --}}
                            <td class="px-4 py-4 align-middle">
                                @php
                                    $platformBadge = match($subscription->platform) {
                                        'android' => 'bg-blue-50 text-blue-700 ring-blue-200',
                                        'ios' => 'bg-slate-100 text-slate-700 ring-slate-300',
                                        default => 'bg-violet-50 text-violet-700 ring-violet-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded px-2 py-1 text-xs font-semibold ring-1 ring-inset {{ $platformBadge }}">
                                    {{ $platformLabel }}
                                </span>
                            </td>

                            {{-- Plan --}}
                            <td class="px-4 py-4 align-middle">
                                @if($isMonthly)
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                                        Pro Monthly
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                                        Pro Annual
                                    </span>
                                @endif
                                @if($priceLabel)
                                    <div class="mt-1 whitespace-nowrap text-xs tabular-nums text-gray-400">{{ $priceLabel }}{{ $subscription->is_trial ? ' after trial' : '' }}</div>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-4 py-4 align-middle">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @include('admin.partials.subscription-status')
                                    @if($subscription->isTestPurchase())
                                        <span class="inline-flex items-center rounded bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-600 ring-1 ring-inset ring-gray-200" title="Sandbox or tester purchase. No money was paid.">Test</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Started --}}
                            <td class="px-4 py-4 align-middle">
                                <span class="whitespace-nowrap text-sm tabular-nums text-gray-500">{{ $subscription->created_at->timezone($timezone)->format('M j, Y') }}</span>
                            </td>

                            {{-- Expires --}}
                            <td class="px-4 py-4 align-middle">
                                @if($expiresAt)
                                    <span class="whitespace-nowrap text-sm tabular-nums {{ $isExpiringSoon ? 'font-semibold text-amber-600' : 'text-gray-500' }}">
                                        {{ $expiresAt->format('M j, Y') }}
                                        @if($isExpiringSoon)
                                            <span class="ml-1 text-xs font-normal text-amber-500">(soon)</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="text-sm text-gray-400">—</span>
                                @endif
                                <div class="mt-0.5 whitespace-nowrap text-xs text-gray-400">Auto-renew {{ $subscription->auto_renewing ? 'on' : 'off' }}</div>
                            </td>

                            {{-- Actions --}}
                            <td class="py-4 pl-4 pr-6 align-middle">
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('admin.subscriptions.show', $subscription) }}"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-600 shadow-sm transition-all hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900 active:scale-95">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        View
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-20 text-center">
                                <div class="mx-auto max-w-sm">
                                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-gray-100">
                                        <svg class="h-7 w-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                        </svg>
                                    </div>
                                    <h3 class="text-base font-semibold text-gray-900">{{ $isFiltered ? 'No matching subscriptions' : 'No subscriptions yet' }}</h3>
                                    <p class="mt-1 text-sm text-gray-400">{{ $isFiltered ? 'Try changing or clearing the filters.' : 'Subscriptions will appear here once users sign up for Pro.' }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($subscriptions->hasPages())
            <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50/50 px-6 py-3">
                <p class="text-xs text-gray-400 tabular-nums">
                    Showing <span class="font-semibold text-gray-600">{{ $subscriptions->firstItem() }}</span>–<span class="font-semibold text-gray-600">{{ $subscriptions->lastItem() }}</span> of <span class="font-semibold text-gray-600">{{ $subscriptions->total() }}</span>
                </p>
                {{ $subscriptions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
