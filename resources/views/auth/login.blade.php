<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — Jarjinia Workspace</title>
    <link rel="stylesheet" href="{{ asset('workspace.css') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card" aria-labelledby="login-title">
            <div class="auth-brand">
                <span class="auth-brand-mark">JWS</span>
                <div>
                    <strong>Jarjinia Workspace</strong>
                    <span>Gestion des voyages</span>
                </div>
            </div>

            <div class="auth-heading">
                <p class="eyebrow">Connexion</p>
                <h1 id="login-title">Accédez à votre espace</h1>
                <p>Utilisez votre adresse professionnelle et votre mot de passe.</p>
            </div>

            @if ($errors->any())
                <div class="auth-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <span>{{ $error }}</span>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf
                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                </div>

                <div class="field">
                    <label for="password">Mot de passe</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>

                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1">
                    Se souvenir de moi
                </label>

                <button type="submit" class="button button-primary auth-submit">
                    <span class="material-symbols-rounded" aria-hidden="true">login</span>
                    Se connecter
                </button>
            </form>
        </section>
    </main>
</body>
</html>
