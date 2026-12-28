{{-- List / Calendar switch, hidden on mobile. Expects $class. --}}
<div class="{{ $class }} view-toggle hidden sm:flex bg-gray-100 rounded-lg p-1 shrink-0">
    <a href="{{ route('events.index', array_merge(request()->except('view'), ['view' => 'list'])) }}"
       class="flex items-center gap-1.5 px-3 sm:px-5 py-2 sm:py-2.5 rounded-md transition font-medium text-sm {{ $view === 'list' ? 'active' : 'text-gray-600 hover:text-gray-900' }}">
        <i class="fas fa-th-large"></i><span>List View</span>
    </a>
    <a href="{{ route('events.index', array_merge(request()->except('view'), ['view' => 'calendar'])) }}"
       class="flex items-center gap-1.5 px-3 sm:px-5 py-2 sm:py-2.5 rounded-md transition font-medium text-sm {{ $view === 'calendar' ? 'active' : 'text-gray-600 hover:text-gray-900' }}">
        <i class="fas fa-calendar-alt"></i><span>Calendar</span>
    </a>
</div>
