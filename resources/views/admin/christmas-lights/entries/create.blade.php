@extends('layouts.admin')

@section('title', 'Add entry — '.$contest->title)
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
            <h2 class="text-2xl font-semibold tracking-tight">Add {{ $contest->wording('noun') }}</h2>
            <p class="text-sm text-muted-foreground">{{ $contest->title }}</p>
        </div>
    </div>

    <form action="{{ route('admin.christmas-lights.entries.store', $contest) }}" method="POST" class="space-y-6">
        @csrf
        @include('admin.christmas-lights.entries._form')
        <div class="flex flex-wrap justify-end gap-2">
            <button type="submit" name="after_save" value="new" class="inline-flex h-10 items-center rounded-md border border-input bg-background px-5 text-sm font-medium hover:bg-accent">Save &amp; add another</button>
            <button type="submit" class="inline-flex h-10 items-center rounded-md bg-black px-5 text-sm font-medium text-white hover:bg-black/90">Save entry</button>
        </div>
    </form>
</div>
@include('admin.christmas-lights.entries._scripts')
@endsection
