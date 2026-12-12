@extends('layouts.guest')
@section('title', __('app.register'))
@section('content')

<h4 class="fw-bold text-center mb-4">{{ __('app.register') }}</h4>

<form method="POST" action="{{ route('register') }}">
    @csrf

    <div class="row g-2 mb-3">
        <div class="col">
            <label class="form-label small fw-medium" for="prenom">{{ __('app.first_name') }}</label>
            <input type="text" id="prenom" name="prenom" value="{{ old('prenom') }}"
                   class="form-control @error('prenom') is-invalid @enderror"
                   placeholder="Alice" required autofocus>
            @error('prenom') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col">
            <label class="form-label small fw-medium" for="nom">{{ __('app.last_name') }}</label>
            <input type="text" id="nom" name="nom" value="{{ old('nom') }}"
                   class="form-control @error('nom') is-invalid @enderror"
                   placeholder="Dupont" required>
            @error('nom') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-medium" for="email">{{ __('app.email') }}</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror"
               placeholder="alice@example.com" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label class="form-label small fw-medium" for="password">{{ __('app.password') }}</label>
        <input type="password" id="password" name="password"
               class="form-control @error('password') is-invalid @enderror"
               placeholder="8+ characters" required>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-4">
        <label class="form-label small fw-medium" for="password_confirmation">{{ __('app.confirm_password') }}</label>
        <input type="password" id="password_confirmation" name="password_confirmation"
               class="form-control" placeholder="Repeat password" required>
    </div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold">{{ __('app.register') }}</button>
</form>

<p class="text-center text-muted small mt-4 mb-0">
    {{ __('app.already_account') }}
    <a href="{{ route('login') }}" class="text-decoration-none fw-medium">{{ __('app.sign_in_link') }}</a>
</p>

@endsection
