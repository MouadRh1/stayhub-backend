<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FavoriteController extends Controller
{
    /**
     * Liste des favoris de l'utilisateur
     */
    public function index(Request $request)
    {
        $favorites = Favorite::with(['space', 'space.user', 'space.images'])
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        return response()->json([
            'favorites' => $favorites,
            'total' => Favorite::where('user_id', $request->user()->id)->count(),
        ]);
    }

    /**
     * Ajouter ou retirer un favori (toggle)
     */
    public function toggle(Request $request, $spaceId)
    {
        // Vérifier que l'espace existe et est approuvé
        $space = Space::where('id', $spaceId)
            ->where('status', 'approved')
            ->firstOrFail();

        // Vérifier si le favori existe déjà
        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('space_id', $spaceId)
            ->first();

        if ($favorite) {
            // Supprimer le favori
            $favorite->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Espace retiré des favoris',
                'is_favorite' => false,
                'favorites_count' => Favorite::where('space_id', $spaceId)->count(),
            ]);
        } else {
            // Créer le favori
            $favorite = Favorite::create([
                'user_id' => $request->user()->id,
                'space_id' => $spaceId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Espace ajouté aux favoris',
                'is_favorite' => true,
                'favorite' => $favorite->load('space'),
                'favorites_count' => Favorite::where('space_id', $spaceId)->count(),
            ]);
        }
    }

    /**
     * Vérifier si un espace est en favori
     */
    public function check(Request $request, $spaceId)
    {
        $isFavorite = Favorite::where('user_id', $request->user()->id)
            ->where('space_id', $spaceId)
            ->exists();

        $favoritesCount = Favorite::where('space_id', $spaceId)->count();

        return response()->json([
            'is_favorite' => $isFavorite,
            'favorites_count' => $favoritesCount,
        ]);
    }

    /**
     * Supprimer un favori
     */
    public function destroy(Request $request, $id)
    {
        $favorite = Favorite::findOrFail($id);

        // Vérifier que le favori appartient à l'utilisateur
        if ($favorite->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Non autorisé'
            ], 403);
        }

        $favorite->delete();

        return response()->json([
            'success' => true,
            'message' => 'Favori supprimé avec succès',
        ]);
    }

    /**
     * Obtenir les IDs des favoris de l'utilisateur
     */
    public function ids(Request $request)
    {
        $ids = Favorite::where('user_id', $request->user()->id)
            ->pluck('space_id')
            ->toArray();

        return response()->json([
            'favorite_ids' => $ids,
        ]);
    }

    /**
     * Obtenir les espaces favoris de l'utilisateur
     */
    public function spaces(Request $request)
    {
        $favorites = Favorite::where('user_id', $request->user()->id)
            ->with(['space', 'space.user', 'space.images'])
            ->whereHas('space', function ($query) {
                $query->where('status', 'approved');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $spaces = $favorites->map(function ($favorite) {
            return $favorite->space;
        })->filter();

        return response()->json($spaces);
    }

    /**
     * Statistiques des favoris
     */
    public function stats(Request $request)
    {
        $userId = $request->user()->id;

        $recentFavorites = Favorite::where('user_id', $userId)
            ->with('space')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $mostFavoritedSpaces = Favorite::select('space_id')
            ->selectRaw('COUNT(*) as count')
            ->with('space')
            ->groupBy('space_id')
            ->orderBy('count', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'total_favorites' => Favorite::where('user_id', $userId)->count(),
            'recent_favorites' => $recentFavorites->map(function ($favorite) {
                return [
                    'id' => $favorite->id,
                    'space' => $favorite->space ? [
                        'id' => $favorite->space->id,
                        'title' => $favorite->space->title,
                        'location' => $favorite->space->location,
                        'price_per_night' => $favorite->space->price_per_night,
                        'first_image' => $favorite->space->first_image,
                    ] : null,
                    'created_at' => $favorite->created_at->diffForHumans(),
                ];
            }),
            'most_favorited_spaces' => $mostFavoritedSpaces->map(function ($item) {
                return [
                    'id' => $item->space->id ?? null,
                    'title' => $item->space->title ?? 'Inconnu',
                    'favorites_count' => $item->count,
                ];
            }),
        ]);
    }

    /**
     * Supprimer tous les favoris d'un utilisateur
     */
    public function clearAll(Request $request)
    {
        $deleted = Favorite::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => "{$deleted} favoris supprimés",
        ]);
    }
}