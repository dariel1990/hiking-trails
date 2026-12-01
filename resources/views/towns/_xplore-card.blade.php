{{--
    A photo-led card in a section's "Top picks" row on the branded town page. Takes a Trail (hike or
    fishing lake) or a Business, plus the section's icon for cards without a photo. Reads only
    eager-loaded media, so a row of cards costs no extra queries.
--}}
@php
    $chips = [];

    if ($item instanceof \App\Models\Business) {
        $media = $item->media->firstWhere('is_primary', true) ?? $item->media->where('media_type', 'photo')->first();
        $imageUrl = $media?->thumbnail_url;
        $href = route('businesses.public.show', $item->slug);
        $chips[] = $item->business_type_label;
    } else {
        $media = $item->trailMedia->first();
        $imageUrl = $media?->thumbnail_url;
        $href = $item->publicUrl();

        if ($item->isFishingLake()) {
            $chips = collect($item->fish_species ?? [])
                ->map(fn ($species) => \Illuminate\Support\Str::before($species, ' ('))
                ->take(2)
                ->all();
        } else {
            if ($item->distance_km) {
                $chips[] = rtrim(rtrim(number_format((float) $item->distance_km, 1), '0'), '.').' km';
            }
            if ($item->difficulty_level) {
                $chips[] = $item->difficulty_text;
            }
        }
    }
@endphp
<a href="{{ $href }}"
   class="group flex h-full flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-stone-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-stone-900/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
    <div class="relative aspect-[4/3] overflow-hidden bg-[var(--brand-secondary)]">
        @if($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $item->name }}" width="480" height="360" loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[var(--brand-primary)] to-[var(--brand-secondary)]">
                <i class="{{ $icon ?? 'fas fa-mountain-sun' }} text-4xl text-white/70" aria-hidden="true"></i>
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-3 p-4">
        <h4 class="line-clamp-2 font-body text-base font-semibold leading-snug text-stone-900 group-hover:text-[var(--brand-primary)]">{{ $item->name }}</h4>
        @if($chips !== [])
            <ul class="mt-auto flex flex-wrap gap-1.5">
                @foreach($chips as $chip)
                    <li class="rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-600">{{ $chip }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</a>
