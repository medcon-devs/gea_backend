<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gea_live_recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_id')->constrained('gea_lives')->cascadeOnDelete();
            $table->string('recording_url', 2048);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['live_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gea_live_recordings');
    }
};
