<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\StreamsCsv;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\NewSubscriptionNotification;
use App\Services\SubscriptionReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminSubscriptionController extends Controller
{
    use StreamsCsv;

    public function index(Request $request, SubscriptionReportService $report): View
    {
        $filters = $report->filters($request);

        return view('admin.subscriptions.index', [
            'filters' => $filters,
            'stats' => $report->stats($filters),
            'privateEmailCount' => $report->privateEmailCount(),
            'subscriptions' => $report->query($filters)->paginate(setting('admin_per_page'))->withQueryString(),
        ]);
    }

    public function export(Request $request, SubscriptionReportService $report): StreamedResponse
    {
        $timezone = config('app.local_timezone');

        return $this->streamCsv(
            'subscriptions',
            ['ID', 'Name', 'Email', 'Platform', 'Plan', 'Status', 'Trial', 'Trial ends', 'Auto-renew', 'Price', 'Currency', 'Country', 'Started', 'Expires', 'Test purchase', 'Transaction ID'],
            $report->query($report->filters($request))->lazy(200)->map(function (Subscription $subscription) use ($timezone): array {
                $price = $subscription->billingPrice();

                return [
                    $subscription->id,
                    $subscription->user?->name,
                    $subscription->user?->email,
                    $subscription->platformLabel(),
                    $subscription->productLabel(),
                    $subscription->displayStatusLabel(),
                    $subscription->is_trial ? 'Yes' : 'No',
                    $subscription->trial_ends_at?->timezone($timezone)->format('Y-m-d'),
                    $subscription->auto_renewing ? 'On' : 'Off',
                    $price['amount'] ?? null,
                    $price['currency'] ?? null,
                    $subscription->billingCountry(),
                    $subscription->created_at->timezone($timezone)->format('Y-m-d'),
                    $subscription->expires_at?->timezone($timezone)->format('Y-m-d'),
                    $subscription->isTestPurchase() ? 'Yes' : 'No',
                    $subscription->raw_payload['latestOrderId'] ?? $subscription->original_transaction_id ?? $subscription->purchase_token,
                ];
            }),
        );
    }

    public function show(Subscription $subscription): View
    {
        $subscription->load('user');

        return view('admin.subscriptions.show', [
            'subscription' => $subscription,
            'histories' => $subscription->histories()->with('actor')->latest('id')->get(),
            'otherSubscriptions' => Subscription::query()
                ->where('user_id', $subscription->user_id)
                ->whereKeyNot($subscription->id)
                ->latest()
                ->get(),
            'emails' => $subscription->user?->emailLogs()->latest('id')->limit(10)->get() ?? collect(),
        ]);
    }

    public function extend(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $base = ($subscription->expires_at === null || $subscription->expires_at->isPast())
            ? now()
            : $subscription->expires_at;

        $subscription->expires_at = $base->addDays($validated['days']);

        if (in_array($subscription->status, ['expired', 'canceled', 'cancelled'], true)) {
            $subscription->status = 'active';
        }

        $subscription->save();

        return redirect()->route('admin.subscriptions.show', $subscription)
            ->with('success', "Subscription extended by {$validated['days']} day(s).");
    }

    /**
     * Manually send the "new subscription" email to every admin (plus the site
     * owner) for each currently-active subscription. Visiting the route shows a
     * dry-run preview; append ?confirm=send to actually dispatch the emails.
     */
    public function notifyAdmins(Request $request): JsonResponse
    {
        // The site owner receives admin notifications even without an admin account.
        $ownerEmail = setting('owner_notification_email');

        $recipients = User::where('is_admin', true)->pluck('email')
            ->push($ownerEmail)
            ->filter()
            ->unique()
            ->values();

        $subscriptions = Subscription::with('user')->entitled()->get();

        $summary = $subscriptions->map(fn (Subscription $subscription): array => [
            'user' => $subscription->user?->name,
            'email' => $subscription->user?->email,
            'platform' => $subscription->platform,
            'product_id' => $subscription->product_id,
            'expires_at' => $subscription->expires_at?->toDateString(),
        ]);

        if ($request->query('confirm') !== 'send') {
            return response()->json([
                'preview' => true,
                'message' => 'Dry run. Append ?confirm=send to this URL to actually send the emails below.',
                'recipients' => $recipients,
                'active_subscriptions' => $summary,
                'emails_to_send' => $subscriptions->count() * $recipients->count(),
            ]);
        }

        $failures = 0;

        foreach ($subscriptions as $subscription) {
            foreach ($recipients as $email) {
                try {
                    Notification::route('mail', $email)->notifyNow(new NewSubscriptionNotification($subscription));
                } catch (Throwable $e) {
                    report($e);
                    $failures++;
                }
            }
        }

        return response()->json([
            'sent' => true,
            'recipients' => $recipients,
            'active_subscriptions' => $summary,
            'emails_sent' => $subscriptions->count() * $recipients->count() - $failures,
            'emails_failed' => $failures,
        ]);
    }
}
