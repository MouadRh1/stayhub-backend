<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpaceImage extends Model
{
    use HasFactory;

    protected $table = 'space_images';

    protected $fillable = [
        'space_id',
        'image_path',
        'is_primary',
        'order',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'order' => 'integer',
    ];

    public function space()
    {
        return $this->belongsTo(Space::class);
    }

    // Accesseur pour l'URL complète, même logique que featured_image dans Space
    public function getImagePathAttribute($value)
    {
        if (!$value) {
            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        if (str_starts_with($value, '/uploads/')) {
            return asset($value);
        }

        if (str_starts_with($value, 'uploads/')) {
            return asset('/' . $value);
        }

        return asset('storage/' . $value);
    }
}