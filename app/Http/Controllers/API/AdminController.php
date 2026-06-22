<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Space;
use App\Models\Reservation;
use App\Models\SpaceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    /**
     * Liste des utilisateurs
     */
    public function users(Request $request)
    {
        try {
            $users = User::orderBy('created_at', 'desc')->paginate(20);
            return response()->json($users);
        } catch (\Exception $e) {
            Log::error('Error fetching users: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors du chargement des utilisateurs',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Liste des espaces
     */
    public function spaces(Request $request)
    {
        try {
            $spaces = Space::with('user')
                ->orderBy('created_at', 'desc')
                ->paginate(20);
            return response()->json($spaces);
        } catch (\Exception $e) {
            Log::error('Error fetching spaces: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors du chargement des espaces',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Liste des réservations
     */
    public function reservations(Request $request)
    {
        try {
            $reservations = Reservation::with(['space', 'user'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);
            return response()->json($reservations);
        } catch (\Exception $e) {
            Log::error('Error fetching reservations: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors du chargement des réservations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Statistiques du dashboard
     */
    public function statistics()
    {
        try {
            $totalUsers = User::count();
            $totalSpaces = Space::count();
            $totalReservations = Reservation::count();
            $pendingSpaces = Space::where('status', 'pending')->count();
            $pendingReservations = Reservation::where('status', 'pending')->count();

            // Calcul des croissances
            $userGrowth = $this->calculateGrowth(User::class);
            $spaceGrowth = $this->calculateGrowth(Space::class);
            $bookingGrowth = $this->calculateGrowth(Reservation::class);
            $revenueGrowth = $this->calculateRevenueGrowth();

            return response()->json([
                'total_users' => $totalUsers,
                'total_spaces' => $totalSpaces,
                'total_reservations' => $totalReservations,
                'pending_spaces' => $pendingSpaces,
                'pending_reservations' => $pendingReservations,
                'revenue_this_month' => Reservation::where('status', 'completed')
                    ->whereMonth('created_at', now()->month)
                    ->sum('total_price') ?? 0,
                'user_growth' => $userGrowth,
                'space_growth' => $spaceGrowth,
                'booking_growth' => $bookingGrowth,
                'revenue_growth' => $revenueGrowth,
            ]);

        } catch (\Exception $e) {
            Log::error('Error in statistics: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors du chargement des statistiques',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculer la croissance
     */
    protected function calculateGrowth($model)
    {
        try {
            $currentMonth = $model::whereMonth('created_at', now()->month)->count();
            $lastMonth = $model::whereMonth('created_at', now()->subMonth()->month)->count();
            
            if ($lastMonth == 0) return $currentMonth > 0 ? 100 : 0;
            return round((($currentMonth - $lastMonth) / $lastMonth) * 100, 1);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Calculer la croissance des revenus
     */
    protected function calculateRevenueGrowth()
    {
        try {
            $currentMonth = Reservation::where('status', 'completed')
                ->whereMonth('created_at', now()->month)
                ->sum('total_price');
            
            $lastMonth = Reservation::where('status', 'completed')
                ->whereMonth('created_at', now()->subMonth()->month)
                ->sum('total_price');
            
            if ($lastMonth == 0) return $currentMonth > 0 ? 100 : 0;
            return round((($currentMonth - $lastMonth) / $lastMonth) * 100, 1);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Approuver un espace
     */
    public function approveSpace($id)
    {
        try {
            $space = Space::findOrFail($id);
            $space->update(['status' => 'approved']);

            // Créer une notification pour le propriétaire
            try {
                \App\Models\Notification::create([
                    'user_id' => $space->user_id,
                    'type' => 'space_approved',
                    'message' => 'Votre espace "' . $space->title . '" a été approuvé !',
                    'is_read' => false,
                ]);
            } catch (\Exception $e) {
                Log::warning('Could not create notification: ' . $e->getMessage());
            }

            return response()->json([
                'message' => 'Espace approuvé avec succès',
                'space' => $space
            ]);

        } catch (\Exception $e) {
            Log::error('Error approving space: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de l\'approbation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rejeter un espace
     */
    public function rejectSpace($id)
    {
        try {
            $space = Space::findOrFail($id);
            $space->update(['status' => 'rejected']);

            // Créer une notification pour le propriétaire
            try {
                \App\Models\Notification::create([
                    'user_id' => $space->user_id,
                    'type' => 'space_rejected',
                    'message' => 'Votre espace "' . $space->title . '" a été rejeté. Veuillez modifier les informations.',
                    'is_read' => false,
                ]);
            } catch (\Exception $e) {
                Log::warning('Could not create notification: ' . $e->getMessage());
            }

            return response()->json([
                'message' => 'Espace rejeté',
                'space' => $space
            ]);

        } catch (\Exception $e) {
            Log::error('Error rejecting space: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors du rejet',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Suspendre un utilisateur
     */
    public function suspendUser($id)
    {
        try {
            $user = User::findOrFail($id);
            $user->update(['status' => 'suspended']);

            // Désactiver tous les espaces de l'utilisateur
            Space::where('user_id', $id)->update(['status' => 'inactive']);

            return response()->json([
                'message' => 'Utilisateur suspendu',
                'user' => $user
            ]);

        } catch (\Exception $e) {
            Log::error('Error suspending user: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la suspension',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Activer un utilisateur
     */
    public function activateUser($id)
    {
        try {
            $user = User::findOrFail($id);
            $user->update(['status' => 'active']);

            return response()->json([
                'message' => 'Utilisateur activé',
                'user' => $user
            ]);

        } catch (\Exception $e) {
            Log::error('Error activating user: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de l\'activation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un espace (admin)
     */
    public function deleteSpace($id)
    {
        try {
            Log::info('Tentative de suppression espace ID: ' . $id);

            $space = Space::findOrFail($id);

            // Supprimer les images associées
            $images = SpaceImage::where('space_id', $id)->get();
            foreach ($images as $image) {
                Storage::disk('public')->delete($image->image_path);
                $image->delete();
            }

            // Supprimer les réservations liées
            Reservation::where('space_id', $id)->delete();

            // Supprimer les favoris
            DB::table('favorites')->where('space_id', $id)->delete();

            // Supprimer l'espace
            $space->delete();

            Log::info('Espace supprimé avec succès ID: ' . $id);

            return response()->json([
                'message' => 'Espace supprimé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting space: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'message' => 'Erreur lors de la suppression',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un utilisateur (admin)
     */
    public function deleteUser($id)
    {
        try {
            Log::info('Tentative de suppression utilisateur ID: ' . $id);

            $user = User::findOrFail($id);

            // Vérifier que ce n'est pas le dernier admin
            if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
                return response()->json([
                    'message' => 'Impossible de supprimer le dernier administrateur'
                ], 422);
            }

            // Vérifier que l'utilisateur n'est pas l'utilisateur connecté
            if (auth()->id() == $id) {
                return response()->json([
                    'message' => 'Vous ne pouvez pas supprimer votre propre compte'
                ], 422);
            }

            // Supprimer les espaces de l'utilisateur
            $spaces = Space::where('user_id', $id)->get();
            foreach ($spaces as $space) {
                // Supprimer les images
                $images = SpaceImage::where('space_id', $space->id)->get();
                foreach ($images as $image) {
                    Storage::disk('public')->delete($image->image_path);
                    $image->delete();
                }
                $space->delete();
            }

            // Supprimer les réservations
            Reservation::where('user_id', $id)->delete();

            // Supprimer les favoris
            DB::table('favorites')->where('user_id', $id)->delete();

            // Supprimer les notifications
            DB::table('notifications')->where('user_id', $id)->delete();

            // Supprimer les messages chatbot
            DB::table('chatbot_messages')->whereIn('conversation_id', function($query) use ($id) {
                $query->select('id')->from('chatbot_conversations')->where('user_id', $id);
            })->delete();
            DB::table('chatbot_conversations')->where('user_id', $id)->delete();

            // Supprimer l'utilisateur
            $user->delete();

            Log::info('Utilisateur supprimé avec succès ID: ' . $id);

            return response()->json([
                'message' => 'Utilisateur supprimé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting user: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'message' => 'Erreur lors de la suppression',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour une réservation (admin)
     */
    public function updateReservation(Request $request, $id)
    {
        try {
            Log::info('Tentative de mise à jour réservation ID: ' . $id);
            
            $reservation = Reservation::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'status' => 'required|in:pending,confirmed,completed,cancelled',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Erreur de validation',
                    'errors' => $validator->errors()
                ], 422);
            }

            $oldStatus = $reservation->status;
            $reservation->update([
                'status' => $request->status
            ]);

            // Créer une notification pour l'utilisateur
            try {
                $statusMessages = [
                    'confirmed' => 'Votre réservation a été confirmée !',
                    'cancelled' => 'Votre réservation a été annulée.',
                    'completed' => 'Votre réservation est terminée. Merci pour votre séjour !',
                ];

                if (isset($statusMessages[$request->status])) {
                    \App\Models\Notification::create([
                        'user_id' => $reservation->user_id,
                        'type' => 'reservation_' . $request->status,
                        'message' => $statusMessages[$request->status] . ' (#' . $reservation->id . ')',
                        'data' => ['reservation_id' => $reservation->id],
                        'is_read' => false,
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Could not create notification: ' . $e->getMessage());
            }

            Log::info('Réservation mise à jour avec succès ID: ' . $id . ', Status: ' . $oldStatus . ' -> ' . $request->status);

            return response()->json([
                'message' => 'Réservation mise à jour avec succès',
                'reservation' => $reservation->load(['space', 'user'])
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating reservation: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'message' => 'Erreur lors de la mise à jour',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer une réservation (admin)
     */
    public function deleteReservation($id)
    {
        try {
            Log::info('Tentative de suppression réservation ID: ' . $id);
            
            $reservation = Reservation::findOrFail($id);
            
            // Supprimer l'avis associé si existe
            DB::table('reviews')->where('reservation_id', $id)->delete();
            
            $reservation->delete();

            Log::info('Réservation supprimée avec succès ID: ' . $id);

            return response()->json([
                'message' => 'Réservation supprimée avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting reservation: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'message' => 'Erreur lors de la suppression',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}