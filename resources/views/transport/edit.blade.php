@extends('layouts.index')

@section('content')
    <section class="dossiers-overview transport-preview transport-detail" aria-labelledby="transport-edit-title">
        <header class="transport-detail-header">
            <div class="transport-detail-heading">
                <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">edit</span>
                <div>
                    <h1 id="transport-edit-title">Modifier la prestation</h1>
                    <p>{{ $transport->transporteur?->nom ?? 'Transporteur à renseigner' }} · {{ $voyage->nom }} · {{ $groupe->reference }}</p>
                </div>
            </div>
            <a class="button button-secondary" href="{{ route('transport.show', $transport) }}">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span> Retour à la prestation
            </a>
        </header>

        @include('transport.alerts')

        <div class="transport-edit-grid">
            @include('transport.form', ['estEdition' => true])

            <aside class="transport-block-body">
                <section class="transport-block transport-detail-card" aria-labelledby="transport-edit-navigation">
                    <div class="transport-detail-section-title">
                        <span class="material-symbols-rounded icon-accent-teal" aria-hidden="true">calendar_month</span>
                        <h2 id="transport-edit-navigation">Programme et devis</h2>
                    </div>
                    <nav class="transport-edit-navigation" aria-labelledby="transport-edit-navigation">
                        <a class="button button-secondary" href="{{ route('transport.show', $transport) }}#prestation-programme">
                            <span class="material-symbols-rounded" aria-hidden="true">calendar_month</span> Consulter le programme et les prix
                        </a>
                        <a class="button button-secondary" href="{{ route('transport.devis.edit', $transport) }}">
                            <span class="material-symbols-rounded" aria-hidden="true">receipt_long</span> Gérer les devis
                        </a>
                        <a class="button button-secondary" href="{{ route('transport.show', $transport) }}#prestation-tips">
                            <span class="material-symbols-rounded" aria-hidden="true">wallet</span> Gérer les pourboires
                        </a>
                    </nav>
                </section>

                @if ($transport->transporteur)
                    <section class="transport-block transport-detail-card" aria-labelledby="transport-edit-contact">
                        <div class="transport-detail-section-title">
                            <span class="material-symbols-rounded icon-accent-blue" aria-hidden="true">chat</span>
                            <h2 id="transport-edit-contact">Coordonnées de l’agence</h2>
                        </div>
                        <p>Ces coordonnées s’appliquent à toutes les prestations de {{ $transport->transporteur->nom }}.</p>
                        <form class="transport-block-body" method="POST" action="{{ route('transport.transporteur.update', $transport) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="retour" value="edition">
                            <label class="field">WhatsApp
                                <input name="whatsapp" type="tel" value="{{ old('whatsapp', $transport->transporteur->whatsapp) }}" maxlength="50">
                            </label>
                            <details @if ($errors->hasAny(['contact_nom', 'telephone', 'email'])) open @endif>
                                <summary>Autres coordonnées</summary>
                                <div class="transport-block-body">
                                    <label class="field">Nom du contact <input name="contact_nom" value="{{ old('contact_nom', $transport->transporteur->contact_nom) }}" maxlength="150"></label>
                                    <label class="field">Téléphone <input name="telephone" type="tel" value="{{ old('telephone', $transport->transporteur->telephone) }}" maxlength="50"></label>
                                    <label class="field">Email <input name="email" type="email" value="{{ old('email', $transport->transporteur->email) }}" maxlength="255"></label>
                                </div>
                            </details>
                            <div><button type="submit" class="button button-secondary">Enregistrer les coordonnées</button></div>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </section>
@endsection
