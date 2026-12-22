@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="profile-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Mon compte</p>
                <h1 id="profile-title">Profil utilisateur</h1>
                <p>{{ $user->roleLabel() }}</p>
            </div>
            <a href="{{ route('dashboard') }}" class="button button-secondary">Retour au tableau de bord</a>
        </header>

        @if (session('status') === 'profile-updated')
            <p class="voyages-flash" role="status">Les informations du profil ont été mises à jour.</p>
        @elseif (session('status') === 'password-updated')
            <p class="voyages-flash" role="status">Le mot de passe a été modifié.</p>
        @endif

        <section class="voyages-list-panel voyages-form-panel" aria-labelledby="profile-information-title">
            <div class="voyages-list-heading">
                <div>
                    <h2 id="profile-information-title">Informations personnelles</h2>
                    <p>Modifiez votre nom et votre adresse e-mail.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="voyages-form">
                @csrf
                @method('PUT')

                <div class="voyages-form-grid">
                    <div class="field">
                        <label for="name">Nom</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
                        @error('name', 'updateProfileInformation')<span class="voyages-field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email">
                        @error('email', 'updateProfileInformation')<span class="voyages-field-error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="voyages-form-actions">
                    <button type="submit" class="button button-primary">
                        <span class="material-symbols-rounded" aria-hidden="true">save</span>
                        Enregistrer le profil
                    </button>
                </div>
            </form>
        </section>

        <section class="voyages-list-panel voyages-form-panel" aria-labelledby="profile-password-title">
            <div class="voyages-list-heading">
                <div>
                    <h2 id="profile-password-title">Mot de passe</h2>
                    <p>Saisissez votre mot de passe actuel pour en choisir un nouveau.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.password.update') }}" class="voyages-form">
                @csrf
                @method('PUT')

                <div class="voyages-form-grid">
                    <div class="field">
                        <label for="current_password">Mot de passe actuel</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                        @error('current_password', 'updatePassword')<span class="voyages-field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="password">Nouveau mot de passe</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required>
                        @error('password', 'updatePassword')<span class="voyages-field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                </div>

                <div class="voyages-form-actions">
                    <button type="submit" class="button button-primary">
                        <span class="material-symbols-rounded" aria-hidden="true">lock_reset</span>
                        Modifier le mot de passe
                    </button>
                </div>
            </form>
        </section>
    </section>
@endsection
