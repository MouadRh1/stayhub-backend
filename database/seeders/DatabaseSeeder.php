<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SpaceSeeder::class,
            // SpaceImageSeeder::class,
            ReservationSeeder::class,
            ReviewSeeder::class,
            FavoriteSeeder::class,
            ChatbotSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}