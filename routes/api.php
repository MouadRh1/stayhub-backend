<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SpaceController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\AdminController;

// Auth Routes (public)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/test-gemini', function() {
    $apiKey = config('services.gemini.key');
    
    if (!$apiKey) {
        return response()->json(['error' => 'Clé API manquante'], 500);
    }
    
    $results = [];
    
    // Tester différentes URLs
    $urls = [
        'https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateContent',
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent',
    ];
    
    foreach ($urls as $baseUrl) {
        $url = $baseUrl . '?key=' . $apiKey;
        try {
            $response = Http::timeout(10)
                ->withOptions(['verify' => false])
                ->post($url, [
                    'contents' => [
                        [
                            'parts' => [['text' => 'Dis bonjour en 3 mots']],
                        ]
                    ]
                ]);
            
            $results[$url] = [
                'status' => $response->status(),
                'success' => $response->successful(),
                'data' => $response->successful() ? $response->json() : substr($response->body(), 0, 300),
            ];
            
            if ($response->successful()) {
                break;
            }
            
        } catch (\Exception $e) {
            $results[$url] = ['error' => $e->getMessage()];
        }
    }
    
    return response()->json([
        'api_key' => substr($apiKey, 0, 10) . '...',
        'api_key_length' => strlen($apiKey),
        'results' => $results,
    ]);
});

// Chatbot Routes (public)
Route::post('/chatbot/start', [ChatbotController::class, 'startConversation']);
Route::post('/chatbot/message', [ChatbotController::class, 'sendMessage']);
Route::get('/chatbot/conversation/{sessionId}', [ChatbotController::class, 'getConversation']);
Route::post('/chatbot/close/{sessionId}', [ChatbotController::class, 'closeConversation']);
Route::get('/chatbot/suggestions', [ChatbotController::class, 'suggestions']);

// Public Space Routes
Route::get('/spaces', [SpaceController::class, 'index']);
Route::get('/spaces/popular', [SpaceController::class, 'popular']);
Route::get('/spaces/trending-destinations', [SpaceController::class, 'trendingDestinations']);
Route::get('/spaces/{id}', [SpaceController::class, 'show']);
// Route::get('/spaces/{spaceId}/reviews', [ReviewController::class, 'spaceReviews']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);

    // Spaces
    Route::post('/spaces', [SpaceController::class, 'store']);
    Route::put('/spaces/{id}', [SpaceController::class, 'update']);
    Route::delete('/spaces/{id}', [SpaceController::class, 'destroy']);
    Route::get('/my-spaces', [SpaceController::class, 'mySpaces']);
    Route::post('/spaces/{id}/images', [SpaceController::class, 'uploadImages']);
    Route::delete('/spaces/images/{id}', [SpaceController::class, 'deleteImage']);

    // Reservations
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/owner', [ReservationController::class, 'ownerReservations']);
    Route::get('/reservations/{id}', [ReservationController::class, 'show']);
    Route::put('/reservations/{id}', [ReservationController::class, 'update']);
    Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);

    // Reviews
    // Route::post('/reviews', [ReviewController::class, 'store']);
    // Route::get('/reviews/{id}', [ReviewController::class, 'show']);
    // Route::put('/reviews/{id}/respond', [ReviewController::class, 'respond']);
    // Route::get('/my-reviews', [ReviewController::class, 'myReviews']);

    // Favorites
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites/{spaceId}/toggle', [FavoriteController::class, 'toggle']);
    Route::get('/favorites/{spaceId}/check', [FavoriteController::class, 'check']);
    Route::get('/favorites/ids', [FavoriteController::class, 'ids']);
    Route::get('/favorites/spaces', [FavoriteController::class, 'spaces']);
    Route::get('/favorites/stats', [FavoriteController::class, 'stats']);
    Route::delete('/favorites/{id}', [FavoriteController::class, 'destroy']);
    Route::delete('/favorites/clear', [FavoriteController::class, 'clearAll']);

    // Chatbot
    Route::get('/chatbot/conversation/{sessionId}', [ChatbotController::class, 'getConversation']);
    Route::post('/chatbot/close/{sessionId}', [ChatbotController::class, 'closeConversation']);
    Route::get('/chatbot/my-conversations', [ChatbotController::class, 'myConversations']);
    Route::delete('/chatbot/conversation/{sessionId}', [ChatbotController::class, 'deleteConversation']);
    Route::get('/chatbot/stats', [ChatbotController::class, 'stats']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/latest', [NotificationController::class, 'latest']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::delete('/notifications/clear-read', [NotificationController::class, 'clearRead']);
    Route::delete('/notifications/clear-all', [NotificationController::class, 'clearAll']);
});

// Admin Routes
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/users', [AdminController::class, 'users']);
    Route::get('/spaces', [AdminController::class, 'spaces']);
    Route::get('/reservations', [AdminController::class, 'reservations']);
    Route::get('/statistics', [AdminController::class, 'statistics']);
    Route::post('/spaces/{id}/approve', [AdminController::class, 'approveSpace']);
    Route::post('/spaces/{id}/reject', [AdminController::class, 'rejectSpace']);
    Route::post('/users/{id}/suspend', [AdminController::class, 'suspendUser']);
    Route::post('/users/{id}/activate', [AdminController::class, 'activateUser']);
    Route::get('/chatbot/stats', [ChatbotController::class, 'stats']);
});