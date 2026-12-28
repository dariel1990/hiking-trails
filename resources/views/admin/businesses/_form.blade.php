@php $isEdit = isset($business) && $business !== null; @endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left: Main fields -->
    <div class="lg:col-span-2 space-y-6">

        {{-- Basic Info --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col space-y-1.5 p-6 border-b">
                <h3 class="text-lg font-semibold leading-none tracking-tight">Basic Information</h3>
                <p class="text-sm text-muted-foreground">Enter the business details</p>
            </div>
            <div class="p-6 space-y-4">

                {{-- Business Type --}}
                <div class="space-y-2">
                    <label for="business_type" class="text-sm font-medium leading-none">
                        Business Type <span class="text-red-500">*</span>
                    </label>
                    <select name="business_type" id="business_type" required
                        onchange="updateBusinessIcon()"
                        class="flex h-10 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2">
                        <option value="">Select business type</option>
                        @foreach(App\Models\Business::getBusinessTypes() as $type => $label)
                            <option value="{{ $type }}" {{ old('business_type', $isEdit ? $business->business_type : '') === $type ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('business_type') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Name --}}
                <div class="space-y-2">
                    <label for="name" class="text-sm font-medium leading-none">
                        Business Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" required
                        value="{{ old('name', $isEdit ? $business->name : '') }}"
                        placeholder="e.g., Smithers Coffee House"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Tagline --}}
                <div class="space-y-2">
                    <label for="tagline" class="text-sm font-medium leading-none">Tagline</label>
                    <input type="text" name="tagline" id="tagline"
                        value="{{ old('tagline', $isEdit ? $business->tagline : '') }}"
                        placeholder="Short one-liner shown on the map popup"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('tagline') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Description --}}
                <div class="space-y-2">
                    <label for="description" class="text-sm font-medium leading-none">Description</label>
                    <textarea name="description" id="description" rows="4"
                        placeholder="Describe this business..."
                        class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">{{ old('description', $isEdit ? $business->description : '') }}</textarea>
                    @error('description') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
        </div>

        {{-- Contact Info --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col space-y-1.5 p-6 border-b">
                <h3 class="text-lg font-semibold leading-none tracking-tight">Contact & Online</h3>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div class="space-y-2">
                    <label for="phone" class="text-sm font-medium leading-none">Phone</label>
                    <input type="text" name="phone" id="phone"
                        value="{{ old('phone', $isEdit ? $business->phone : '') }}"
                        placeholder="+1 250-847-0000"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('phone') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2">
                    <label for="email" class="text-sm font-medium leading-none">Email</label>
                    <input type="email" name="email" id="email"
                        value="{{ old('email', $isEdit ? $business->email : '') }}"
                        placeholder="hello@business.com"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2 sm:col-span-2">
                    <label for="website" class="text-sm font-medium leading-none">Website</label>
                    <input type="url" name="website" id="website"
                        value="{{ old('website', $isEdit ? $business->website : '') }}"
                        placeholder="https://www.example.com"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('website') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2">
                    <label for="facebook_url" class="text-sm font-medium leading-none">Facebook URL</label>
                    <input type="url" name="facebook_url" id="facebook_url"
                        value="{{ old('facebook_url', $isEdit ? $business->facebook_url : '') }}"
                        placeholder="https://facebook.com/..."
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('facebook_url') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2">
                    <label for="instagram_url" class="text-sm font-medium leading-none">Instagram URL</label>
                    <input type="url" name="instagram_url" id="instagram_url"
                        value="{{ old('instagram_url', $isEdit ? $business->instagram_url : '') }}"
                        placeholder="https://instagram.com/..."
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('instagram_url') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
        </div>

        {{-- Location --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col space-y-1.5 p-6 border-b">
                <h3 class="text-lg font-semibold leading-none tracking-tight">Location</h3>
                <p class="text-sm text-muted-foreground">Search for a location or click the map to pin the business</p>
            </div>
            <div class="p-6 space-y-4">

                @include('admin._town-select', ['selected' => $isEdit ? $business->town_id : null])

                <div class="space-y-2">
                    <label for="address" class="text-sm font-medium leading-none">Street Address</label>
                    <input type="text" name="address" id="address"
                        value="{{ old('address', $isEdit ? $business->address : '') }}"
                        placeholder="e.g., 1234 Main Street, Smithers, BC"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    @error('address') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium leading-none">Search on Map</label>
                    <div class="relative">
                        <input type="text" id="map-search-input"
                            placeholder="Search for a place..."
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 pl-10 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            autocomplete="off">
                        <svg class="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <button type="button" id="clear-search-btn" class="hidden absolute right-3 top-2.5 text-gray-400 hover:text-gray-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                        <div id="search-loading" class="hidden absolute right-10 top-2.5">
                            <svg class="animate-spin h-4 w-4 text-muted-foreground" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </div>
                    <div id="search-results-dropdown" class="hidden absolute z-50 mt-1 w-full max-w-xl bg-white rounded-md shadow-lg border border-gray-200 max-h-60 overflow-y-auto"></div>
                </div>

                <div class="relative">
                    <div id="coordinate-map" class="w-full h-[350px] rounded-md border border-input z-0"></div>
                    <div class="absolute top-2 right-2 z-10">
                        <div class="relative">
                            <button id="admin-layers-toggle" type="button"
                                class="bg-white rounded-lg shadow-md p-2 hover:bg-gray-50 transition-colors border border-gray-200">
                                <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 0v10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2z"/>
                                </svg>
                            </button>
                            <div id="admin-layers-dropdown" class="hidden absolute top-full right-0 mt-1 bg-white rounded-lg shadow-xl border border-gray-200 overflow-hidden z-50" style="min-width:200px;">
                                <div class="p-2">
                                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider px-3 py-2">Map Style</div>
                                    <div class="grid grid-cols-2 gap-2 mb-1">
                                        <button type="button" class="admin-layer-card active" data-map-type="standard">
                                            <div class="admin-layer-preview"><img src="{{ asset('images/map-layers/standard.png') }}" alt="Standard"></div>
                                            <span class="admin-layer-label">Standard</span>
                                            <svg class="admin-layer-check" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </button>
                                        <button type="button" class="admin-layer-card" data-map-type="satellite">
                                            <div class="admin-layer-preview"><img src="{{ asset('images/map-layers/satellite.png') }}" alt="Satellite"></div>
                                            <span class="admin-layer-label">Satellite</span>
                                            <svg class="admin-layer-check" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </button>
                                        <button type="button" class="admin-layer-card" data-map-type="terrain">
                                            <div class="admin-layer-preview"><img src="{{ asset('images/map-layers/terrain.png') }}" alt="Terrain"></div>
                                            <span class="admin-layer-label">Terrain</span>
                                            <svg class="admin-layer-check" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </button>
                                        <button type="button" class="admin-layer-card" data-map-type="outdoors">
                                            <div class="admin-layer-preview"><img src="{{ asset('images/map-layers/outdoor.png') }}" alt="Outdoors"></div>
                                            <span class="admin-layer-label">Outdoors</span>
                                            <svg class="admin-layer-check" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <label for="latitude" class="text-sm font-medium leading-none">Latitude <span class="text-red-500">*</span></label>
                        <input type="number" name="latitude" id="latitude" step="0.0000001" required readonly
                            value="{{ old('latitude', $isEdit ? $business->latitude : '54.7804') }}"
                            class="flex h-10 w-full rounded-md border border-input bg-muted px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                        @error('latitude') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="longitude" class="text-sm font-medium leading-none">Longitude <span class="text-red-500">*</span></label>
                        <input type="number" name="longitude" id="longitude" step="0.0000001" required readonly
                            value="{{ old('longitude', $isEdit ? $business->longitude : '-127.1698') }}"
                            class="flex h-10 w-full rounded-md border border-input bg-muted px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                        @error('longitude') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

            </div>
        </div>

        {{-- Media Upload --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col space-y-1.5 p-6 border-b">
                <h3 class="text-lg font-semibold leading-none tracking-tight">Add Media</h3>
                <p class="text-sm text-muted-foreground">Upload photos or add video links</p>
            </div>
            <div class="p-6 space-y-6">
                <div class="space-y-2">
                    <label class="text-sm font-medium leading-none">Photos</label>
                    <div id="photos-dropzone" class="border-2 border-dashed border-input rounded-lg p-8 text-center hover:bg-muted/50 transition-colors cursor-pointer" onclick="document.getElementById('photos').click()">
                        <input type="file" id="photos" name="photos[]" multiple accept="image/*" class="hidden" onchange="handlePhotoSelection(this)">
                        <svg class="mx-auto h-12 w-12 text-muted-foreground mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-sm font-medium text-muted-foreground">Click or drag photos here to upload</p>
                        <p class="text-xs text-muted-foreground mt-1">Multiple images supported · JPG, PNG, WebP</p>
                    </div>
                    <div id="photo-preview" class="grid grid-cols-4 gap-2 mt-4"></div>
                    <input type="hidden" name="uploaded_photos" id="uploaded_photos" value="[]">
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium leading-none">Video Links</label>
                    <div id="video-urls-container" class="space-y-2">
                        <div class="flex gap-2">
                            <input type="url" name="video_urls[]"
                                placeholder="https://youtube.com/watch?v=... or https://vimeo.com/..."
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                            <button type="button" onclick="addVideoUrlField()"
                                class="inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 w-10 transition-colors">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">Supports YouTube and Vimeo links</p>
                </div>
            </div>
        </div>

    </div>

    <!-- Right: Settings sidebar -->
    <div class="space-y-6">

        {{-- Save --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col space-y-1.5 p-6 border-b">
                <h3 class="text-lg font-semibold leading-none tracking-tight">{{ $isEdit ? 'Save Changes' : 'Publish' }}</h3>
            </div>
            <div class="p-6 flex flex-col gap-2">
                <button type="submit"
                    class="inline-flex items-center justify-center rounded-md bg-black text-white hover:bg-black/90 h-10 px-4 py-2 text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 w-full">
                    {{ $isEdit ? 'Update Business' : 'Create Business' }}
                </button>
                <a href="{{ route('admin.businesses.index') }}"
                    class="inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2 text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 w-full">
                    Cancel
                </a>
            </div>
        </div>

        {{-- Settings --}}
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
            <div class="flex flex-col space-y-1.5 p-6 border-b">
                <h3 class="text-lg font-semibold leading-none tracking-tight">Settings</h3>
            </div>
            <div class="p-6 space-y-4">

                <div class="space-y-2">
                    <label for="icon" class="text-sm font-medium leading-none">Custom Icon <span class="text-muted-foreground text-xs">(optional)</span></label>
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-md border bg-muted text-xl select-none" id="icon-preview-box">
                            <span id="icon-preview">📍</span>
                        </div>
                        <input type="text" name="icon" id="icon" maxlength="10"
                            value="{{ old('icon', $isEdit ? $business->attributes['icon'] ?? '' : '') }}"
                            placeholder="Leave empty for default"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    </div>
                    @error('icon') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                    {{-- Custom icon image upload --}}
                    <div class="mt-2 pt-3 border-t space-y-2">
                        <p class="text-xs font-medium text-muted-foreground">Or upload PNG/JPG icon <span class="text-muted-foreground/70 font-normal">(overrides emoji)</span></p>

                        {{-- Gallery of previously uploaded icons --}}
                        <div class="flex flex-wrap gap-2 min-h-[3rem] items-center" id="business-icon-gallery">
                            <span class="text-xs text-muted-foreground italic self-center">Loading icons…</span>
                        </div>

                        {{-- Selected icon preview --}}
                        <div id="business-icon-image-preview" class="{{ $isEdit && $business->icon_image ? 'flex' : 'hidden' }} items-center gap-2 text-xs text-green-700 bg-green-50 border border-green-200 rounded-md px-3 py-1.5">
                            <img id="business-icon-image-preview-img" src="{{ $isEdit && $business->icon_image ? $business->icon_image_url : '' }}" alt="" class="w-6 h-6 object-contain rounded">
                            <span id="business-icon-image-name" class="truncate flex-1">{{ $isEdit && $business->icon_image ? basename($business->icon_image) : '' }}</span>
                            <button type="button" id="business-icon-image-clear" class="ml-auto text-red-500 hover:text-red-700 shrink-0" title="Remove custom icon">✕</button>
                        </div>

                        {{-- Upload new icon --}}
                        <div class="flex items-center gap-2">
                            <label for="business-icon-image-input" id="business-icon-dropzone" class="cursor-pointer inline-flex items-center gap-1.5 rounded-md border border-dashed border-input px-3 py-1.5 text-xs text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                Upload or drag new icon
                            </label>
                            <input type="file" id="business-icon-image-input" accept="image/*" class="hidden">
                            <span id="business-icon-upload-status" class="text-xs text-muted-foreground"></span>
                        </div>
                        <p class="text-xs text-muted-foreground/70">PNG, JPG, WebP · Max 2 MB</p>

                        <input type="hidden" name="icon_image" id="business-icon-image-path" value="{{ old('icon_image', $isEdit ? $business->icon_image : '') }}">
                        @error('icon_image') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-2">
                    <label for="price_range" class="text-sm font-medium leading-none">Price Range</label>
                    <div class="relative">
                        {{-- <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-muted-foreground pointer-events-none select-none">Approx</span> --}}
                        <input type="text" name="price_range" id="price_range"
                            value="{{ old('price_range', $isEdit ? $business->price_range : '') }}"
                            placeholder="e.g. $25, $10–$20, Free"
                            class="flex h-10 w-full rounded-md border border-input bg-background pl-16 pr-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                    </div>
                    <p class="text-xs text-muted-foreground">Displayed on the map as "Approx …"</p>
                </div>

                <div class="pt-2 border-t space-y-3">
                    <div class="flex items-center space-x-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="is_active" value="1"
                            {{ old('is_active', $isEdit ? $business->is_active : true) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-input text-primary focus:ring-ring">
                        <label for="is_active" class="text-sm font-medium leading-none">Active (visible on map)</label>
                    </div>
                    <div class="flex items-center space-x-2">
                        <input type="hidden" name="is_featured" value="0">
                        <input type="checkbox" name="is_featured" id="is_featured" value="1"
                            {{ old('is_featured', $isEdit ? $business->is_featured : false) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-input text-primary focus:ring-ring">
                        <label for="is_featured" class="text-sm font-medium leading-none">Featured</label>
                    </div>
                    <div class="flex items-center space-x-2">
                        <input type="hidden" name="is_seasonal" value="0">
                        <input type="checkbox" name="is_seasonal" id="is_seasonal" value="1"
                            {{ old('is_seasonal', $isEdit ? $business->is_seasonal : false) ? 'checked' : '' }}
                            onchange="document.getElementById('season_open_wrap').classList.toggle('hidden', !this.checked)"
                            class="h-4 w-4 rounded border-input text-primary focus:ring-ring">
                        <label for="is_seasonal" class="text-sm font-medium leading-none">Seasonal business</label>
                    </div>
                </div>

                <div class="pt-2 border-t space-y-4">
                    <div class="space-y-2">
                        <label for="overview_media_position" class="text-sm font-medium leading-none">Photos &amp; Videos on Overview</label>
                        @php $overviewMediaPosition = old('overview_media_position', $isEdit ? $business->overview_media_position : 'top'); @endphp
                        <select id="overview_media_position" name="overview_media_position" class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                            <option value="top" @selected($overviewMediaPosition === 'top')>Top of Overview (above description)</option>
                            <option value="below_description" @selected($overviewMediaPosition === 'below_description')>Below the description</option>
                            <option value="hidden" @selected($overviewMediaPosition === 'hidden')>Don't show on Overview (Photos and Videos tabs only)</option>
                        </select>
                        @error('overview_media_position') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="overview_media_layout" class="text-sm font-medium leading-none">Overview Media Layout</label>
                        @php $overviewMediaLayout = old('overview_media_layout', $isEdit ? $business->overview_media_layout : 'gallery'); @endphp
                        <select id="overview_media_layout" name="overview_media_layout" class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                            <option value="gallery" @selected($overviewMediaLayout === 'gallery')>Featured image + video beside it + thumbnails</option>
                            <option value="featured_video" @selected($overviewMediaLayout === 'featured_video')>Featured image + video beside it</option>
                            <option value="featured_only" @selected($overviewMediaLayout === 'featured_only')>Featured image only</option>
                        </select>
                        @error('overview_media_layout') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="text-xs text-muted-foreground">The featured image is the business's primary photo.</p>
                    </div>
                </div>

                <div id="season_open_wrap" class="{{ old('is_seasonal', $isEdit ? $business->is_seasonal : false) ? '' : 'hidden' }} space-y-2">
                    <label for="season_open" class="text-sm font-medium leading-none">Open Season</label>
                    <input type="text" name="season_open" id="season_open"
                        value="{{ old('season_open', $isEdit ? $business->season_open : '') }}"
                        placeholder="e.g. May–October"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">
                </div>

            </div>
        </div>

    </div>
</div>
