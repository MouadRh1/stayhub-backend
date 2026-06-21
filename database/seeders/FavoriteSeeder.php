<?php

namespace Database\Seeders;

use App\Models\Favorite;
use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->get();
        $spaces = Space::where('status', 'approved')->get();

        if ($users->isEmpty() || $spaces->isEmpty()) {
            return;
        }

        // Each user favorites 2-4 spaces
        foreach ($users as $user) {
            $numFavorites = rand(2, 4);
            $randomSpaces = $spaces->random($numFavorites);

            foreach ($randomSpaces as $space) {
                Favorite::create([
                    'user_id' => $user->id,
                    'space_id' => $space->id,
                ]);
            }
        }
    }
}