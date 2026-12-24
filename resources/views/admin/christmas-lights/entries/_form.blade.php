{{-- One contest entry. Expects $contest, $entry (null when creating) and $nextNumber. --}}
@php
    $inputClass = 'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
    // After a failed save, rebuild the list from what was submitted so no photo is lost.
    $savedPhotos = $entry?->photos->keyBy('id') ?? collect();
    $photoItems = old('photos_sync')
        ? collect(old('photos', []))->map(fn ($item) => ! empty($item['id'])
            ? ($savedPhotos->has($item['id']) ? ['id' => (int) $item['id'], 'thumbnail_url' => $savedPhotos->get($item['id'])->thumbnail_url] : null)
            : (! empty($item['path']) ? [
                'path' => $item['path'],
                'thumbnail_path' => $item['thumbnail_path'] ?? null,
                'thumbnail_url' => asset('storage/'.($item['thumbnail_path'] ?? $item['path'])),
            ] : null))->filter()->values()->all()
        : $savedPhotos->values()->map(fn ($photo) => [
            'id' => $photo->id,
            'thumbnail_url' => $photo->thumbnail_url,
        ])->all();
@endphp
<div class="grid gap-6 lg:grid-cols-5">
    <div class="lg:col-span-3 space-y-6">
        {{-- House or float --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="px-5 py-4 border-b">
                <h3 class="text-base font-semibold leading-none tracking-tight">{{ ucfirst($contest->wording('noun')) }}</h3>
            </div>
            <div class="p-5 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5">
                        <label for="entry_number" class="text-sm font-medium leading-none">{{ $contest->wording('entry_label') }} # <span class="text-red-500">*</span></label>
                        <input type="number" name="entry_number" id="entry_number" min="1" max="9999" required class="{{ $inputClass }}"
                            value="{{ old('entry_number', $entry?->entry_number ?? $nextNumber) }}">
                        @error('entry_number') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <label for="display_name" class="text-sm font-medium leading-none">Name on the page</label>
                        <input type="text" name="display_name" id="display_name" maxlength="120" class="{{ $inputClass }}"
                            value="{{ old('display_name', $entry?->display_name) }}" placeholder="{{ $contest->hasAddresses() ? 'Optional, e.g. The Hendersons' : 'Optional: the business, group or driver' }}">
                        @error('display_name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if($contest->hasAddresses())
                <div class="space-y-1.5">
                    <label for="address" class="text-sm font-medium leading-none">Address <span class="text-red-500">*</span></label>
                    <div class="flex gap-2">
                        <input type="text" name="address" id="address" required maxlength="255" class="{{ $inputClass }}"
                            value="{{ old('address', $entry?->address) }}" placeholder="e.g. 4342 Alfred Ave, Smithers, BC">
                        <button type="button" id="find-address-btn"
                            class="inline-flex h-10 flex-shrink-0 items-center rounded-md border border-input bg-background px-3 text-sm font-medium hover:bg-accent">Find on map</button>
                    </div>
                    @error('address') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="relative">
                    <div id="search-results-dropdown" class="absolute left-0 right-0 top-0 z-20 hidden max-h-64 overflow-y-auto rounded-md border bg-white shadow-lg"></div>
                    <div id="coordinate-map" class="h-72 w-full overflow-hidden rounded-md border"></div>
                </div>
                <p class="text-xs text-muted-foreground">Click the map or drag the pin onto the house. <span id="search-status"></span></p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <input type="text" name="latitude" id="latitude" readonly class="{{ $inputClass }} bg-muted/40" placeholder="Latitude"
                        value="{{ old('latitude', $entry?->latitude) }}">
                    <input type="text" name="longitude" id="longitude" readonly class="{{ $inputClass }} bg-muted/40" placeholder="Longitude"
                        value="{{ old('longitude', $entry?->longitude) }}">
                </div>
                @error('latitude') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @endif

                <div class="space-y-1.5">
                    <label for="description" class="text-sm font-medium leading-none">Note</label>
                    <textarea name="description" id="description" rows="2" maxlength="1000"
                        placeholder="Optional: anything to say about this {{ $contest->wording('noun') }}"
                        class="flex min-h-[60px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{{ old('description', $entry?->description) }}</textarea>
                    @error('description') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        {{-- Photos --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm" x-data="lightsPhotos(@js($photoItems))">
            <div class="px-5 py-4 border-b space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight">Photos</h3>
                <p class="text-xs text-muted-foreground">Photos upload as soon as you pick them. The first one is the cover.</p>
            </div>
            <div class="p-5 space-y-3">
                <template x-if="true"><input type="hidden" name="photos_sync" value="1"></template>
                <label class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-md border-2 border-dashed border-input bg-background px-4 py-6 text-sm font-medium hover:bg-muted transition-colors"
                    @dragover.prevent @drop.prevent="addFiles($event.dataTransfer.files)">
                    📷 Add photos
                    <span class="text-xs font-normal text-muted-foreground">or drop them here</span>
                    <input type="file" accept="image/*" multiple class="hidden" @change="addFiles($event.target.files); $event.target.value = ''">
                </label>
                <p x-show="error" x-text="error" class="text-sm text-red-600"></p>
                @error('photos') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @foreach($errors->get('photos.*') as $messages)
                    <p class="text-sm text-red-600">{{ $messages[0] }}</p>
                @endforeach

                <div x-show="items.length > 0" class="grid grid-cols-2 gap-3">
                    <template x-for="(item, index) in items" :key="item.key">
                        <div class="overflow-hidden rounded-md border bg-muted/30">
                            <div class="relative aspect-[4/3] bg-gray-900">
                                <img :src="item.thumbnail_url" alt="" class="h-full w-full object-cover">
                                <div x-show="item.uploading" class="absolute inset-0 flex items-center justify-center bg-black/50 text-xs font-medium text-white">Uploading…</div>
                                <span x-show="index === 0" class="absolute left-1.5 top-1.5 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">Cover</span>
                            </div>
                            <div class="flex items-center justify-between gap-1 p-2">
                                <div class="flex gap-1">
                                    <button type="button" @click="move(index, -1)" :disabled="index === 0" title="Move earlier"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded border border-input bg-background text-xs hover:bg-accent disabled:opacity-30">◀</button>
                                    <button type="button" @click="move(index, 1)" :disabled="index === items.length - 1" title="Move later"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded border border-input bg-background text-xs hover:bg-accent disabled:opacity-30">▶</button>
                                </div>
                                <button type="button" @click="remove(index)"
                                    class="inline-flex h-7 items-center rounded border border-red-200 bg-red-50 px-2 text-xs text-red-600 hover:bg-red-100">Remove</button>
                            </div>
                            <template x-if="! item.uploading">
                                <div>
                                    <input type="hidden" :name="`photos[${index}][id]`" :value="item.id || ''">
                                    <input type="hidden" :name="`photos[${index}][path]`" :value="item.path || ''">
                                    <input type="hidden" :name="`photos[${index}][thumbnail_path]`" :value="item.thumbnail_path || ''">
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
                <p x-show="items.length === 0" class="rounded-md border border-dashed py-6 text-center text-sm text-muted-foreground">No photos yet.</p>
            </div>
        </div>

        {{-- Visibility --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="p-5 space-y-3">
                <label class="flex items-start gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="mt-0.5 h-4 w-4 rounded border-input"
                        @checked(old('is_active', $entry?->is_active ?? true))>
                    <span class="text-sm">
                        <span class="font-medium">Show on the contest page</span>
                        <span class="block text-xs text-muted-foreground">Hidden entries can't be voted for.</span>
                    </span>
                </label>
                @if($contest->hasAddresses())
                <label class="flex items-start gap-2">
                    <input type="hidden" name="show_address" value="0">
                    <input type="checkbox" name="show_address" value="1" class="mt-0.5 h-4 w-4 rounded border-input"
                        @checked(old('show_address', $entry?->show_address ?? true))>
                    <span class="text-sm">
                        <span class="font-medium">Show the address &amp; map pin</span>
                        <span class="block text-xs text-muted-foreground">Turn off if the owners didn't want their address public.</span>
                    </span>
                </label>
                @endif
            </div>
        </div>
    </div>
</div>
