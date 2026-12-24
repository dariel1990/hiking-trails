{{--
    Home page band promoting a current Christmas contest (lights or truck parade).
    Expects $lightsContest with active entries and their photos loaded.
--}}
@php
    $promoStatus = $lightsContest->status();
    $promoEntries = $lightsContest->entries;
    $promoPhotos = $promoEntries->map(fn ($entry) => $entry->photos->first())->filter()->take(3)->values();
    $promoResults = $lightsContest->canShowResults();
    $promoNouns = $lightsContest->wording('nouns');
    $promoTitleId = 'home-'.$lightsContest->wording('dom_id').'-title';

    [$promoChip, $promoCopy, $promoCta] = match (true) {
        $promoResults => ['And the winners are…', $lightsContest->wording('promo_results'), 'See the winners'],
        $promoStatus === 'open' => ['Voting is open', $lightsContest->wording('promo_open', ['date' => $lightsContest->localEndsAt()->format('F j')]), 'See the '.$promoNouns.' & vote'],
        $promoStatus === 'upcoming' => ['Voting opens soon', $lightsContest->wording('promo_upcoming', ['date' => $lightsContest->localStartsAt()->format('F j')]), 'Preview the '.$promoNouns],
        default => ['Voting closed', 'Thank you to everyone who voted. The winners will be announced soon.', 'See the '.$promoNouns],
    };
@endphp

@pushOnce('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mountains+of+Christmas:wght@700&display=swap" rel="stylesheet">
<style>
    .home-lights {
        --xmas-evergreen: #0F3D2E;
        --xmas-gold: #E87B35;
        background-color: var(--xmas-evergreen);
        background-image:
            radial-gradient(ellipse at 20% 0%, rgb(232 123 53 / .2), transparent 55%),
            radial-gradient(ellipse at 85% 100%, rgb(255 77 77 / .12), transparent 50%);
    }
    .home-lights p { color: inherit; }
    .home-lights-title { font-family: 'Mountains of Christmas', 'Playfair Display', Georgia, serif; font-weight: 700; letter-spacing: .01em; text-shadow: 0 0 28px rgb(251 146 60 / .45); }
    .home-lights-photo { box-shadow: 0 0 0 3px var(--xmas-gold), 0 22px 40px -16px rgb(0 0 0 / .6); }
</style>
@endPushOnce

<div x-data="lightsShareSheet()" style="--xmas-evergreen: #0F3D2E; --xmas-gold: #E87B35;">
<section class="home-lights relative isolate overflow-hidden text-white" aria-labelledby="{{ $promoTitleId }}">
    @include('christmas-lights._string-lights')
    @include('christmas-lights._snowfall')

    <div class="relative z-10 mx-auto grid max-w-7xl items-center gap-12 px-4 pb-20 pt-24 md:pb-24 lg:grid-cols-2">
        <div class="text-center lg:text-left">
            <span class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-semibold" style="background: var(--xmas-gold); color: #fff;">
                @if($promoStatus === 'open' && ! $promoResults)
                    <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-600 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-red-600"></span></span>
                @endif
                {{ $promoChip }}
            </span>

            <h2 id="{{ $promoTitleId }}" class="home-lights-title mt-5 text-5xl leading-tight text-white md:text-6xl">{{ $lightsContest->title }}</h2>
            <p class="mx-auto mt-4 max-w-xl text-base text-white/90 md:text-lg lg:mx-0">{{ $promoCopy }}</p>

            @if($promoEntries->isNotEmpty())
                <p class="mt-3 text-sm font-semibold text-accent-200">
                    {{ $promoEntries->count() }} {{ \Illuminate\Support\Str::plural($lightsContest->wording('noun'), $promoEntries->count()) }} in the running
                </p>
            @endif

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row lg:justify-start">
                <a href="{{ $lightsContest->pageUrl() }}" class="inline-flex items-center justify-center gap-2 rounded-full px-6 py-3 font-semibold shadow-lg transition hover:brightness-110" style="background: var(--xmas-gold); color: #fff;">
                    {{ $promoCta }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5-5 5M6 12h12"/></svg>
                </a>
                <button type="button"
                    @click="openShare({ url: @js($lightsContest->pageUrl()), title: @js($lightsContest->title), text: lightsShareText(@js($lightsContest->title), @js($promoStatus), @js($lightsContest->wording('noun'))) })"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-white/10 px-6 py-3 font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/20">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                    Share
                </button>
            </div>
        </div>

        @if($promoPhotos->isNotEmpty())
            <a href="{{ $lightsContest->pageUrl() }}" class="relative mx-auto block h-64 w-full max-w-md sm:h-72" aria-label="See the {{ $promoNouns }}">
                @foreach($promoPhotos as $index => $photo)
                    @php
                        $placement = [
                            'left-1/2 top-2 z-30 w-3/5 -translate-x-1/2',
                            'left-0 top-10 z-20 w-1/2 -rotate-6',
                            'right-0 top-12 z-10 w-1/2 rotate-6',
                        ][$index];
                    @endphp
                    <img src="{{ $photo->thumbnail_url }}" alt="" loading="lazy"
                        class="home-lights-photo absolute aspect-[4/3] rounded-2xl object-cover {{ $placement }}">
                @endforeach
            </a>
        @endif
    </div>
</section>

{{-- Outside the section: its `isolate` would trap the modal under the site header. --}}
@include('christmas-lights._share', ['shareTitleId' => $lightsContest->wording('dom_id').'-share-title'])
</div>

@pushOnce('scripts')
    @include('christmas-lights._share-script')
@endPushOnce
