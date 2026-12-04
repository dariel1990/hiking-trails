<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lights_contest_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lights_contest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lights_contest_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->unique(['lights_contest_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lights_contest_votes');
    }
};
