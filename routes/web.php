<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\GiphyController;
use App\Http\Controllers\BotController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\AdminController;

// Language switcher — works for both guests and logged-in users
Route::post('/language', [LanguageController::class, 'set'])->name('language.set');

// Root → smart redirect
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('conversations.index')
        : redirect()->route('login');
});

// ── Guest only (redirect away if already logged in) ───────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/register',  [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login',     [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',    [AuthController::class, 'login']);
});

// Logout requires auth
Route::post('/logout', [AuthController::class, 'logout'])
     ->middleware('auth')
     ->name('logout');

// ── All routes below require the user to be logged in ─────────────────────────
Route::middleware('auth')->group(function () {

    // ── Conversations ─────────────────────────────────────────────────────────
    Route::get('/conversations',
        [ConversationController::class, 'index'])->name('conversations.index');

    Route::get('/conversations/private/create',
        [ConversationController::class, 'createPrivate'])->name('conversations.create.private');

    Route::post('/conversations/private',
        [ConversationController::class, 'storePrivate'])->name('conversations.store.private');

    Route::get('/conversations/group/create',
        [ConversationController::class, 'createGroup'])->name('conversations.create.group');

    Route::post('/conversations/group',
        [ConversationController::class, 'storeGroup'])->name('conversations.store.group');

    // IMPORTANT: specific routes (/private/create, /group/create) must come
    // BEFORE the wildcard route (/conversations/{id}) — otherwise Laravel
    // would try to look up "private" or "group" as an integer ID.
    Route::get('/conversations/{id}',
        [ConversationController::class, 'show'])->name('conversations.show');

    // ── Messages ──────────────────────────────────────────────────────────────
    // store() handles text, GIF, and file uploads (multipart/form-data)
    Route::post('/conversations/{id}/messages',
        [MessageController::class, 'store'])->name('messages.store');

    // poll() returns new messages as JSON for the 2-second polling loop
    Route::get('/conversations/{id}/messages/poll',
        [MessageController::class, 'poll'])->name('messages.poll');

    // ── GIPHY proxy ───────────────────────────────────────────────────────────
    // The browser calls this instead of GIPHY directly — keeps the API key hidden
    Route::get('/giphy/search',
        [GiphyController::class, 'search'])->name('giphy.search');

    // ── NOVA AI Bot ───────────────────────────────────────────────────────────
    // GET  /bot       → show the bot chat page
    // POST /bot/chat  → send a message, receive JSON reply
    Route::get('/bot',       [BotController::class, 'show'])->name('bot.show');
    Route::post('/bot/chat', [BotController::class, 'chat'])->name('bot.chat');

    // ── Friend requests ───────────────────────────────────────────────────────
    Route::post('/friends/send/{id}',      [FriendController::class, 'send'])->name('friends.send');
    Route::post('/friends/accept/{id}',    [FriendController::class, 'accept'])->name('friends.accept');
    Route::post('/friends/decline/{id}',   [FriendController::class, 'decline'])->name('friends.decline');
    Route::post('/friends/remove/{id}',    [FriendController::class, 'remove'])->name('friends.remove');

    // ── Admin panel ───────────────────────────────────────────────────────────
    Route::get('/admin',                          [AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/users/{id}/toggle-role',  [AdminController::class, 'toggleRole'])->name('admin.toggle-role');
    Route::post('/admin/users/{id}/delete',       [AdminController::class, 'deleteUser'])->name('admin.delete-user');
});
