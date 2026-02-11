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
        Schema::table('mythbusters', function (Blueprint $table) {
            $table->renameColumn('thumbnail', 'small_thumbnail');
            $table->string('big_thumbnail')->nullable()->after('small_thumbnail');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mythbusters', function (Blueprint $table) {
            $table->renameColumn('small_thumbnail', 'thumbnail');
            $table->dropColumn('big_thumbnail');
        });
    }
};
