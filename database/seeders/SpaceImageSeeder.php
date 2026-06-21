<?php

namespace Database\Seeders;

use App\Models\Space;
use App\Models\SpaceImage;
use Illuminate\Database\Seeder;

class SpaceImageSeeder extends Seeder
{
    public function run(): void
    {
        $spaces = Space::all();

        $images = [
            'https://images.unsplash.com/photo-1629140727571-9b5c6f6267b4?w=800',
            'https://images.unsplash.com/photo-1578898886225-c7c894047899?w=800',
            'https://images.unsplash.com/photo-1605346434674-a440ca4dc4c0?w=800',
            'https://images.unsplash.com/photo-1590490359854-dfba19688d70?w=800',
            'https://images.unsplash.com/photo-1515362778563-6a8d0e44bc0b?w=800',
            'https://images.unsplash.com/photo-1578898887932-dce23a595ad4?w=800',
            'https://images.unsplash.com/photo-1685592437742-3b56edb46b15?w=800',
            'https://images.unsplash.com/photo-1645619179966-1647b5591f80?w=800',
        ];

        foreach ($spaces as $index => $space) {
            // Add 3-5 images per space
            $numImages = rand(3, 5);
            for ($i = 0; $i < $numImages; $i++) {
                $imageIndex = ($index + $i) % count($images);
                SpaceImage::create([
                    'space_id' => $space->id,
                    'image_path' => $images[$imageIndex],
                    'is_primary' => $i === 0,
                    'order' => $i,
                ]);
            }
        }
    }
}