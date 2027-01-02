@extends('layouts.admin')

@section('title', 'User Details')
@section('page-title', 'User Details')

@section('content')
@php
    $timezone = config('app.local_timezone');
@endphp

<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav class="flex items-center gap-1.5 text-xs text-gray-400 mb-2">
                <a href="{{ route('admin.users.index') }}" class="hover:text-gray-600 transition-colors">Users</a>
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-gray-600">{{ $user->name }}</span>
            </nav>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900" style="font-family: 'Inter', sans-serif;">{{ $user->name }}</h2>
            <p class="mt-1 text-sm text-gray-500">Account, subscriptions, devices and activity.</p>
        </div>
        <a href="{{ route('admin.users.edit', $user) }}"
            class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-600 shadow-sm transition-all hover:bg-gray-50 hover:text-gray-900 active:scale-95">
            Edit user
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Left: subscriptions and activity --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Subscriptions</h3>
                </div>
                <ul class="divide-y divide-gray-50">
                    @forelse($subscriptions as $subscription)
                        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900"><a href="{{ route('admin.subscriptions.show', $subscription) }}" class="hover:underline">{{ $subscription->productLabel() }} · {{ $subscription->platformLabel() }}</a></p>
                                <p class="mt-0.5 text-xs text-gray-400">{{ $subscription->created_at->timezone($timezone)->format('M j, Y') }} – {{ $subscription->expires_at?->timezone($timezone)->format('M j, Y') ?? 'no end date' }}{{ $subscription->priceLabel() ? ' · '.$subscription->priceLabel() : '' }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">@include('admin.partials.subscription-status')</div>
                        </li>
                    @empty
                        <li class="px-6 py-5 text-sm text-gray-400">This user has never subscribed.</li>
                    @endforelse
                </ul>
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Recent activity</h3>
                    <a href="{{ route('admin.activity-logs.index', ['user' => $user->id]) }}" class="text-xs font-medium text-gray-500 hover:text-gray-900">View all</a>
                </div>
                @include('admin.partials.user-activity-list')
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Latest emails</h3>
                </div>
                @include('admin.partials.email-list')
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Recent trail views</h3>
                </div>
                <ul class="divide-y divide-gray-50">
                    @forelse($visits as $visit)
                        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900">{{ $visit->trail?->name ?? 'Deleted trail' }}</p>
                                <p class="mt-0.5 text-xs text-gray-400">{{ collect([$visit->browser, $visit->platform])->filter()->implode(' on ') ?: ucfirst($visit->device_type) }}</p>
                            </div>
                            <span class="shrink-0 text-xs tabular-nums text-gray-500">{{ $visit->created_at->timezone($timezone)->format('M j, Y g:ia') }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-5 text-sm text-gray-400">No signed-in trail views.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Right: profile and devices --}}
        <div class="space-y-6">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Profile</h3>
                </div>
                <dl class="divide-y divide-gray-50">
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Email</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->email }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Email verified</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->email_verified_at?->timezone($timezone)->format('M j, Y') ?? 'No' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Phone</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->phone ?: '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Role</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->is_admin ? 'Admin' : 'Member' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Account</dt>
                        <dd class="break-all text-right text-sm text-gray-900"><span class="font-medium {{ $user->is_active ? 'text-emerald-600' : 'text-red-600' }}">{{ $user->is_active ? 'Active' : 'Suspended' }}</span></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Plan</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->planLabel() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Signs in with</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->signUpMethodLabel() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Joined</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->created_at->timezone($timezone)->format('M j, Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">Last active</dt>
                        <dd class="break-all text-right text-sm text-gray-900">{{ $user->last_active_at?->timezone($timezone)->format('M j, Y g:ia') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">App sign-ins</h3>
                </div>
                <ul class="divide-y divide-gray-50">
                    @forelse($devices as $device)
                        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900">{{ $device->name === 'ios' ? 'iOS' : Str::ucfirst($device->name) }} app</p>
                                <p class="mt-0.5 text-xs text-gray-400">Signed in {{ $device->created_at->timezone($timezone)->format('M j, Y') }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-gray-500">{{ $device->last_used_at ? 'Used '.$device->last_used_at->diffForHumans() : 'Not used yet' }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-5 text-sm text-gray-400">Not signed in to the app.</li>
                    @endforelse
                </ul>
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Terms and privacy accepted</h3>
                </div>
                <ul class="divide-y divide-gray-50">
                    @forelse($acceptances as $acceptance)
                        <li class="flex items-start justify-between gap-4 px-6 py-3.5">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900">{{ $acceptance->version?->title() ?? 'Document' }}</p>
                                <p class="mt-0.5 text-xs text-gray-400">{{ $acceptance->source === 'api' ? 'In the app' : 'On the website' }}</p>
                            </div>
                            <span class="shrink-0 text-xs tabular-nums text-gray-500">{{ $acceptance->accepted_at->timezone($timezone)->format('M j, Y g:ia') }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-5 text-sm text-gray-400">Nothing accepted yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

</div>
@endsection
