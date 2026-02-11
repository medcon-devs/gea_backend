<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // After certificate (adjust "after" column if your order differs)
            $table->decimal('certificate_name_x', 8, 2)->nullable()->after('certificate');
            $table->decimal('certificate_name_y', 8, 2)->nullable()->after('certificate_name_x');
            $table->unsignedSmallInteger('certificate_name_font_size')->nullable()->after('certificate_name_y');
            $table->string('certificate_name_align', 10)->nullable()->after('certificate_name_font_size'); // left|center|right
            $table->unsignedTinyInteger('certificate_name_page')->default(1)->after('certificate_name_align');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn([
                'certificate_name_x',
                'certificate_name_y',
                'certificate_name_font_size',
                'certificate_name_align',
                'certificate_name_page',
            ]);
        });
    }
};
