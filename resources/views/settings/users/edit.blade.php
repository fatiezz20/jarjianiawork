@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="user-edit-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Paramètres</p>
                <h1 id="user-edit-title">Modifier l’utilisateur</h1>
                <p>{{ $user->name }} · {{ $user->email }}</p>
            </div>
            <a href="{{ route('settings.users.index') }}" class="button button-secondary">Retour</a>
        </header>

        @include('settings.users.form', [
            'action' => route('settings.users.update', $user),
            'method' => 'PUT',
            'submitLabel' => 'Enregistrer les modifications',
            'user' => $user,
            'destinations' => $destinations,
        ])
    </section>
@endsection
