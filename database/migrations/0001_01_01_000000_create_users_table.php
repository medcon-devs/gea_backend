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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            // extra fields:
            $table->string('profession')->nullable();
            $table->string('specialization')->nullable();
            $table->string('phone')->nullable();
            $table->string('country')->nullable();
        
            // NEW:
            $table->string('heard_about')->nullable();                        // “How did you hear about us?”
            $table->boolean('subscribed_newsletter')->default(false);         // yes/no
        
            $table->timestamps();
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
