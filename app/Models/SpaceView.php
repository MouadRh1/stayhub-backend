<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpaceView extends Model
{
    use HasFactory;

    protected $fillable = [
        'space_id',
        'ip_address',
        'user_id',
        'viewed_at',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    /**
     * Relation avec l'espace
     */
    public function space()
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * Relation avec l'utilisateur (si connecté)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope pour les vues des 30 derniers jours
     */
    public function scopeRecent($query)
    {
        return $query->where('viewed_at', '>=', now()->subDays(30));
    }

    /**
     * Scope pour les vues d'aujourd'hui
     */
    public function scopeToday($query)
    {
        return $query->whereDate('viewed_at', today());
    }

    /**
     * Scope pour les vues uniques (par IP)
     */
    public function scopeUnique($query)
    {
        return $query->distinct('ip_address');
    }

    /**
     * Compter les vues uniques d'un espace
     */
    public static function getUniqueViews($spaceId)
    {
        return self::where('space_id', $spaceId)
            ->distinct('ip_address')
            ->count('ip_address');
    }

    /**
     * Compter les vues totales d'un espace
     */
    public static function getTotalViews($spaceId)
    {
        return self::where('space_id', $spaceId)->count();
    }

    /**
     * Vérifier si une IP a déjà vu un espace récemment (ex: dans les 24h)
     */
    public static function hasViewedRecently($spaceId, $ipAddress, $hours = 24)
    {
        return self::where('space_id', $spaceId)
            ->where('ip_address', $ipAddress)
            ->where('viewed_at', '>=', now()->subHours($hours))
            ->exists();
    }

    /**
     * Boot du modèle
     */
    protected static function boot()
    {
        parent::boot();

        // Définir la date de vue automatiquement
        static::creating(function ($spaceView) {
            if (!$spaceView->viewed_at) {
                $spaceView->viewed_at = now();
            }
        });
    }
}