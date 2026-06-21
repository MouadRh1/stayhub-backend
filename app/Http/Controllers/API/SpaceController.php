<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Space;
use App\Models\SpaceView;
use App\Models\SpaceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Models\Review;

class SpaceController extends Controller
{
    /**
     * Liste des espaces avec filtres et pagination
     */
    public function index(Request $request)
    {
        try {
            $query = Space::query()->approved()->active();

            // Search
            if ($request->has('search')) {
                $query->search($request->search);
            }

            // Filtres
            if ($request->has('space_type') && $request->space_type !== 'Tous') {
                $query->where('space_type', $request->space_type);
            }

            if ($request->has('min_price')) {
                $query->where('price_per_night', '>=', $request->min_price);
            }

            if ($request->has('max_price')) {
                $query->where('price_per_night', '<=', $request->max_price);
            }

            if ($request->has('guests')) {
                $query->where('max_guests', '>=', $request->guests);
            }

            if ($request->has('bedrooms')) {
                $query->where('bedrooms', '>=', $request->bedrooms);
            }

            if ($request->has('amenities')) {
                $amenities = explode(',', $request->amenities);
                foreach ($amenities as $amenity) {
                    $query->whereJsonContains('amenities', $amenity);
                }
            }

            // Filtres de recherche avancée (depuis SearchBar)
            if ($request->has('destination')) {
                $query->where('location', 'LIKE', '%' . $request->destination . '%');
            }

            if ($request->has('checkIn') && $request->has('checkOut')) {
                // Filtrer les espaces disponibles entre ces dates
                $query->whereDoesntHave('reservations', function ($q) use ($request) {
                    $q->where('status', '!=', 'cancelled')
                        ->where(function ($sub) use ($request) {
                            $sub->whereBetween('check_in', [$request->checkIn, $request->checkOut])
                                ->orWhereBetween('check_out', [$request->checkIn, $request->checkOut])
                                ->orWhere(function ($inner) use ($request) {
                                    $inner->where('check_in', '<=', $request->checkIn)
                                        ->where('check_out', '>=', $request->checkOut);
                                });
                        });
                });
            }

            // Tri
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');

            $allowedSorts = ['created_at', 'price_per_night', 'rating', 'review_count'];
            if (in_array($sortBy, $allowedSorts)) {
                $query->orderBy($sortBy, $sortOrder);
            } else {
                $query->orderBy('created_at', 'desc');
            }

            $spaces = $query->with(['user', 'images'])->paginate($request->get('per_page', 12));

            return response()->json($spaces);
        } catch (\Exception $e) {
            Log::error('Error in index: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors du chargement des espaces',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Créer un nouvel espace
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'location' => 'required|string|max:255',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'price_per_night' => 'required|numeric|min:0',
                'space_type' => 'required|in:appartement,villa,maison,chalet,studio,loft,penthouse,bureau,salle',
                'bedrooms' => 'required|integer|min:1',
                'bathrooms' => 'required|integer|min:1',
                'max_guests' => 'required|integer|min:1',
                'amenities' => 'nullable|array',
                'amenities.*' => 'string',
                'images' => 'nullable|array',
                'images.*' => 'image|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Erreur de validation',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->except('images');
            $data['user_id'] = $request->user()->id;
            $data['status'] = 'pending';

            $space = Space::create($data);

            // Gestion des images
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('spaces', 'public');
                    SpaceImage::create([
                        'space_id' => $space->id,
                        'image_path' => $path,
                        'is_primary' => $index === 0,
                        'order' => $index,
                    ]);
                }
            }

            return response()->json([
                'message' => 'Espace créé avec succès. En attente de validation.',
                'space' => $space->load(['user', 'images'])
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error in store: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la création',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher les détails d'un espace
     */
    // app/Http/Controllers/Api/SpaceController.php

    public function show($id)
    {
        try {
            \Log::info('Fetching space ID: ' . $id);

            // Récupérer l'espace avec les relations
            $space = Space::with(['user', 'reviews.user'])->find($id);

            if (!$space) {
                \Log::warning('Space not found: ' . $id);
                return response()->json([
                    'message' => 'Espace non trouvé'
                ], 404);
            }

            // Récupérer les images séparément avec vérification
            $images = SpaceImage::where('space_id', $id)
                ->orderBy('order', 'asc')
                ->get();

            // Récupérer les avis
            $reviews = Review::where('space_id', $id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get();

            // Construire la réponse complète
            $response = [
                'id' => $space->id,
                'user_id' => $space->user_id,
                'title' => $space->title,
                'description' => $space->description,
                'location' => $space->location,
                'latitude' => $space->latitude,
                'longitude' => $space->longitude,
                'price_per_night' => $space->price_per_night,
                'space_type' => $space->space_type,
                'bedrooms' => $space->bedrooms,
                'bathrooms' => $space->bathrooms,
                'max_guests' => $space->max_guests,
                'amenities' => $space->amenities ?? [],
                'rating' => $space->rating ?? 0,
                'review_count' => $space->review_count ?? 0,
                'status' => $space->status,
                'created_at' => $space->created_at,
                'updated_at' => $space->updated_at,
                'user' => $space->user,
                'images' => $images->toArray(),
                'reviews' => $reviews->toArray(),
                'images_count' => $images->count(),
            ];

            \Log::info('Space found: ' . $space->title);

            // Enregistrer la vue
            try {
                SpaceView::create([
                    'space_id' => $space->id,
                    'ip_address' => request()->ip(),
                    'user_id' => request()->user()?->id,
                ]);
            } catch (\Exception $e) {
                \Log::warning('Failed to record view: ' . $e->getMessage());
            }

            return response()->json($response);
        } catch (\Exception $e) {
            \Log::error('Error in show: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());

            return response()->json([
                'message' => 'Erreur lors du chargement de l\'espace',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour un espace
     */
    public function update(Request $request, $id)
    {
        try {
            $space = Space::findOrFail($id);

            if ($space->user_id !== $request->user()->id) {
                return response()->json([
                    'message' => 'Vous n\'êtes pas autorisé à modifier cet espace'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'title' => 'sometimes|string|max:255',
                'description' => 'sometimes|string',
                'location' => 'sometimes|string|max:255',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'price_per_night' => 'sometimes|numeric|min:0',
                'space_type' => 'sometimes|in:appartement,villa,maison,chalet,studio,loft,penthouse,bureau,salle',
                'bedrooms' => 'sometimes|integer|min:1',
                'bathrooms' => 'sometimes|integer|min:1',
                'max_guests' => 'sometimes|integer|min:1',
                'amenities' => 'nullable|array',
                'amenities.*' => 'string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Erreur de validation',
                    'errors' => $validator->errors()
                ], 422);
            }

            $space->update($request->all());

            return response()->json([
                'message' => 'Espace mis à jour avec succès',
                'space' => $space->load(['user', 'images'])
            ]);
        } catch (\Exception $e) {
            Log::error('Error in update: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la mise à jour',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un espace
     */
    public function destroy($id)
    {
        try {
            $space = Space::findOrFail($id);

            if ($space->user_id !== request()->user()->id) {
                return response()->json([
                    'message' => 'Vous n\'êtes pas autorisé à supprimer cet espace'
                ], 403);
            }

            // Supprimer les images
            foreach ($space->images as $image) {
                Storage::disk('public')->delete($image->image_path);
                $image->delete();
            }

            $space->delete();

            return response()->json([
                'message' => 'Espace supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            Log::error('Error in destroy: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la suppression',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les espaces de l'utilisateur connecté
     */
    public function mySpaces(Request $request)
    {
        try {
            $spaces = Space::where('user_id', $request->user()->id)
                ->with(['reservations', 'images'])
                ->orderBy('created_at', 'desc')
                ->paginate(12);

            return response()->json($spaces);
        } catch (\Exception $e) {
            Log::error('Error in mySpaces: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors du chargement de vos espaces',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les espaces populaires
     */
    // app/Http/Controllers/Api/SpaceController.php

    public function popular()
    {
        try {
            $spaces = Space::approved()
                ->active()
                ->with(['images', 'user'])
                ->withCount('reservations')
                ->orderBy('reservations_count', 'desc')
                ->limit(4)
                ->get();

            $formattedSpaces = $spaces->map(function ($space) {
                // Récupérer les images de la table space_images
                $images = $space->images ?? collect();

                return [
                    'id' => $space->id,
                    'title' => $space->title,
                    'description' => $space->description,
                    'location' => $space->location,
                    'price_per_night' => $space->price_per_night,
                    'space_type' => $space->space_type,
                    'rating' => $space->rating ?? 0,
                    'review_count' => $space->review_count ?? 0,
                    'images' => $images->pluck('image_path')->toArray(),
                ];
            });

            return response()->json($formattedSpaces);
        } catch (\Exception $e) {
            Log::error('Error in popular: ' . $e->getMessage());
            Log::error($e->getTraceAsString());

            return response()->json([
                'message' => 'Erreur lors du chargement des espaces populaires',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les destinations tendances
     */
    public function trendingDestinations()
    {
        try {
            $destinations = Space::approved()
                ->active()
                ->select('location')
                ->selectRaw('COUNT(*) as spaces_count')
                ->groupBy('location')
                ->orderBy('spaces_count', 'desc')
                ->limit(6)
                ->get()
                ->map(function ($item) {
                    return [
                        'name' => $item->location,
                        'spaces_count' => (int) $item->spaces_count,
                        'image' => $this->getDestinationImage($item->location),
                    ];
                });

            // Si aucune destination n'est trouvée, retourner des destinations par défaut
            if ($destinations->isEmpty()) {
                $defaultDestinations = [
                    ['name' => 'Paris', 'spaces_count' => 0],
                    ['name' => 'Nice', 'spaces_count' => 0],
                    ['name' => 'Cannes', 'spaces_count' => 0],
                    ['name' => 'Chamonix', 'spaces_count' => 0],
                ];

                return response()->json($defaultDestinations);
            }

            return response()->json($destinations);
        } catch (\Exception $e) {
            Log::error('Error in trendingDestinations: ' . $e->getMessage());
            // Retourner des destinations par défaut en cas d'erreur
            $defaultDestinations = [
                ['name' => 'Paris', 'spaces_count' => 0],
                ['name' => 'Nice', 'spaces_count' => 0],
                ['name' => 'Cannes', 'spaces_count' => 0],
                ['name' => 'Chamonix', 'spaces_count' => 0],
            ];
            return response()->json($defaultDestinations);
        }
    }

    /**
     * Obtenir une image pour une destination
     */
    protected function getDestinationImage($location)
    {
        $images = [
            'Paris' => 'https://images.unsplash.com/photo-1502602898657-3e91760cbb34?w=600',
            'Nice' => 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?w=600',
            'Cannes' => 'https://images.unsplash.com/photo-1550945773-5d9a0e58368f?w=600',
            'Chamonix' => 'https://images.unsplash.com/photo-1521193089947-39e2b0ec6a9a?w=600',
            'Lyon' => 'https://images.unsplash.com/photo-1521271691028-65ad0f8ad2c7?w=600',
            'Marseille' => 'https://images.unsplash.com/photo-1533928298208-27ff66555d8d?w=600',
            'Bordeaux' => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=600',
            'Monaco' => 'https://images.unsplash.com/photo-1526540757070-cf746f925a09?w=600',
            'Saint-Tropez' => 'https://images.unsplash.com/photo-1534676958213-867c86443044?w=600',
            'Provence' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?w=600',
            'Lille' => 'https://images.unsplash.com/photo-1542546068979-b6affb5ea392?w=600',
            'Strasbourg' => 'https://images.unsplash.com/photo-1533414764-a1884cef9536?w=600',
            'Toulouse' => 'https://images.unsplash.com/photo-1539711690154-83712618b3dd?w=600',
            'Biarritz' => 'https://images.unsplash.com/photo-1581520903701-ecd06db35035?w=600',
        ];

        // Rechercher une correspondance partielle
        foreach ($images as $key => $image) {
            if (stripos($location, $key) !== false) {
                return $image;
            }
        }

        // Image par défaut
        return 'https://picsum.photos/seed/' . urlencode($location) . '/600/400';
    }

    /**
     * Upload d'images pour un espace
     */
    public function uploadImages(Request $request, $id)
    {
        try {
            $space = Space::findOrFail($id);

            if ($space->user_id !== $request->user()->id) {
                return response()->json(['message' => 'Non autorisé'], 403);
            }

            $validator = Validator::make($request->all(), [
                'images' => 'required|array',
                'images.*' => 'image|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Erreur de validation',
                    'errors' => $validator->errors()
                ], 422);
            }

            $uploadedImages = [];
            $currentCount = $space->images()->count();

            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('spaces', 'public');
                $spaceImage = SpaceImage::create([
                    'space_id' => $space->id,
                    'image_path' => $path,
                    'is_primary' => $index === 0 && $currentCount === 0,
                    'order' => $currentCount + $index,
                ]);
                $uploadedImages[] = $spaceImage;
            }

            return response()->json([
                'message' => 'Images ajoutées avec succès',
                'images' => $uploadedImages
            ]);
        } catch (\Exception $e) {
            Log::error('Error in uploadImages: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de l\'upload',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer une image
     */
    public function deleteImage($id)
    {
        try {
            $image = SpaceImage::findOrFail($id);
            $space = $image->space;

            if ($space->user_id !== request()->user()->id) {
                return response()->json(['message' => 'Non autorisé'], 403);
            }

            Storage::disk('public')->delete($image->image_path);
            $image->delete();

            return response()->json([
                'message' => 'Image supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            Log::error('Error in deleteImage: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la suppression',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
