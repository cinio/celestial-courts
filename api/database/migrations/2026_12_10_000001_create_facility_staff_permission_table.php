<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which permissions a staff member has at one facility.
 * (permission_role is role-wide; staff permissions are per facility.)
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('facility_staff_permission', function (Blueprint $table) {
            $table->foreignId('facility_staff_id')
                ->constrained('facility_staff')
                ->cascadeOnDelete();

            $table->foreignId('permission_id')
                ->constrained('permissions')
                ->cascadeOnDelete();

            $table->primary(['facility_staff_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_staff_permission');
    }
};
