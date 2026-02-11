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
        Schema::table('courses', function (Blueprint $table) {
            // ✅ remove old image
            if (Schema::hasColumn('courses', 'image')) {
                $table->dropColumn('image');
            }

            // ✅ add new fields
            $table->string('small_thumbnail')->nullable()->after('target_audience');
            $table->string('big_thumbnail')->nullable()->after('small_thumbnail');
            $table->string('certificate')->nullable()->after('big_thumbnail'); // PDF URL
            $table->string('certificate_thumbnail')->nullable()->after('certificate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // rollback new fields
            $table->dropColumn([
                'small_thumbnail',
                'big_thumbnail',
                'certificate',
                'certificate_thumbnail',
            ]);

            // restore old image (optional)
            $table->string('image')->nullable();
        });
    }
};
