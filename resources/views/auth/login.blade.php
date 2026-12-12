@extends('layouts.guest')
@section('title', __('app.login'))
@section('content')

<h4 class="fw-bold text-center mb-4">{{ __('app.login') }}</h4>

<form method="POST" action="{{ route('login') }}">
    @csrf

    <div class="mb-3">
        <label class="form-label small fw-medium" for="email">{{ __('app.email') }}</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror"
               placeholder="alice@example.com" required autofocus>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label class="form-label small fw-medium" for="password">{{ __('app.password') }}</label>
        <input type="password" id="password" name="password"
               class="form-control @error('password') is-invalid @enderror"
               placeholder="••••••••" required>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">{{ __('app.remember_me') }}</label>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold">{{ __('app.login') }}</button>
</form>

<p class="text-center text-muted small mt-4 mb-0">
    {{ __('app.no_account') }}
    <a href="{{ route('register') }}" class="text-decoration-none fw-medium">{{ __('app.register_link') }}</a>
</p>

@endsection
