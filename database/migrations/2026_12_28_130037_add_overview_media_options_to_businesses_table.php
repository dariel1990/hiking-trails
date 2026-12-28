<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where and how a business shows its photos and videos on the Overview tab, same as trails.
     */
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->string('overview_media_position', 20)->default('top');
            $table->string('overview_media_layout', 20)->default('gallery');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropColumn(['overview_media_position', 'overview_media_layout']);
        });
    }
};
