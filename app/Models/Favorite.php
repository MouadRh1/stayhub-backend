<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    use HasFactory;

    /**
     * Les attributs qui sont assignables en masse.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'space_id',
    ];

    /**
     * Les attributs qui doivent être castés.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Les attributs qui doivent être cachés pour la sérialisation.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'updated_at',
    ];

    /**
     * Les attributs qui doivent être ajoutés aux tableaux.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'is_favorite', // Pour la compatibilité avec le frontend
    ];

    // ==================== RELATIONS ====================

    /**
     * Relation avec l'utilisateur
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation avec l'espace
     */
    public function space()
    {
        return $this->belongsTo(Space::class);
    }

    // ==================== ACCESSORS ====================

    /**
     * Accesseur pour is_favorite (toujours true pour une instance de Favorite)
     */
    public function getIsFavoriteAttribute()
    {
        return true;
    }

    /**
     * Obtenir le nom de l'utilisateur
     */
    public function getUserNameAttribute()
    {
        return $this->user?->name ?? 'Inconnu';
    }

    /**
     * Obtenir le titre de l'espace
     */
    public function getSpaceTitleAttribute()
    {
        return $this->space?->title ?? 'Espace inconnu';
    }

    /**
     * Obtenir l'image de l'espace
     */
    public function getSpaceImageAttribute()
    {
        return $this->space?->first_image ?? null;
    }

    /**
     * Obtenir le prix de l'espace
     */
    public function getSpacePriceAttribute()
    {
        return $this->space?->price_per_night ?? 0;
    }

    /**
     * Obtenir la note de l'espace
     */
    public function getSpaceRatingAttribute()
    {
        return $this->space?->rating ?? 0;
    }

    // ==================== SCOPES ====================

    /**
     * Scope pour les favoris d'un utilisateur spécifique
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope pour les favoris d'un espace spécifique
     */
    public function scopeForSpace($query, $spaceId)
    {
        return $query->where('space_id', $spaceId);
    }

    /**
     * Scope pour les favoris avec espaces actifs
     */
    public function scopeWithActiveSpaces($query)
    {
        return $query->whereHas('space', function ($q) {
            $q->where('status', 'approved');
        });
    }

    /**
     * Scope pour les favoris avec espaces approuvés
     */
    public function scopeWithApprovedSpaces($query)
    {
        return $query->whereHas('space', function ($q) {
            $q->where('status', 'approved');
        });
    }

    /**
     * Scope pour les favoris récents
     */
    public function scopeRecent($query, $limit = 10)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }

    /**
     * Scope pour les favoris les plus anciens
     */
    public function scopeOldest($query)
    {
        return $query->orderBy('created_at', 'asc');
    }

    // ==================== MÉTHODES STATIQUES ====================

    /**
     * Vérifier si un espace est en favoris pour un utilisateur
     */
    public static function isFavorited($userId, $spaceId)
    {
        return self::where('user_id', $userId)
            ->where('space_id', $spaceId)
            ->exists();
    }

    /**
     * Compter le nombre de favoris pour un espace
     */
    public static function countFavorites($spaceId)
    {
        return self::where('space_id', $spaceId)->count();
    }

    /**
     * Compter le nombre de favoris pour un utilisateur
     */
    public static function countUserFavorites($userId)
    {
        return self::where('user_id', $userId)->count();
    }

    /**
     * Obtenir les espaces favoris d'un utilisateur avec pagination
     */
    public static function getUserFavorites($userId, $perPage = 12)
    {
        return self::with('space')
            ->where('user_id', $userId)
            ->withActiveSpaces()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Obtenir les IDs des espaces favoris d'un utilisateur
     */
    public static function getUserFavoriteIds($userId)
    {
        return self::where('user_id', $userId)
            ->pluck('space_id')
            ->toArray();
    }

    /**
     * Obtenir les utilisateurs qui ont favorisé un espace
     */
    public static function getUsersWhoFavorited($spaceId)
    {
        return self::where('space_id', $spaceId)
            ->with('user')
            ->get()
            ->pluck('user');
    }

    /**
     * Obtenir les espaces les plus favorisés
     */
    public static function getMostFavoritedSpaces($limit = 10)
    {
        return self::select('space_id')
            ->selectRaw('COUNT(*) as favorites_count')
            ->with('space')
            ->groupBy('space_id')
            ->orderBy('favorites_count', 'desc')
            ->limit($limit)
            ->get()
            ->pluck('space');
    }

    // ==================== MÉTHODES INSTANCES ====================

    /**
     * Vérifier si le favori appartient à un utilisateur
     */
    public function isOwnedBy($userId)
    {
        return $this->user_id === $userId;
    }

    /**
     * Vérifier si le favori concerne un espace
     */
    public function isForSpace($spaceId)
    {
        return $this->space_id === $spaceId;
    }

    /**
     * Formater les données pour l'API
     */
    public function toApiResponse()
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'space_id' => $this->space_id,
            'created_at' => $this->created_at->format('d F Y'),
            'time_ago' => $this->created_at->diffForHumans(),
            'space' => $this->space ? [
                'id' => $this->space->id,
                'title' => $this->space->title,
                'location' => $this->space->location,
                'price_per_night' => $this->space->price_per_night,
                'rating' => $this->space->rating,
                'review_count' => $this->space->review_count,
                'first_image' => $this->space->first_image,
                'space_type' => $this->space->space_type,
            ] : null,
        ];
    }

    // ==================== EVENTS ====================

    /**
     * Boot du modèle
     */
    protected static function boot()
    {
        parent::boot();

        // Avant la création
        static::creating(function ($favorite) {
            // Vérifier que le favori n'existe pas déjà
            $exists = self::where('user_id', $favorite->user_id)
                ->where('space_id', $favorite->space_id)
                ->exists();

            if ($exists) {
                throw new \Exception('Cet espace est déjà dans vos favoris');
            }
        });

        // Après la création
        static::created(function ($favorite) {
            // Mettre à jour le compteur de favoris de l'espace (si vous avez un champ)
            // $space = Space::find($favorite->space_id);
            // $space->increment('favorites_count');
        });

        // Après la suppression
        static::deleted(function ($favorite) {
            // Mettre à jour le compteur de favoris de l'espace
            // $space = Space::find($favorite->space_id);
            // $space->decrement('favorites_count');
        });
    }
}