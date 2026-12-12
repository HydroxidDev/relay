<?php

namespace App\Http\Controllers;

/*
 * MessageController — sends messages and returns new ones for polling.
 *
 * Three things it handles:
 *   1. store()  → save a text message, GIF message, OR uploaded file
 *   2. poll()   → return new messages as JSON for the 2-second polling loop
 *
 * File uploads:
 *   - Accepted types: jpg, jpeg, png, gif, webp, mp4, mov, webm (max 20MB)
 *   - Files are stored in storage/app/public/uploads/
 *   - The public URL is generated via asset('storage/uploads/filename')
 *   - We store the relative path (uploads/filename) in messages.media_path
 *
 * Security:
 *   - File type validated by MIME type AND extension (not just extension)
 *   - File size capped at 20MB
 *   - User must be a member of the conversation (findOrFail check)
 */

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    // ── Allowed file types ────────────────────────────────────
    // 'image' mimes map to media_type='image', 'video' map to 'video'
    private array $allowedImages = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private array $allowedVideos = ['mp4', 'mov', 'webm'];

    // ── Send a message (text, GIF, or uploaded file) ──────────
    public function store(Request $request, int $conversationId)
    {
        $user = Auth::user();

        // Authorization: user must be in this conversation
        $conversation = $user->conversations()->findOrFail($conversationId);

        // ── Case 1: File upload ───────────────────────────────
        if ($request->hasFile('media_file')) {
            $this->handleFileUpload($request, $conversation, $user);
        }

        // ── Case 2: GIF message ───────────────────────────────
        elseif ($request->filled('gif_url')) {
            $request->validate([
                'gif_url' => ['required', 'url', 'max:500'],
            ]);

            Message::create([
                'contenu'         => $request->gif_url,
                'type'            => 'gif',
                'envoye_le'       => now(),
                'user_id'         => $user->id,
                'conversation_id' => $conversation->id,
            ]);
        }

        // ── Case 3: Plain text message ────────────────────────
        else {
            $request->validate([
                'contenu' => ['required', 'string', 'max:5000'],
            ]);

            Message::create([
                'contenu'         => $request->contenu,
                'type'            => 'text',
                'envoye_le'       => now(),
                'user_id'         => $user->id,
                'conversation_id' => $conversation->id,
            ]);
        }

        // Touch conversation so it rises to top of list
        $conversation->touch();

        return redirect()->route('conversations.show', $conversationId);
    }

    // ── Polling endpoint — returns new messages as JSON ────────
    public function poll(Request $request, int $conversationId)
    {
        $user = Auth::user();
        $conversation = $user->conversations()->findOrFail($conversationId);

        $after = $request->query('after');
        $query = $conversation->messages()->with('utilisateur');

        if ($after) {
            $query->where('envoye_le', '>', $after);
        }

        $messages = $query->get()->map(function (Message $m) use ($user) {
            $data = [
                'id'          => $m->id,
                'contenu'     => $m->contenu,
                'type'        => $m->type,
                'envoye_le'   => $m->envoye_le->toISOString(),
                'envoye_le_h' => $m->envoye_le->format('H:i'),
                'is_mine'     => $m->user_id === $user->id,
                'auteur'      => $m->utilisateur->full_name,
                'initiales'   => $m->utilisateur->initials,
                'user_id'     => $m->user_id,
            ];

            // Include media URL if this is a file upload message
            if ($m->isMedia()) {
                $data['media_url']  = $m->mediaUrl();
                $data['media_type'] = $m->media_type; // 'image' or 'video'
            }

            return $data;
        });

        return response()->json($messages);
    }

    // ── Private: handle the file upload ──────────────────────
    private function handleFileUpload(Request $request, $conversation, $user): void
    {
        // Validate file: type and size
        $allExtensions = array_merge($this->allowedImages, $this->allowedVideos);
        $mimes = 'jpg,jpeg,png,gif,webp,mp4,mov,webm';

        $request->validate([
            'media_file' => [
                'required',
                'file',
                'max:20480',         // 20MB in kilobytes
                'mimes:' . $mimes,
            ],
            // Optional caption alongside the file
            'contenu' => ['nullable', 'string', 'max:500'],
        ]);

        $file      = $request->file('media_file');
        $extension = strtolower($file->getClientOriginalExtension());

        // Determine media type
        $mediaType = in_array($extension, $this->allowedImages) ? 'image' : 'video';

        // Generate a unique filename to avoid collisions
        // e.g. uploads/a3f8b2c1d4e5.jpg
        $filename = Str::random(16) . '.' . $extension;

        // Store in storage/app/public/uploads/
        // After running 'php artisan storage:link', this is accessible at:
        // public/storage/uploads/filename
        $file->storeAs('uploads', $filename, 'public');

        // The relative path stored in DB
        $mediaPath = 'uploads/' . $filename;

        Message::create([
            'contenu'         => $request->input('contenu', ''), // optional caption
            'type'            => 'media',
            'media_path'      => $mediaPath,
            'media_type'      => $mediaType,
            'envoye_le'       => now(),
            'user_id'         => $user->id,
            'conversation_id' => $conversation->id,
        ]);
    }
}
