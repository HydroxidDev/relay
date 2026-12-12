<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\NovaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BotController extends Controller
{
    // GET /bot — show the NOVA chat page
    public function show()
    {
        $user = Auth::user();
        $nova = new NovaService();
        $conversation = $this->getBotConversation($user);
        $messages = $conversation->messages()->orderBy('envoye_le')->get();

        return view('bot.show', compact('user', 'conversation', 'messages', 'nova'));
    }

    // POST /bot/chat — receive a message, return JSON with bot reply
    public function chat(Request $request)
    {
        $user = Auth::user();

        $request->validate(['message' => ['required', 'string', 'max:1000']]);

        // Check rate limit
        if (!$user->canUseBot()) {
            return response()->json([
                'error'   => 'limit_reached',
                'message' => __('app.bot_limit_reached', ['limit' => $user::BOT_MESSAGE_LIMIT]),
            ], 429);
        }

        $nova = new NovaService();

        if (!$nova->isAvailable()) {
            return response()->json([
                'error'   => 'not_configured',
                'message' => __('app.bot_unavailable'),
            ], 503);
        }

        $conversation = $this->getBotConversation($user);

        // Build conversation history (last 6 exchanges for context)
        $history = $conversation->messages()
            ->orderBy('envoye_le')
            ->get()
            ->map(fn(Message $m) => [
                'role'    => $m->user_id === null ? 'assistant' : 'user',
                'content' => $m->contenu,
            ])
            ->toArray();

        // Save the user's message
        $userMsg = Message::create([
            'contenu'         => $request->message,
            'type'            => 'text',
            'envoye_le'       => now(),
            'user_id'         => $user->id,
            'conversation_id' => $conversation->id,
        ]);

        // Get reply from NOVA
        $reply = $nova->chat($request->message, $history);

        // Save bot reply — user_id is NULL (bot has no user row)
        $botMsg = Message::create([
            'contenu'         => $reply,
            'type'            => 'text',
            'envoye_le'       => now(),
            'user_id'         => null,
            'conversation_id' => $conversation->id,
        ]);

        $user->incrementBotUsage();

        return response()->json([
            'user_message' => [
                'id'      => $userMsg->id,
                'contenu' => $userMsg->contenu,
                'time'    => $userMsg->envoye_le->format('H:i'),
                'is_mine' => true,
            ],
            'bot_reply' => [
                'id'      => $botMsg->id,
                'contenu' => $reply,
                'time'    => $botMsg->envoye_le->format('H:i'),
                'is_mine' => false,
            ],
            'messages_remaining' => $user->fresh()->botMessagesRemaining(),
        ]);
    }

    // Find or create this user's bot conversation (identified by titre='__bot__')
    private function getBotConversation($user): Conversation
    {
        $conv = $user->conversations()->where('titre', '__bot__')->first();

        if ($conv) {
            return $conv;
        }

        $conv = Conversation::create(['titre' => '__bot__', 'type' => 'private']);
        $conv->users()->attach($user->id);

        return $conv;
    }
}
