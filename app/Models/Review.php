<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    /**
     * Les attributs qui sont assignables en masse.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'reservation_id',
        'space_id',
        'user_id',
        'rating',
        'comment',
        'is_verified',
        'response',
        'response_date',
    ];

    /**
     * Les attributs qui doivent être castés.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'rating' => 'integer',
        'is_verified' => 'boolean',
        'response_date' => 'datetime',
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
        'rating_percentage',
        'is_positive',
    ];

    // ==================== RELATIONS ====================

    /**
     * Relation avec la réservation
     */
    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Relation avec l'espace
     */
    public function space()
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * Relation avec l'utilisateur qui a écrit l'avis
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ==================== ACCESSORS ====================

    /**
     * Obtenir le pourcentage de notation
     */
    public function getRatingPercentageAttribute()
    {
        return ($this->rating / 5) * 100;
    }

    /**
     * Vérifier si l'avis est positif (>= 4 étoiles)
     */
    public function getIsPositiveAttribute()
    {
        return $this->rating >= 4;
    }

    /**
     * Obtenir le texte de la note en français
     */
    public function getRatingTextAttribute()
    {
        $labels = [
            1 => 'Très mauvais',
            2 => 'Mauvais',
            3 => 'Moyen',
            4 => 'Bon',
            5 => 'Excellent',
        ];

        return $labels[$this->rating] ?? 'Non noté';
    }

    /**
     * Obtenir les étoiles en HTML (pour le frontend)
     */
    public function getStarsHtmlAttribute()
    {
        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= $this->rating) {
                $html .= '<span class="text-yellow-400">★</span>';
            } else {
                $html .= '<span class="text-gray-300">★</span>';
            }
        }
        return $html;
    }

    /**
     * Obtenir les initiales de l'utilisateur
     */
    public function getUserInitialsAttribute()
    {
        $name = $this->user?->name ?? 'Anonyme';
        $parts = explode(' ', $name);
        $initials = '';
        foreach ($parts as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        return $initials;
    }

    /**
     * Obtenir le temps écoulé depuis l'avis
     */
    public function getTimeAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Obtenir la date formatée
     */
    public function getFormattedDateAttribute()
    {
        return $this->created_at->format('d F Y');
    }

    // ==================== SCOPES ====================

    /**
     * Scope pour les avis vérifiés (réservation confirmée)
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope pour les avis non vérifiés
     */
    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    /**
     * Scope pour les avis avec une note minimale
     */
    public function scopeMinRating($query, $minRating)
    {
        return $query->where('rating', '>=', $minRating);
    }

    /**
     * Scope pour les avis avec une note maximale
     */
    public function scopeMaxRating($query, $maxRating)
    {
        return $query->where('rating', '<=', $maxRating);
    }

    /**
     * Scope pour les avis positifs (4-5 étoiles)
     */
    public function scopePositive($query)
    {
        return $query->where('rating', '>=', 4);
    }

    /**
     * Scope pour les avis négatifs (1-3 étoiles)
     */
    public function scopeNegative($query)
    {
        return $query->where('rating', '<=', 3);
    }

    /**
     * Scope pour les avis récents (30 derniers jours)
     */
    public function scopeRecent($query)
    {
        return $query->where('created_at', '>=', now()->subDays(30));
    }

    /**
     * Scope pour les avis avec réponse du propriétaire
     */
    public function scopeWithResponse($query)
    {
        return $query->whereNotNull('response');
    }

    /**
     * Scope pour les avis sans réponse du propriétaire
     */
    public function scopeWithoutResponse($query)
    {
        return $query->whereNull('response');
    }

    /**
     * Scope pour trier par les plus récents
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Scope pour trier par les plus anciens
     */
    public function scopeOldest($query)
    {
        return $query->orderBy('created_at', 'asc');
    }

    /**
     * Scope pour trier par note (du plus élevé au plus bas)
     */
    public function scopeHighestRated($query)
    {
        return $query->orderBy('rating', 'desc');
    }

    /**
     * Scope pour trier par note (du plus bas au plus élevé)
     */
    public function scopeLowestRated($query)
    {
        return $query->orderBy('rating', 'asc');
    }

    /**
     * Scope pour les avis d'un espace spécifique
     */
    public function scopeForSpace($query, $spaceId)
    {
        return $query->where('space_id', $spaceId);
    }

    /**
     * Scope pour les avis d'un utilisateur spécifique
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // ==================== MÉTHODES STATIQUES ====================

    /**
     * Calculer la note moyenne d'un espace
     */
    public static function getAverageRating($spaceId)
    {
        return self::where('space_id', $spaceId)
            ->verified()
            ->avg('rating');
    }

    /**
     * Obtenir la distribution des notes pour un espace
     */
    public static function getRatingDistribution($spaceId)
    {
        $distribution = [];
        for ($i = 1; $i <= 5; $i++) {
            $count = self::where('space_id', $spaceId)
                ->verified()
                ->where('rating', $i)
                ->count();
            $distribution[$i] = $count;
        }
        return $distribution;
    }

    /**
     * Obtenir les pourcentages de distribution
     */
    public static function getRatingPercentages($spaceId)
    {
        $total = self::where('space_id', $spaceId)
            ->verified()
            ->count();

        if ($total === 0) {
            return array_fill(1, 5, 0);
        }

        $distribution = self::getRatingDistribution($spaceId);
        $percentages = [];
        foreach ($distribution as $rating => $count) {
            $percentages[$rating] = round(($count / $total) * 100, 1);
        }
        return $percentages;
    }

    /**
     * Obtenir les statistiques des avis pour un espace
     */
    public static function getReviewStats($spaceId)
    {
        $total = self::where('space_id', $spaceId)
            ->verified()
            ->count();

        if ($total === 0) {
            return [
                'total' => 0,
                'average' => 0,
                'positive_count' => 0,
                'positive_percentage' => 0,
                'negative_count' => 0,
                'negative_percentage' => 0,
                'distribution' => [],
                'percentages' => [],
            ];
        }

        $positive = self::where('space_id', $spaceId)
            ->verified()
            ->positive()
            ->count();

        $negative = self::where('space_id', $spaceId)
            ->verified()
            ->negative()
            ->count();

        return [
            'total' => $total,
            'average' => round(self::getAverageRating($spaceId), 1),
            'positive_count' => $positive,
            'positive_percentage' => round(($positive / $total) * 100, 1),
            'negative_count' => $negative,
            'negative_percentage' => round(($negative / $total) * 100, 1),
            'distribution' => self::getRatingDistribution($spaceId),
            'percentages' => self::getRatingPercentages($spaceId),
        ];
    }

    /**
     * Vérifier si un utilisateur a déjà laissé un avis pour une réservation
     */
    public static function userHasReviewed($userId, $reservationId)
    {
        return self::where('user_id', $userId)
            ->where('reservation_id', $reservationId)
            ->exists();
    }

    /**
     * Obtenir les derniers avis (avec pagination)
     */
    public static function getLatestReviews($limit = 10)
    {
        return self::with(['user', 'space'])
            ->verified()
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Obtenir les avis les plus utiles (les plus récents avec haute note)
     */
    public static function getMostUsefulReviews($spaceId, $limit = 5)
    {
        return self::where('space_id', $spaceId)
            ->verified()
            ->positive()
            ->with('user')
            ->latest()
            ->limit($limit)
            ->get();
    }

    // ==================== MÉTHODES INSTANCES ====================

    /**
     * Vérifier si l'avis appartient à un utilisateur
     */
    public function isOwnedBy($userId)
    {
        return $this->user_id === $userId;
    }

    /**
     * Vérifier si l'avis concerne un espace
     */
    public function isForSpace($spaceId)
    {
        return $this->space_id === $spaceId;
    }

    /**
     * Répondre à l'avis (propriétaire)
     */
    public function respond($response)
    {
        $this->update([
            'response' => $response,
            'response_date' => now(),
        ]);

        return $this;
    }

    /**
     * Marquer l'avis comme vérifié
     */
    public function markAsVerified()
    {
        $this->update(['is_verified' => true]);
        return $this;
    }

    /**
     * Obtenir les détails de l'avis formatés pour l'API
     */
    public function toApiResponse()
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'rating_text' => $this->rating_text,
            'rating_percentage' => $this->rating_percentage,
            'comment' => $this->comment,
            'is_verified' => $this->is_verified,
            'is_positive' => $this->is_positive,
            'created_at' => $this->formatted_date,
            'time_ago' => $this->time_ago,
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'initials' => $this->user_initials,
                'avatar' => $this->user?->avatar,
            ],
            'response' => $this->response,
            'response_date' => $this->response_date?->format('d F Y'),
        ];
    }

    // ==================== EVENTS ====================

    /**
     * Boot du modèle
     */
    protected static function boot()
    {
        parent::boot();

        // Lors de la création
        static::creating(function ($review) {
            // Vérifier que la réservation est terminée
            if ($review->reservation_id) {
                $reservation = Reservation::find($review->reservation_id);
                if ($reservation && $reservation->status === 'completed') {
                    $review->is_verified = true;
                }
            }
        });

        // Après la création
        static::created(function ($review) {
            // Mettre à jour la note moyenne de l'espace
            $space = Space::find($review->space_id);
            if ($space) {
                $avgRating = self::where('space_id', $space->id)
                    ->verified()
                    ->avg('rating');
                
                $reviewCount = self::where('space_id', $space->id)
                    ->verified()
                    ->count();

                $space->update([
                    'rating' => round($avgRating, 1),
                    'review_count' => $reviewCount,
                ]);
            }
        });

        // Après la mise à jour
        static::updated(function ($review) {
            // Recalculer la note si la vérification change
            if ($review->wasChanged('is_verified')) {
                $space = Space::find($review->space_id);
                if ($space) {
                    $avgRating = self::where('space_id', $space->id)
                        ->verified()
                        ->avg('rating');
                    
                    $reviewCount = self::where('space_id', $space->id)
                        ->verified()
                        ->count();

                    $space->update([
                        'rating' => round($avgRating, 1),
                        'review_count' => $reviewCount,
                    ]);
                }
            }
        });

        // Lors de la suppression
        static::deleting(function ($review) {
            // Mettre à jour l'espace
            $space = Space::find($review->space_id);
            if ($space && $review->is_verified) {
                $avgRating = self::where('space_id', $space->id)
                    ->verified()
                    ->avg('rating');
                
                $reviewCount = self::where('space_id', $space->id)
                    ->verified()
                    ->count();

                $space->update([
                    'rating' => round($avgRating, 1),
                    'review_count' => $reviewCount,
                ]);
            }
        });
    }
}