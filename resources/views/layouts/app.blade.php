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
        <a href="{{ route('personnes.index') }}" class="brand-link">
            <span class="brand-icon" aria-hidden="true">🎓</span>
            <span><strong class="brand-title">Portail Académique &amp; RH</strong><small class="brand-subtitle">Gestion des dossiers</small></span>
        </a>
        @auth
            <nav class="topbar-nav" aria-label="Navigation principale">
                <a class="nav-link" href="{{ route('personnes.index') }}">📋 Annuaire</a>
                <a class="nav-link" href="{{ route('personnes.create') }}">➕ Nouveau dossier</a>
                <a class="nav-link" href="{{ route('dashboard') }}">📊 Statistiques</a>
                <a class="nav-link" href="{{ route('export', request()->query()) }}">📥 Export CSV</a>
                <form method="post" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button class="btn btn-secondary btn-sm" type="submit">Déconnexion</button>
                </form>
            </nav>
        @endauth
    </header>

    <main class="page">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Veuillez corriger les erreurs suivantes :</strong>
                <ul class="error-list">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="app-footer">
        <strong>Portail Académique &amp; RH</strong>
        <span>Laravel • Documents privés • Interface en français</span>
    </footer>
</div>
@stack('scripts')
</body>
</html>
