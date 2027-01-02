<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\StreamsCsv;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionHistory;
use App\Models\UserActivityLog;
use App\Services\ActivityLogReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminActivityLogController extends Controller
{
    use StreamsCsv;

    public function index(Request $request, ActivityLogReportService $report): View
    {
        $filters = $report->filters($request);

        return view('admin.activity-logs.index', [
            'filters' => $filters,
            'events' => $report->events($filters['log']),
            'sources' => $report->sources($filters['log']),
            'logs' => $report->query($filters)->paginate(setting('admin_per_page'))->withQueryString(),
        ]);
    }

    public function export(Request $request, ActivityLogReportService $report): StreamedResponse
    {
        $filters = $report->filters($request);
        $logs = $report->query($filters)->lazy();
        $timezone = config('app.local_timezone');

        if ($filters['log'] === 'subscriptions') {
            return $this->streamCsv(
                'subscription-history',
                ['Date', 'Subscription #', 'Name', 'Email', 'Event', 'Platform', 'Plan', 'Price', 'Currency', 'Trial', 'Test purchase', 'Started', 'Expires', 'Changed by', 'Details'],
                $logs->map(fn (SubscriptionHistory $log): array => [
                    $log->created_at->timezone($timezone)->format('Y-m-d H:i'),
                    $log->subscription_id,
                    $log->user?->name ?? 'Deleted user',
                    $log->user?->email,
                    $log->eventLabel(),
                    $log->platformLabel(),
                    $log->planLabel(),
                    $log->price,
                    $log->currency,
                    $log->is_trial ? 'Yes' : 'No',
                    $log->is_test ? 'Yes' : 'No',
                    $log->started_at?->timezone($timezone)->format('Y-m-d'),
                    $log->expires_at?->timezone($timezone)->format('Y-m-d'),
                    $log->actor?->name,
                    $log->detailsLabel(),
                ]),
            );
        }

        return $this->streamCsv(
            'user-activity',
            ['Date', 'Name', 'Email', 'Event', 'Where', 'Device', 'IP address', 'Changed by', 'Details'],
            $logs->map(fn (UserActivityLog $log): array => [
                $log->created_at->timezone($timezone)->format('Y-m-d H:i'),
                $log->user?->name ?? 'Deleted user',
                $log->user?->email,
                $log->eventLabel(),
                $log->channelLabel(),
                $log->deviceLabel(),
                $log->ip_address,
                $log->actor?->name,
                $log->detailsLabel(),
            ]),
        );
    }
}
