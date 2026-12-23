<?php

namespace Database\Seeders;

use App\Enums\PondCategory;
use App\Models\Pond;
use Illuminate\Database\Seeder;

/**
 * Starter balls so a fresh install has something to show. Admins can edit or
 * remove them from the admin dashboard.
 */
class PondSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->ponds() as $index => $pond) {
            Pond::firstOrCreate(['name' => $pond['name']], [
                ...$pond,
                'ball_art' => $pond['category']->golfBall(),
                'is_published' => true,
                'show_on_frontend' => true,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @return array<int, array{name: string, tagline: string, description: string, category: PondCategory, price_cents: int}>
     */
    private function ponds(): array
    {
        return [
            ['name' => 'Dream Ball', 'tagline' => 'Help me make something possible.', 'description' => 'A ball for dreams, goals and aspirations, whether big or small.', 'category' => PondCategory::DREAMS, 'price_cents' => 10000],
            ['name' => 'Fun Ball', 'tagline' => 'Help support me in enjoying an experience.', 'description' => 'A ball for hobbies, interests and experiences you would love to have.', 'category' => PondCategory::FUN, 'price_cents' => 2000],
            ['name' => 'Treat Ball', 'tagline' => 'Perhaps a coffee, lunch, or something small.', 'description' => 'A ball for everyday little pleasures, such as coffee, a meal or a gallon of gas.', 'category' => PondCategory::TREATS, 'price_cents' => 500],
            ['name' => 'Boost Ball', 'tagline' => 'I get by with a little help from my friends.', 'description' => 'A ball for when a little help would make a difference: groceries, transportation, bills.', 'category' => PondCategory::BOOST, 'price_cents' => 5000],
            ['name' => 'Farm Ball', 'tagline' => 'Help a father and son trade the city for the country.', 'description' => 'Father. Son. Peter. Three players. One dream. Every Farm Ball goes to the founders of the Pond.', 'category' => PondCategory::FARM, 'price_cents' => 500],
        ];
    }
}
