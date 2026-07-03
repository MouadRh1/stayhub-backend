<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Space;
use App\Models\SpaceView;
use App\Models\Review;
use App\Models\SpaceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SpaceController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Space::query()->approved()->active();

            if ($request->has('search')) {
                $query->search($request->search);
            }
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
            if ($request->has('destination')) {
                $query->where('location', 'LIKE', '%' . $request->destination . '%');
            }
            if ($request->has('checkIn') && $request->has('checkOut')) {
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

            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $allowedSorts = ['created_at', 'price_per_night', 'rating', 'review_count'];
            $query->orderBy(in_array($sortBy, $allowedSorts) ? $sortBy : 'created_at', $sortOrder);

            $spaces = $query->with('user')->paginate($request->get('per_page', 12));

            return response()->json($spaces);
        } catch (\Exception $e) {
            Log::error('Error in index: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors du chargement des espaces', 'error' => $e->getMessage()], 500);
        }
    }

    // app/Http/Controllers/Api/SpaceController.php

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
                'featured_image' => 'required|image|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Erreur de validation', 'errors' => $validator->errors()], 422);
            }

            // Gestion de l'image
            $imagePath = null;
            if ($request->hasFile('featured_image')) {
                $image = $request->file('featured_image');
                $imageName = time() . '_' . Str::slug($request->title) . '.' . $image->extension();

                // ✅ Créer le dossier uploads/spaces s'il n'existe pas
                $uploadPath = public_path('uploads/spaces');
                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0777, true);
                }

                // ✅ Déplacer l'image vers public/uploads/spaces/
                $image->move($uploadPath, $imageName);
                $imagePath = '/uploads/spaces/' . $imageName;
            }

            $space = Space::create([
                'user_id' => $request->user()->id,
                'title' => $request->title,
                'slug' => Str::slug($request->title) . '-' . time(),
                'description' => $request->description,
                'location' => $request->location,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'price_per_night' => $request->price_per_night,
                'space_type' => $request->space_type,
                'bedrooms' => $request->bedrooms,
                'bathrooms' => $request->bathrooms,
                'max_guests' => $request->max_guests,
                'amenities' => $request->amenities,
                'featured_image' => $imagePath, // Stocke "/uploads/spaces/nom_image.png"
                'status' => 'pending',
            ]);

            return response()->json([
                'message' => 'Espace créé avec succès. En attente de validation.',
                'space' => $space->load('user'),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error in store: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la création', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $space = Space::with(['user', 'reviews.user', 'images'])->find($id);

            if (!$space) {
                return response()->json(['message' => 'Espace non trouvé'], 404);
            }

            $spaceData = $space->toArray();
            $spaceData['featured_image_url'] = $space->featured_image;

            // Galerie = images de la table space_images
            // Si vide, on retombe sur la featured_image comme avant
            if ($space->images->isNotEmpty()) {
                $spaceData['images'] = $space->images->map(fn($img) => [
                    'id' => $img->id,
                    'image_path' => $img->image_path,
                    'is_primary' => $img->is_primary,
                    'order' => $img->order,
                ]);
            } else {
                $spaceData['images'] = $space->featured_image ? [
                    [
                        'id' => 0,
                        'image_path' => $space->featured_image,
                        'is_primary' => true,
                        'order' => 0,
                    ]
                ] : [];
            }

            try {
                SpaceView::create([
                    'space_id'   => $space->id,
                    'ip_address' => request()->ip(),
                    'user_id'    => request()->user()?->id,
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to record view: ' . $e->getMessage());
            }

            return response()->json($spaceData);
        } catch (\Exception $e) {
            Log::error('Error in show: ' . $e->getMessage());
            return response()->json(['message' => "Erreur lors du chargement de l'espace", 'error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $space = Space::findOrFail($id);

            if ($space->user_id !== $request->user()->id) {
                return response()->json(['message' => "Vous n'êtes pas autorisé à modifier cet espace"], 403);
            }

            $validator = Validator::make($request->all(), [
                'title'              => 'sometimes|string|max:255',
                'description'        => 'sometimes|string',
                'location'           => 'sometimes|string|max:255',
                'latitude'           => 'nullable|numeric',
                'longitude'          => 'nullable|numeric',
                'price_per_night'    => 'sometimes|numeric|min:0',
                'space_type'         => 'sometimes|in:appartement,villa,maison,chalet,studio,loft,penthouse,bureau,salle',
                'bedrooms'           => 'sometimes|integer|min:1',
                'bathrooms'          => 'sometimes|integer|min:1',
                'max_guests'         => 'sometimes|integer|min:1',
                'amenities'          => 'nullable|array',
                'amenities.*'        => 'string',
                'featured_image'     => 'nullable|image|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Erreur de validation', 'errors' => $validator->errors()], 422);
            }

            // Gestion de l'image
            if ($request->hasFile('featured_image')) {
                // Supprimer l'ancienne image
                if ($space->featured_image && file_exists(public_path($space->featured_image))) {
                    unlink(public_path($space->featured_image));
                }

                $image = $request->file('featured_image');
                $imageName = time() . '_' . Str::slug($request->title ?? $space->title) . '.' . $image->extension();

                // Créer le dossier s'il n'existe pas
                $uploadPath = public_path('uploads/spaces');
                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0777, true);
                }

                // Déplacer l'image
                $image->move($uploadPath, $imageName);
                $space->featured_image = '/uploads/spaces/' . $imageName;
            }

            // Mettre à jour les champs
            $space->title = $request->title ?? $space->title;
            $space->description = $request->description ?? $space->description;
            $space->location = $request->location ?? $space->location;
            $space->latitude = $request->latitude ?? $space->latitude;
            $space->longitude = $request->longitude ?? $space->longitude;
            $space->price_per_night = $request->price_per_night ?? $space->price_per_night;
            $space->space_type = $request->space_type ?? $space->space_type;
            $space->bedrooms = $request->bedrooms ?? $space->bedrooms;
            $space->bathrooms = $request->bathrooms ?? $space->bathrooms;
            $space->max_guests = $request->max_guests ?? $space->max_guests;

            if ($request->has('amenities')) {
                $space->amenities = $request->amenities;
            }

            $space->save();

            return response()->json([
                'message' => 'Espace mis à jour avec succès',
                'space'   => $space->load('user'),
            ]);
        } catch (\Exception $e) {
            Log::error('Error in update: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la mise à jour', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $space = Space::findOrFail($id);

            if ($space->user_id !== request()->user()->id) {
                return response()->json(['message' => "Vous n'êtes pas autorisé à supprimer cet espace"], 403);
            }

            // Supprimer l'image
            if ($space->featured_image) {
                Storage::disk('public')->delete($space->featured_image);
            }

            $space->delete();

            return response()->json(['message' => 'Espace supprimé avec succès']);
        } catch (\Exception $e) {
            Log::error('Error in destroy: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la suppression', 'error' => $e->getMessage()], 500);
        }
    }

    public function mySpaces(Request $request)
    {
        try {
            $spaces = Space::where('user_id', $request->user()->id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->paginate(12);

            return response()->json($spaces);
        } catch (\Exception $e) {
            Log::error('Error in mySpaces: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors du chargement de vos espaces', 'error' => $e->getMessage()], 500);
        }
    }

    public function popular()
    {
        try {
            $spaces = Space::approved()
                ->active()
                ->withCount('reservations')
                ->orderBy('reservations_count', 'desc')
                ->limit(4)
                ->get();

            return response()->json($spaces);
        } catch (\Exception $e) {
            Log::error('Error in popular: ' . $e->getMessage());
            return response()->json([], 200);
        }
    }

    public function uploadGalleryImages(Request $request, $id)
    {
        try {
            $space = Space::findOrFail($id);

            if ($space->user_id !== $request->user()->id) {
                return response()->json(['message' => "Vous n'êtes pas autorisé à modifier cet espace"], 403);
            }

            $validator = Validator::make($request->all(), [
                'images'   => 'required|array|min:1|max:10',
                'images.*' => 'image|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => 'Erreur de validation', 'errors' => $validator->errors()], 422);
            }

            $uploadPath = public_path('uploads/spaces/gallery');
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            $currentMax = $space->images()->max('order') ?? -1;
            $created = [];

            foreach ($request->file('images') as $i => $image) {
                $imageName = time() . '_' . $i . '_' . Str::slug($space->title) . '.' . $image->extension();
                $image->move($uploadPath, $imageName);

                $created[] = SpaceImage::create([
                    'space_id'   => $space->id,
                    'image_path' => '/uploads/spaces/gallery/' . $imageName,
                    'is_primary' => false,
                    'order'      => $currentMax + $i + 1,
                ]);
            }

            return response()->json([
                'message' => 'Images ajoutées avec succès',
                'images'  => $created,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error in uploadGalleryImages: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'upload', 'error' => $e->getMessage()], 500);
        }
    }

    public function deleteGalleryImage(Request $request, $spaceId, $imageId)
    {
        try {
            $space = Space::findOrFail($spaceId);

            if ($space->user_id !== $request->user()->id) {
                return response()->json(['message' => "Vous n'êtes pas autorisé"], 403);
            }

            $image = SpaceImage::where('space_id', $spaceId)->findOrFail($imageId);

            if (file_exists(public_path($image->getRawOriginal('image_path')))) {
                unlink(public_path($image->getRawOriginal('image_path')));
            }

            $image->delete();

            return response()->json(['message' => 'Image supprimée avec succès']);
        } catch (\Exception $e) {
            Log::error('Error in deleteGalleryImage: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la suppression', 'error' => $e->getMessage()], 500);
        }
    }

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
                ->map(fn($item) => [
                    'name'         => $item->location,
                    'spaces_count' => (int) $item->spaces_count,
                    'image'        => $this->getDestinationImage($item->location),
                ]);

            if ($destinations->isEmpty()) {
                return response()->json([
                    ['name' => 'Paris', 'spaces_count' => 0],
                    ['name' => 'Nice', 'spaces_count' => 0],
                    ['name' => 'Cannes', 'spaces_count' => 0],
                    ['name' => 'Chamonix', 'spaces_count' => 0],
                ]);
            }

            return response()->json($destinations);
        } catch (\Exception $e) {
            Log::error('Error in trendingDestinations: ' . $e->getMessage());
            return response()->json([
                ['name' => 'Paris', 'spaces_count' => 0],
                ['name' => 'Nice', 'spaces_count' => 0],
                ['name' => 'Cannes', 'spaces_count' => 0],
                ['name' => 'Chamonix', 'spaces_count' => 0],
            ]);
        }
    }

    protected function getDestinationImage($location)
    {
        $images = [
            'Paris'       => 'https://images.unsplash.com/photo-1502602898657-3e91760cbb34?w=600',
            'Nice'        => 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?w=600',
            'Cannes'      => 'https://images.unsplash.com/photo-1550945773-5d9a0e58368f?w=600',
            'Chamonix'    => 'https://images.unsplash.com/photo-1521193089947-39e2b0ec6a9a?w=600',
            'Lyon'        => 'https://images.unsplash.com/photo-1521271691028-65ad0f8ad2c7?w=600',
            'Marseille'   => 'https://images.unsplash.com/photo-1533928298208-27ff66555d8d?w=600',
            'Bordeaux'    => 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?w=600',
            'Monaco'      => 'https://images.unsplash.com/photo-1526540757070-cf746f925a09?w=600',
            'Saint-Tropez' => 'https://images.unsplash.com/photo-1534676958213-867c86443044?w=600',
            'Provence'    => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?w=600',
        ];

        foreach ($images as $key => $image) {
            if (stripos($location, $key) !== false) {
                return $image;
            }
        }

        return 'https://picsum.photos/seed/' . urlencode($location) . '/600/400';
    }
}
