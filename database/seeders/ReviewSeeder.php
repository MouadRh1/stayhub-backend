<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\Reservation;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $completedReservations = Reservation::where('status', 'completed')->get();

        if ($completedReservations->isEmpty()) {
            return;
        }

        $reviews = [
            [
                'rating' => 5,
                'comment' => 'Magnifique séjour ! La villa est encore plus belle que sur les photos. La piscine est parfaite et la vue est imprenable. Je recommande vivement !',
            ],
            [
                'rating' => 4,
                'comment' => 'Très bon séjour. L\'appartement est confortable et bien situé. Petit bémol sur le bruit de la rue la nuit.',
            ],
            [
                'rating' => 5,
                'comment' => 'Chalet exceptionnel ! Parfait pour les amoureux de la montagne. Le sauna est un vrai plus après une journée de ski.',
            ],
            [
                'rating' => 5,
                'comment' => 'Loft superbe, décoration magnifique. L\'emplacement est parfait pour visiter Paris.',
            ],
            [
                'rating' => 4,
                'comment' => 'Studio confortable, bien équipé. La terrasse est agréable. Proche des transports.',
            ],
            [
                'rating' => 5,
                'comment' => 'Penthouse de rêve ! Vue à couper le souffle. Service impeccable. Une expérience unique.',
            ],
            [
                'rating' => 5,
                'comment' => 'Maison provençale parfaite pour des vacances au calme. Le jardin est magnifique.',
            ],
            [
                'rating' => 4,
                'comment' => 'Appartement très agréable. La vue sur le Vieux-Port est superbe. Proche des commerces.',
            ],
        ];

        foreach ($completedReservations as $index => $reservation) {
            $reviewData = $reviews[$index % count($reviews)];
            
            // Vérifier si l'avis existe déjà pour cette réservation
            $existingReview = Review::where('reservation_id', $reservation->id)->first();
            
            if (!$existingReview) {
                Review::create([
                    'reservation_id' => $reservation->id,
                    'space_id' => $reservation->space_id,
                    'user_id' => $reservation->user_id,
                    'rating' => $reviewData['rating'],
                    'comment' => $reviewData['comment'],
                    'is_verified' => true,
                ]);
            }
        }
    }
}