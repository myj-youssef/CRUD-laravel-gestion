@extends('layouts.app')

@section('title', 'Connexion')

@section('content')
<div class="page-header"><div><h1>Connexion</h1><p class="subtitle">Connectez-vous pour accéder aux dossiers et documents protégés.</p></div></div>
<div class="form-card auth-card">
    <form method="post" action="{{ route('login') }}" class="form-grid">
        @csrf
        <div class="form-group">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <label><input type="checkbox" name="remember" value="1"> Se souvenir de moi</label>
        <div class="form-actions"><button class="btn" type="submit">Se connecter</button></div>
    </form>
    <p class="auth-link">Nouveau compte ? <a href="{{ route('register') }}">Créer un compte</a></p>
</div>
@endsection
