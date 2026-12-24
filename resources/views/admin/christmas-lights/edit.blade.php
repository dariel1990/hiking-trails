@extends('layouts.admin')

@section('title', 'Edit '.$contest->title)
@section('page-title', 'Christmas Contests')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.christmas-lights.index') }}"
               class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-input bg-background hover:bg-accent">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="space-y-1">
                <h2 class="text-2xl font-semibold tracking-tight">{{ $contest->title }}</h2>
                @include('admin.christmas-lights._status', ['contest' => $contest])
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $contest->publicUrl() }}" target="_blank"
               class="inline-flex h-10 items-center rounded-md border border-input bg-background px-4 text-sm font-medium hover:bg-accent">View page ↗</a>
            <a href="{{ route('admin.christmas-lights.results', $contest) }}"
               class="inline-flex h-10 items-center rounded-md border border-input bg-background px-4 text-sm font-medium hover:bg-accent">Live results ({{ number_format($totalVotes) }} votes)</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Entries --}}
        <div class="lg:col-span-3 rounded-lg border bg-card text-card-foreground shadow-sm"
            x-data="contestEntries()">
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b">
                <div class="space-y-1">
                    <h3 class="text-base font-semibold leading-none tracking-tight">Entries ({{ $contest->entries->count() }})</h3>
                    <p class="text-xs text-muted-foreground">Shown on the page in this order. Use the arrows to reorder.</p>
                </div>
                <a href="{{ route('admin.christmas-lights.entries.create', $contest) }}"
                   class="inline-flex h-9 items-center rounded-md bg-black px-3 text-sm font-medium text-white hover:bg-black/90">+ Add entry</a>
            </div>

            @if($contest->entries->isEmpty())
                <p class="p-10 text-center text-sm text-muted-foreground">No entries yet. Add each {{ $contest->wording('noun') }} with its photos.</p>
            @else
                <ul class="divide-y" x-ref="list">
                    @foreach($contest->entries as $entry)
                        <li class="flex items-center gap-3 px-5 py-3" data-id="{{ $entry->id }}">
                            <div class="flex flex-col gap-0.5">
                                <button type="button" @click="move($el.closest('li'), -1)" class="h-5 w-6 rounded border text-[10px] hover:bg-muted" title="Move up">▲</button>
                                <button type="button" @click="move($el.closest('li'), 1)" class="h-5 w-6 rounded border text-[10px] hover:bg-muted" title="Move down">▼</button>
                            </div>
                            @if($entry->photos->first())
                                <img src="{{ $entry->photos->first()->thumbnail_url }}" alt="" class="h-12 w-16 flex-shrink-0 rounded object-cover">
                            @else
                                <div class="flex h-12 w-16 flex-shrink-0 items-center justify-center rounded bg-muted text-xs text-muted-foreground">No photo</div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.christmas-lights.entries.edit', [$contest, $entry]) }}" class="font-medium hover:underline">{{ $entry->label() }}</a>
                                <div class="truncate text-xs text-muted-foreground">{{ $entry->address }}</div>
                                <div class="mt-1 flex flex-wrap gap-1.5 text-[11px]">
                                    <span class="rounded bg-muted px-1.5 py-0.5">{{ $entry->photos_count }} {{ \Illuminate\Support\Str::plural('photo', $entry->photos_count) }}</span>
                                    <span class="rounded bg-muted px-1.5 py-0.5">{{ $entry->votes_count }} {{ \Illuminate\Support\Str::plural('vote', $entry->votes_count) }}</span>
                                    @unless(! $contest->hasAddresses() || $entry->isMappable())
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-amber-800">Not on map</span>
                                    @endunless
                                    @unless($entry->is_active)
                                        <span class="rounded bg-gray-200 px-1.5 py-0.5 text-gray-700">Hidden</span>
                                    @endunless
                                </div>
                            </div>
                            <a href="{{ route('admin.christmas-lights.entries.edit', [$contest, $entry]) }}"
                               class="inline-flex h-8 items-center rounded-md border px-3 text-xs font-medium hover:bg-muted">Edit</a>
                        </li>
                    @endforeach
                </ul>
                <p x-show="message" x-text="message" x-cloak class="px-5 pb-3 text-xs text-muted-foreground"></p>
            @endif
        </div>

        {{-- Contest details --}}
        <div class="lg:col-span-2 space-y-4">
            <form action="{{ route('admin.christmas-lights.update', $contest) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                @include('admin.christmas-lights._form', ['contest' => $contest])
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex h-10 items-center rounded-md bg-black px-5 text-sm font-medium text-white hover:bg-black/90">Save contest</button>
                </div>
            </form>

            <form action="{{ route('admin.christmas-lights.destroy', $contest) }}" method="POST"
                onsubmit="return confirm('Delete this contest with all its entries, photos and votes? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Delete contest</button>
            </form>
        </div>
    </div>
</div>

<script>
function contestEntries() {
    return {
        message: '',
        move(li, step) {
            const sibling = step < 0 ? li.previousElementSibling : li.nextElementSibling;
            if (!sibling) { return; }
            step < 0 ? sibling.before(li) : sibling.after(li);
            this.save();
        },
        async save() {
            const ids = Array.from(this.$refs.list.children).map((li) => Number(li.dataset.id));
            const res = await fetch(@json(route('admin.christmas-lights.entries.reorder', $contest)), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ ids }),
            });
            this.message = res.ok ? 'Order saved.' : 'Could not save the order. Refresh and try again.';
        },
    };
}
</script>
@endsection
