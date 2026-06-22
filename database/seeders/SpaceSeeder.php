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
            // Marrakech - Ville Rouge
            [
                'title' => 'Riad de Luxe avec Piscine à Marrakech',
                'description' => 'Magnifique riad traditionnel rénové situé au cœur de la Médina de Marrakech. Profitez d\'une piscine intérieure, d\'un patio ensoleillé et d\'une terrasse avec vue sur les toits de la ville rouge. Parfait pour découvrir les souks et la place Jemaa el-Fna.',
                'location' => 'Marrakech, Maroc',
                'latitude' => 31.6295,
                'longitude' => -7.9811,
                'price_per_night' => 350,
                'space_type' => 'villa',
                'bedrooms' => 4,
                'bathrooms' => 3,
                'max_guests' => 8,
                'amenities' => ['WiFi', 'Piscine', 'Parking', 'Cuisine', 'Climatisation', 'Terrasse', 'Jardin'],
                'status' => 'approved',
                'rating' => 4.9,
                'review_count' => 56,
            ],
            [
                'title' => 'Appartement Moderne Vue Atlas',
                'description' => 'Appartement contemporain avec vue imprenable sur les montagnes de l\'Atlas. Situé dans le quartier de Guéliz, proche des commerces et des restaurants. Idéal pour un séjour urbain et culturel à Marrakech.',
                'location' => 'Marrakech, Maroc',
                'latitude' => 31.6412,
                'longitude' => -7.9925,
                'price_per_night' => 180,
                'space_type' => 'appartement',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Climatisation', 'Cuisine', 'Parking', 'Balcon'],
                'status' => 'approved',
                'rating' => 4.7,
                'review_count' => 34,
            ],

            // Casablanca - Ville Économique
            [
                'title' => 'Penthouse de Luxe à Casablanca',
                'description' => 'Penthouse exceptionnel avec vue panoramique sur l\'océan Atlantique et la mosquée Hassan II. Situé dans le quartier chic de la Corniche, avec piscine privée, spa et salle de sport. Parfait pour un séjour luxueux.',
                'location' => 'Casablanca, Maroc',
                'latitude' => 33.5731,
                'longitude' => -7.5898,
                'price_per_night' => 750,
                'space_type' => 'penthouse',
                'bedrooms' => 3,
                'bathrooms' => 3,
                'max_guests' => 6,
                'amenities' => ['WiFi', 'Piscine', 'Spa', 'Salle de sport', 'Parking', 'Climatisation', 'Balcon'],
                'status' => 'approved',
                'rating' => 5.0,
                'review_count' => 18,
            ],
            [
                'title' => 'Appartement Cosy en Centre-Ville',
                'description' => 'Appartement confortable situé dans le quartier animé de Maarif. Proche des commerces, restaurants et du tramway. Idéal pour les séjours professionnels ou touristiques à Casablanca.',
                'location' => 'Casablanca, Maroc',
                'latitude' => 33.5921,
                'longitude' => -7.6178,
                'price_per_night' => 120,
                'space_type' => 'appartement',
                'bedrooms' => 1,
                'bathrooms' => 1,
                'max_guests' => 2,
                'amenities' => ['WiFi', 'Cuisine', 'Parking', 'Climatisation'],
                'status' => 'approved',
                'rating' => 4.5,
                'review_count' => 22,
            ],

            // Rabat - Ville Lumière
            [
                'title' => 'Villa Historique à Rabat',
                'description' => 'Superbe villa historique située dans le quartier de l\'Océan, à proximité du Palais Royal et de la Tour Hassan. Jardin luxuriant, piscine et vue sur l\'Atlantique. Un cadre paisible pour un séjour royal.',
                'location' => 'Rabat, Maroc',
                'latitude' => 34.0209,
                'longitude' => -6.8416,
                'price_per_night' => 420,
                'space_type' => 'villa',
                'bedrooms' => 5,
                'bathrooms' => 4,
                'max_guests' => 10,
                'amenities' => ['WiFi', 'Piscine', 'Jardin', 'Parking', 'Climatisation', 'Terrasse', 'Barbecue'],
                'status' => 'approved',
                'rating' => 4.9,
                'review_count' => 42,
            ],
            [
                'title' => 'Studio Moderne à Agdal',
                'description' => 'Studio moderne et lumineux dans le quartier dynamique d\'Agdal. Idéal pour les étudiants ou les professionnels. Proche des universités, des centres commerciaux et des transports en commun.',
                'location' => 'Rabat, Maroc',
                'latitude' => 33.9983,
                'longitude' => -6.8492,
                'price_per_night' => 95,
                'space_type' => 'studio',
                'bedrooms' => 1,
                'bathrooms' => 1,
                'max_guests' => 2,
                'amenities' => ['WiFi', 'Cuisine', 'Climatisation'],
                'status' => 'approved',
                'rating' => 4.6,
                'review_count' => 15,
            ],

            // Agadir - Ville Balnéaire
            [
                'title' => 'Appartement Vue Mer à Agadir',
                'description' => 'Magnifique appartement avec vue directe sur la plage d\'Agadir. Situé en bord de mer, proche des restaurants, bars et activités nautiques. Parfait pour des vacances balnéaires en famille.',
                'location' => 'Agadir, Maroc',
                'latitude' => 30.4278,
                'longitude' => -9.5981,
                'price_per_night' => 210,
                'space_type' => 'appartement',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Piscine', 'Parking', 'Climatisation', 'Balcon', 'Cuisine'],
                'status' => 'approved',
                'rating' => 4.8,
                'review_count' => 38,
            ],
            [
                'title' => 'Villa avec Piscine à Taghazout',
                'description' => 'Villa moderne située à Taghazout, la célèbre station balnéaire près d\'Agadir. Piscine privée, jardin paysager et vue sur l\'océan. Idéal pour les amateurs de surf et de farniente.',
                'location' => 'Agadir, Maroc',
                'latitude' => 30.5278,
                'longitude' => -9.6981,
                'price_per_night' => 320,
                'space_type' => 'villa',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'max_guests' => 6,
                'amenities' => ['WiFi', 'Piscine', 'Jardin', 'Parking', 'Climatisation', 'Terrasse'],
                'status' => 'approved',
                'rating' => 4.9,
                'review_count' => 28,
            ],

            // Fès - Ville Spirituelle
            [
                'title' => 'Riad Traditionnel à Fès',
                'description' => 'Riad authentique situé dans la médina de Fès, classée au patrimoine mondial de l\'UNESCO. Décoration marocaine traditionnelle, patio fleuri et terrasse avec vue sur la ville. Une expérience unique au cœur de l\'histoire.',
                'location' => 'Fès, Maroc',
                'latitude' => 34.0181,
                'longitude' => -4.9828,
                'price_per_night' => 280,
                'space_type' => 'villa',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'max_guests' => 6,
                'amenities' => ['WiFi', 'Terrasse', 'Jardin', 'Parking', 'Cuisine'],
                'status' => 'approved',
                'rating' => 4.8,
                'review_count' => 32,
            ],

            // Tanger - Ville du Détroit
            [
                'title' => 'Appartement avec Vue sur le Détroit',
                'description' => 'Appartement moderne avec vue spectaculaire sur le Détroit de Gibraltar. Situé dans le quartier de la Corniche, proche des plages, restaurants et commerces. Parfait pour découvrir Tanger.',
                'location' => 'Tanger, Maroc',
                'latitude' => 35.7595,
                'longitude' => -5.8340,
                'price_per_night' => 190,
                'space_type' => 'appartement',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Climatisation', 'Cuisine', 'Parking', 'Balcon'],
                'status' => 'approved',
                'rating' => 4.7,
                'review_count' => 25,
            ],

            // Merzouga - Désert du Sahara
            [
                'title' => 'Camp de Luxe dans le Désert',
                'description' => 'Campement de luxe au cœur des dunes de Merzouga. Tentes traditionnelles avec salle de bain privative, dîner sous les étoiles, et excursions en chameau. Une expérience inoubliable dans le désert du Sahara.',
                'location' => 'Merzouga, Maroc',
                'latitude' => 31.0951,
                'longitude' => -4.0082,
                'price_per_night' => 250,
                'space_type' => 'maison',
                'bedrooms' => 1,
                'bathrooms' => 1,
                'max_guests' => 2,
                'amenities' => ['WiFi', 'Cuisine', 'Terrasse', 'Climatisation'],
                'status' => 'approved',
                'rating' => 4.9,
                'review_count' => 45,
            ],

            // Agafay - Désert de pierre
            [
                'title' => 'Lodge de Luxe à Agafay',
                'description' => 'Lodge écologique situé dans le désert d\'Agafay, à 30 minutes de Marrakech. Hébergement luxueux avec piscine à débordement, restaurant gastronomique et vue imprenable sur les montagnes de l\'Atlas.',
                'location' => 'Agafay, Maroc',
                'latitude' => 31.4833,
                'longitude' => -8.0500,
                'price_per_night' => 380,
                'space_type' => 'villa',
                'bedrooms' => 2,
                'bathrooms' => 2,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Piscine', 'Parking', 'Climatisation', 'Terrasse', 'Barbecue'],
                'status' => 'approved',
                'rating' => 4.9,
                'review_count' => 22,
            ],

            // Essaouira - Ville des Alizés
            [
                'title' => 'Riad avec Terrasse à Essaouira',
                'description' => 'Riad traditionnel situé dans la médina d\'Essaouira. Terrasse panoramique avec vue sur l\'océan et la ville. Décoration chaleureuse, patio fleuri et à 2 minutes de la plage.',
                'location' => 'Essaouira, Maroc',
                'latitude' => 31.5085,
                'longitude' => -9.7595,
                'price_per_night' => 160,
                'space_type' => 'villa',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Terrasse', 'Jardin', 'Cuisine'],
                'status' => 'approved',
                'rating' => 4.7,
                'review_count' => 29,
            ],
        ];

        foreach ($spaces as $index => $spaceData) {
            $owner = $owners[$index % $owners->count()];
            Space::create(array_merge($spaceData, ['user_id' => $owner->id]));
        }

        // Espaces en attente de validation
        $pendingSpaces = [
            [
                'title' => 'Nouveau Riad à Marrakech',
                'description' => 'Riad moderne en attente de validation. Situé dans la Médina de Marrakech avec piscine et terrasse.',
                'location' => 'Marrakech, Maroc',
                'latitude' => 31.6300,
                'longitude' => -7.9800,
                'price_per_night' => 200,
                'space_type' => 'villa',
                'bedrooms' => 3,
                'bathrooms' => 2,
                'max_guests' => 6,
                'amenities' => ['WiFi', 'Piscine', 'Terrasse', 'Parking'],
                'status' => 'pending',
                'rating' => 0,
                'review_count' => 0,
            ],
            [
                'title' => 'Appartement Vue Mer à Casablanca',
                'description' => 'Appartement en attente de validation. Vue sur l\'océan à la Corniche de Casablanca.',
                'location' => 'Casablanca, Maroc',
                'latitude' => 33.5900,
                'longitude' => -7.6200,
                'price_per_night' => 150,
                'space_type' => 'appartement',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'max_guests' => 4,
                'amenities' => ['WiFi', 'Climatisation', 'Balcon'],
                'status' => 'pending',
                'rating' => 0,
                'review_count' => 0,
            ],
        ];

        foreach ($pendingSpaces as $spaceData) {
            Space::create(array_merge($spaceData, ['user_id' => $owners->first()->id]));
        }
    }
}