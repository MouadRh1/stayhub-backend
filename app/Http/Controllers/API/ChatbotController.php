<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class ChatbotController extends Controller
{
    protected string $systemPrompt = "
        Tu es l'assistant IA de StayHub, une plateforme de réservation de logements.

        INFORMATIONS SUR LA PLATFORME :
        - Types de logements : Appartements, Villas, Maisons, Chalets, Studios, Lofts, Penthouses
        - Villes populaires : Paris, Nice, Cannes, Chamonix, Lyon, Marseille, Bordeaux, Monaco
        - Prix moyens : Paris (150-300€/nuit), Nice (100-250€/nuit), Cannes (200-450€/nuit)
        - Frais de service : 10% du montant total
        - Politique d'annulation : Gratuite jusqu'à 48h avant l'arrivée

        STYLE DE RÉPONSE :
        - Réponds en français
        - Sois chaleureux et professionnel
        - Propose des suggestions pertinentes
        - Utilise des émojis avec modération
        - Reste concis (2-4 phrases)
    ";

    // ─────────────────────────────────────────────────────────────────────────
    // Démarrer une conversation
    // ─────────────────────────────────────────────────────────────────────────

    public function startConversation(Request $request)
    {
        try {
            $sessionId = Str::uuid()->toString();

            $conversation = ChatbotConversation::create([
                'session_id' => $sessionId,
                'user_id'    => $request->user()?->id,
                'user_ip'    => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status'     => 'active',
            ]);

            return response()->json([
                'success'         => true,
                'session_id'      => $sessionId,
                'conversation_id' => $conversation->id,
                'message'         => 'Bonjour ! 🌟 Je suis votre assistant IA. Comment puis-je vous aider à trouver un logement ?',
            ]);
        } catch (\Exception $e) {
            Log::error('Chatbot start error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du démarrage de la conversation',
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Envoyer un message
    // ─────────────────────────────────────────────────────────────────────────

    public function sendMessage(Request $request)
    {
        try {
            Log::info('Chatbot sendMessage called', ['session_id' => $request->session_id]);

            $validator = validator($request->all(), [
                'message'    => 'required|string|min:1|max:500',
                'session_id' => 'required|string|exists:chatbot_conversations,session_id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $conversation = ChatbotConversation::where('session_id', $request->session_id)
                ->where('status', 'active')
                ->first();

            if (!$conversation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Conversation non trouvée ou fermée',
                ], 404);
            }

            // Sauvegarder le message de l'utilisateur
            ChatbotMessage::create([
                'conversation_id' => $conversation->id,
                'sender'          => 'user',
                'message'         => $request->message,
            ]);

            // Récupérer l'historique
            $history = ChatbotMessage::where('conversation_id', $conversation->id)
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(fn($m) => [
                    'sender'  => $m->sender,
                    'message' => $m->message,
                ])
                ->toArray();

            // Appeler Gemini avec la version corrigée
            $responseText = $this->callGemini($request->message, $history);

            // Sauvegarder la réponse
            $botMessage = ChatbotMessage::create([
                'conversation_id' => $conversation->id,
                'sender'          => 'bot',
                'message'         => $responseText,
                'response'        => $responseText,
            ]);

            return response()->json([
                'success' => true,
                'message' => $responseText,
                'metadata' => [
                    'conversation_id' => $conversation->id,
                    'message_id'      => $botMessage->id,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Chatbot send error: ' . $e->getMessage());
            return response()->json([
                'success' => true,
                'message' => $this->getFallbackResponse($request->message ?? ''),
                'metadata' => ['error' => true, 'fallback' => true],
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Appel à Gemini - VERSION CORRIGÉE AVEC API v1
    // ─────────────────────────────────────────────────────────────────────────

    protected function callGemini(string $userMessage, array $history = []): string
    {
        $apiKey = config('services.gemini.key');

        if (!$apiKey) {
            Log::warning('GEMINI_API_KEY non configurée');
            return $this->getFallbackResponse($userMessage);
        }

        try {
            $contents = $this->buildGeminiContents($userMessage, $history);

            $payload = [
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 300,
                    'topP' => 0.9,
                ],
            ];

            // Utiliser l'URL correcte pour Gemini
            $url = "https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateContent?key={$apiKey}";

            Log::info('Appel Gemini avec URL: ' . $url);

            $response = Http::timeout(30)
                ->withOptions(['verify' => false])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);

            if ($response->successful()) {
                $responseData = $response->json();
                $text = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? null;

                if ($text) {
                    Log::info('✅ Réponse Gemini reçue');
                    return trim($text);
                }

                Log::warning('Réponse Gemini vide');
                return $this->getFallbackResponse($userMessage);
            }

            // Si erreur, essayer l'URL alternative
            $url2 = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}";
            Log::info('Tentative avec URL alternative: ' . $url2);

            $response2 = Http::timeout(30)
                ->withOptions(['verify' => false])
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url2, $payload);

            if ($response2->successful()) {
                $responseData2 = $response2->json();
                $text2 = $responseData2['candidates'][0]['content']['parts'][0]['text'] ?? null;

                if ($text2) {
                    Log::info('✅ Réponse Gemini reçue (URL alternative)');
                    return trim($text2);
                }
            }

            Log::error('Échec Gemini: ' . $response->status() . ' - ' . $response->body());
            return $this->getFallbackResponse($userMessage);
        } catch (\Exception $e) {
            Log::error('Gemini exception: ' . $e->getMessage());
            return $this->getFallbackResponse($userMessage);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Construction des contents pour Gemini
    // ─────────────────────────────────────────────────────────────────────────

    protected function buildGeminiContents(string $userMessage, array $history): array
    {
        $contents = [];
        $previousMessages = array_slice($history, 0, -1);
        $lastRole = null;

        foreach ($previousMessages as $msg) {
            $role = $msg['sender'] === 'user' ? 'user' : 'model';

            if ($role === $lastRole && !empty($contents)) {
                $contents[count($contents) - 1]['parts'][0]['text'] .= "\n" . $msg['message'];
            } else {
                $contents[] = [
                    'role'  => $role,
                    'parts' => [['text' => $msg['message']]],
                ];
                $lastRole = $role;
            }
        }

        if ($lastRole === 'user' && !empty($contents)) {
            $contents[count($contents) - 1]['parts'][0]['text'] .= "\n" . $userMessage;
        } else {
            $contents[] = [
                'role'  => 'user',
                'parts' => [['text' => $userMessage]],
            ];
        }

        if (count($contents) > 20) {
            $contents = array_slice($contents, -20);
        }

        return $contents;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Réponses de fallback
    // ─────────────────────────────────────────────────────────────────────────

    protected function getFallbackResponse(string $message): string
    {
        $lowerMessage = strtolower($message);

        $responses = [
            'bonjour|salut|coucou|hey' => 'Bonjour ! 🌟 Comment puis-je vous aider à trouver le logement idéal ?',
            'prix|tarif|coût|budget' => '💰 Les prix varient selon les villes. À Paris 150-300€/nuit, Nice 100-250€/nuit.',
            'réserver|réservation|booking' => '📝 Pour réserver, créez un compte et suivez les étapes.',
            'annuler|annulation|cancel' => '❌ Annulation gratuite jusqu\'à 48h avant l\'arrivée.',
            'disponible|disponibilité' => '📅 Consultez le calendrier sur chaque page d\'espace.',
            'merci|thanks' => 'Avec plaisir ! 😊 N\'hésitez pas si vous avez d\'autres questions.',
            'villa|piscine' => '🏖️ Les villas avec piscine sont populaires sur la Côte d\'Azur.',
            'paris' => '🗼 Paris regorge de logements charmants ! Appartements, studios, lofts...',
            'nice' => '🌊 Nice est magnifique ! Les appartements vue mer sont très prisés.',
            'cannes' => '🎬 Cannes est célèbre pour ses villas de luxe.',
            'chamonix' => '⛷️ Chamonix est le paradis des skieurs !',
            'lyon' => '🍷 Lyon, la capitale de la gastronomie !',
            'marseille' => '⛵ Marseille, la cité phocéenne !',
            'bordeaux' => '🍇 Bordeaux est célèbre pour ses vignobles.',
            'monaco' => '💎 Monaco, le luxe à l\'état pur !',
        ];

        foreach ($responses as $keywords => $response) {
            $keywordsArray = explode('|', $keywords);
            foreach ($keywordsArray as $keyword) {
                if (strpos($lowerMessage, $keyword) !== false) {
                    return $response;
                }
            }
        }

        $destinations = ['lyon', 'marseille', 'bordeaux', 'toulouse', 'strasbourg', 'lille'];
        foreach ($destinations as $dest) {
            if (strpos($lowerMessage, $dest) !== false) {
                return "🏙️ Je vois que vous êtes intéressé par " . ucfirst($dest) . ". J'ai plusieurs logements disponibles.";
            }
        }

        $defaultResponses = [
            "Je comprends votre demande. 🤔 Pour mieux vous aider, pourriez-vous me préciser le type de logement et la ville souhaités ?",
            "Merci pour votre message ! 😊 Je suis là pour vous aider à trouver le logement idéal.",
            "Je prends note de votre demande. 📝 Pourriez-vous me donner plus de détails sur vos préférences ?",
        ];

        return $defaultResponses[array_rand($defaultResponses)];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Récupérer une conversation
    // ─────────────────────────────────────────────────────────────────────────

    public function getConversation(Request $request, $sessionId)
    {
        try {
            $conversation = ChatbotConversation::where('session_id', $sessionId)->firstOrFail();
            $messages = ChatbotMessage::where('conversation_id', $conversation->id)
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success'      => true,
                'conversation' => $conversation,
                'messages'     => $messages,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation non trouvée',
            ], 404);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Fermer une conversation
    // ─────────────────────────────────────────────────────────────────────────

    public function closeConversation(Request $request, $sessionId)
    {
        try {
            $conversation = ChatbotConversation::where('session_id', $sessionId)->firstOrFail();
            $conversation->update(['status' => 'closed']);

            return response()->json([
                'success' => true,
                'message' => 'Conversation terminée',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la fermeture',
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Suggestions
    // ─────────────────────────────────────────────────────────────────────────

    public function suggestions()
    {
        return response()->json([
            'suggestions' => [
                'Bonjour',
                'Je cherche un appartement à Paris',
                'Quels sont les prix ?',
                'Comment réserver ?',
                "Politique d'annulation",
                'Aide',
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Autres méthodes
    // ─────────────────────────────────────────────────────────────────────────

    public function myConversations(Request $request)
    {
        $conversations = ChatbotConversation::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->with(['messages' => fn($q) => $q->orderBy('created_at', 'asc')])
            ->get();

        return response()->json([
            'success'       => true,
            'conversations' => $conversations,
        ]);
    }

    public function deleteConversation(Request $request, $sessionId)
    {
        try {
            $conversation = ChatbotConversation::where('session_id', $sessionId)->firstOrFail();
            $conversation->delete();

            return response()->json([
                'success' => true,
                'message' => 'Conversation supprimée',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression',
            ], 500);
        }
    }

    public function stats()
    {
        return response()->json([
            'success' => true,
            'stats'   => [
                'total_conversations'  => ChatbotConversation::count(),
                'active_conversations' => ChatbotConversation::where('status', 'active')->count(),
                'total_messages'       => ChatbotMessage::count(),
                'today_conversations'  => ChatbotConversation::whereDate('created_at', today())->count(),
            ],
        ]);
    }
}
