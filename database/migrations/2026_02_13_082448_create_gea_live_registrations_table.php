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
        Schema::create('gea_live_registrations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('live_id')->constrained('gea_lives')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->enum('status', ['registered','cancelled','failed'])->default('registered');
            $table->dateTime('registered_at')->nullable();

            // Teams / Graph fields
            $table->string('ms_registration_id')->nullable();
            $table->text('ms_join_web_url')->nullable(); // this is your uniq_url
            $table->string('ms_registrant_email')->nullable();
            $table->json('ms_registrant_payload')->nullable();

            // your form answers
            $table->json('answers')->nullable();

            $table->timestamps();

            $table->unique(['live_id','user_id']);
            $table->index(['live_id','status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gea_live_registrations');
    }
};
