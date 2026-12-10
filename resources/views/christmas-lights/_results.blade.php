{{-- Winners podium, shown once voting has closed and an admin publishes the results. --}}
@php
    $podium = $ranked->take(3);
    $medals = ['1st place', '2nd place', '3rd place'];
@endphp
<section id="results" class="mx-auto max-w-6xl scroll-mt-24 px-4 pt-14 md:pt-20">
    <div class="mx-auto max-w-2xl text-center">
        <p class="event-eyebrow text-xs font-bold uppercase tracking-[0.2em]">The results are in</p>
        <h2 class="mt-2 text-4xl text-forest-900 md:text-6xl">And the winners are…</h2>
        <p class="mt-3 text-gray-600">{{ number_format($ranked->sum('votes_count')) }} votes cast. Thank you to every house that lit up Smithers this year!</p>
    </div>

    <div class="mt-10 grid items-end gap-6 md:grid-cols-3">
        @foreach($podium as $place => $entry)
            @php
                $order = [1 => 'md:order-2', 2 => 'md:order-1', 3 => 'md:order-3'][$place + 1];
                $photo = $entry->photos->first();
            @endphp
            <a href="#entry-{{ $entry->id }}" @click.prevent="scrollToEntry({{ $entry->id }})"
                class="{{ $order }} group block overflow-hidden rounded-3xl border border-[var(--xmas-line)] bg-white shadow-sm transition hover:shadow-xl {{ $place === 0 ? 'md:-translate-y-4 ring-4 ring-accent-300/70' : '' }}">
                <div class="relative {{ $place === 0 ? 'aspect-[4/3]' : 'aspect-[16/10]' }} overflow-hidden bg-[var(--xmas-evergreen)]">
                    @if($photo)
                        <img src="{{ $photo->url }}" alt="{{ $entry->label() }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                    @endif
                    <span class="lights-medal-{{ $place + 1 }} absolute left-4 top-4 rounded-full px-3 py-1 text-xs font-extrabold uppercase tracking-wider shadow">
                        {{ $medals[$place] }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-3 p-5">
                    <div class="min-w-0">
                        <p class="truncate text-lg font-bold text-forest-900">{{ $entry->label() }}</p>
                        @if($entry->show_address)
                            <p class="truncate text-sm text-gray-500">{{ $entry->address }}</p>
                        @endif
                    </div>
                    <p class="shrink-0 text-right">
                        <span class="block text-2xl font-extrabold text-forest-900">{{ number_format($entry->votes_count) }}</span>
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500">{{ \Illuminate\Support\Str::plural('vote', $entry->votes_count) }}</span>
                    </p>
                </div>
            </a>
        @endforeach
    </div>

    @if($ranked->count() > 3)
        <ol class="mx-auto mt-10 max-w-3xl divide-y divide-[var(--xmas-line)] overflow-hidden rounded-2xl border border-[var(--xmas-line)] bg-white" start="4">
            @foreach($ranked->slice(3) as $offset => $entry)
                <li>
                    <a href="#entry-{{ $entry->id }}" @click.prevent="scrollToEntry({{ $entry->id }})" class="flex items-center gap-4 px-5 py-3 hover:bg-[var(--xmas-cream)]">
                        <span class="w-8 text-sm font-bold text-gray-400">{{ $offset + 1 }}.</span>
                        <span class="min-w-0 flex-1 truncate font-medium text-forest-900">{{ $entry->label() }}</span>
                        <span class="text-sm font-semibold text-gray-600">{{ number_format($entry->votes_count) }} {{ \Illuminate\Support\Str::plural('vote', $entry->votes_count) }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif
</section>
