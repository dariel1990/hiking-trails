@extends('layouts.admin')

@section('title', "Edit {$section->title} · Xplore {$town->name}")
@section('page-title', 'Edit Section')

@section('content')
<form action="{{ route('admin.towns.sections.update', [$town, $section]) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('PUT')

    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <h2 class="text-2xl font-semibold tracking-tight">{{ $section->title }}</h2>
            <p class="text-sm text-muted-foreground">Xplore {{ $town->name }} · <code>#{{ $section->anchor }}</code></p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.towns.sections.index', $town) }}"
               class="inline-flex items-center justify-center rounded-md border border-input bg-background hover:bg-accent h-10 px-4 py-2 text-sm font-medium transition-colors">Cancel</a>
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-md bg-black text-white hover:bg-black/90 h-10 px-4 py-2 text-sm font-medium transition-colors">Save changes</button>
        </div>
    </div>

    @include('admin.towns.sections._form')
</form>
@endsection
