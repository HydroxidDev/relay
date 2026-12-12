<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    // Every method in this controller first checks the user is an admin.
    private function requireAdmin()
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Access denied.');
        }
    }

    // GET /admin — dashboard with stats + user table
    public function index()
    {
        $this->requireAdmin();

        $users    = Utilisateur::orderBy('created_at', 'desc')->get();
        $stats    = [
            'users'    => Utilisateur::count(),
            'messages' => Message::count(),
            'convs'    => Conversation::where('titre', '!=', '__bot__')->count(),
        ];

        return view('admin.index', compact('users', 'stats'));
    }

    // POST /admin/users/{id}/toggle-role — flip user ↔ admin
    public function toggleRole(int $id)
    {
        $this->requireAdmin();

        $target = Utilisateur::findOrFail($id);

        // Prevent demoting yourself
        if ($target->id === Auth::id()) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $target->role = $target->isAdmin() ? 'user' : 'admin';
        $target->save();

        return back()->with('success', __('app.flash_role_updated', ['name' => $target->full_name]));
    }

    // POST /admin/users/{id}/delete — permanently delete a user
    public function deleteUser(int $id)
    {
        $this->requireAdmin();

        $target = Utilisateur::findOrFail($id);

        if ($target->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $target->delete();

        return back()->with('success', __('app.flash_user_deleted'));
    }
}
