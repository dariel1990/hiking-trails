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
             * First URL segment of the branded "Xplore [Town]" page, e.g.
             * "houston" serves /houston. Kept separate from the slug, which
             * carries the "-bc" suffix used by the SEO town pages.
             */
            $table->string('landing_path', 64)->nullable()->unique()->after('slug');

            $table->string('logo')->nullable()->after('hero_image');
            $table->string('color_secondary', 7)->nullable()->after('color');
            $table->string('color_accent', 7)->nullable()->after('color_secondary');
            $table->string('welcome_line')->nullable()->after('tagline');

            $table->string('contact_phone', 50)->nullable()->after('website_url');
            $table->string('contact_email')->nullable()->after('contact_phone');
            $table->string('contact_address')->nullable()->after('contact_email');

            $table->boolean('branding_enabled')->default(false)->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('towns', function (Blueprint $table) {
            $table->dropUnique(['landing_path']);
            $table->dropColumn([
                'landing_path',
                'logo',
                'color_secondary',
                'color_accent',
                'welcome_line',
                'contact_phone',
                'contact_email',
                'contact_address',
                'branding_enabled',
            ]);
        });
    }
};
