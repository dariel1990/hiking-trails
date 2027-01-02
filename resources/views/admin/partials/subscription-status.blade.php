{{-- Status badge. Expects $subscription. --}}
@php
    $statusColor = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'in_grace_period' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'renewal_pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'on_hold' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'canceled' => 'bg-red-50 text-red-700 ring-red-200',
    ][$subscription->displayStatus()] ?? 'bg-gray-100 text-gray-600 ring-gray-200';
@endphp
<span class="inline-flex items-center whitespace-nowrap rounded px-2 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusColor }}">
    {{ $subscription->displayStatusLabel() }}
</span>
@if($subscription->is_trial)
    <span class="inline-flex items-center rounded bg-sky-50 px-2 py-1 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-200">Trial</span>
@endif
