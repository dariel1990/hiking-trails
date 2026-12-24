{{-- Shown to admins looking at a contest that is not published. Expects $contest. --}}
<div class="sticky top-20 z-30 border-y border-amber-300 bg-amber-100 px-4 py-3 text-amber-950" role="status">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 text-center text-sm sm:flex-row sm:text-left">
        <span><strong>Hidden – only admins can see this page.</strong> Voting and sharing are off until it is published.</span>
        <a href="{{ route('admin.christmas-lights.edit', $contest) }}" class="shrink-0 font-semibold underline">Edit contest</a>
    </div>
</div>
