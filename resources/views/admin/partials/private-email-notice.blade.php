{{-- Says how many Apple private-email accounts are left out. Expects $count, $noun and $filters. --}}
@if($count > 0)
    @php($isShowing = $filters['private_emails'] === 'show')
    <p class="mt-0.5 text-xs text-gray-400">
        {{ $count }} {{ Str::plural($noun, $count) }} with an Apple private email {{ $isShowing ? 'included' : 'hidden' }} ·
        <a href="{{ request()->fullUrlWithQuery(['private_emails' => $isShowing ? null : 'show', 'page' => null]) }}" class="font-medium text-gray-600 underline hover:text-gray-900">{{ $isShowing ? 'Hide' : 'Show' }}</a>
    </p>
@endif
