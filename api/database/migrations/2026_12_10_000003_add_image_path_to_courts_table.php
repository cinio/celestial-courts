<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One photo per court (facilities have a gallery in facility_images).
 * Holds the path on the public disk.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('courts', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('courts', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
