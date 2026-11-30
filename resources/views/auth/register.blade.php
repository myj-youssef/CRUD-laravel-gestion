@extends('layouts.app')

@section('title', 'Créer un compte')

@section('content')
<div class="page-header"><div><h1>Créer un compte</h1><p class="subtitle">L’inscription est nécessaire pour accéder à l’application.</p></div></div>
<div class="form-card auth-card">
    <form method="post" action="{{ route('register') }}" class="form-grid">
        @csrf
        <div class="form-group"><label for="name">Nom complet</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required></div>
        <div class="form-group"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></div>
        <div class="form-group"><label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required><span class="field-hint">Au moins 12 caractères.</span></div>
        <div class="form-group"><label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        <div class="form-actions"><button class="btn" type="submit">Créer mon compte</button></div>
    </form>
    <p class="auth-link">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
</div>
@endsection
