{{-- Contest details. Expects $contest (null when creating). --}}
@php
    $inputClass = 'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
    $localFormat = 'Y-m-d\TH:i';
    $defaultYear = now()->year;
@endphp
<div class="rounded-lg border bg-card text-card-foreground shadow-sm">
    <div class="px-5 py-4 border-b">
        <h3 class="text-base font-semibold leading-none tracking-tight">Contest details</h3>
    </div>
    <div class="p-5 space-y-4">
        <div class="space-y-1.5">
            <label for="title" class="text-sm font-medium leading-none">Title <span class="text-red-500">*</span></label>
            <input type="text" name="title" id="title" required maxlength="255" class="{{ $inputClass }}"
                value="{{ old('title', $contest?->title ?? 'Christmas Lights Contest '.$defaultYear) }}">
            @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="slug" class="text-sm font-medium leading-none">Web address</label>
            <div class="flex flex-col gap-1 text-sm sm:flex-row sm:items-center">
                <span class="truncate text-muted-foreground sm:flex-shrink-0">{{ url('/christmas-lights') }}/</span>
                <input type="text" name="slug" id="slug" maxlength="255" class="{{ $inputClass }}"
                    value="{{ old('slug', $contest?->slug) }}" placeholder="made from the title if left blank">
            </div>
            <p class="text-xs text-muted-foreground">The newest published contest is also always at {{ url('/christmas-lights') }}.</p>
            @error('slug') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="description" class="text-sm font-medium leading-none">Intro text</label>
            <textarea name="description" id="description" rows="3" maxlength="2000"
                placeholder="e.g. Smithers is glowing! Vote for the house that gets you in the holiday spirit."
                class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{{ old('description', $contest?->description) }}</textarea>
            @error('description') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="voting_starts_at" class="text-sm font-medium leading-none">Voting opens <span class="text-red-500">*</span></label>
                <input type="datetime-local" name="voting_starts_at" id="voting_starts_at" required class="{{ $inputClass }}"
                    value="{{ old('voting_starts_at', $contest?->localStartsAt()->format($localFormat)) }}">
                @error('voting_starts_at') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-1.5">
                <label for="voting_ends_at" class="text-sm font-medium leading-none">Voting closes <span class="text-red-500">*</span></label>
                <input type="datetime-local" name="voting_ends_at" id="voting_ends_at" required class="{{ $inputClass }}"
                    value="{{ old('voting_ends_at', $contest?->localEndsAt()->format($localFormat)) }}">
                @error('voting_ends_at') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="text-xs text-muted-foreground">Times are Smithers time ({{ config('app.local_timezone') }}).</p>

        <div class="space-y-3 border-t pt-4">
            <label class="flex items-start gap-2">
                <input type="hidden" name="is_published" value="0">
                <input type="checkbox" name="is_published" value="1" class="mt-0.5 h-4 w-4 rounded border-input"
                    @checked(old('is_published', $contest?->is_published ?? false))>
                <span class="text-sm">
                    <span class="font-medium">Published</span>
                    <span class="block text-xs text-muted-foreground">Show the contest page and the “Christmas Lights” menu link.</span>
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
