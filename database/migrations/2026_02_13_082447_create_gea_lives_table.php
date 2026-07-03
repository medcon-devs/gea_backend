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
        Schema::create('gea_lives', function (Blueprint $table) {
            $table->id();

            $table->string('title');
            $table->string('thumbnail')->nullable(); // URL
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();
            $table->string('location')->nullable();

            $table->string('short_desc')->nullable();
            $table->longText('desc_html')->nullable();

            // Teams / Graph integration
            $table->string('ms_provider')->default('teams');  // future-proof
            $table->string('ms_webinar_id')->nullable();      // Graph webinar id
            $table->string('ms_registration_portal_url')->nullable();
            $table->json('ms_event_payload')->nullable();

            $table->enum('status', ['draft','published','cancelled'])->default('draft');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gea_lives');
    }
};
