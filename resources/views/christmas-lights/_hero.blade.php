{{-- Evergreen hero: garland, snow, title, status and a countdown. --}}
<section class="lights-hero lights-on-dark event-hero relative isolate overflow-hidden text-white">
    @include('christmas-lights._string-lights')
    @include('christmas-lights._snowfall')

    {{-- Not pt-20: the Android app's WebView zeroes .pt-20 to drop the site header gap. --}}
    <div class="relative z-10 mx-auto max-w-6xl px-4 pb-24 pt-[5rem] md:pb-28 md:pt-24">
        <div class="mx-auto max-w-3xl text-center">
            <p class="event-eyebrow text-xs font-bold uppercase tracking-[0.25em]">{{ setting('site_name') }} presents</p>
            <h1 class="mt-3 text-5xl leading-tight md:text-7xl" style="color: #fff; text-shadow: 0 0 28px rgb(255 214 102 / .45);">
                {{ $contest->title }}
            </h1>
            @if($contest->description)
                <p class="mx-auto mt-5 max-w-2xl text-base text-white/90 md:text-lg">{{ $contest->description }}</p>
            @endif

            <div class="mt-7 flex justify-center">
                @switch($status)
                    @case('upcoming')
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold text-white ring-1 ring-white/25">
                            <span class="h-2 w-2 rounded-full bg-accent-300"></span> Voting opens soon
                        </span>
                        @break
                    @case('open')
                        <span class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-semibold" style="background: var(--xmas-gold); color: #fff;">
                            <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-600 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-red-600"></span></span>
                            Voting is open
                        </span>
                        @break
                    @default
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold text-white ring-1 ring-white/25">Voting closed</span>
                @endswitch
            </div>

            @if($status !== 'closed' && ($status === 'upcoming' ? $contest->voting_starts_at : $contest->voting_ends_at))
                <div class="mt-6" x-cloak x-show="countdown.total > 0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/85">
                        {{ $status === 'upcoming' ? 'Voting opens in' : 'Voting closes in' }}
                    </p>
                    <div class="mt-3 flex justify-center gap-2 sm:gap-3">
                        @foreach(['days' => 'Days', 'hours' => 'Hours', 'minutes' => 'Min', 'seconds' => 'Sec'] as $unit => $unitLabel)
                            <div class="lights-countdown-cell w-16 rounded-2xl py-2.5 sm:w-20" data-snow-ledge>
                                <span class="block text-2xl font-bold tabular-nums text-white sm:text-3xl" x-text="String(countdown.{{ $unit }}).padStart(2, '0')">--</span>
                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-white/80">{{ $unitLabel }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-white/80">
                        {{ $status === 'upcoming'
                            ? $contest->localStartsAt()->format('l, F j \a\t g:i A')
                            : 'Until '.$contest->localEndsAt()->format('l, F j \a\t g:i A') }}
                    </p>
                </div>
            @endif

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="#entries" class="inline-flex items-center justify-center gap-2 rounded-full px-6 py-3 font-semibold shadow-lg transition hover:brightness-110" style="background: var(--xmas-gold); color: #fff;">
                    {{ 'See the '.$contest->wording('nouns').($status === 'open' ? ' & vote' : '') }}
                </a>
                @if($mapPins->isNotEmpty())
                    <a href="#lights-tour" class="inline-flex items-center justify-center gap-2 rounded-full bg-white/10 px-6 py-3 font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/20">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        Lights tour map
                    </a>
                @endif
                @unless($isPreview)
                <button type="button" @click="share()" class="inline-flex items-center justify-center gap-2 rounded-full bg-white/10 px-6 py-3 font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/20">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                    Share
                </button>
                @endunless
            </div>
        </div>

        @unless($showResults)
            <ol class="mx-auto mt-14 grid max-w-4xl gap-4 sm:grid-cols-3">
                @foreach([
                    ['Browse', $contest->wording('step_browse')],
                    ['Sign in', 'Use your '.setting('site_name').' account — the same one as the app.'],
                    ['Vote', 'Pick your one favourite. You can change it until voting closes.'],
                ] as $i => [$stepTitle, $stepText])
                    <li class="rounded-2xl bg-[#0B2E22]/80 p-5 ring-1 ring-white/20 backdrop-blur-sm" data-snow-ledge>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold" style="background: var(--xmas-gold); color: #fff;">{{ $i + 1 }}</span>
                        <p class="mt-3 text-base font-semibold text-white">{{ $stepTitle }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-white/85">{{ $stepText }}</p>
                    </li>
                @endforeach
            </ol>
        @endunless
    </div>
</section>
