@extends('layout')
@section('title', 'Connexion')
@section('content')
    <section class="panel login">
        <h1>Connexion</h1>
        <p class="muted">Accédez à l’annuaire des dossiers académiques.</p>
        <form method="post" action="{{ route('login') }}" class="stack">
            @csrf
            <label>Adresse e-mail
                <input type="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}" autocomplete="username" required autofocus>
            </label>
            @error('email') <p class="error" role="alert">{{ $message }}</p> @enderror
            <label>Mot de passe
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            @error('password') <p class="error" role="alert">{{ $message }}</p> @enderror
            <button class="button primary">Se connecter</button>
        </form>
    </section>
@endsection
