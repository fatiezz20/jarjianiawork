@extends('layouts.index')

@section('content')
    @php
        $joursExistants = $transport->jours->map(fn ($jour) => [
            'id' => $jour->id, 'titre' => $jour->titre, 'date' => $jour->date->format('Y-m-d'),
            'notes' => $jour->notes, 'extra_seulement' => $jour->extra_seulement,
            'prix' => $etat['prixJours']->get($jour->id)?->prix,
            'etapes' => $jour->etapes->map(fn ($etape) => [
                'nom_lieu' => $etape->nom_lieu, 'description' => $etape->description,
                'horaire' => $etape->horaire ? substr($etape->horaire, 0, 5) : null,
            ])->all(),
        ])->all();
        $joursSaisis = old('jours', $joursExistants);
        $configurationCircuit = [
            'jours' => is_array($joursSaisis) ? $joursSaisis : $joursExistants,
            'dateDebut' => $transport->date_debut->format('Y-m-d'),
            'mode' => $etat['mode'],
            'devise' => $transport->devise,
            'prixForfait' => old('prix_forfait', $etat['source']?->prix_forfait),
        ];
    @endphp
    <script src="{{ asset('transport.js') }}"></script>
    <section class="dossiers-overview transport-preview" aria-labelledby="transport-circuit-title">
        <header class="dossiers-heading">
            <div>
                <h1 id="transport-circuit-title">{{ $transport->jours->isEmpty() ? 'Ajouter un circuit' : 'Modifier le circuit' }}</h1>
                <p>{{ $transport->transporteur?->nom ?? 'Transporteur à renseigner' }} · {{ $transport->groupe->reference }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="button button-secondary" href="{{ route('transport.show', $transport) }}">Retour à la prestation</a>
                <a class="button button-secondary" href="{{ route('transport.circuit.pdf', $transport) }}">PDF sans prix</a>
            </div>
        </header>
        @include('transport.alerts')

        <form method="POST" class="grid gap-4" action="{{ route('transport.circuit.update', $transport) }}"
            x-data="transportCircuit(@js($configurationCircuit))" @submit="$refs.jours.value = donnees()">
            @csrf
            @method('PUT')
            <input type="hidden" name="jours_json" x-ref="jours">
            <input type="hidden" name="brouillon_id" value="{{ $etat['brouillon']?->id }}">
            <input type="hidden" name="revision" value="{{ $etat['brouillon']?->revision ?? 0 }}">

            <template x-for="(jour, jourIndex) in jours" :key="jour.cle">
                <fieldset class="transport-block">
                    <legend x-text="'Jour ' + (jourIndex + 1)"></legend>
                    <div class="transport-selects">
                        <label class="field">Date <input type="date" x-model="jour.date" required></label>
                        <label class="field">Titre <input x-model="jour.titre" maxlength="150"></label>
                        <template x-if="mode === 'journalier' && !jour.extra_seulement">
                            <label class="field">Prix journalier ({{ $transport->devise }}) <input type="number" min="0" step="0.0001" x-model="jour.prix"></label>
                        </template>
                    </div>
                    <label class="field">Notes pour le circuit <textarea x-model="jour.notes" rows="2" maxlength="4000"></textarea></label>
                    <template x-for="(etape, etapeIndex) in jour.etapes" :key="etape.cle">
                        <div class="transport-block">
                            <h3 x-text="'Étape ' + (etapeIndex + 1)"></h3>
                            <div class="transport-selects">
                                <label class="field">Lieu <input x-model="etape.nom_lieu" maxlength="200" required></label>
                                <label class="field">Heure <input type="time" x-model="etape.horaire"></label>
                            </div>
                            <label class="field">Description <textarea x-model="etape.description" rows="2" maxlength="2000"></textarea></label>
                            <div class="flex flex-wrap gap-2">
                                <button class="button button-secondary" type="button" :disabled="etapeIndex === 0" @click="deplacer(jour.etapes, etapeIndex, -1)">Monter</button>
                                <button class="button button-secondary" type="button" :disabled="etapeIndex === jour.etapes.length - 1" @click="deplacer(jour.etapes, etapeIndex, 1)">Descendre</button>
                                <button class="button button-secondary transport-delete" type="button" @click="jour.etapes.splice(etapeIndex, 1)">Retirer l’étape</button>
                            </div>
                        </div>
                    </template>
                    <div class="flex flex-wrap gap-2">
                        <button class="button button-secondary" type="button" :disabled="jour.etapes.length >= 60" @click="ajouterEtape(jour)">+ Ajouter un lieu</button>
                        <button class="button button-secondary" type="button" :disabled="jourIndex === 0" @click="deplacer(jours, jourIndex, -1)">Monter le jour</button>
                        <button class="button button-secondary" type="button" :disabled="jourIndex === jours.length - 1" @click="deplacer(jours, jourIndex, 1)">Descendre le jour</button>
                        <button class="button button-secondary transport-delete" type="button" :disabled="jours.length === 1" @click="jours.splice(jourIndex, 1)">Retirer le jour</button>
                    </div>
                </fieldset>
            </template>

            <div class="transport-block">
                @if ($etat['mode'] === 'forfait')
                    <label class="field">Prix forfaitaire ({{ $transport->devise }})
                        <input type="number" name="prix_forfait" min="0" step="0.0001" x-model="prixForfait">
                    </label>
                @endif
                <output role="status" x-text="total()"></output>
                <label><input type="checkbox" name="enregistrer_prix" value="1" @checked(old('enregistrer_prix'))> Enregistrer les prix en brouillon de devis</label>
            </div>

            <div class="flex flex-wrap gap-2">
                <button class="button button-secondary" type="button" :disabled="jours.length >= 100" @click="ajouterJour()">+ Ajouter une journée</button>
                <button class="button button-primary" type="submit">Enregistrer le circuit</button>
            </div>
        </form>

        <section class="transport-block" aria-label="Trajets supplémentaires">
            <h2>Trajets supplémentaires</h2>
            @foreach ($transport->jours as $jour)
                <div class="transport-block">
                    <h3>Jour {{ $jour->numero_jour }} · {{ $jour->date->format('d/m/Y') }}</h3>
                    @foreach ($jour->extras as $extra)
                        <p>EXTRA · {{ $extra->description }} · {{ \App\Models\TransportExtra::STATUTS[$extra->statut] }}</p>
                    @endforeach
                    @include('transport.extra-fields', ['jour' => $jour])
                </div>
            @endforeach
            @include('transport.extra-fields', ['jour' => null])
        </section>
    </section>
@endsection
