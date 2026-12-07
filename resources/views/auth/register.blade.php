<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte - Agenda</title>
    <link rel="stylesheet" href="{{ asset('css/events.css') }}">
</head>
<body>
<main class="app-content">
    <h1>Créer un compte</h1>
    <x-form-errors />
    <form action="{{ route('register') }}" method="POST">
        @csrf
        <label for="name">Nom</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" autofocus>
        @error('name')<p class="form-error">{{ $message }}</p>@enderror
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
        @error('email')<p class="form-error">{{ $message }}</p>@enderror
        <label for="password">Mot de passe</label>
        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
        @error('password')<p class="form-error">{{ $message }}</p>@enderror
        <label for="password_confirmation">Confirmer le mot de passe</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
        <button type="submit">S'inscrire</button>
    </form>
    <a href="{{ route('login') }}">J'ai déjà un compte</a>
</main>
</body>
</html>
