{{--
    Business Overview tab media preview. Indexes point into $business->media, the same
    order as the lightbox's 'all' list. Business videos are free for everyone.
--}}
@php
    $overviewMediaItems = $business->media->values()->map(function ($media, $index): array {
        $isVideo = $media->media_type !== 'photo';

        return [
            'index' => $index,
            'is_video' => $isVideo,
            'is_featured' => $media->is_primary,
            'thumb' => $media->thumbnail_url,
            'thumb_large' => $isVideo ? str_replace('mqdefault', 'hqdefault', (string) $media->thumbnail_url) : $media->url,
            'caption' => $media->caption,
        ];
    });
@endphp

@include('partials.overview-media', [
    'items' => $overviewMediaItems,
    'layout' => $business->overview_media_layout ?? 'gallery',
    'name' => $business->name,
    'openFunction' => "openLightbox('all', ",
    'viewAllAction' => "openLightbox('all', 0)",
])
