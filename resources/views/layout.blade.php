<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Gestion académique</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="masthead">
    <div class="shell topbar">
        <a class="brand" href="{{ auth()->check() ? route('personnes.index') : route('login') }}">Gestion académique</a>
        @auth
            <nav aria-label="Navigation principale">
                <a href="{{ route('personnes.index') }}" @if(request()->routeIs('personnes.*')) aria-current="page" @endif>Annuaire</a>
                <a href="{{ route('statistiques') }}" @if(request()->routeIs('statistiques')) aria-current="page" @endif>Statistiques</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="link-button">Déconnexion</button>
                </form>
            </nav>
        @endauth
    </div>
</header>
<main class="shell" id="contenu">
    @if(session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
