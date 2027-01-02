@extends('layouts.admin')

@section('title', 'Subscription Detail')
@section('page-title', 'Subscription Detail')

@section('content')
@php
    $platformLabel = $subscription->platformLabel();
    $isMonthly = str_contains($subscription->product_id, 'monthly');

    $timezone = config('app.local_timezone');
    $row = 'flex items-center justify-between px-6 py-4';
@endphp

<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('admin.subscriptions.index') }}"
            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-600 shadow-sm transition-all hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900 active:scale-95">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back
        </a>
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-gray-400 mb-0.5">Management</p>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900" style="font-family: 'Inter', sans-serif;">Subscription #{{ $subscription->id }}</h2>
        </div>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Left: Subscription details --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Details card --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Subscription details</h3>
                </div>
                <dl class="divide-y divide-gray-50">
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Status</dt>
                        <dd>
                            @include('admin.partials.subscription-status')
                        </dd>
                    </div>
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Platform</dt>
                        <dd>
                            @php
                                $platformBadge = match($subscription->platform) {
                                    'android' => 'bg-blue-50 text-blue-700 ring-blue-200',
                                    'ios' => 'bg-slate-100 text-slate-700 ring-slate-300',
                                    default => 'bg-violet-50 text-violet-700 ring-violet-200',
                                };
                            @endphp
                            <span class="inline-flex items-center rounded px-2 py-1 text-xs font-semibold ring-1 ring-inset {{ $platformBadge }}">{{ $platformLabel }}</span>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Plan</dt>
                        <dd>
                            @if($isMonthly)
                                <span class="inline-flex items-center gap-1.5 rounded bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                                    Pro Monthly
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                                    Pro Annual
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Product ID</dt>
                        <dd class="font-mono text-xs text-gray-500">{{ $subscription->product_id }}</dd>
                    </div>
                    <div class="{{ $row }}">
                        <dt class="text-sm text-gray-500">Price</dt>
                        <dd class="text-sm tabular-nums text-gray-900">{{ $subscription->priceLabel() ?? '—' }}{{ $subscription->priceLabel() && $subscription->is_trial ? ' after trial' : '' }}</dd>
                    </div>
                    <div class="{{ $row }}">
                        <dt class="text-sm text-gray-500">Store country</dt>
                        <dd class="text-sm text-gray-900">{{ $subscription->billingCountry() ?? '—' }}</dd>
                    </div>
                    <div class="{{ $row }}">
                        <dt class="text-sm text-gray-500">Purchase type</dt>
                        <dd class="text-sm text-gray-900">{{ $subscription->isTestPurchase() ? 'Test (no money paid)' : 'Real' }}</dd>
                    </div>
                    @if($subscription->trial_ends_at)
                        <div class="{{ $row }}">
                            <dt class="text-sm text-gray-500">Trial {{ $subscription->trial_ends_at->isPast() ? 'ended' : 'ends' }}</dt>
                            <dd class="text-sm tabular-nums text-gray-900">{{ $subscription->trial_ends_at->timezone($timezone)->format('M j, Y g:ia T') }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Auto-renewing</dt>
                        <dd class="text-sm text-gray-900">{{ $subscription->auto_renewing ? 'Yes' : 'No' }}</dd>
                    </div>
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Expires</dt>
                        <dd class="text-sm tabular-nums text-gray-900">
                            {{ $subscription->expires_at ? $subscription->expires_at->timezone($timezone)->format('M j, Y g:ia T') : '—' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Created</dt>
                        <dd class="text-sm tabular-nums text-gray-900">{{ $subscription->created_at->timezone($timezone)->format('M j, Y g:ia T') }}</dd>
                    </div>
                    <div class="flex items-center justify-between px-6 py-4">
                        <dt class="text-sm text-gray-500">Last updated</dt>
                        <dd class="text-sm tabular-nums text-gray-900">{{ $subscription->updated_at->timezone($timezone)->format('M j, Y g:ia T') }}</dd>
                    </div>
                    <div class="px-6 py-4">
                        <dt class="text-sm text-gray-500 mb-1.5">Purchase token</dt>
                        <dd class="font-mono text-xs text-gray-500 break-all">{{ Str::limit($subscription->purchase_token, 80) }}</dd>
                    </div>
                </dl>
            </div>

            {{-- History --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Subscription history</h3>
                </div>
                <ul class="divide-y divide-gray-50">
                    @foreach($histories as $history)
                        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900">{{ $history->eventLabel() }}</p>
                                <p class="mt-0.5 text-xs text-gray-400">{{ collect([$history->planLabel(), $history->priceLabel(), $history->detailsLabel(), $history->actor ? 'by '.$history->actor->name : null])->filter()->implode(' · ') }}</p>
                            </div>
                            <span class="shrink-0 text-xs tabular-nums text-gray-500">{{ $history->created_at->timezone($timezone)->format('M j, Y g:ia') }}</span>
                        </li>
                    @endforeach
                    @if($histories->doesntContain(fn ($history) => in_array($history->event, ['purchased', 'trial_started'], true)))
                        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
                            <div>
                                <p class="text-sm font-medium text-gray-900">Subscription started</p>
                                <p class="mt-0.5 text-xs text-gray-400">Changes made before history was switched on are not listed.</p>
                            </div>
                            <span class="shrink-0 text-xs tabular-nums text-gray-500">{{ $subscription->created_at->timezone($timezone)->format('M j, Y g:ia') }}</span>
                        </li>
                    @endif
                </ul>
            </div>

            {{-- Other subscriptions --}}
            @if($otherSubscriptions->isNotEmpty())
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Other subscriptions by this customer</h3>
                </div>
                <ul class="divide-y divide-gray-50">
                    @foreach($otherSubscriptions as $other)
                        <li class="flex items-center justify-between gap-4 px-6 py-3.5">
                            <a href="{{ route('admin.subscriptions.show', $other) }}" class="text-sm font-medium text-gray-900 hover:underline">#{{ $other->id }} · {{ $other->productLabel() }} · {{ $other->platformLabel() }}</a>
                            <div class="flex shrink-0 items-center gap-1.5">@include('admin.partials.subscription-status', ['subscription' => $other])</div>
                        </li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- Emails --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Latest emails to this customer</h3>
                </div>
                @include('admin.partials.email-list')
            </div>

            {{-- Raw payload (collapsed) --}}
            @if($subscription->raw_payload)
                <div x-data="{ open: false }" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <button @click="open = !open"
                        class="flex w-full items-center justify-between px-6 py-4 text-sm font-semibold text-gray-900 hover:bg-gray-50/70 transition-colors">
                        Raw payload
                        <svg class="h-4 w-4 text-gray-400 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open" x-cloak class="border-t border-gray-100 px-6 py-4">
                        <pre class="overflow-auto rounded-lg bg-gray-50 p-4 text-xs text-gray-600 leading-relaxed">{{ json_encode($subscription->raw_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                </div>
            @endif

        </div>

        {{-- Right: User + Actions --}}
        <div class="space-y-6">

            {{-- User card --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Subscriber</h3>
                </div>
                @if($subscription->user)
                    @php
                        $colors = ['from-violet-500 to-purple-600','from-blue-500 to-cyan-600','from-emerald-500 to-teal-600','from-orange-400 to-rose-500','from-pink-500 to-fuchsia-600','from-amber-400 to-orange-500'];
                        $avatarGradient = $colors[$subscription->user->id % count($colors)];
                    @endphp
                    <div class="px-6 py-5 space-y-4">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br {{ $avatarGradient }} text-sm font-bold text-white shadow-sm">
                                {{ $subscription->user->initials }}
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">{{ $subscription->user->name }}</div>
                                <div class="text-xs text-gray-400 font-mono mt-0.5">{{ $subscription->user->email }}</div>
                            </div>
                        </div>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Joined</dt>
                                <dd class="text-gray-900 tabular-nums">{{ $subscription->user->created_at->timezone($timezone)->format('M j, Y') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Account</dt>
                                <dd>
                                    @if($subscription->user->is_active)
                                        <span class="text-emerald-600 font-medium">Active</span>
                                    @else
                                        <span class="text-red-600 font-medium">Suspended</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                        <a href="{{ route('admin.users.show', $subscription->user) }}"
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-600 shadow-sm transition-all hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900 active:scale-95">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            View user details
                        </a>
                    </div>
                @else
                    <div class="px-6 py-5 text-sm text-gray-400">User account has been deleted.</div>
                @endif
            </div>

            {{-- Actions card --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Admin actions</h3>
                </div>
                <div class="divide-y divide-gray-50">

                    {{-- Extend --}}
                    <div class="px-6 py-5">
                        <p class="text-xs font-semibold text-gray-700 mb-1">Extend subscription</p>
                        <p class="text-xs text-gray-400 mb-3">Add days to the current expiry date. If expired or cancelled, the subscription will be reactivated.</p>
                        <form method="POST" action="{{ route('admin.subscriptions.extend', $subscription) }}">
                            @csrf
                            <div class="flex gap-2">
                                <input type="number" name="days" value="30" min="1" max="365"
                                    class="block w-24 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-gray-400 focus:outline-none focus:ring-0">
                                <span class="flex items-center text-xs text-gray-400">days</span>
                                <button type="submit"
                                    class="ml-auto inline-flex items-center rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white shadow-sm transition-all hover:bg-gray-700 active:scale-95">
                                    Extend
                                </button>
                            </div>
                            @error('days')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </form>
                    </div>

                </div>
            </div>

        </div>
    </div>

</div>
@endsection
