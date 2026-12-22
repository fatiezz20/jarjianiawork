@extends('layouts.index')

@section('content')
    <section class="dossiers-overview" aria-labelledby="users-title">
        <header class="dossiers-heading">
            <div>
                <p class="eyebrow">Paramètres</p>
                <h1 id="users-title">Utilisateurs</h1>
                <p>Créez les comptes et définissez les destinations accessibles aux Destination Managers.</p>
            </div>
            <a href="{{ route('settings.users.create') }}" class="button button-primary">
                <span class="material-symbols-rounded" aria-hidden="true">person_add</span>
                Ajouter un utilisateur
            </a>
        </header>

        @if (session('success'))
            <p class="voyages-flash" role="status">{{ session('success') }}</p>
        @endif

        <div class="voyages-table-wrap" tabindex="0" role="region" aria-label="Liste des utilisateurs">
            <table class="voyages-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Destinations</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="voyages-name">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->roleLabel() }}</td>
                            <td>
                                @if ($user->isAdmin())
                                    Toutes les destinations
                                @elseif ($user->destination_ids)
                                    {{ collect($user->destination_ids)->map(fn (string $id): string => $destinations->firstWhere('id', $id)?->nom ?? $id)->join(', ') }}
                                @else
                                    Aucune destination
                                @endif
                            </td>
                            <td>
                                <span class="voyages-status">{{ $user->is_active ? 'Actif' : 'Inactif' }}</span>
                            </td>
                            <td>
                                <div class="voyages-row-actions">
                                    <a href="{{ route('settings.users.edit', $user) }}" class="voyage-action voyage-action-edit" aria-label="Modifier {{ $user->name }}" title="Modifier">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </a>
                                    @if (auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('settings.users.destroy', $user) }}" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="voyage-action voyage-action-delete" aria-label="Supprimer {{ $user->name }}" title="Supprimer">
                                                <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="voyages-empty-state">
                                    <strong>Aucun utilisateur enregistré</strong>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
