{{-- Apply and Clear buttons. Expects $clearUrl and $isFiltered. --}}
<div class="mt-4 flex items-center gap-2">
    <button type="submit"
        class="inline-flex items-center rounded-lg bg-gray-900 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-all hover:bg-gray-700 active:scale-95">
        Apply filters
    </button>
    @if($isFiltered)
        <a href="{{ $clearUrl }}"
            class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-medium text-gray-600 shadow-sm transition-all hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900 active:scale-95">
            Clear
        </a>
    @endif
</div>
