<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_courses', function (Blueprint $table) {
            $table->string('user_score')->nullable()->after('status');
            $table->string('certificate_url')->nullable()->after('user_score');
        });
    }

    public function down(): void
    {
        Schema::table('user_courses', function (Blueprint $table) {
            $table->dropColumn(['user_score', 'certificate_url']);
        });
    }
};
