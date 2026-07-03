<?php

namespace Database\Seeders;

use App\Models\Space;
use App\Models\SpaceImage;
use Illuminate\Database\Seeder;

class SyncSpaceImagesSeeder extends Seeder
{
    public function run(): void
    {
        $spaces = Space::all();
        
        foreach ($spaces as $space) {
            $images = SpaceImage::where('space_id', $space->id)
                ->orderBy('order', 'asc')
                ->get();
            
            if ($images->isNotEmpty()) {
                $imagePaths = $images->pluck('image_path')->toArray();
                $space->update(['images' => $imagePaths]);
                $this->command->info("✅ Synchronisé les images pour l'espace ID: {$space->id}");
            } else {
                $this->command->info("⚠️ Aucune image pour l'espace ID: {$space->id}");
            }
        }
        
        $this->command->info('✅ Toutes les images ont été synchronisées avec succès!');
    }
}