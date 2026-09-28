<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cancellation_policy_rules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cancellation_policy_id')
                ->constrained('cancellation_policies')
                ->cascadeOnDelete();

            $table->unsignedInteger('hours_before_booking');

            $table->decimal('refund_percentage', 5, 2);

            $table->unsignedInteger('priority')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['cancellation_policy_id', 'hours_before_booking'],
                'cpr_policy_hours_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cancellation_policy_rules');
    }
};
