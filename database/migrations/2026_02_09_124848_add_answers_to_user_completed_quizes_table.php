<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_completed_quizes', function (Blueprint $table) {
            $table->json('answers')->nullable()->after('quiz_id');
        });
    }

    public function down(): void
    {
        Schema::table('user_completed_quizes', function (Blueprint $table) {
            $table->dropColumn('answers');
        });
    }
};
