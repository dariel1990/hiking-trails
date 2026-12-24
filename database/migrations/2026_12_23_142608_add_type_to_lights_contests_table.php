<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lights_contests', function (Blueprint $table) {
            $table->string('type', 40)->default('christmas_lights')->after('id')->index();
            $table->string('photo_credit')->nullable()->after('description');
            $table->dateTime('voting_starts_at')->nullable()->change();
            $table->dateTime('voting_ends_at')->nullable()->change();
        });

        Schema::table('lights_contest_entries', function (Blueprint $table) {
            $table->string('address')->nullable()->change();
        });
    }

    /**
     * The dates and address stay nullable: contests and floats saved without
     * them could not be put back into the old columns.
     */
    public function down(): void
    {
        Schema::table('lights_contests', function (Blueprint $table) {
            $table->dropIndex(['type']);
        });

        Schema::table('lights_contests', function (Blueprint $table) {
            $table->dropColumn(['type', 'photo_credit']);
        });
    }
};
