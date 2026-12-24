@extends('layouts.public')

@php
    $isChristmas = true;
    $status = $contest->status();
    $pageDescription = \Illuminate\Support\Str::limit(
        $contest->description ?: $contest->wording('meta_description'),
        200
    );
    $coverPhoto = $entries->first()?->photos->first();
    $user = auth()->user();
    $votedEntry = $userVoteEntryId ? $entries->firstWhere('id', $userVoteEntryId) : null;
    $entryLabels = $entries->mapWithKeys(fn ($entry) => [$entry->id => $entry->label()]);
    $entryPhotos = $entries->mapWithKeys(fn ($entry) => [$entry->id => $entry->photos->map(fn ($photo) => $photo->url)->values()]);
@endphp

@section('title', $contest->title.' — '.setting('site_name'))
@section('meta_description', $pageDescription)
@section('canonical', $contest->pageUrl())
@if($isPreview)
    @section('robots', 'noindex,nofollow')
@endif

@push('meta')
    @include('partials.seo-meta', [
        'title' => $contest->title,
        'description' => $pageDescription,
        'image' => $coverPhoto ? url($coverPhoto->url) : null,
        'url' => $shareUrl,
    ])
@endpush

@push('styles')
    @include('christmas-lights._styles')
@endpush

@section('content')
<div class="event-page event-surface min-h-screen" data-theme="christmas"
    x-data="lightsContest({
        votedEntryId: @js($userVoteEntryId),
        status: @js($status),
        isGuest: @js($user === null),
        isVerified: @js($user?->hasVerifiedEmail() ?? false),
        voteUrl: @js(route($contest->wording('route').'.vote', $contest)),
        signInUrl: @js(route($contest->wording('route').'.sign-in')),
        verifyUrl: @js(route('verification.notice')),
        startsAt: @js($contest->voting_starts_at?->toIso8601String()),
        endsAt: @js($contest->voting_ends_at?->toIso8601String()),
        labels: @js($entryLabels),
        photos: @js($entryPhotos),
        shareUrl: @js($shareUrl),
        contestTitle: @js($contest->title),
        noun: @js($contest->wording('noun')),
        isPreview: @js($isPreview),
    })"
    @keydown.escape.window="closeLightbox()"
    @keydown.arrow-right.window="lightbox.open && step(1)"
    @keydown.arrow-left.window="lightbox.open && step(-1)">

    @includeWhen($isPreview, 'christmas-lights._preview-bar')
    @include('christmas-lights._hero')

    @if($user && ! $user->hasVerifiedEmail() && $status === 'open')
        <div class="mx-auto max-w-6xl px-4 pt-8">
            <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm"><strong>One more step:</strong> verify your email address to cast your vote.</p>
                <a href="{{ route('verification.notice') }}" class="inline-flex shrink-0 items-center justify-center rounded-full bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600">Verify email</a>
            </div>
        </div>
    @endif

    @if($showResults)
        @include('christmas-lights._results')
    @elseif($status === 'closed')
        <div class="mx-auto max-w-3xl px-4 pt-12 text-center">
            <div class="rounded-3xl border border-[var(--xmas-line)] bg-white/80 px-6 py-8 shadow-sm">
                <p class="event-eyebrow text-xs font-bold uppercase tracking-[0.2em]">Voting has closed</p>
                <h2 class="mt-2 text-4xl text-forest-900 md:text-5xl">Winners announced soon</h2>
                <p class="mt-3 text-gray-600">Thank you to everyone who voted. Check back here for the winning {{ $contest->wording('nouns') }}.</p>
            </div>
        </div>
    @endif

    @if($mapPins->isNotEmpty())
        @include('christmas-lights._map')
    @endif

    {{-- Entries --}}
    <section id="entries" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-14 md:py-20">
        <div class="mx-auto max-w-2xl text-center">
            <p class="event-eyebrow text-xs font-bold uppercase tracking-[0.2em]">The {{ $contest->wording('nouns') }}</p>
            <h2 class="mt-2 text-4xl text-forest-900 md:text-5xl">
                {{ $entries->count() }} {{ \Illuminate\Support\Str::plural($contest->wording('running_noun'), $entries->count()) }} in the running
            </h2>
            <p class="mt-3 text-gray-600">
                @switch($status)
                    @case('upcoming') {{ $contest->localStartsAt() ? 'Voting opens '.$contest->localStartsAt()->format('l, F j \a\t g:i A').'.' : 'Voting opens soon.' }} Take a look around in the meantime! @break
                    @case('open') Tap a photo to see it full size, then vote for your favourite. You can change your vote until {{ $contest->localEndsAt()?->format('F j \a\t g:i A') ?? 'voting closes' }}. @break
                    @default {{ $contest->wording('closed_browse') }}
                @endswitch
            </p>
        </div>

        @if($entries->isEmpty())
            <p class="mt-12 text-center text-gray-500">Entries will appear here soon.</p>
        @else
            <div class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($entries as $entry)
                    @include('christmas-lights._entry-card', ['entry' => $entry])
                @endforeach
            </div>
        @endif

        @if($contest->photo_credit)
            <p class="mt-10 text-center text-sm text-gray-500">Photos: {{ $contest->photo_credit }}</p>
        @endif
    </section>

    @include('local-events.partials._christmas-signoff', ['class' => 'mt-0'])

    {{-- Your vote, kept in view on phones --}}
    <div x-show="votedEntryId && status === 'open'" x-cloak x-transition.opacity
        class="fixed inset-x-3 bottom-3 z-40 md:hidden">
        <button type="button" @click="scrollToEntry(votedEntryId)"
            class="flex w-full items-center justify-between gap-3 rounded-2xl px-4 py-3 text-left shadow-2xl"
            style="background: var(--xmas-evergreen); box-shadow: 0 0 0 2px var(--xmas-gold), 0 18px 40px -12px rgb(0 0 0 / .45);">
            <span class="min-w-0">
                <span class="block text-[11px] font-semibold uppercase tracking-wider" style="color: var(--xmas-gold);">Your vote</span>
                <span class="block truncate font-semibold text-white" x-text="labels[votedEntryId]"></span>
            </span>
            <span class="shrink-0 text-xs text-white/70">Change anytime<br>before {{ $contest->localEndsAt()?->format('M j') ?? 'voting closes' }}</span>
        </button>
    </div>

    {{-- Toast --}}
    <div x-show="toast.show" x-cloak x-transition
        class="lights-on-dark fixed left-1/2 top-24 z-50 w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 rounded-2xl px-5 py-4 text-center text-white shadow-2xl"
        :class="toast.error ? 'bg-red-600' : ''"
        :style="toast.error ? '' : 'background: var(--xmas-evergreen); box-shadow: 0 0 0 2px var(--xmas-gold), 0 20px 40px -12px rgb(0 0 0 / .4);'"
        role="status" aria-live="polite">
        <p class="font-semibold text-white" x-text="toast.message"></p>
    </div>

    @include('christmas-lights._lightbox')
    @include('christmas-lights._share', ['shareTitleId' => $contest->wording('dom_id').'-share-title'])
</div>
@endsection

@push('scripts')
    @include('christmas-lights._script')
    @if($mapPins->isNotEmpty())
        @include('christmas-lights._map-script')
    @endif
@endpush
