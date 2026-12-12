<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // ── Show registration form ────────────────────────────────
    public function showRegister()
    {
        return view('auth.register');
    }

    // ── Handle registration form submit ───────────────────────
    public function register(Request $request)
    {
        // Validate the submitted data
        $data = $request->validate([
            'prenom'   => ['required', 'string', 'max:100'],
            'nom'      => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:255', 'unique:utilisateurs,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Create the user (password is auto-hashed by the 'hashed' cast in the model)
        $user = Utilisateur::create([
            'prenom'   => $data['prenom'],
            'nom'      => $data['nom'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'role'     => 'user',
        ]);

        // Log them in immediately after registration
        Auth::login($user);

        return redirect()->route('conversations.index')
                         ->with('success', 'Bienvenue sur RELAY, ' . $user->prenom . ' !');
    }

    // ── Show login form ───────────────────────────────────────
    public function showLogin()
    {
        return view('auth.login');
    }

    // ── Handle login form submit ──────────────────────────────
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Auth::attempt checks email + password against the database
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate(); // Security: generate new session ID
            return redirect()->intended(route('conversations.index'));
        }

        // If login failed, go back and show error
        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Email ou mot de passe incorrect.']);
    }

    // ── Logout ────────────────────────────────────────────────
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
