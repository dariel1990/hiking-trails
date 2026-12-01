@extends('layouts.admin')

@section('title', "Xplore {$town->name} sections")
@section('page-title', 'Branded Page Sections')

@section('content')
@php
    $ids = $sections->pluck('id')->all();
@endphp
<div class="space-y-6">

    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <h2 class="text-2xl font-semibold tracking-tight">Xplore {{ $town->name }}: sections</h2>
            <p class="text-sm text-muted-foreground">
                The menu and content blocks of
                @if($town->landing_path)
                    <code>/{{ $town->landing_path }}</code>.
                @else
                    the branded page (set a landing path on the town first).
                @endif
                Reorder with the arrows; hidden sections stay saved but don't show.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.towns.edit', $town) }}"
               class="inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent h-10 px-4 text-sm font-medium transition-colors">
                Back to town
            </a>
            @if($town->hasBrandedPage())
                <a href="{{ $town->landingUrl() }}" target="_blank" rel="noopener"
                   class="inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent h-10 px-4 text-sm font-medium transition-colors">
                    View page
                </a>
            @endif
            <a href="{{ route('admin.towns.sections.create', $town) }}"
               class="inline-flex items-center justify-center rounded-md bg-black text-white hover:bg-black/90 h-10 px-4 text-sm font-medium transition-colors">
                Add section
            </a>
        </div>
    </div>

    @if($sections->isEmpty())
        <div class="rounded-lg border bg-card p-10 text-center text-sm text-muted-foreground">
            No sections yet. Add Hike, Bike, Fish, Shop or Eat &amp; Stay to build the page.
        </div>
    @else
        <ol class="rounded-lg border bg-card shadow-sm divide-y">
            @foreach($sections as $section)
                <li class="flex items-center gap-4 p-4 {{ $section->is_visible ? '' : 'opacity-60' }}">
                    <div class="flex flex-col gap-1">
                        @foreach(['up' => -1, 'down' => 1] as $direction => $offset)
                            @php
                                $target = $loop->parent->index + $offset;
                                $order = $ids;
                                if (isset($order[$target])) {
                                    [$order[$loop->parent->index], $order[$target]] = [$order[$target], $order[$loop->parent->index]];
                                }
                            @endphp
                            <form action="{{ route('admin.towns.sections.reorder', $town) }}" method="POST">
                                @csrf
                                @foreach($order as $id)
                                    <input type="hidden" name="order[]" value="{{ $id }}">
                                @endforeach
                                <button type="submit" @disabled(! isset($ids[$target]))
                                        aria-label="Move {{ $section->title }} {{ $direction }}"
                                        class="flex h-6 w-6 items-center justify-center rounded border text-xs hover:bg-accent disabled:opacity-30 disabled:cursor-not-allowed">
                                    <i class="fas fa-chevron-{{ $direction }}" aria-hidden="true"></i>
                                </button>
                            </form>
                        @endforeach
                    </div>

                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-muted text-lg">
                        @if($section->icon)<i class="{{ $section->icon }}" aria-hidden="true"></i>@endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $section->title }}
                            @unless($section->is_visible)
                                <span class="ml-2 rounded bg-gray-200 px-1.5 py-0.5 text-xs font-medium text-gray-700">Hidden</span>
                            @endunless
                        </p>
                        <p class="text-xs text-muted-foreground">
                            <code>#{{ $section->anchor }}</code> · Lists: {{ $listingTypes[$section->listing_type] ?? $section->listing_type }}
                            · {{ count($section->imageUrls()) }} {{ Str::plural('photo', count($section->imageUrls())) }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <form action="{{ route('admin.towns.sections.toggle-visible', [$town, $section]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-md border px-3 py-1.5 text-xs font-medium hover:bg-accent">
                                {{ $section->is_visible ? 'Hide' : 'Show' }}
                            </button>
                        </form>
                        <a href="{{ route('admin.towns.sections.edit', [$town, $section]) }}"
                           class="rounded-md border px-3 py-1.5 text-xs font-medium hover:bg-accent">Edit</a>
                        <form action="{{ route('admin.towns.sections.destroy', [$town, $section]) }}" method="POST"
                              onsubmit="return confirm('Remove the {{ e($section->title) }} section?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">Remove</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
@endsection
