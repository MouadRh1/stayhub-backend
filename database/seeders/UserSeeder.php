<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin StayHub',
            'email' => 'admin@stayhub.com',
            'password' => Hash::make('password123'),
            'phone' => '+212 6 00 00 00 00',
            'address' => '123 Boulevard Mohammed V, Casablanca, Maroc',
            'role' => 'admin',
            'status' => 'active',
        ]);

        // Propriétaires Marocains
        $owners = [
            [
                'name' => 'Youssef Benali',
                'email' => 'youssef@stayhub.com',
                'phone' => '+212 6 11 22 33 44',
                'address' => '45 Rue de la Kasbah, Marrakech, Maroc',
            ],
            [
                'name' => 'Fatima Zahra',
                'email' => 'fatima@stayhub.com',
                'phone' => '+212 6 22 33 44 55',
                'address' => '12 Avenue Hassan II, Rabat, Maroc',
            ],
            [
                'name' => 'Karim Mansouri',
                'email' => 'karim@stayhub.com',
                'phone' => '+212 6 33 44 55 66',
                'address' => '78 Rue de la Mer, Casablanca, Maroc',
            ],
            [
                'name' => 'Nadia Berrada',
                'email' => 'nadia@stayhub.com',
                'phone' => '+212 6 44 55 66 77',
                'address' => '34 Rue des Orangers, Agadir, Maroc',
            ],
            [
                'name' => 'Hassan El Idrissi',
                'email' => 'hassan@stayhub.com',
                'phone' => '+212 6 55 66 77 88',
                'address' => '56 Rue du Souk, Fès, Maroc',
            ],
            [
                'name' => 'Latifa Bennani',
                'email' => 'latifa@stayhub.com',
                'phone' => '+212 6 66 77 88 99',
                'address' => '23 Rue des Jardins, Tanger, Maroc',
            ],
        ];

        foreach ($owners as $owner) {
            User::create([
                'name' => $owner['name'],
                'email' => $owner['email'],
                'password' => Hash::make('password123'),
                'phone' => $owner['phone'],
                'address' => $owner['address'],
                'role' => 'owner',
                'status' => 'active',
            ]);
        }

        // Voyageurs Marocains
        $users = [
            [
                'name' => 'Mehdi El Alami',
                'email' => 'mehdi@example.com',
                'phone' => '+212 6 77 88 99 00',
                'address' => '15 Rue de la Liberté, Casablanca, Maroc',
            ],
            [
                'name' => 'Salma Taibi',
                'email' => 'salma@example.com',
                'phone' => '+212 6 88 99 00 11',
                'address' => '89 Avenue des FAR, Rabat, Maroc',
            ],
            [
                'name' => 'Omar Fassi',
                'email' => 'omar@example.com',
                'phone' => '+212 6 99 00 11 22',
                'address' => '45 Rue du Marché, Marrakech, Maroc',
            ],
            [
                'name' => 'Leila Chraibi',
                'email' => 'leila@example.com',
                'phone' => '+212 6 00 11 22 33',
                'address' => '67 Rue de la Plage, Agadir, Maroc',
            ],
            [
                'name' => 'Rachid El Mansouri',
                'email' => 'rachid@example.com',
                'phone' => '+212 6 11 22 33 44',
                'address' => '23 Rue de la Médina, Fès, Maroc',
            ],
            [
                'name' => 'Noura Bennis',
                'email' => 'noura@example.com',
                'phone' => '+212 6 22 33 44 55',
                'address' => '78 Rue du Port, Tanger, Maroc',
            ],
            [
                'name' => 'Said Bouazza',
                'email' => 'said@example.com',
                'phone' => '+212 6 33 44 55 66',
                'address' => '12 Rue des Oliviers, Meknès, Maroc',
            ],
            [
                'name' => 'Ghita Khamlichi',
                'email' => 'ghita@example.com',
                'phone' => '+212 6 44 55 66 77',
                'address' => '45 Rue du Riad, Essaouira, Maroc',
            ],
        ];

        foreach ($users as $user) {
            User::create([
                'name' => $user['name'],
                'email' => $user['email'],
                'password' => Hash::make('password123'),
                'phone' => $user['phone'],
                'address' => $user['address'],
                'role' => 'user',
                'status' => 'active',
            ]);
        }

        // 10 utilisateurs aléatoires supplémentaires
        User::factory(10)->create([
            'role' => 'user',
            'status' => 'active',
        ]);
    }
}