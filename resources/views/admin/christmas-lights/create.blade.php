@extends('layouts.admin')

@section('title', 'New Christmas Lights Contest')
@section('page-title', 'Christmas Lights')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('admin.christmas-lights.index') }}"
           class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-input bg-background hover:bg-accent">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <h2 class="text-2xl font-semibold tracking-tight">New contest</h2>
    </div>

    <form action="{{ route('admin.christmas-lights.store') }}" method="POST" class="space-y-6">
        @csrf
        @include('admin.christmas-lights._form', ['contest' => null])
        <div class="flex justify-end">
            <button type="submit" class="inline-flex h-10 items-center rounded-md bg-black px-5 text-sm font-medium text-white hover:bg-black/90">Create contest</button>
        </div>
    </form>
</div>
@endsection
