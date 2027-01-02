{{-- A labelled text or date box in a report filter form. Expects $name, $label, $value; optional $type and $placeholder. --}}
<label class="block">
    <span class="mb-1.5 block text-xs font-semibold text-gray-700">{{ $label }}</span>
    <input type="{{ $type ?? 'text' }}" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $placeholder ?? '' }}"
        class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-gray-400 focus:outline-none focus:ring-0">
</label>
