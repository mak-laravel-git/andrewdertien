<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A Farm Ball added at checkout is its own purchase, paid for in the same payment as the
     * ball it was added to. This points at that ball. Each ball can carry one.
     */
    public function up(): void
    {
        Schema::table('pond_purchases', function (Blueprint $table) {
            $table->foreignId('bundled_with_id')->nullable()->unique()->constrained('pond_purchases')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pond_purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bundled_with_id');
        });
    }
};
