<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            return;
        }

        $notifications = [
            [
                'type' => 'reservation_confirmed',
                'message' => 'Votre réservation a été confirmée avec succès.',
                'data' => json_encode(['reservation_id' => 1, 'space_name' => 'Villa Moderne avec Piscine']),
            ],
            [
                'type' => 'new_review',
                'message' => 'Un nouveau avis a été laissé sur votre espace.',
                'data' => json_encode(['space_id' => 1, 'review_id' => 1]),
            ],
            [
                'type' => 'reservation_pending',
                'message' => 'Une nouvelle réservation est en attente de validation.',
                'data' => json_encode(['reservation_id' => 2]),
            ],
            [
                'type' => 'promotion',
                'message' => 'Profitez de -20% sur votre prochaine réservation !',
                'data' => json_encode(['promo_code' => 'SUMMER20']),
            ],
            [
                'type' => 'reminder',
                'message' => 'Votre séjour commence dans 3 jours. Préparez vos valises !',
                'data' => json_encode(['reservation_id' => 1, 'days_left' => 3]),
            ],
        ];

        foreach ($users as $user) {
            // Give each user 2-3 notifications
            $numNotifications = rand(2, 3);
            $randomNotifications = collect($notifications)->random($numNotifications);

            foreach ($randomNotifications as $notification) {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => $notification['type'],
                    'message' => $notification['message'],
                    'data' => $notification['data'], // Déjà encodé en JSON
                    'is_read' => rand(0, 1) === 1,
                ]);
            }
        }
    }
}