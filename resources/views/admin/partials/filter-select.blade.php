{{-- A labelled dropdown in a report filter form. Expects $name, $label, $options, $value and $all (text for "no filter"). --}}
<label class="block">
    <span class="mb-1.5 block text-xs font-semibold text-gray-700">{{ $label }}</span>
    <select name="{{ $name }}"
        class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-gray-400 focus:outline-none focus:ring-0">
        @isset($all)
            <option value="">{{ $all }}</option>
        @endisset
        @foreach($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $optionValue === $value)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</label>
