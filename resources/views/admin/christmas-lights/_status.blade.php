{{-- Status pills for a contest. Expects $contest. --}}
<div class="flex flex-wrap gap-1.5">
    @if(! $contest->is_published)
        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600">Draft</span>
    @endif
    @switch($contest->status())
        @case('upcoming')
            <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-800">Voting not open yet</span>
            @break
        @case('open')
            <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Voting open</span>
            @break
        @default
            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Voting closed</span>
    @endswitch
    @if($contest->results_published)
        <span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-semibold text-purple-800">Results public</span>
    @endif
</div>
