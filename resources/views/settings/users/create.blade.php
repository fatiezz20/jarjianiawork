@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="user-create-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Paramètres</p>
                <h1 id="user-create-title">Ajouter un utilisateur</h1>
            </div>
            <a href="{{ route('settings.users.index') }}" class="button button-secondary">Retour</a>
        </header>

        @include('settings.users.form', [
            'action' => route('settings.users.store'),
            'method' => 'POST',
            'submitLabel' => 'Ajouter l’utilisateur',
            'user' => $user,
            'destinations' => $destinations,
        ])
    </section>
@endsection
