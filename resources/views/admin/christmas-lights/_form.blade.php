{{-- Contest details. Expects $contest (null when creating). The type is chosen once, when creating. --}}
@php
    $inputClass = 'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
    $localFormat = 'Y-m-d\TH:i';
    $selectedType = $contest?->type ?? old('type', \App\Models\LightsContest::TYPE_CHRISTMAS_LIGHTS);
    $selectedType = array_key_exists($selectedType, config('contests')) ? $selectedType : \App\Models\LightsContest::TYPE_CHRISTMAS_LIGHTS;
    $typeOptions = collect(config('contests'))->map(fn (array $type) => [
        'title' => $type['default_title'].' '.now()->year,
        'url' => route($type['route']),
        'menu' => $type['menu_label'],
    ]);
@endphp
<div class="rounded-lg border bg-card text-card-foreground shadow-sm" x-data="{ type: @js($selectedType), types: @js($typeOptions) }">
    <div class="px-5 py-4 border-b">
        <h3 class="text-base font-semibold leading-none tracking-tight">Contest details</h3>
    </div>
    <div class="p-5 space-y-4">
        @unless($contest)
            <div class="space-y-1.5">
                <label for="type" class="text-sm font-medium leading-none">Contest type</label>
                <select name="type" id="type" class="{{ $inputClass }}"
                    @change="if ($refs.title.value === types[type].title) { $refs.title.value = types[$event.target.value].title } type = $event.target.value">
                    @foreach(config('contests') as $typeKey => $typeConfig)
                        <option value="{{ $typeKey }}" @selected($selectedType === $typeKey)>{{ $typeConfig['admin_label'] }} ({{ $typeConfig['nouns'] }})</option>
                    @endforeach
                </select>
                <p class="text-xs text-muted-foreground">This can't be changed later.</p>
                @error('type') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endunless

        <div class="space-y-1.5">
            <label for="title" class="text-sm font-medium leading-none">Title <span class="text-red-500">*</span></label>
            <input type="text" name="title" id="title" x-ref="title" required maxlength="255" class="{{ $inputClass }}"
                value="{{ old('title', $contest?->title ?? $typeOptions[$selectedType]['title']) }}">
            @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="slug" class="text-sm font-medium leading-none">Web address</label>
            <div class="flex flex-col gap-1 text-sm sm:flex-row sm:items-center">
                <span class="truncate text-muted-foreground sm:flex-shrink-0"><span x-text="types[type].url">{{ $typeOptions[$selectedType]['url'] }}</span>/</span>
                <input type="text" name="slug" id="slug" maxlength="255" class="{{ $inputClass }}"
                    value="{{ old('slug', $contest?->slug) }}" placeholder="made from the title if left blank">
            </div>
            <p class="text-xs text-muted-foreground">The newest published contest is also always at <span x-text="types[type].url">{{ $typeOptions[$selectedType]['url'] }}</span>.</p>
            @error('slug') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="description" class="text-sm font-medium leading-none">Intro text</label>
            <textarea name="description" id="description" rows="3" maxlength="2000"
                placeholder="e.g. Smithers is glowing! Vote for the one that gets you in the holiday spirit."
                class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{{ old('description', $contest?->description) }}</textarea>
            @error('description') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="photo_credit" class="text-sm font-medium leading-none">Photo credit</label>
            <input type="text" name="photo_credit" id="photo_credit" maxlength="255" class="{{ $inputClass }}"
                value="{{ old('photo_credit', $contest?->photo_credit) }}" placeholder="Optional: who took the photos">
            @error('photo_credit') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="voting_starts_at" class="text-sm font-medium leading-none">Voting opens</label>
                <input type="datetime-local" name="voting_starts_at" id="voting_starts_at" class="{{ $inputClass }}"
                    value="{{ old('voting_starts_at', $contest?->localStartsAt()?->format($localFormat)) }}">
                @error('voting_starts_at') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-1.5">
                <label for="voting_ends_at" class="text-sm font-medium leading-none">Voting closes</label>
                <input type="datetime-local" name="voting_ends_at" id="voting_ends_at" class="{{ $inputClass }}"
                    value="{{ old('voting_ends_at', $contest?->localEndsAt()?->format($localFormat)) }}">
                @error('voting_ends_at') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="text-xs text-muted-foreground">Times are Smithers time ({{ config('app.local_timezone') }}). You can leave them empty until you publish.</p>

        <div class="space-y-3 border-t pt-4">
            <label class="flex items-start gap-2">
                <input type="hidden" name="is_published" value="0">
                <input type="checkbox" name="is_published" value="1" class="mt-0.5 h-4 w-4 rounded border-input"
                    @checked(old('is_published', $contest?->is_published ?? false))>
                <span class="text-sm">
                    <span class="font-medium">Published</span>
                    <span class="block text-xs text-muted-foreground">Show the contest to everyone: its page, the “<span x-text="types[type].menu">{{ $typeOptions[$selectedType]['menu'] }}</span>” menu link and the home page. Until then only admins can open the page.</span>
                </span>
            </label>
            <label class="flex items-start gap-2">
                <input type="hidden" name="results_published" value="0">
                <input type="checkbox" name="results_published" value="1" class="mt-0.5 h-4 w-4 rounded border-input"
                    @checked(old('results_published', $contest?->results_published ?? false))>
                <span class="text-sm">
                    <span class="font-medium">Announce the winners</span>
                    <span class="block text-xs text-muted-foreground">Shows the podium and vote counts on the page — only once voting has closed.</span>
                </span>
            </label>
        </div>
    </div>
</div>
