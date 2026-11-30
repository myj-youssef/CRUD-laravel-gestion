@extends('layouts.app')

@section('title', 'Créer un compte')

@section('content')
<section class="auth-surface" aria-labelledby="register-title">
    <div class="auth-intro">
        <h1 id="register-title">Créer un compte</h1>
        <p class="subtitle">Inscrivez-vous pour accéder au portail académique.</p>
    </div>
    <div class="auth-card">
        <form method="post" action="{{ route('register') }}" class="auth-form">
            @csrf
            <div class="form-group">
                <label for="name">Nom complet</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required>
            </div>
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-hint" required>
                <span class="field-hint" id="password-hint">Au moins 12 caractères.</span>
            </div>
            <div class="form-group">
                <label for="password_confirmation">Confirmer le mot de passe</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <button class="btn" type="submit">Créer mon compte</button>
        </form>
        <p class="auth-link">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
    </div>
</section>
@endsection
