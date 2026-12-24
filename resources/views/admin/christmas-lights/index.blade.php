@extends('layouts.admin')

@section('title', 'Christmas Contests')
@section('page-title', 'Christmas Contests')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1">
            <h2 class="text-2xl font-semibold tracking-tight">Christmas Contests</h2>
            <p class="text-sm text-muted-foreground">
                The latest published contest of each type is shown at
                @foreach(config('contests') as $contestType)
                    <a href="{{ route($contestType['route']) }}" target="_blank" class="underline">{{ route($contestType['route']) }}</a>{{ $loop->last ? '.' : ' and' }}
                @endforeach
                Signed-in users get one vote each.
            </p>
        </div>
        <a href="{{ route('admin.christmas-lights.create') }}"
           class="inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-md bg-black text-white hover:bg-black/90 h-10 px-4 py-2 text-sm font-medium transition-colors">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New contest
        </a>
    </div>

    <div class="rounded-lg border bg-card text-card-foreground shadow-sm overflow-hidden">
        @if($contests->isEmpty())
            <p class="p-10 text-center text-sm text-muted-foreground">No contests yet. Create one, then add the houses or floats.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50">
                            <th class="h-12 px-6 text-left font-medium text-muted-foreground">Contest</th>
                            <th class="h-12 px-4 text-left font-medium text-muted-foreground">Type</th>
                            <th class="h-12 px-4 text-left font-medium text-muted-foreground">Voting (Smithers time)</th>
                            <th class="h-12 px-4 text-left font-medium text-muted-foreground">Entries</th>
                            <th class="h-12 px-4 text-left font-medium text-muted-foreground">Votes</th>
                            <th class="h-12 px-4 text-left font-medium text-muted-foreground">Status</th>
                            <th class="h-12 px-4 text-right font-medium text-muted-foreground">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($contests as $contest)
                            <tr class="hover:bg-muted/30 transition-colors">
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.christmas-lights.edit', $contest) }}" class="font-medium hover:underline">{{ $contest->title }}</a>
                                    <div class="text-xs text-muted-foreground">/{{ $contest->wording('route') }}/{{ $contest->slug }}</div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">{{ $contest->wording('admin_label') }}</td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    @if($contest->voting_starts_at || $contest->voting_ends_at)
                                        {{ $contest->localStartsAt()?->format('M j, g:i A') ?? 'Not set' }} –<br>
                                        {{ $contest->localEndsAt()?->format('M j, Y g:i A') ?? 'Not set' }}
                                    @else
                                        <span class="text-muted-foreground">Dates not set</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">{{ $contest->entries_count }}</td>
                                <td class="px-4 py-4">{{ number_format($contest->votes_count) }}</td>
                                <td class="px-4 py-4">
                                    @include('admin.christmas-lights._status', ['contest' => $contest])
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.christmas-lights.results', $contest) }}" class="inline-flex h-8 items-center rounded-md border px-3 text-xs font-medium hover:bg-muted">Results</a>
                                    <a href="{{ route('admin.christmas-lights.edit', $contest) }}" class="inline-flex h-8 items-center rounded-md border px-3 text-xs font-medium hover:bg-muted">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
