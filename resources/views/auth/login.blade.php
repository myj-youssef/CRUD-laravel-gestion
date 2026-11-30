@extends('layouts.app')

@section('title', 'Connexion')

@section('content')
<section class="auth-surface" aria-labelledby="login-title">
    <div class="auth-intro">
        <h1 id="login-title">Connexion</h1>
        <p class="subtitle">Accédez aux dossiers académiques et à leurs documents.</p>
    </div>
    <div class="auth-card">
        <form method="post" action="{{ route('login') }}" class="auth-form">
            @csrf
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <label class="checkbox-label">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Se souvenir de moi
            </label>
            <button class="btn" type="submit">Se connecter</button>
        </form>
        <p class="auth-link">Nouveau compte ? <a href="{{ route('register') }}">Créer un compte</a></p>
    </div>
</section>
@endsection
