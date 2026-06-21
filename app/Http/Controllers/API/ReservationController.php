<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Space;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $query = Reservation::with(['space', 'space.user'])
            ->where('user_id', $request->user()->id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $reservations = $query->orderBy('created_at', 'desc')->paginate(12);

        return response()->json($reservations);
    }

    public function ownerReservations(Request $request)
    {
        $query = Reservation::with(['space', 'user'])
            ->whereHas('space', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            });

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $reservations = $query->orderBy('created_at', 'desc')->paginate(12);

        return response()->json($reservations);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'space_id' => 'required|exists:spaces,id',
            'check_in' => 'required|date|after:today',
            'check_out' => 'required|date|after:check_in',
            'guests' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $space = Space::findOrFail($request->space_id);

        // Vérifier la disponibilité
        $existingReservation = Reservation::where('space_id', $request->space_id)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($request) {
                $query->whereBetween('check_in', [$request->check_in, $request->check_out])
                    ->orWhereBetween('check_out', [$request->check_in, $request->check_out])
                    ->orWhere(function ($q) use ($request) {
                        $q->where('check_in', '<=', $request->check_in)
                            ->where('check_out', '>=', $request->check_out);
                    });
            })->exists();

        if ($existingReservation) {
            return response()->json([
                'message' => 'Ces dates ne sont pas disponibles'
            ], 422);
        }

        if ($request->guests > $space->max_guests) {
            return response()->json([
                'message' => 'Le nombre de voyageurs dépasse la capacité maximale'
            ], 422);
        }

        $checkIn = Carbon::parse($request->check_in);
        $checkOut = Carbon::parse($request->check_out);
        $nights = $checkIn->diffInDays($checkOut);
        $subtotal = $space->price_per_night * $nights;
        $serviceFee = $subtotal * 0.10; // 10% service fee
        $totalPrice = $subtotal + $serviceFee;

        $reservation = Reservation::create([
            'space_id' => $request->space_id,
            'user_id' => $request->user()->id,
            'check_in' => $request->check_in,
            'check_out' => $request->check_out,
            'guests' => $request->guests,
            'total_price' => $totalPrice,
            'service_fee' => $serviceFee,
            'status' => 'pending',
        ]);

        // Créer une notification pour le propriétaire
        Notification::create([
            'user_id' => $space->user_id,
            'type' => 'new_reservation',
            'message' => "Nouvelle réservation pour {$space->title}",
            'data' => ['reservation_id' => $reservation->id],
        ]);

        return response()->json([
            'message' => 'Réservation créée avec succès',
            'reservation' => $reservation->load(['space', 'space.user'])
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $reservation = Reservation::findOrFail($id);
        $space = $reservation->space;

        // Seul le propriétaire peut confirmer/refuser
        if ($space->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à modifier cette réservation'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:confirmed,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $reservation->update(['status' => $request->status]);

        // Notification pour l'utilisateur
        Notification::create([
            'user_id' => $reservation->user_id,
            'type' => 'reservation_' . $request->status,
            'message' => "Votre réservation pour {$space->title} a été " . ($request->status === 'confirmed' ? 'confirmée' : 'annulée'),
            'data' => ['reservation_id' => $reservation->id],
        ]);

        return response()->json([
            'message' => 'Statut de la réservation mis à jour',
            'reservation' => $reservation->load(['space', 'user'])
        ]);
    }

    public function show($id)
    {
        $reservation = Reservation::with(['space', 'space.user', 'user'])->findOrFail($id);
        $user = request()->user();

        if ($reservation->user_id !== $user->id && $reservation->space->user_id !== $user->id) {
            return response()->json([
                'message' => 'Non autorisé'
            ], 403);
        }

        return response()->json($reservation);
    }

    public function cancel($id)
    {
        $reservation = Reservation::findOrFail($id);
        $user = request()->user();

        if ($reservation->user_id !== $user->id && $reservation->space->user_id !== $user->id) {
            return response()->json([
                'message' => 'Non autorisé'
            ], 403);
        }

        if ($reservation->status === 'completed') {
            return response()->json([
                'message' => 'Impossible d\'annuler une réservation terminée'
            ], 422);
        }

        $reservation->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Réservation annulée',
            'reservation' => $reservation
        ]);
    }
}