<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blocks made together (several courts, or repeating weekly) share a
 * series_id, so they can be removed together.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('court_blocks', function (Blueprint $table) {
            $table->uuid('series_id')->nullable()->after('court_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('court_blocks', function (Blueprint $table) {
            $table->dropIndex(['series_id']);
            $table->dropColumn('series_id');
        });
    }
};
