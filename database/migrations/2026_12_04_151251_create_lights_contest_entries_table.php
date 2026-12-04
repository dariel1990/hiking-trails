<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lights_contest_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lights_contest_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('entry_number');
            $table->string('display_name')->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('show_address')->default(true);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['lights_contest_id', 'entry_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lights_contest_entries');
    }
};
