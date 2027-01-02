{{-- A sortable table heading. Expects $key, $label and $filters; optional $padding. --}}
@php
    $isSorted = $filters['sort'] === $key;
    $nextDirection = $isSorted && $filters['dir'] === 'desc' ? 'asc' : 'desc';
@endphp
<th class="h-11 {{ $padding ?? 'px-4' }} text-left align-middle text-xs font-semibold uppercase tracking-wider text-gray-400"
    @if($isSorted) aria-sort="{{ $filters['dir'] === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'dir' => $nextDirection, 'page' => null]) }}"
        class="inline-flex items-center gap-1 whitespace-nowrap transition-colors hover:text-gray-700 {{ $isSorted ? 'text-gray-700' : '' }}">
        {{ $label }}
        <span aria-hidden="true">{{ $isSorted ? ($filters['dir'] === 'asc' ? '↑' : '↓') : '↕' }}</span>
    </a>
</th>
