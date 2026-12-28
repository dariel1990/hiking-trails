{{--
    Search and sharing tags for /events. Views, months and category filters all point to
    the one main page; further list pages keep their own address.
--}}
@php
    $seoPage = $upcomingEvents->currentPage();
    $seoTitle = 'Events in Smithers, Telkwa & Bulkley Valley, BC'.($seoPage > 1 ? " (Page {$seoPage})" : '').' | '.setting('site_name');
    $seoDescription = 'Upcoming events in Smithers, Telkwa and the Bulkley Valley, BC. Browse the local events calendar for dates, times, venues and details.';
    $seoUrl = route('events.index', $seoPage > 1 ? ['page' => $seoPage] : []);
    $seoTimezone = config('app.local_timezone');

    $seoDate = fn ($date, $time): string => $time
        ? \Carbon\Carbon::parse($date->format('Y-m-d').' '.$time->format('H:i:s'), $seoTimezone)->toIso8601String()
        : $date->format('Y-m-d');

    $seoEvents = $upcomingEvents->getCollection()
        ->filter(fn ($event): bool => filled($event->location ?: $event->venue))
        ->values()
        ->map(function ($event, int $index) use ($seoDate): array {
            $lastDay = $event->end_date ?? $event->event_date;
            $endsNextMorning = $event->end_time && $event->event_time && ! $event->is_multi_day
                && $event->end_time->format('H:i') <= $event->event_time->format('H:i');

            return [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'item' => array_filter([
                    '@type' => 'Event',
                    'name' => $event->title,
                    'url' => route('local-events.show', $event->slug),
                    'description' => $event->description ? \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($event->description)), 300) : null,
                    'startDate' => $seoDate($event->event_date, $event->event_time),
                    'endDate' => $event->end_time || $event->is_multi_day
                        ? $seoDate($endsNextMorning ? $lastDay->copy()->addDay() : $lastDay, $event->end_time)
                        : null,
                    'image' => $event->cover_image_url ? url($event->cover_image_url) : null,
                    'location' => [
                        '@type' => 'Place',
                        'name' => $event->venue ?: $event->location,
                        'address' => $event->location ?: $event->venue,
                    ],
                    'organizer' => $event->organizer ? ['@type' => 'Organization', 'name' => $event->organizer] : null,
                ]),
            ];
        });

    /** Encoded here because a literal "@context" in the markup is compiled as a Blade directive. */
    $seoStructuredData = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $seoTitle,
        'description' => $seoDescription,
        'url' => $seoUrl,
        'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $seoEvents->all()],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<link rel="canonical" href="{{ $seoUrl }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:site_name" content="{{ setting('site_name') }}">
@if($slides->isNotEmpty())
<meta property="og:image" content="{{ url($slides->first()['url']) }}">
@endif
<script type="application/ld+json">{!! $seoStructuredData !!}</script>
