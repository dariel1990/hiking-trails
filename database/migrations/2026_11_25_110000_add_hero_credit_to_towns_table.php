<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('towns', function (Blueprint $table) {
            /**
             * Photo credit shown on the hero, required by Creative Commons
             * licences, e.g. "Photo: Duane Conlon, CC BY 2.0".
             */
            $table->string('hero_credit')->nullable()->after('hero_image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('towns', function (Blueprint $table) {
            $table->dropColumn('hero_credit');
        });
    }
};
