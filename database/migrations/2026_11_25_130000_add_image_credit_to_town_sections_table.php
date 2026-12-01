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
        Schema::table('town_sections', function (Blueprint $table) {
            /**
             * Credit for the section's photos, required by Creative Commons
             * licences, e.g. "Photo: Murray Foubister, CC BY-SA 2.0".
             */
            $table->string('image_credit')->nullable()->after('image_2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('town_sections', function (Blueprint $table) {
            $table->dropColumn('image_credit');
        });
    }
};
