<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Each column is added only when missing, so a partial earlier run (including one
     * that lost the coordinates from the previous migration) can be finished safely.
     */
    public function up(): void
    {
        $missing = fn (string $column): bool => ! Schema::hasColumn('tour_stops', $column);

        Schema::table('tour_stops', function (Blueprint $table) use ($missing) {
            if ($missing('latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('facility_id');
            }
            if ($missing('longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if ($missing('icon')) {
                $table->string('icon', 16)->nullable()->after('stop_label');
            }
            if ($missing('icon_image')) {
                $table->string('icon_image')->nullable()->after('icon');
            }
            if ($missing('description')) {
                $table->text('description')->nullable()->after('icon_image');
            }
            if ($missing('image')) {
                $table->string('image')->nullable()->after('description');
            }
            if ($missing('is_roaming')) {
                $table->boolean('is_roaming')->default(false)->after('longitude');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tour_stops', function (Blueprint $table) {
            $table->dropColumn(['icon', 'icon_image', 'description', 'image', 'is_roaming']);
        });
    }
};
