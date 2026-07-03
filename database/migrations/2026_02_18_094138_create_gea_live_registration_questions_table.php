<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gea_live_registration_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('live_id')
                ->constrained('gea_lives')
                ->cascadeOnDelete();

            // label you show in UI
            $table->string('title'); // e.g. phone, speciality, place_of_work, country

            // MS Graph questionId
            $table->uuid('id_value'); // your GUID

            // key used by API payload (registrant['phone'] etc.)
            $table->string('key')->nullable(); // phone, speciality, place_of_work, country

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['live_id', 'id_value']);
            $table->index(['live_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gea_live_registration_questions');
    }
};
