<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpaceImage extends Model
{
    use HasFactory;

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

    // Relation avec l'espace
    public function space()
    {
        return $this->belongsTo(Space::class);
    }

    // Accesseur pour l'URL de l'image
    public function getImagePathAttribute($value)
    {
        // Si c'est une URL externe (Unsplash)
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        // Si c'est un chemin local
        return asset('storage/' . $value);
    }

    // Scope pour les images principales
    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    // Scope pour trier par ordre
    public function scopeOrdered($query)
    {
        return $query->orderBy('order', 'asc');
    }
}
