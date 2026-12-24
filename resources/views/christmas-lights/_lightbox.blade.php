{{-- Full-screen photo viewer for an entry's photos. --}}
<div x-show="lightbox.open" x-cloak x-transition.opacity
    class="lights-on-dark fixed inset-0 z-[60] flex flex-col bg-black/95"
    role="dialog" aria-modal="true" :aria-label="lightbox.entryId ? labels[lightbox.entryId] : ''"
    @touchstart.passive="touchStart = $event.changedTouches[0].clientX"
    @touchend.passive="swipe($event.changedTouches[0].clientX)">

    <div class="flex items-center justify-between gap-3 px-4 py-3 text-white">
        <p class="min-w-0 truncate font-semibold">
            <span x-text="lightbox.entryId ? labels[lightbox.entryId] : ''"></span>
            <span class="ml-2 text-sm font-normal text-white/60" x-show="currentPhotos().length > 1"
                x-text="`${lightbox.index + 1} / ${currentPhotos().length}`"></span>
        </p>
        <button type="button" @click="closeLightbox()" class="rounded-full p-2 hover:bg-white/10" aria-label="Close">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 pb-4" @click.self="closeLightbox()">
        <img :src="currentPhotos()[lightbox.index]" :alt="lightbox.entryId ? labels[lightbox.entryId] : ''"
            class="max-h-full max-w-full rounded-lg object-contain shadow-2xl">

        <template x-if="currentPhotos().length > 1">
            <div>
                <button type="button" @click="step(-1)" aria-label="Previous photo"
                    class="absolute left-3 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button" @click="step(1)" aria-label="Next photo"
                    class="absolute right-3 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </template>
    </div>

    <div class="flex justify-center px-4 pb-6" x-show="status === 'open' && !isPreview">
        <button type="button" @click="vote(lightbox.entryId)" :disabled="submitting"
            class="lights-vote-btn inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-semibold"
            :class="{ 'is-voted': votedEntryId === lightbox.entryId }"
            x-text="isGuest ? 'Sign in to vote' : (votedEntryId === lightbox.entryId ? '✓ Your vote' : `Vote for this ${noun}`)"></button>
    </div>
</div>
