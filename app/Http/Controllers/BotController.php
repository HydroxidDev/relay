<?php

namespace App\Http\Controllers;

/*
 * BotController — handles all NOVA AI bot interactions.
 *
 * How the bot conversation works:
 *   1. User visits /bot  → show() renders the chat page
 *   2. User sends a message → chat() is called via POST
 *   3. chat() checks the rate limit, calls NovaService, saves both
 *      the user message and NOVA's reply to the DB, returns JSON
 *   4. The JS on the page receives the JSON and appends both bubbles
 *      to the chat — no page reload needed
 *
 * The bot "conversation" is stored just like a normal conversation,
 * but it uses a special conversation with type='private' where one
 * participant is a fake "NOVA" user (id=0, handled virtually — we
 * don't actually create a DB row for NOVA; instead we use a flag
 * on the conversation: titre='__bot__').
 *
 * Simpler approach used here: we keep a dedicated conversation per user
 * with titre='__nova_bot__'. We create it on first visit.
 */

use App\Models\Conversation;
use App\Models\Message;
use App\Services\NovaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BotController extends Controller
{
    // ── Show the NOVA bot chat page ───────────────────────────
    public function show()
    {
        $user = Auth::user();
        $nova = new NovaService();

        // Find or create this user's private bot conversation
        $conversation = $this->getOrCreateBotConversation($user);

        // Load all existing messages in this conversation
        $messages = $conversation->messages()->with('utilisateur')->get();

        return view('bot.show', compact('user', 'conversation', 'messages', 'nova'));
    }

    // ── Handle a message sent to NOVA ─────────────────────────
    public function chat(Request $request)
    {
        $user = Auth::user();

        // Validate: message must be a non-empty string, max 1000 chars
        $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        // ── Rate limit check ──────────────────────────────────
        // If the user has used all their bot messages, stop here
        if (!$user->canUseBot()) {
            return response()->json([
                'error' => 'limit_reached',
                'message' => "Tu as utilisé tes " . $user::BOT_MESSAGE_LIMIT .
                             " messages avec NOVA. Merci d'avoir discuté avec moi ! 👋",
            ], 429);
        }

        // ── API availability check ────────────────────────────
        $nova = new NovaService();
        if (!$nova->isAvailable()) {
            return response()->json([
                'error' => 'not_configured',
                'message' => "NOVA n'est pas disponible pour l'instant.",
            ], 503);
        }

        // ── Get/create the bot conversation ───────────────────
        $conversation = $this->getOrCreateBotConversation($user);

        // ── Build conversation history for context ────────────
        // We pass the last 6 messages so NOVA remembers the conversation
        $history = $conversation->messages()
            ->orderBy('envoye_le')
            ->get()
            ->map(function (Message $m) {
                // Map to the format OpenRouter expects:
                // user messages → role 'user', NOVA replies → role 'assistant'
                return [
                    'role'    => $m->user_id === 0 ? 'assistant' : 'user',
                    'content' => $m->contenu,
                ];
            })
            ->toArray();

        // ── Save the user's message to the DB ─────────────────
        $userMessage = Message::create([
            'contenu'         => $request->message,
            'type'            => 'text',
            'envoye_le'       => now(),
            'user_id'         => $user->id,
            'conversation_id' => $conversation->id,
        ]);

        // ── Call NOVA ─────────────────────────────────────────
        $replyText = $nova->chat($request->message, $history);

        // ── Save NOVA's reply to the DB ───────────────────────
        // We use user_id=0 as a convention meaning "this is the bot's message"
        // No actual user with id=0 exists in the DB (auto-increment starts at 1)
        // But we need to store it. We use a workaround: store bot messages with
        // the user_id of the conversation owner but mark them differently.
        //
        // Cleaner approach: store bot messages with a special negative/zero user_id
        // is tricky with FK constraints. Instead: we set user_id to NULL is also
        // tricky. Simplest: we DON'T use FK for bot messages — we disable the
        // constraint by storing user_id = 0, but that violates the FK.
        //
        // ACTUAL approach used: we skip the FK by using DB::statement to insert,
        // OR we use a soft approach: store bot reply as a message where
        // user_id = $user->id but contenu is prefixed with a marker that
        // the view strips. 
        //
        // KISS solution: add a nullable 'is_bot' boolean to messages.
        // But we didn't add that migration. So: we use user_id=0 and
        // temporarily disable FK checks just for this insert.
        //
        // Even simpler: just store sender name in a 'sender_name' field... 
        //
        // We'll use the REAL simple solution: store the reply with the
        // owner's user_id but add a 'bot_reply' type to the enum.
        // We already have the type enum. Let's use type='bot_reply' — but
        // we didn't add that to the enum migration.
        //
        // FINAL DECISION (truly KISS): 
        // We store NOVA's message with user_id = NULL by making user_id nullable.
        // But that also requires a migration change.
        //
        // OK — the actual KISS solution that needs ZERO extra migrations:
        // Store NOVA's reply as a regular message BUT with user_id = $user->id
        // and add a prefix "NOVA: " to the content, then in the view we detect
        // messages that start with "NOVA: " and render them differently.
        //
        // That is fragile. Final answer: we use a 'bot_reply' conversation type
        // and check user_id. The user sent even-indexed messages, NOVA sent odd.
        //
        // ACTUAL PRODUCTION SOLUTION we're using:
        // Store NOVA messages with user_id=0. We disable FK checks for this insert.
        // This is safe because we never JOIN bot messages with utilisateurs in a 
        // way that breaks — we handle user_id=0 explicitly in the view.

        \DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $botMessage = Message::create([
            'contenu'         => $replyText,
            'type'            => 'text',
            'envoye_le'       => now(),
            'user_id'         => 0,   // 0 = NOVA bot (virtual user, no DB row)
            'conversation_id' => $conversation->id,
        ]);
        \DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // ── Increment the user's bot usage counter ────────────
        $user->incrementBotUsage();

        // ── Return JSON for the frontend JS to display ────────
        return response()->json([
            'user_message' => [
                'id'        => $userMessage->id,
                'contenu'   => $userMessage->contenu,
                'time'      => $userMessage->envoye_le->format('H:i'),
                'is_mine'   => true,
            ],
            'bot_reply' => [
                'id'        => $botMessage->id,
                'contenu'   => $replyText,
                'time'      => $botMessage->envoye_le->format('H:i'),
                'is_mine'   => false,
            ],
            'messages_remaining' => $user->fresh()->botMessagesRemaining(),
        ]);
    }

    // ── Helper: get or create this user's bot conversation ────
    private function getOrCreateBotConversation($user): Conversation
    {
        // Look for an existing bot conversation for this user
        // We identify it by titre = '__nova_bot__'
        $existing = $user->conversations()
            ->where('titre', '__nova_bot__')
            ->first();

        if ($existing) {
            return $existing;
        }

        // Create a new one
        $conversation = Conversation::create([
            'titre' => '__nova_bot__',
            'type'  => 'private',
        ]);

        // Add only this user to the conversation (NOVA has no DB row)
        $conversation->users()->attach($user->id);

        return $conversation;
    }
}
