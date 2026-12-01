@php
    $filter = $section->listing_filter ?? [];
    $selectedActivities = old('activities', $filter['activities'] ?? []);
    $selectedBusinessTypes = old('business_types', $filter['business_types'] ?? []);
    $listingType = old('listing_type', $section->listing_type);
    $input = 'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm';
@endphp

@if($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        <p class="font-semibold mb-2">Please fix the following:</p>
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-3" x-data="{ listing: @js($listingType) }">
    <div class="lg:col-span-2 space-y-6">
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-semibold">Content</h3>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-sm font-medium mb-1.5">Menu title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" id="title" required maxlength="255" value="{{ old('title', $section->title) }}" placeholder="Hike" class="{{ $input }}">
                </div>
                <div>
                    <label for="anchor" class="block text-sm font-medium mb-1.5">Anchor</label>
                    <input type="text" name="anchor" id="anchor" maxlength="64" value="{{ old('anchor', $section->anchor) }}" placeholder="hike" class="{{ $input }}">
                    <p class="mt-1 text-xs text-muted-foreground">The <code>#link</code>. Blank = from title.</p>
                </div>
            </div>

            <div>
                <label for="icon" class="block text-sm font-medium mb-1.5">Icon</label>
                <input type="text" name="icon" id="icon" maxlength="64" value="{{ old('icon', $section->icon) }}" placeholder="fas fa-person-hiking" class="{{ $input }}">
                <p class="mt-1 text-xs text-muted-foreground">
                    A Font Awesome 6 class, e.g. <code>fas fa-person-hiking</code>, <code>fas fa-person-biking</code>,
                    <code>fas fa-fish</code>, <code>fas fa-bag-shopping</code>, <code>fas fa-bed</code>.
                </p>
            </div>

            <div>
                <label for="body" class="block text-sm font-medium mb-1.5">Write-up</label>
                <textarea name="body" id="body" rows="7" class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm">{{ old('body', $section->body) }}</textarea>
                <p class="mt-1 text-xs text-muted-foreground">A short paragraph or two. Supports **bold**, *italic*, [links](https://…) and lists.</p>
            </div>
        </div>

        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-semibold">Buttons</h3>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="app_link_label" class="block text-sm font-medium mb-1.5">App button label</label>
                    <input type="text" name="app_link_label" id="app_link_label" maxlength="255" value="{{ old('app_link_label', $section->app_link_label) }}"
                           placeholder="Explore {{ $town->name }} in the Xplore app" class="{{ $input }}">
                </div>
                <div>
                    <label for="app_link_url" class="block text-sm font-medium mb-1.5">App button link</label>
                    <input type="text" name="app_link_url" id="app_link_url" maxlength="255" value="{{ old('app_link_url', $section->app_link_url) }}"
                           placeholder="/map?town={{ $town->slug }}" class="{{ $input }}">
                    <p class="mt-1 text-xs text-muted-foreground">Blank = this town's trails on the map. Use a path on this site so it opens inside the app.</p>
                </div>
                <div>
                    <label for="external_label" class="block text-sm font-medium mb-1.5">Website button label</label>
                    <input type="text" name="external_label" id="external_label" maxlength="255" value="{{ old('external_label', $section->external_label) }}"
                           placeholder="Visit {{ $town->name }} website" class="{{ $input }}">
                </div>
                <div>
                    <label for="external_url" class="block text-sm font-medium mb-1.5">Website button link</label>
                    <input type="url" name="external_url" id="external_url" maxlength="255" value="{{ old('external_url', $section->external_url) }}"
                           placeholder="{{ $town->website_url ?: 'https://' }}" class="{{ $input }}">
                    <p class="mt-1 text-xs text-muted-foreground">Blank = the town's main website.</p>
                </div>
            </div>
        </div>

        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-semibold">Listing</h3>

            <div>
                <label for="listing_type" class="block text-sm font-medium mb-1.5">Show under the write-up</label>
                <select name="listing_type" id="listing_type" x-model="listing" class="{{ $input }}">
                    @foreach($listingTypes as $value => $label)
                        <option value="{{ $value }}" @selected($listingType === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted-foreground">Trails and lakes come from those assigned to {{ $town->name }}. Up to {{ \App\Models\TownSection::LISTING_LIMIT }} are shown.</p>
            </div>

            <fieldset x-show="listing === 'trails' || listing === 'lakes'" x-cloak>
                <legend class="text-sm font-medium mb-1.5">Only with these activities <span class="font-normal text-muted-foreground">(optional)</span></legend>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach($activityTypes as $slug => $name)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="activities[]" value="{{ $slug }}" @checked(in_array($slug, $selectedActivities, true)) class="h-4 w-4 rounded border-input">
                            {{ $name }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset x-show="listing === 'businesses'" x-cloak>
                <legend class="text-sm font-medium mb-1.5">Business types <span class="font-normal text-muted-foreground">(optional)</span></legend>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach($businessTypes as $value => $label)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="business_types[]" value="{{ $value }}" @checked(in_array($value, $selectedBusinessTypes, true)) class="h-4 w-4 rounded border-input">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>
    </div>

    <div class="space-y-6">
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-semibold">Visibility</h3>
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="hidden" name="is_visible" value="0">
                <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $section->is_visible ?? true)) class="h-4 w-4 rounded border-input">
                Show on the page
            </label>
        </div>

        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 space-y-5">
            <h3 class="text-lg font-semibold">Photos</h3>
            @foreach(['image_1' => 'Photo 1', 'image_2' => 'Photo 2'] as $field => $label)
                <div class="space-y-2">
                    <p class="text-sm font-medium">{{ $label }}</p>
                    @if($section->{$field})
                        <img src="{{ \App\Models\Town::assetUrl($section->{$field}) }}" alt="" class="h-28 w-full rounded-md border object-cover">
                        <label class="flex items-center gap-2 text-xs text-red-600">
                            <input type="hidden" name="remove_{{ $field }}" value="0">
                            <input type="checkbox" name="remove_{{ $field }}" value="1" class="h-3.5 w-3.5 rounded border-input">
                            Remove this photo
                        </label>
                    @endif
                    <input type="file" name="{{ $field }}" accept="image/*"
                           class="block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-black file:px-3 file:py-2 file:text-sm file:font-medium file:text-white">
                </div>
            @endforeach
            <p class="text-xs text-muted-foreground">Landscape, ideally 1200&times;900. Both are optional.</p>
            <div>
                <label for="image_credit" class="block text-sm font-medium mb-1.5">Photo credit</label>
                <input type="text" name="image_credit" id="image_credit" maxlength="255" value="{{ old('image_credit', $section->image_credit) }}"
                       placeholder="Photo: Jane Doe, CC BY-SA 2.0" class="{{ $input }}">
                <p class="mt-1 text-xs text-muted-foreground">Required for Creative Commons photos. Shown in small text on the photo.</p>
            </div>
        </div>
    </div>
</div>
