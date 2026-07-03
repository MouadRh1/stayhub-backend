<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        // Vérifier que la table existe
        if (!Schema::hasTable('reservations')) {
            $this->command->error('❌ La table "reservations" n\'existe pas.');
            $this->command->warn('💡 Exécutez d\'abord: php artisan migrate');
            return;
        }

        // Vérifier qu'il y a des utilisateurs et des espaces
        $users = User::where('role', 'user')->get();
        $spaces = Space::where('status', 'approved')->get();

        if ($users->isEmpty()) {
            $this->command->warn('⚠️  Aucun utilisateur trouvé. Exécutez UserSeeder d\'abord.');
            return;
        }

        if ($spaces->isEmpty()) {
            $this->command->warn('⚠️  Aucun espace trouvé. Exécutez SpaceSeeder d\'abord.');
            return;
        }

        $this->command->info('📝 Création des réservations...');

        $reservationsData = [
            [
                'check_in' => Carbon::now()->addDays(15),
                'check_out' => Carbon::now()->addDays(20),
                'guests' => 4,
                'total_price' => 2475,
                'service_fee' => 225,
                'status' => 'confirmed',
            ],
            [
                'check_in' => Carbon::now()->addDays(30),
                'check_out' => Carbon::now()->addDays(37),
                'guests' => 2,
                'total_price' => 1750,
                'service_fee' => 159.09,
                'status' => 'pending',
            ],
            [
                'check_in' => Carbon::now()->subDays(10),
                'check_out' => Carbon::now()->subDays(5),
                'guests' => 3,
                'total_price' => 1280,
                'service_fee' => 116.36,
                'status' => 'completed',
            ],
            [
                'check_in' => Carbon::now()->addDays(45),
                'check_out' => Carbon::now()->addDays(50),
                'guests' => 2,
                'total_price' => 900,
                'service_fee' => 81.82,
                'status' => 'confirmed',
            ],
            [
                'check_in' => Carbon::now()->addDays(60),
                'check_out' => Carbon::now()->addDays(65),
                'guests' => 2,
                'total_price' => 475,
                'service_fee' => 43.18,
                'status' => 'pending',
            ],
            [
                'check_in' => Carbon::now()->subDays(20),
                'check_out' => Carbon::now()->subDays(17),
                'guests' => 2,
                'total_price' => 2550,
                'service_fee' => 231.82,
                'status' => 'completed',
            ],
            [
                'check_in' => Carbon::now()->addDays(10),
                'check_out' => Carbon::now()->addDays(15),
                'guests' => 4,
                'total_price' => 1400,
                'service_fee' => 127.27,
                'status' => 'confirmed',
            ],
            [
                'check_in' => Carbon::now()->addDays(25),
                'check_out' => Carbon::now()->addDays(28),
                'guests' => 2,
                'total_price' => 585,
                'service_fee' => 53.18,
                'status' => 'pending',
            ],
        ];

        $createdCount = 0;
        $errorCount = 0;

        foreach ($reservationsData as $index => $data) {
            try {
                // Sélectionner un utilisateur et un espace différents pour chaque réservation
                $user = $users[$index % $users->count()];
                $space = $spaces[$index % $spaces->count()];

                Reservation::create([
                    'user_id' => $user->id,
                    'space_id' => $space->id,
                    'check_in' => $data['check_in'],
                    'check_out' => $data['check_out'],
                    'guests' => $data['guests'],
                    'total_price' => $data['total_price'],
                    'service_fee' => $data['service_fee'],
                    'status' => $data['status'],
                ]);

                $createdCount++;
            } catch (\Exception $e) {
                $errorCount++;
                $this->command->error("❌ Erreur réservation #{$index}: " . $e->getMessage());
            }
        }

        $this->command->info("✅ {$createdCount} réservations créées avec succès !");
        
        if ($errorCount > 0) {
            $this->command->warn("⚠️  {$errorCount} erreurs rencontrées.");
        }
    }
}