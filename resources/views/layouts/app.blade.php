<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Gestion académique') — Portail académique</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <a href="{{ route(auth()->check() ? 'personnes.index' : 'login') }}" class="brand-link">
            <span class="brand-icon" aria-hidden="true">AR</span>
            <strong class="brand-title">Portail Académique &amp; RH</strong>
        </a>
        @auth
            <nav class="topbar-nav" aria-label="Navigation principale">
                <a class="nav-link" href="{{ route('personnes.index') }}"
                   @if(request()->routeIs('personnes.index', 'personnes.show', 'personnes.edit')) aria-current="page" @endif>Annuaire</a>
                <a class="nav-link" href="{{ route('personnes.create') }}"
                   @if(request()->routeIs('personnes.create')) aria-current="page" @endif>Nouveau dossier</a>
                <a class="nav-link" href="{{ route('dashboard') }}"
                   @if(request()->routeIs('dashboard')) aria-current="page" @endif>Statistiques</a>
                <a class="nav-link" href="{{ route('personnes.ai.index') }}"
                   @if(request()->routeIs('personnes.ai.*')) aria-current="page" @endif>Assistant IA</a>
                <a class="nav-link" href="{{ route('export', request()->query()) }}">Export CSV</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="nav-button" type="submit">Déconnexion</button>
                </form>
            </nav>
        @endauth
    </header>

    <main @class(['page', 'guest-page' => auth()->guest()])>
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Veuillez corriger les erreurs suivantes.</strong>
                <ul class="error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
