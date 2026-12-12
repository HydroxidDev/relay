<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RELAY') — RELAY</title>

    {{-- Bootstrap 5 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    {{-- Our custom CSS --}}
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">

    {{-- Apply saved theme BEFORE the page paints — prevents white flash --}}
    <script>
        (function() {
            var t = localStorage.getItem('relay-theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
</head>
<body>

{{-- ── Navbar ── --}}
<nav class="navbar navbar-expand-md bg-primary navbar-dark shadow-sm" style="height:56px;">
    <div class="container-fluid px-3">

        <a class="navbar-brand fw-bold d-flex align-items-center gap-2"
           href="{{ route('conversations.index') }}">
            <i class="bi bi-chat-dots-fill"></i> RELAY
        </a>

        @auth
        <div class="d-flex align-items-center gap-2 ms-auto">

            {{-- NOVA Bot --}}
            <a href="{{ route('bot.show') }}"
               class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1"
               title="Discuter avec NOVA">
                <i class="bi bi-stars"></i> NOVA
            </a>

            {{-- New private --}}
            <a href="{{ route('conversations.create.private') }}"
               class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg"></i> Privé
            </a>

            {{-- New group --}}
            <a href="{{ route('conversations.create.group') }}"
               class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-people-fill"></i> Groupe
            </a>

            {{-- Dark/light toggle --}}
            <button id="theme-toggle" class="btn btn-sm btn-outline-light" title="Changer le thème">
                <i class="bi bi-sun-fill"></i>
            </button>

            {{-- Avatar --}}
            <div class="avatar-circle avatar-{{ Auth::user()->id % 5 }} d-none d-sm-flex"
                 title="{{ Auth::user()->full_name }}">
                {{ Auth::user()->initials }}
            </div>

            <span class="text-white small d-none d-sm-inline fw-medium">{{ Auth::user()->prenom }}</span>

            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}" class="mb-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-md-inline">Déconnexion</span>
                </button>
            </form>
        </div>
        @endauth
    </div>
</nav>

{{-- Flash success --}}
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show m-2 mb-0" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@yield('content')

{{-- Bootstrap JS --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
{{-- Our global JS --}}
<script src="{{ asset('js/app.js') }}"></script>

@stack('scripts')
</body>
</html>
