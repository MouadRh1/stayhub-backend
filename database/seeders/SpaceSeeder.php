<?php

namespace Database\Seeders;

use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Seeder;

class SpaceSeeder extends Seeder
{
    public function run(): void
    {
        $owners = User::where('role', 'owner')->get();

        if ($owners->isEmpty()) {
            return;
        }

        $spaces = [
            [
                'title' => 'Villa Moderne avec Piscine Privée',
                'description' => 'Magnifique villa moderne située dans un quartier résidentiel calme de Cannes. Profitez d\'une piscine privée chauffée, d\'une terrasse spacieuse avec vue mer et d\'un jardin méditerranéen. La villa est parfaite pour les familles ou les groupes d\'amis souhaitant découvrir la Côte d\'Azur dans un cadre luxueux et apaisant.',
                'location' => 'Cannes, France',
                'latitude' => 43.5528,
                'longitude' => 7.0174,
                'price_per_night' => 450,
                'space_type' => 'villa',
                'bedrooms' => 4,
                'bathrooms' => 3,
                'max_guests' => 8,
                'amenities' => ['WiFi', 'Piscine', 'Parking', 'Cuisine', 'Climatisation', 'Jacuzzi', 'Barbecue'],
                'status' => 'approved',
                'rating' => 4.9,
                'review_count' => 45,
            ],
            [
                'title' => 'Appartement Luxueux Vue Mer',
                'description' => 'Superbe appartement avec vue imprenable sur la mer Méditerranée. Situé en plein cœur de Nice, à proximité de la Promenade des Anglais. Appartement entièrement rénové avec des matériaux de qualité, offrant un confort moderne et une décoration soignée.',
                'location' => 'Nice, France',
                'latitude' => 43.7102,
                'longitude' => 7.2620,
                'price_per_night' => 250,
                'space_type' => 'appartement',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Climatisation', 'Cuisine', 'Parking', 'Balcon'],
                'status' => 'approved',
                'rating' => 4.8,
                'review_count' => 32,
            ],
            [
                'title' => 'Chalet Montagne Cosy',
                'description' => 'Chalet traditionnel rénové au cœur des Alpes. Idéal pour les amoureux de la montagne et des sports d\'hiver. Proche des pistes de ski et des sentiers de randonnée. Ambiance chaleureuse avec cheminée, sauna et vue panoramique sur le Mont-Blanc.',
                'location' => 'Chamonix, France',
                'latitude' => 45.9237,
                'longitude' => 6.8694,
                'price_per_night' => 320,
                'space_type' => 'chalet',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'max_guests' => 6,
                'amenities' => ['WiFi', 'Cheminée', 'Sauna', 'Parking', 'Cuisine', 'Balcon'],
                'status' => 'approved',
                'rating' => 4.9,
                'review_count' => 28,
            ],
            [
                'title' => 'Loft Design Centre-Ville',
                'description' => 'Loft contemporain de 120m² situé dans le quartier branché du Marais à Paris. Espaces ouverts, hauts plafonds, grandes baies vitrées. Décoration design et mobilier de créateur. Parfait pour un séjour culturel au cœur de la capitale.',
                'location' => 'Paris, France',
                'latitude' => 48.8566,
                'longitude' => 2.3522,
                'price_per_night' => 180,
                'space_type' => 'loft',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Climatisation', 'Cuisine', 'Lave-linge', 'Télévision'],
                'status' => 'approved',
                'rating' => 4.7,
                'review_count' => 56,
            ],
            [
                'title' => 'Studio Moderne avec Terrasse',
                'description' => 'Studio moderne et lumineux avec terrasse privée. Idéal pour les séjours professionnels ou les courts séjours. Situé à proximité des transports en commun et des commodités.',
                'location' => 'Lyon, France',
                'latitude' => 45.7640,
                'longitude' => 4.8357,
                'price_per_night' => 95,
                'space_type' => 'studio',
                'bedrooms' => 1,
                'bathrooms' => 1,
                'max_guests' => 2,
                'amenities' => ['WiFi', 'Cuisine', 'Terrasse', 'Parking'],
                'status' => 'approved',
                'rating' => 4.6,
                'review_count' => 18,
            ],
            [
                'title' => 'Penthouse avec Vue Panoramique',
                'description' => 'Penthouse exceptionnel avec vue à 360° sur Monaco et la Méditerranée. Terrasse spacieuse, piscine privée, salle de sport. Finitions luxueuses et prestations haut de gamme.',
                'location' => 'Monaco',
                'latitude' => 43.7384,
                'longitude' => 7.4246,
                'price_per_night' => 850,
                'space_type' => 'penthouse',
                'bedrooms' => 3,
                'bathrooms' => 3,
                'max_guests' => 6,
                'amenities' => ['WiFi', 'Piscine', 'Salle de sport', 'Parking', 'Climatisation', 'Jacuzzi'],
                'status' => 'approved',
                'rating' => 5.0,
                'review_count' => 12,
            ],
            [
                'title' => 'Maison Provençale avec Jardin',
                'description' => 'Maison typique provençale entourée d\'un grand jardin avec oliviers et lavande. Piscine naturelle, terrasse ombragée et vue sur les collines. Idéal pour des vacances au calme en Provence.',
                'location' => 'Provence, France',
                'latitude' => 43.7102,
                'longitude' => 5.4222,
                'price_per_night' => 280,
                'space_type' => 'maison',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'max_guests' => 6,
                'amenities' => ['WiFi', 'Piscine', 'Jardin', 'Barbecue', 'Parking'],
                'status' => 'approved',
                'rating' => 4.8,
                'review_count' => 34,
            ],
            [
                'title' => 'Appartement Vue Panoramique',
                'description' => 'Appartement avec vue panoramique sur le Vieux-Port de Marseille. Balcon, cuisine équipée, décoration méditerranéenne. Proche des plages et des calanques.',
                'location' => 'Marseille, France',
                'latitude' => 43.2965,
                'longitude' => 5.3698,
                'price_per_night' => 195,
                'space_type' => 'appartement',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Climatisation', 'Balcon', 'Cuisine'],
                'status' => 'approved',
                'rating' => 4.7,
                'review_count' => 22,
            ],
            [
                'title' => 'Villa de Luxe avec Piscine',
                'description' => 'Villa contemporaine de 300m² avec piscine chauffée, spa, salle de cinéma. Située dans le quartier résidentiel de Saint-Tropez. Prestations 5 étoiles pour un séjour d\'exception.',
                'location' => 'Saint-Tropez, France',
                'latitude' => 43.2739,
                'longitude' => 6.6382,
                'price_per_night' => 1200,
                'space_type' => 'villa',
                'bedrooms' => 5,
                'bathrooms' => 4,
                'max_guests' => 10,
                'amenities' => ['WiFi', 'Piscine', 'Spa', 'Salle de cinéma', 'Parking', 'Climatisation'],
                'status' => 'approved',
                'rating' => 5.0,
                'review_count' => 8,
            ],
        ];

        foreach ($spaces as $index => $spaceData) {
            $owner = $owners[$index % $owners->count()];
            Space::create(array_merge($spaceData, ['user_id' => $owner->id]));
        }

        // Add some pending spaces
        Space::create([
            'user_id' => $owners->first()->id,
            'title' => 'Nouvel Appartement en Attente',
            'description' => 'Appartement moderne en attente de validation par l\'administrateur.',
            'location' => 'Bordeaux, France',
            'latitude' => 44.8378,
            'longitude' => -0.5792,
            'price_per_night' => 150,
            'space_type' => 'appartement',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'max_guests' => 4,
            'amenities' => ['WiFi', 'Cuisine', 'Parking'],
            'status' => 'pending',
            'rating' => 0,
            'review_count' => 0,
        ]);

        Space::create([
            'user_id' => $owners->last()->id,
            'title' => 'Studio en Attente de Validation',
            'description' => 'Studio cosy en attente de validation.',
            'location' => 'Lille, France',
            'latitude' => 50.6292,
            'longitude' => 3.0573,
            'price_per_night' => 80,
            'space_type' => 'studio',
            'bedrooms' => 1,
            'bathrooms' => 1,
            'max_guests' => 2,
            'amenities' => ['WiFi', 'Cuisine'],
            'status' => 'pending',
            'rating' => 0,
            'review_count' => 0,
        ]);
    }
}