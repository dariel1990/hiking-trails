@extends('layouts.admin')

@section('title', 'Results — '.$contest->title)
@section('page-title', 'Christmas Contests')

@section('content')
@php $maxVotes = max(1, (int) $entries->max('votes_count')); @endphp
<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.christmas-lights.edit', $contest) }}"
               class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-input bg-background hover:bg-accent">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div class="space-y-1">
                <h2 class="text-2xl font-semibold tracking-tight">Results · {{ $contest->title }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ number_format($totalVotes) }} {{ \Illuminate\Support\Str::plural('vote', $totalVotes) }} so far.
                    @unless($contest->canShowResults())
                        Only admins can see these counts until voting closes and you choose “Announce the winners”.
                    @endunless
                </p>
            </div>
        </div>
        <a href="{{ route('admin.christmas-lights.results.export', $contest) }}"
           class="inline-flex h-10 items-center rounded-md border border-input bg-background px-4 text-sm font-medium hover:bg-accent">Download CSV</a>
    </div>

    <div class="rounded-lg border bg-card text-card-foreground shadow-sm overflow-hidden">
        @if($entries->isEmpty())
            <p class="p-10 text-center text-sm text-muted-foreground">No entries yet.</p>
        @else
            <ol class="divide-y">
                @foreach($entries as $rank => $entry)
                    <li class="flex items-center gap-4 px-5 py-3">
                        <span class="w-8 text-lg font-bold text-muted-foreground">{{ $rank + 1 }}</span>
                        @if($entry->photos->first())
                            <img src="{{ $entry->photos->first()->thumbnail_url }}" alt="" class="h-12 w-16 flex-shrink-0 rounded object-cover">
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="font-medium">{{ $entry->label() }}</span>
                                @unless($entry->is_active)
                                    <span class="rounded bg-gray-200 px-1.5 py-0.5 text-[11px] text-gray-700">Hidden</span>
                                @endunless
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full rounded-full bg-emerald-600" style="width: {{ round($entry->votes_count / $maxVotes * 100) }}%"></div>
                            </div>
                        </div>
                        <span class="w-20 text-right font-semibold">{{ number_format($entry->votes_count) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>
@endsection
