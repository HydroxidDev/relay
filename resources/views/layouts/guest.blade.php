<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="dark"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RELAY') — RELAY</title>

    @if(app()->getLocale() === 'ar')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    @else
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">

    <script>
        (function () {
            var t = localStorage.getItem('relay-theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
</head>
<body class="min-vh-100 d-flex flex-column align-items-center justify-content-center"
      style="background:linear-gradient(135deg,#312e81 0%,#4c1d95 100%);">

{{-- Language switcher (top right corner) --}}
<div class="position-fixed top-0 end-0 p-3" style="z-index:100;">
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-light dropdown-toggle opacity-75" data-bs-toggle="dropdown">
            {{ strtoupper(app()->getLocale()) }}
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            @foreach(['en' => '🇬🇧 English', 'fr' => '🇫🇷 Français', 'ar' => '🇸🇦 العربية'] as $code => $label)
            <li>
                <form method="POST" action="{{ route('language.set') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $code }}">
                    <button type="submit"
                            class="dropdown-item {{ app()->getLocale() === $code ? 'active' : '' }}">
                        {{ $label }}
                    </button>
                </form>
            </li>
            @endforeach
        </ul>
    </div>
</div>

<div class="w-100" style="max-width:440px;padding:1rem;">

    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3"
             style="width:60px;height:60px;background:rgba(255,255,255,.15);">
            <i class="bi bi-chat-dots-fill text-white fs-2"></i>
        </div>
        <h1 class="text-white fw-bold fs-2 mb-1">RELAY</h1>
        <p class="text-white-50 small mb-0">{{ __('app.tagline') }}</p>
    </div>

    <div class="card shadow-lg border-0 rounded-4 p-4">
        @yield('content')
    </div>

    <p class="text-center text-white-50 small mt-4">RELAY &copy; {{ date('Y') }}</p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
