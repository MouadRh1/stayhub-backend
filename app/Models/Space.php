<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Space extends Model
{
    use HasFactory;

    protected $table = 'spaces';

    protected $fillable = [
        'user_id',
        'title',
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
        'images',
        'rating',
        'review_count',
        'status',
    ];

    protected $casts = [
        'amenities' => 'array',
        'images' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'price_per_night' => 'decimal:2',
    ];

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

    // CORRECTION ICI - La relation images
    public function images()
    {
        return $this->hasMany(SpaceImage::class, 'space_id')->orderBy('order', 'asc');
    }

    // Accessors
    public function getFirstImageAttribute()
    {
        $image = $this->images()->first();
        return $image ? $image->image_path : null;
    }

    public function getImagesListAttribute()
    {
        return $this->images->pluck('image_path')->toArray();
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
}