{{--
    Trail Overview tab media preview. Indexes point back into $generalMedia so clicks
    reuse the existing 'trail-general' carousel list (and its Pro video gating).
--}}
@php
    $overviewMediaItems = collect($generalMedia ?? [])
        ->map(function ($media, $index): array {
            $isVideo = $media->media_type !== 'photo';
            $thumb = $isVideo ? $media->thumbnail_url : asset('storage/'.$media->storage_path);
            $thumb = $isVideo && str_contains($thumb, 'video-placeholder') ? null : $thumb;

            return [
                'index' => $index,
                'media_type' => $media->media_type,
                'is_video' => $isVideo,
                'is_featured' => (bool) $media->is_featured,
                'thumb' => $thumb,
                'thumb_large' => $thumb,
                'caption' => $media->caption,
            ];
        })
        ->filter(fn (array $item): bool => in_array($item['media_type'], ['photo', 'video_url', 'video'], true));
@endphp

@include('partials.overview-media', [
    'items' => $overviewMediaItems,
    'layout' => $trail->overview_media_layout ?? 'gallery',
    'name' => $trail->name,
    'openFunction' => "openMediaCarousel('trail-general', ",
    'viewAllAction' => "document.querySelector('.tab-button[data-tab=photos]')?.click(); document.querySelector('.tab-nav')?.scrollIntoView({ behavior: 'smooth' });",
])
