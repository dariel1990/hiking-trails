{{--
    The town's self-guided tours on the branded page: photo, summary and the stops in order.
    Takes $tours (with stops and what they link to), $number (section number) and $tinted.
--}}
<section id="tours" class="{{ $tinted ? 'bg-stone-50' : 'bg-white' }} pt-20 pb-24 sm:pt-28 sm:pb-32">
    <div class="mx-auto max-w-6xl px-5">
        <div class="reveal max-w-2xl">
            <p class="mb-4 flex items-center gap-3 text-sm font-semibold tabular-nums text-[var(--brand-primary)]">
                <span>{{ str_pad($number, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="h-px w-10 bg-[var(--brand-primary)] opacity-40" aria-hidden="true"></span>
                <i class="fas fa-route" aria-hidden="true"></i>
            </p>
            <h2 class="text-4xl font-semibold leading-tight tracking-tight text-stone-900 text-balance sm:text-5xl">Tours</h2>
            <p class="mt-5 text-[1.05rem] leading-relaxed text-stone-600 text-pretty sm:text-lg">Self-guided routes around {{ $town->name }}. Go at your own pace, stop by stop.</p>
        </div>

        <div class="mt-12 flex flex-col gap-10">
            @foreach($tours as $tour)
                @php
                    $chips = array_filter([
                        $tour->stops->count().' '.Str::plural('stop', $tour->stops->count()),
                        $tour->duration_estimate,
                        $tour->difficulty_summary,
                        $tour->total_driving_km ? number_format((float) $tour->total_driving_km).' km drive' : null,
                    ]);
                @endphp
                <article class="reveal grid overflow-hidden rounded-3xl bg-white shadow-xl shadow-stone-900/10 ring-1 ring-stone-900/5 lg:grid-cols-12">
                    <div class="relative min-h-64 bg-gradient-to-br from-[var(--brand-primary)] to-[var(--brand-secondary)] lg:col-span-6">
                        @if($tour->cover_image_url)
                            <img src="{{ $tour->cover_image_url }}" alt="{{ $tour->title }}" width="1200" height="900" loading="lazy" decoding="async"
                                 class="aspect-[4/3] h-full w-full object-cover lg:absolute lg:inset-0 lg:aspect-auto">
                        @else
                            <i class="fas fa-route absolute inset-0 flex items-center justify-center text-5xl text-white/70" aria-hidden="true"></i>
                        @endif
                    </div>

                    <div class="p-6 sm:p-10 lg:col-span-6">
                        <h3 class="text-2xl font-semibold leading-tight text-stone-900 sm:text-3xl">{{ $tour->title }}</h3>
                        @if($tour->tagline)
                            <p class="mt-2 text-lg leading-relaxed text-stone-600">{{ $tour->tagline }}</p>
                        @endif
                        <ul class="mt-5 flex flex-wrap gap-2">
                            @foreach($chips as $chip)
                                <li class="rounded-md bg-stone-100 px-2.5 py-1 text-sm font-medium text-stone-600">{{ $chip }}</li>
                            @endforeach
                        </ul>

                        @if($tour->stops->isNotEmpty())
                            <ol class="mt-6 grid gap-x-6 gap-y-2.5 sm:grid-cols-2" aria-label="Stops on the {{ $tour->title }}">
                                @foreach($tour->stops as $stop)
                                    <li class="flex items-start gap-3 text-stone-700">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[var(--brand-primary)] text-xs font-semibold tabular-nums text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                                        {{ $stop->displayName() }}
                                    </li>
                                @endforeach
                            </ol>
                        @endif

                        <a href="{{ route('map', ['tour' => $tour->slug, 'town' => $town->slug]) }}" aria-label="See the tour: {{ $tour->title }}"
                           class="mt-8 inline-flex items-center justify-center gap-2 rounded-full bg-[var(--brand-primary)] px-6 py-3.5 font-semibold text-white shadow-md shadow-stone-900/10 transition duration-200 hover:-translate-y-0.5 hover:brightness-110 active:translate-y-0 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] focus-visible:ring-offset-2">
                            <i class="fas fa-route" aria-hidden="true"></i>
                            See the tour
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
