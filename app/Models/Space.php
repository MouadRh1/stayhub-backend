<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Space extends Model
{
    use HasFactory;

    protected $table = 'spaces';

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'location',
        'latitude',
        'longitude',
        'price_per_night',
        'space_type',
        'bedrooms',
        'bathrooms',
        'max_guests',
        'amenities',
        'featured_image',
        'rating',
        'review_count',
        'status',
    ];

    protected $casts = [
        'amenities' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'price_per_night' => 'decimal:2',
    ];

    // Boot pour générer le slug
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($space) {
            $space->slug = Str::slug($space->title) . '-' . time();
        });

        static::updating(function ($space) {
            if ($space->isDirty('title')) {
                $space->slug = Str::slug($space->title) . '-' . time();
            }
        });
    }

    // Relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function favorites()
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function views()
    {
        return $this->hasMany(SpaceView::class);
    }

    // Accesseur pour l'URL de l'image
    public function getFeaturedImageAttribute($value)
    {
        if (!$value) {
            return null;
        }

        // Si c'est déjà une URL complète
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        // Si le chemin commence par /uploads/
        if (str_starts_with($value, '/uploads/')) {
            return asset($value);
        }

        // Si le chemin commence par uploads/ (sans slash)
        if (str_starts_with($value, 'uploads/')) {
            return asset('/' . $value);
        }

        // Si c'est un chemin local (ex: spaces/nom_image.png)
        return asset('storage/' . $value);
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeSearch($query, $search)
    {
        return $query->where('title', 'LIKE', "%{$search}%")
            ->orWhere('location', 'LIKE', "%{$search}%")
            ->orWhere('description', 'LIKE', "%{$search}%");
    }

    public function images()
{
    return $this->hasMany(SpaceImage::class)->orderBy('order');
}
}
