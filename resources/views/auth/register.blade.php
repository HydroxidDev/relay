@extends('layouts.guest')
@section('title', 'Créer un compte')

@section('content')
<h4 class="fw-bold text-center mb-4">Créer un compte</h4>

<form method="POST" action="{{ route('register') }}">
    @csrf

    {{-- Prénom + Nom side by side --}}
    <div class="row g-2 mb-3">
        <div class="col">
            <label class="form-label small fw-medium" for="prenom">Prénom</label>
            <input type="text"
                   id="prenom"
                   name="prenom"
                   value="{{ old('prenom') }}"
                   class="form-control @error('prenom') is-invalid @enderror"
                   placeholder="Alice"
                   required autofocus>
            @error('prenom')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col">
            <label class="form-label small fw-medium" for="nom">Nom</label>
            <input type="text"
                   id="nom"
                   name="nom"
                   value="{{ old('nom') }}"
                   class="form-control @error('nom') is-invalid @enderror"
                   placeholder="Dupont"
                   required>
            @error('nom')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    {{-- Email --}}
    <div class="mb-3">
        <label class="form-label small fw-medium" for="email">Adresse email</label>
        <input type="email"
               id="email"
               name="email"
               value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror"
               placeholder="alice@example.com"
               required>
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
               placeholder="8 caractères minimum"
               required>
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Confirm password --}}
    <div class="mb-4">
        <label class="form-label small fw-medium" for="password_confirmation">Confirmer le mot de passe</label>
        <input type="password"
               id="password_confirmation"
               name="password_confirmation"
               class="form-control"
               placeholder="Répétez le mot de passe"
               required>
    </div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold">
        Créer mon compte
    </button>
</form>

<p class="text-center text-muted small mt-4 mb-0">
    Déjà inscrit ?
    <a href="{{ route('login') }}" class="text-decoration-none fw-medium">Se connecter</a>
</p>
@endsection
