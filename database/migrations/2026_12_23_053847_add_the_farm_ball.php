<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Give a site that already has the starter balls its Farm Ball. A new site gets it from PondSeeder.
     */
    public function up(): void
    {
        $hasStarterBalls = DB::table('ponds')->where('name', 'Dream Ball')->exists();
        $hasFarmBall = DB::table('ponds')->where('category', 'farm')->exists();

        if (! $hasStarterBalls || $hasFarmBall) {
            return;
        }

        DB::table('ponds')->insert([
            'name' => 'Farm Ball',
            'slug' => DB::table('ponds')->where('slug', 'farm-ball')->exists() ? 'the-farm-ball' : 'farm-ball',
            'tagline' => 'Help a father and son trade the city for the country.',
            'description' => 'Father. Son. Peter. Three players. One dream. Every Farm Ball goes to the founders of the Pond.',
            'category' => 'farm',
            'price_cents' => 500,
            'ball_art' => 'golf-farm',
            'is_published' => true,
            'show_on_frontend' => true,
            'sort_order' => (int) DB::table('ponds')->max('sort_order') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Once a Farm Ball has been tossed its purchases need it, so only an unused one is removed.
     */
    public function down(): void
    {
        DB::table('ponds')
            ->where('category', 'farm')
            ->whereNotIn('id', DB::table('pond_purchases')->select('pond_id'))
            ->delete();
    }
};
