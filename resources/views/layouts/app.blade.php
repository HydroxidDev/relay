<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="dark"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RELAY') — RELAY</title>

    @if(app()->getLocale() === 'ar')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    @else
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">

    {{-- Apply saved theme before paint to avoid flash --}}
    <script>
        (function () {
            var t = localStorage.getItem('relay-theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
</head>
<body>

<nav class="navbar navbar-expand-md bg-primary navbar-dark shadow-sm" style="height:56px;">
    <div class="container-fluid px-3">

        <a class="navbar-brand fw-bold d-flex align-items-center gap-2"
           href="{{ route('conversations.index') }}">
            <i class="bi bi-chat-dots-fill"></i> RELAY
        </a>

        @auth
        <div class="d-flex align-items-center gap-1 ms-auto flex-wrap">

            {{-- NOVA --}}
            <a href="{{ route('bot.show') }}"
               class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-stars"></i> {{ __('app.nav_nova') }}
            </a>

            {{-- New private --}}
            <a href="{{ route('conversations.create.private') }}"
               class="btn btn-sm btn-outline-light d-none d-lg-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg"></i> {{ __('app.nav_private') }}
            </a>

            {{-- New group --}}
            <a href="{{ route('conversations.create.group') }}"
               class="btn btn-sm btn-outline-light d-none d-lg-inline-flex align-items-center gap-1">
                <i class="bi bi-people-fill"></i> {{ __('app.nav_group') }}
            </a>

            {{-- Admin link (only for admins) --}}
            @if(Auth::user()->isAdmin())
            <a href="{{ route('admin.index') }}"
               class="btn btn-sm btn-outline-light d-none d-md-inline-flex align-items-center gap-1">
                <i class="bi bi-shield-check"></i> {{ __('app.nav_admin') }}
            </a>
            @endif

            {{-- Dark/light toggle --}}
            <button id="theme-toggle" class="btn btn-sm btn-outline-light" title="{{ __('app.nav_theme_dark') }}">
                <i class="bi bi-sun-fill"></i>
            </button>

            {{-- Language switcher --}}
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-light dropdown-toggle" data-bs-toggle="dropdown">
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

            {{-- User avatar + name --}}
            <div class="avatar-circle avatar-{{ Auth::user()->id % 5 }} d-none d-sm-flex"
                 title="{{ Auth::user()->full_name }}">
                {{ Auth::user()->initials }}
            </div>
            <span class="text-white small d-none d-md-inline fw-medium">{{ Auth::user()->prenom }}</span>

            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}" class="mb-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-lg-inline ms-1">{{ __('app.logout') }}</span>
                </button>
            </form>

        </div>
        @endauth
    </div>
</nav>

{{-- Flash success/info --}}
@foreach(['success', 'info'] as $type)
    @if(session($type))
    <div class="alert alert-{{ $type === 'info' ? 'secondary' : 'success' }} alert-dismissible fade show m-2 mb-0">
        {{ session($type) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
@endforeach

@yield('content')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
