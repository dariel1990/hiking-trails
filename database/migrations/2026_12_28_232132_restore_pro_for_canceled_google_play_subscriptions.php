<?php

use App\Models\Subscription;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Google Play subscribers who canceled used to lose Pro at once. Give it back to those
     * whose paid or trial time has not run out. Rows an admin canceled still carry the state
     * Google last reported ("active"), so they are left alone. No emails are sent.
     */
    public function up(): void
    {
        Subscription::query()
            ->where('platform', 'android')
            ->where('status', 'canceled')
            ->where('raw_payload->subscriptionState', 'SUBSCRIPTION_STATE_CANCELED')
            ->where('expires_at', '>', now())
            ->toBase()
            ->update(['status' => 'active', 'auto_renewing' => false]);
    }

    public function down(): void
    {
        //
    }
};
