@extends('layouts.admin')

@section('title', 'Edit '.$entry->label())
@section('page-title', 'Christmas Contests')

@section('content')
@if($contest->hasAddresses())
    <link href="https://api.mapbox.com/mapbox-gl-js/v3.10.0/mapbox-gl.css" rel="stylesheet">
@endif
<div class="space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('admin.christmas-lights.edit', $contest) }}"
           class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-input bg-background hover:bg-accent">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div class="space-y-1">
            <h2 class="text-2xl font-semibold tracking-tight">{{ $entry->label() }}</h2>
            <p class="text-sm text-muted-foreground">{{ $contest->title }}</p>
        </div>
    </div>

    <form action="{{ route('admin.christmas-lights.entries.update', [$contest, $entry]) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        @include('admin.christmas-lights.entries._form')
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="submit" form="delete-entry-form" class="text-sm font-medium text-red-600 hover:underline">Delete entry</button>
            <div class="flex flex-wrap gap-2">
                <button type="submit" name="after_save" value="edit" class="inline-flex h-10 items-center rounded-md border border-input bg-background px-5 text-sm font-medium hover:bg-accent">Save &amp; keep editing</button>
                <button type="submit" class="inline-flex h-10 items-center rounded-md bg-black px-5 text-sm font-medium text-white hover:bg-black/90">Save entry</button>
            </div>
        </div>
    </form>

    <form id="delete-entry-form" method="POST" action="{{ route('admin.christmas-lights.entries.destroy', [$contest, $entry]) }}" class="hidden"
        onsubmit="return confirm('Delete this entry, its photos and its votes?');">
        @csrf
        @method('DELETE')
    </form>
</div>
@include('admin.christmas-lights.entries._scripts')
@endsection
