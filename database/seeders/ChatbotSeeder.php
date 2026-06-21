<?php

namespace Database\Seeders;

use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatbotSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->get();

        if ($users->isEmpty()) {
            return;
        }

        // Create conversations for some users
        foreach ($users->take(3) as $user) {
            $conversation = ChatbotConversation::create([
                'session_id' => 'session_' . uniqid(),
                'user_id' => $user->id,
                'user_ip' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Seeder)',
                'status' => 'active',
            ]);

            $messages = [
                [
                    'sender' => 'user',
                    'message' => 'Bonjour, je cherche un appartement à Nice pour 4 personnes.',
                ],
                [
                    'sender' => 'bot',
                    'message' => 'Bonjour ! Je peux vous aider à trouver un appartement à Nice. Avez-vous des dates précises en tête ?',
                ],
                [
                    'sender' => 'user',
                    'message' => 'Du 15 au 20 juillet 2026.',
                ],
                [
                    'sender' => 'bot',
                    'message' => 'Parfait ! J\'ai trouvé plusieurs appartements disponibles pour ces dates. Voici une sélection :',
                ],
            ];

            foreach ($messages as $message) {
                ChatbotMessage::create([
                    'conversation_id' => $conversation->id,
                    'sender' => $message['sender'],
                    'message' => $message['message'],
                    'response' => $message['sender'] === 'bot' ? $message['message'] : null,
                ]);
            }
        }
    }
}