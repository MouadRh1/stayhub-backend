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
            'name' => 'Admin',
            'email' => 'admin@stayhub.com',
            'password' => Hash::make('password123'),
            'phone' => '+33 6 12 34 56 78',
            'address' => '123 Rue de l\'Administration, Paris, France',
            'role' => 'admin',
            'status' => 'active',
            
        ]);

        // Owners (Propriétaires)
        $owners = [
            [
                'name' => 'Marie Laurent',
                'email' => 'marie@stayhub.com',
                'phone' => '+33 6 22 33 44 55',
                'address' => '45 Avenue des Propriétaires, Cannes, France',
            ],
            [
                'name' => 'Thomas Dubois',
                'email' => 'thomas@stayhub.com',
                'phone' => '+33 6 33 44 55 66',
                'address' => '12 Rue des Hôtes, Nice, France',
            ],
            [
                'name' => 'Sophie Martin',
                'email' => 'sophie@stayhub.com',
                'phone' => '+33 6 44 55 66 77',
                'address' => '78 Chemin des Propriétaires, Chamonix, France',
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

        // Users (Voyageurs)
        $users = [
            [
                'name' => 'Jean Dupont',
                'email' => 'jean@example.com',
                'phone' => '+33 6 11 22 33 44',
                'address' => '23 Rue des Voyageurs, Lyon, France',
            ],
            [
                'name' => 'Emma Petit',
                'email' => 'emma@example.com',
                'phone' => '+33 6 22 33 44 55',
                'address' => '56 Avenue des Vacances, Marseille, France',
            ],
            [
                'name' => 'Lucas Bernard',
                'email' => 'lucas@example.com',
                'phone' => '+33 6 33 44 55 66',
                'address' => '89 Boulevard des Touristes, Bordeaux, France',
            ],
            [
                'name' => 'Julie Roux',
                'email' => 'julie@example.com',
                'phone' => '+33 6 44 55 66 77',
                'address' => '34 Rue des Explorateurs, Toulouse, France',
            ],
            [
                'name' => 'Pierre Durand',
                'email' => 'pierre@example.com',
                'phone' => '+33 6 55 66 77 88',
                'address' => '67 Chemin des Découvertes, Strasbourg, France',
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

        // Create 10 additional random users
        User::factory(10)->create([
            'role' => 'user',
            'status' => 'active',
            
        ]);
    }
}