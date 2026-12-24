{{-- One house or float: photo carousel, address and directions (houses only) and the vote button. Expects $entry. --}}
@php
    $photos = $entry->photos;
@endphp
<article id="entry-{{ $entry->id }}"
    class="lights-card flex scroll-mt-28 flex-col overflow-hidden rounded-3xl border border-[var(--xmas-line)] bg-white"
    :class="{ 'is-voted': votedEntryId === {{ $entry->id }}, 'is-highlighted': highlightedId === {{ $entry->id }} }"
    x-data="{ slide: 0, count: {{ $photos->count() }} }">

    <div class="relative aspect-[4/3] overflow-hidden bg-[var(--xmas-evergreen)]">
        @forelse($photos as $index => $photo)
            <button type="button" class="absolute inset-0 h-full w-full" x-show="slide === {{ $index }}" @if($index > 0) x-cloak @endif
                @click="openLightbox({{ $entry->id }}, {{ $index }})" aria-label="View photo {{ $index + 1 }} of {{ $entry->label() }} full size">
                <img src="{{ $photo->url }}" alt="{{ $contest->wording('photo_alt', ['label' => $entry->label()]) }}, photo {{ $index + 1 }}"
                    class="h-full w-full object-cover" loading="lazy" decoding="async">
            </button>
        @empty
            <div class="flex h-full items-center justify-center text-sm text-white/60">Photos coming soon</div>
        @endforelse

        <span class="lights-number absolute left-4 top-4 flex h-11 w-11 items-center justify-center rounded-full text-lg font-extrabold">
            {{ $entry->entry_number }}
        </span>

        @if($photos->count() > 1)
            <button type="button" @click="slide = (slide - 1 + count) % count" aria-label="Previous photo"
                class="absolute left-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur hover:bg-black/65">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="button" @click="slide = (slide + 1) % count" aria-label="Next photo"
                class="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur hover:bg-black/65">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
            <div class="absolute inset-x-0 bottom-3 flex justify-center gap-1.5">
                @foreach($photos as $index => $photo)
                    <button type="button" @click="slide = {{ $index }}" aria-label="Show photo {{ $index + 1 }}"
                        class="h-2 rounded-full transition-all" :class="slide === {{ $index }} ? 'w-5 bg-white' : 'w-2 bg-white/55'"></button>
                @endforeach
            </div>
        @endif

        @if($showResults)
            <span class="absolute right-4 top-4 rounded-full bg-white/95 px-3 py-1 text-sm font-bold text-forest-900 shadow">
                {{ number_format($entry->votes_count) }} {{ \Illuminate\Support\Str::plural('vote', $entry->votes_count) }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-xl font-bold text-forest-900">{{ $entry->label() }}</h3>
        @if($entry->show_address)
            <p class="mt-1 flex items-start gap-1.5 text-sm text-gray-600">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                {{ $entry->address }}
            </p>
        @endif
        @if($entry->description)
            <p class="mt-3 text-sm text-gray-700">{{ $entry->description }}</p>
        @endif

        <div class="mt-auto flex items-center gap-2 pt-5">
            <button type="button"
                class="lights-vote-btn inline-flex flex-1 items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold transition"
                :class="{ 'is-voted': votedEntryId === {{ $entry->id }} }"
                :disabled="isPreview || status !== 'open' || submitting"
                @click="vote({{ $entry->id }})">
                <template x-if="status === 'upcoming'"><span>Voting opens soon</span></template>
                <template x-if="status === 'closed'"><span>Voting closed</span></template>
                <template x-if="status === 'open' && isGuest"><span>Sign in to vote</span></template>
                <template x-if="status === 'open' && !isGuest && votedEntryId === {{ $entry->id }}">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        Your vote
                    </span>
                </template>
                <template x-if="status === 'open' && !isGuest && votedEntryId !== {{ $entry->id }}">
                    <span x-text="votedEntryId ? 'Change vote to #{{ $entry->entry_number }}' : 'Vote for #{{ $entry->entry_number }}'"></span>
                </template>
            </button>

            @if($entry->show_address)
                <a href="{{ $entry->directionsUrl() }}" target="_blank" rel="noopener"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-gray-200 px-4 py-2.5 text-sm font-semibold text-forest-700 transition hover:border-forest-600 hover:text-forest-900"
                    title="Directions to {{ $entry->label() }}">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    Directions
                </a>
            @endif

            @unless($isPreview)
            <button type="button" @click="share({{ $entry->id }})"
                class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-full border border-gray-200 text-forest-700 transition hover:border-forest-600 hover:text-forest-900"
                title="Share {{ $entry->label() }}" aria-label="Share {{ $entry->label() }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
            </button>
            @endunless
        </div>
    </div>
</article>
