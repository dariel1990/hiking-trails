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
        Schema::create('town_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('town_id')->constrained()->cascadeOnDelete();

            $table->string('anchor', 64);
            $table->string('title');
            $table->string('icon', 64)->nullable();
            $table->longText('body')->nullable();
            $table->string('image_1')->nullable();
            $table->string('image_2')->nullable();

            /**
             * What the section lists under its write-up: none, trails, lakes
             * or businesses. A plain string rather than an ENUM, so adding a
             * type later needs no driver-specific migration.
             */
            $table->string('listing_type', 20)->default('none');
            $table->json('listing_filter')->nullable();

            $table->string('app_link_label')->nullable();
            $table->string('app_link_url')->nullable();
            $table->string('external_label')->nullable();
            $table->string('external_url')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->unique(['town_id', 'anchor']);
            $table->index(['town_id', 'is_visible', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('town_sections');
    }
};
