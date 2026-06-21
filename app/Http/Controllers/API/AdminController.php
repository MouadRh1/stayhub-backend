<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Space;
use App\Models\Reservation;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users(Request $request)
    {
        $users = User::orderBy('created_at', 'desc')->paginate(20);
        return response()->json($users);
    }

    public function spaces(Request $request)
    {
        $spaces = Space::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        return response()->json($spaces);
    }

    public function reservations(Request $request)
    {
        $reservations = Reservation::with(['space', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        return response()->json($reservations);
    }

    public function statistics()
    {
        $totalUsers = User::count();
        $totalSpaces = Space::count();
        $totalReservations = Reservation::count();
        $pendingSpaces = Space::where('status', 'pending')->count();
        $pendingReservations = Reservation::where('status', 'pending')->count();

        $recentReservations = Reservation::with(['space', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'total_users' => $totalUsers,
            'total_spaces' => $totalSpaces,
            'total_reservations' => $totalReservations,
            'pending_spaces' => $pendingSpaces,
            'pending_reservations' => $pendingReservations,
            'recent_reservations' => $recentReservations,
        ]);
    }

    public function approveSpace($id)
    {
        $space = Space::findOrFail($id);
        $space->update(['status' => 'approved']);

        return response()->json([
            'message' => 'Espace approuvé avec succès',
            'space' => $space
        ]);
    }

    public function rejectSpace($id)
    {
        $space = Space::findOrFail($id);
        $space->update(['status' => 'rejected']);

        return response()->json([
            'message' => 'Espace rejeté',
            'space' => $space
        ]);
    }

    public function suspendUser($id)
    {
        $user = User::findOrFail($id);
        $user->update(['status' => 'suspended']);

        return response()->json([
            'message' => 'Utilisateur suspendu',
            'user' => $user
        ]);
    }

    public function activateUser($id)
    {
        $user = User::findOrFail($id);
        $user->update(['status' => 'active']);

        return response()->json([
            'message' => 'Utilisateur activé',
            'user' => $user
        ]);
    }
}