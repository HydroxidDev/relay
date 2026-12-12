<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RELAY') — RELAY</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">

    <script>
        (function() {
            var t = localStorage.getItem('relay-theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center"
      style="background: linear-gradient(135deg, #312e81 0%, #4c1d95 100%);">

<div class="w-100" style="max-width:440px; padding:1rem;">

    {{-- Logo --}}
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3"
             style="width:60px;height:60px;background:rgba(255,255,255,0.15);">
            <i class="bi bi-chat-dots-fill text-white fs-2"></i>
        </div>
        <h1 class="text-white fw-bold fs-2 mb-1">RELAY</h1>
        <p class="text-white-50 small mb-0">Messagerie instantanée</p>
    </div>

    {{-- Card --}}
    <div class="card shadow-lg border-0 rounded-4 p-4">
        @yield('content')
    </div>

    <p class="text-center text-white-50 small mt-4">RELAY — Projet scolaire &copy; {{ date('Y') }}</p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
