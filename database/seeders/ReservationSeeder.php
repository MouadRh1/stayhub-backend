<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->get();
        $spaces = Space::where('status', 'approved')->get();

        if ($users->isEmpty() || $spaces->isEmpty()) {
            return;
        }

        $reservations = [
            [
                'user_id' => $users[0]->id,
                'space_id' => $spaces[0]->id,
                'check_in' => Carbon::now()->addDays(15),
                'check_out' => Carbon::now()->addDays(20),
                'guests' => 4,
                'total_price' => 2475,
                'service_fee' => 225,
                'status' => 'confirmed',
            ],
            [
                'user_id' => $users[1]->id,
                'space_id' => $spaces[1]->id,
                'check_in' => Carbon::now()->addDays(30),
                'check_out' => Carbon::now()->addDays(37),
                'guests' => 2,
                'total_price' => 1750,
                'service_fee' => 159.09,
                'status' => 'pending',
            ],
            [
                'user_id' => $users[2]->id,
                'space_id' => $spaces[2]->id,
                'check_in' => Carbon::now()->subDays(10),
                'check_out' => Carbon::now()->subDays(5),
                'guests' => 3,
                'total_price' => 1280,
                'service_fee' => 116.36,
                'status' => 'completed',
            ],
            [
                'user_id' => $users[0]->id,
                'space_id' => $spaces[3]->id,
                'check_in' => Carbon::now()->addDays(45),
                'check_out' => Carbon::now()->addDays(50),
                'guests' => 2,
                'total_price' => 900,
                'service_fee' => 81.82,
                'status' => 'confirmed',
            ],
            [
                'user_id' => $users[3]->id,
                'space_id' => $spaces[4]->id,
                'check_in' => Carbon::now()->addDays(60),
                'check_out' => Carbon::now()->addDays(65),
                'guests' => 2,
                'total_price' => 475,
                'service_fee' => 43.18,
                'status' => 'pending',
            ],
            [
                'user_id' => $users[2]->id,
                'space_id' => $spaces[5]->id,
                'check_in' => Carbon::now()->subDays(20),
                'check_out' => Carbon::now()->subDays(17),
                'guests' => 2,
                'total_price' => 2550,
                'service_fee' => 231.82,
                'status' => 'completed',
            ],
            [
                'user_id' => $users[4]->id,
                'space_id' => $spaces[6]->id,
                'check_in' => Carbon::now()->addDays(10),
                'check_out' => Carbon::now()->addDays(15),
                'guests' => 4,
                'total_price' => 1400,
                'service_fee' => 127.27,
                'status' => 'confirmed',
            ],
            [
                'user_id' => $users[1]->id,
                'space_id' => $spaces[7]->id,
                'check_in' => Carbon::now()->addDays(25),
                'check_out' => Carbon::now()->addDays(28),
                'guests' => 2,
                'total_price' => 585,
                'service_fee' => 53.18,
                'status' => 'pending',
            ],
        ];

        foreach ($reservations as $reservation) {
            Reservation::create($reservation);
        }
    }
}