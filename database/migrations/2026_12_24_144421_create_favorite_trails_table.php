<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trails a user saved in the apps, so favorites follow the account to a new phone.
     */
    public function up(): void
    {
        Schema::create('favorite_trails', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trail_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'trail_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorite_trails');
    }
};
