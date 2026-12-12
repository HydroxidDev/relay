@extends('layouts.guest')
@section('title', 'Connexion')

@section('content')
<h4 class="fw-bold text-center mb-4">Se connecter</h4>

<form method="POST" action="{{ route('login') }}">
    @csrf

    {{-- Email --}}
    <div class="mb-3">
        <label class="form-label small fw-medium" for="email">Adresse email</label>
        <input type="email"
               id="email"
               name="email"
               value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror"
               placeholder="alice@example.com"
               required autofocus>
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Password --}}
    <div class="mb-3">
        <label class="form-label small fw-medium" for="password">Mot de passe</label>
        <input type="password"
               id="password"
               name="password"
               class="form-control @error('password') is-invalid @enderror"
               placeholder="Votre mot de passe"
               required>
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Remember me --}}
    <div class="mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Se souvenir de moi</label>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold">
        Se connecter
    </button>
</form>

<p class="text-center text-muted small mt-4 mb-0">
    Pas encore de compte ?
    <a href="{{ route('register') }}" class="text-decoration-none fw-medium">S'inscrire</a>
</p>
@endsection
