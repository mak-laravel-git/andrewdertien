<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whose wallet every Farm Ball goes to, and whether the platform leaves its fee off them.
     */
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->foreignId('farm_ball_recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('farm_ball_fee_free')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('farm_ball_recipient_id');
            $table->dropColumn('farm_ball_fee_free');
        });
    }
};
