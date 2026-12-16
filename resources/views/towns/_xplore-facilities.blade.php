{{--
    The town's facilities and points of interest on the branded page; each opens on the map.
    Takes $facilities (with media), $number (section number) and $tinted.
--}}
<section id="facilities" class="{{ $tinted ? 'bg-stone-50' : 'bg-white' }} pt-20 pb-24 sm:pt-28 sm:pb-32">
    <div class="mx-auto max-w-6xl px-5">
        <div class="reveal max-w-2xl">
            <p class="mb-4 flex items-center gap-3 text-sm font-semibold tabular-nums text-[var(--brand-primary)]">
                <span>{{ str_pad($number, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="h-px w-10 bg-[var(--brand-primary)] opacity-40" aria-hidden="true"></span>
                <i class="fas fa-circle-info" aria-hidden="true"></i>
            </p>
            <h2 class="text-4xl font-semibold leading-tight tracking-tight text-stone-900 text-balance sm:text-5xl">Facilities</h2>
            <p class="mt-5 text-[1.05rem] leading-relaxed text-stone-600 text-pretty sm:text-lg">Handy places and points of interest around {{ $town->name }}.</p>
        </div>

        <ul class="mt-12 grid gap-6 md:grid-cols-2">
            @foreach($facilities as $facility)
                @php
                    $photos = $facility->media->where('media_type', 'photo');
                    $photoUrl = ($photos->firstWhere('is_primary', true) ?? $photos->first())?->thumbnail_url;
                    $type = preg_replace('/^[^\p{L}]+/u', '', \App\Models\Facility::getFacilityTypes()[$facility->facility_type] ?? $facility->facility_type_label);
                @endphp
                <li class="reveal" style="--reveal-delay: {{ ($loop->index % 2) * 80 }}ms">
                    <a href="{{ $town->facilityMapUrl($facility) }}"
                       class="group flex h-full flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-stone-900/10 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-stone-900/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
                        <div class="aspect-[16/9] overflow-hidden bg-gradient-to-br from-[var(--brand-primary)] to-[var(--brand-secondary)]">
                            @if($photoUrl)
                                <img src="{{ $photoUrl }}" alt="{{ $facility->name }}" width="800" height="450" loading="lazy" decoding="async"
                                     class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.03]">
                            @else
                                <div class="flex h-full items-center justify-center">
                                    <i class="fas fa-location-dot text-5xl text-white/70" aria-hidden="true"></i>
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <p class="text-sm font-medium text-stone-500">{{ $type }}</p>
                            <h3 class="mt-1 text-xl font-semibold leading-snug text-stone-900">{{ $facility->name }}</h3>
                            @if($facility->description)
                                <p class="mt-3 line-clamp-4 leading-relaxed text-stone-600">{{ Str::squish(strip_tags($facility->description)) }}</p>
                            @endif
                            <span class="mt-auto inline-flex items-center gap-2 pt-5 font-semibold text-[var(--brand-primary)] group-hover:underline">
                                <i class="fas fa-map-location-dot" aria-hidden="true"></i>
                                See it on the map
                            </span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
