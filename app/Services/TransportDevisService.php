<?php

namespace App\Services;

use App\Models\Transport;
use App\Models\TransportDevis;
use App\Models\TransportDevisExtra;
use App\Models\TransportEtape;
use App\Models\Transporteur;
use App\Models\TransportExtra;
use App\Models\TransportJour;
use App\Models\TransportLienPartage;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransportDevisService
{
    public function __construct(private ProgrammeGroupe $programmes) {}

    /** @return array<string, mixed> */
    public function formulaire(Transport $transport, ?string $typeDemande, ?TransportLienPartage $lien = null): array
    {
        $transport->loadMissing(['jours.etapes', 'jours.extras', 'extras', 'devis.jours', 'devis.extras']);
        $initialAccepte = $transport->devis->where('type_devis', 'initial')->contains('statut', 'accepte');
        $extrasOuverts = $transport->extras->where('statut', '!=', 'accepte')->keyBy('id');
        $type = $initialAccepte && ($typeDemande === 'complementaire' || ($typeDemande === null && $extrasOuverts->isNotEmpty()))
            ? 'complementaire'
            : 'initial';
        $versions = $transport->devis->where('type_devis', $type);
        $versionsDuLien = $versions->whereStrict('transport_lien_partage_id', $lien?->id);
        $brouillon = $versionsDuLien->firstWhere('statut', 'brouillon');
        $source = $brouillon ?? ($lien === null ? $versions->where('statut', '!=', 'brouillon')->first() : $versionsDuLien->first());
        $extras = $type === 'complementaire' || ! $initialAccepte ? $extrasOuverts : collect();
        $infosPrestataire = $source?->infos_prestataire ?? [];
        $programme = $this->programme($transport);
        $prixJours = $source?->jours->keyBy('transport_jour_id') ?? collect();

        if ($programme !== null && $source !== null) {
            foreach ($source->loadMissing('jours.jour')->jours as $ligne) {
                if ($ligne->jour->extra_seulement) {
                    continue;
                }

                $date = $ligne->jour->date->toDateString();

                if ($prixJours->get($date)?->prix === null) {
                    $prixJours->put($date, $ligne);
                }
            }
        }

        if ($lien === null && $type === 'initial') {
            $infosPrestataire += ['nom_societe' => $transport->transporteur?->nom] + $transport->only(['type_vehicule', 'modele_vehicule', 'annee_vehicule', 'capacite']);
        }

        return [
            'type' => $type, 'brouillon' => $brouillon, 'source' => $source,
            'prixJours' => $prixJours,
            'prixExtras' => $source?->extras->keyBy('transport_extra_id') ?? collect(),
            'extrasOuverts' => $extras, 'initialAccepte' => $initialAccepte,
            'mode' => $source?->mode_tarification ?? $transport->mode_tarification_prevu,
            'infosPrestataire' => $infosPrestataire,
            'programme' => $programme,
        ];
    }

    /** @param array<string, mixed> $data */
    public function enregistrer(Transport $transport, array $data, ?TransportLienPartage $lien = null, bool $saisieLimitee = false): TransportDevis
    {
        return DB::transaction(function () use ($transport, $data, $lien, $saisieLimitee): TransportDevis {
            $transport = Transport::query()->lockForUpdate()->findOrFail($transport->id);
            abort_unless($transport->disponible(), 404);

            if ($lien !== null) {
                abort_unless($transport->liens()->find($lien->id)?->estActif(), 404);
            }

            $type = $data['type_devis'];
            $etat = $this->formulaire($transport, $type, $lien);

            if ($etat['type'] !== $type) {
                throw ValidationException::withMessages(['type_devis' => 'Validez le devis initial avant de soumettre un devis complémentaire.']);
            }

            $brouillon = $etat['brouillon'];

            if (($data['brouillon_id'] ?? null) !== $brouillon?->id || (int) ($data['revision'] ?? 0) !== ($brouillon?->revision ?? 0)) {
                throw ValidationException::withMessages(['brouillon_id' => 'Le brouillon a changé. Revenez au devis pour charger sa dernière version.']);
            }

            $jours = $transport->jours->keyBy('id');
            $mode = $type === 'initial' ? ($data['mode_tarification'] ?? $etat['mode']) : $etat['mode'];
            $journalier = $type === 'initial' && $mode === 'journalier';
            $prixJours = $data['jours'] ?? [];
            $prixExtras = $saisieLimitee ? [] : ($data['extras'] ?? []);
            $extrasPermis = $etat['extrasOuverts'];

            if ($etat['programme'] !== null) {
                [$jours, $prixJours] = $type === 'initial'
                    ? $this->joursPourDevisProgramme($transport, $etat['programme'], $prixJours)
                    : [collect(), $prixJours];
            }

            $joursPermis = $saisieLimitee ? $jours->reject(fn (TransportJour $jour): bool => $jour->extra_seulement) : $jours;

            if (array_diff(array_keys($prixJours), $joursPermis->keys()->all()) !== []
                || array_diff(array_keys($prixExtras), $extrasPermis->keys()->all()) !== []) {
                throw ValidationException::withMessages(['jours' => 'Le circuit ou les extras ont changé. Rechargez la page avant de saisir le devis.']);
            }

            $soumettre = $data['action'] === 'soumettre';
            $propositions = [];

            foreach ($prixExtras as $id => $prixExtra) {
                if (! filled($prixExtra['prix'] ?? null)) {
                    continue;
                }

                if (! filled($prixExtra['devise'] ?? null)) {
                    throw ValidationException::withMessages(["extras.$id.devise" => 'Précisez la devise de cet EXTRA.']);
                }

                $propositions[$id] = ['prix_propose' => $prixExtra['prix'], 'devise' => $prixExtra['devise'], 'statut' => $soumettre ? 'propose' : 'brouillon'];
            }

            if ($type === 'complementaire' && $soumettre && $propositions === []) {
                throw ValidationException::withMessages(['extras' => 'Proposez un prix pour au moins un trajet EXTRA.']);
            }

            $devis = $brouillon ?? $transport->devis()->make([
                'type_devis' => $type,
                'transport_lien_partage_id' => $lien?->id,
                'version' => $transport->devis()->reorder()->max('version') + 1,
                'revision' => 0,
            ]);
            $infosPrestataire = $type === 'initial' ? ($data['infos_prestataire'] ?? $etat['infosPrestataire']) : [];
            $devis->fill([
                'mode_tarification' => $mode,
                'devise' => $transport->devise,
                'prix_forfait' => $type === 'initial' && $mode === 'forfait' ? ($data['prix_forfait'] ?? null) : null,
                'infos_prestataire' => array_filter($infosPrestataire, fn (mixed $valeur): bool => filled($valeur)) ?: null,
                'notes_generales' => $saisieLimitee ? $etat['source']?->notes_generales : ($data['notes_generales'] ?? null),
                'statut' => $soumettre ? 'soumis' : 'brouillon',
                'circuit_snapshot' => $soumettre ? $this->instantaneCircuit($transport) : null,
                'soumis_le' => $soumettre ? now() : null,
                'revision' => $devis->revision + 1,
            ])->save();
            $devis->jours()->delete();

            foreach ($jours as $id => $jour) {
                $devis->jours()->create([
                    'transport_jour_id' => $id,
                    'prix' => $journalier && ! $jour->extra_seulement ? ($prixJours[$id]['prix'] ?? null) : null,
                    'notes' => $saisieLimitee
                        ? ($etat['prixJours']->get($id) ?? $etat['prixJours']->get($jour->date->toDateString()))?->notes
                        : ($prixJours[$id]['notes'] ?? null),
                ]);
            }

            if (! $saisieLimitee) {
                $devis->extras()->delete();
            }

            foreach ($propositions as $id => $proposition) {
                $devis->extras()->create($proposition + ['transport_extra_id' => $id]);

                if ($soumettre) {
                    $extrasPermis->get($id)->update(['statut' => 'propose']);
                }
            }

            if (! $etat['initialAccepte'] && $soumettre) {
                $transport->update(['statut' => 'devis_soumis']);
            }

            return $devis;
        }, attempts: 3);
    }

    public function accepter(Transport $transport, TransportDevis $devis): void
    {
        DB::transaction(function () use ($transport, $devis): void {
            $transport = Transport::query()->lockForUpdate()->findOrFail($transport->id);
            abort_unless($transport->disponible(), 404);
            $devis = $transport->devis()->with('jours.jour')->findOrFail($devis->id);
            $devisPlusRecent = $transport->devis()->where('type_devis', 'initial')->where('statut', 'accepte')
                ->where('version', '>=', $devis->version)->exists();

            if ($devis->type_devis !== 'initial' || $devis->statut !== 'soumis' || $devisPlusRecent) {
                throw ValidationException::withMessages(['devis' => 'Cette version ne peut plus être validée.']);
            }

            $joursTarifes = $devis->jours->reject(fn ($ligne): bool => (bool) $ligne->jour->extra_seulement);
            $complet = $devis->mode_tarification === 'forfait'
                ? $devis->prix_forfait !== null
                : $joursTarifes->isNotEmpty() && $joursTarifes->every(fn ($ligne): bool => $ligne->prix !== null);

            if (! $complet) {
                throw ValidationException::withMessages(['devis' => 'Le devis est incomplet. Renseignez les prix manquants dans une nouvelle version.']);
            }

            $devis->update(['statut' => 'accepte', 'accepte_le' => now()]);
            $infosPrestataire = $devis->infos_prestataire ?? [];

            if (filled($infosPrestataire['nom_societe'] ?? null)) {
                $nom = $infosPrestataire['nom_societe'];
                $transporteur = Transporteur::withTrashed()->createOrFirst(['nom_normalise' => mb_strtolower($nom)], ['nom' => $nom]);

                if ($transporteur->trashed()) {
                    throw ValidationException::withMessages(['devis' => 'La société de ce devis est archivée. Renseignez un transporteur actif dans une nouvelle version.']);
                }

                $transport->transporteur()->associate($transporteur);
            }

            $transport->fill(Arr::only($infosPrestataire, ['type_vehicule', 'modele_vehicule', 'annee_vehicule', 'capacite']) + [
                'statut' => 'devis_accepte',
                'mode_tarification_prevu' => $devis->mode_tarification,
            ])->save();
        }, attempts: 3);
    }

    public function deciderExtra(Transport $transport, TransportDevisExtra $proposition, bool $accepter): void
    {
        DB::transaction(function () use ($transport, $proposition, $accepter): void {
            $transport = Transport::query()->lockForUpdate()->findOrFail($transport->id);
            abort_unless($transport->disponible(), 404);
            $extra = $transport->extras()->findOrFail($proposition->transport_extra_id);
            $proposition = $extra->propositions()->with('devis')->findOrFail($proposition->id);

            if ($proposition->statut !== 'propose' || $extra->statut === 'accepte'
                || $proposition->devis->transport_id !== $transport->id
                || ! in_array($proposition->devis->statut, ['soumis', 'accepte'], true)) {
                throw ValidationException::withMessages(['extra' => 'Cette proposition ne peut plus être validée.']);
            }

            $proposition->update(['statut' => $accepter ? 'accepte' : 'refuse']);

            if ($accepter) {
                $autres = $extra->propositions()->where('statut', 'propose')->get();
                $extra->propositions()->where('statut', 'propose')->update(['statut' => 'refuse']);
                $extra->update(['statut' => 'accepte']);

                foreach ($autres as $autre) {
                    $this->actualiserComplement($autre->devis);
                }
            } else {
                $extra->update(['statut' => $extra->propositions()->where('statut', 'propose')->exists() ? 'propose' : 'refuse']);
            }

            $this->actualiserComplement($proposition->devis);
        }, attempts: 3);
    }

    /** @return list<array{date: string, titre: ?string, trajet: ?string, trajets_extra: array<string, string>, numero: int}>|null */
    public function programme(Transport $transport): ?array
    {
        $transport->loadMissing('groupe.voyage');
        $groupe = $transport->groupe;

        if ($groupe === null || $groupe->voyage === null) {
            return null;
        }

        $jours = $this->programmes->calendrier($groupe, $groupe->voyage);

        if ($jours === []) {
            return null;
        }

        $debut = $transport->date_debut->toDateString();
        $fin = $transport->date_fin->toDateString();

        return array_values(array_filter($jours, fn (array $jour): bool => $jour['date'] >= $debut && $jour['date'] <= $fin));
    }

    /** @return list<array<string, mixed>> */
    public function circuit(Transport $transport): array
    {
        $programme = $this->programme($transport);

        if ($programme !== null) {
            $joursParDate = $this->joursNormauxParDate($transport);

            return array_map(fn (array $jour): array => [
                'id' => $jour['date'],
                'prix_id' => $joursParDate->get($jour['date'])?->id,
                'numero' => $jour['numero'],
                'date' => Carbon::parse($jour['date'])->format('d/m/Y'),
                'titre' => $jour['titre'],
                'notes' => $jour['trajet'],
                'extra_seulement' => false,
                'etapes' => [],
                'extras' => [],
                'source_programme' => true,
            ], $programme);
        }

        return $transport->loadMissing('jours.etapes', 'jours.extras')->jours->map(fn (TransportJour $jour): array => [
            'id' => $jour->id,
            'numero' => $jour->numero_jour,
            'date' => $jour->date->format('d/m/Y'),
            'titre' => $jour->titre,
            'notes' => $jour->notes,
            'extra_seulement' => (bool) $jour->extra_seulement,
            'etapes' => $jour->etapes->map(fn (TransportEtape $etape): array => [
                'nom' => $etape->nom_lieu, 'description' => $etape->description, 'horaire' => $etape->horaire ? substr($etape->horaire, 0, 5) : null,
            ])->all(),
            'extras' => $jour->extras->map(fn (TransportExtra $extra): array => [
                'id' => $extra->id, 'description' => $extra->description, 'date' => $extra->date->format('d/m/Y'), 'itineraire' => $extra->itineraire,
            ])->all(),
        ])->all();
    }

    /** @return Collection<string, TransportJour> */
    private function joursNormauxParDate(Transport $transport): Collection
    {
        return $transport->loadMissing('jours')->jours
            ->reject(fn (TransportJour $jour): bool => (bool) $jour->extra_seulement)
            ->sortBy([['ordre', 'asc'], ['id', 'asc']])
            ->unique(fn (TransportJour $jour): string => $jour->date->toDateString())
            ->keyBy(fn (TransportJour $jour): string => $jour->date->toDateString());
    }

    /**
     * @param  list<array{date: string, titre: ?string, trajet: ?string, trajets_extra: array<string, string>, numero: int}>  $programme
     * @param  array<string, array{prix?: mixed, notes?: mixed}>  $prixJours
     * @return array{Collection<string, TransportJour>, array<string, array{prix?: mixed, notes?: mixed}>}
     */
    private function joursPourDevisProgramme(Transport $transport, array $programme, array $prixJours): array
    {
        $dates = array_column($programme, null, 'date');
        $joursParDate = $this->joursNormauxParDate($transport);
        $joursParId = $joursParDate->keyBy('id');
        $prixParDate = [];

        foreach ($prixJours as $cle => $prix) {
            $date = $joursParId->get($cle)?->date->toDateString() ?? $cle;

            if (! isset($dates[$date]) || array_key_exists($date, $prixParDate)) {
                throw ValidationException::withMessages(['jours' => 'Les journées du programme ont changé. Rechargez la page avant de saisir le devis.']);
            }

            $prixParDate[$date] = $prix;
        }

        $jours = collect();
        $prixParId = [];

        foreach ($dates as $date => $jourProgramme) {
            $jour = $joursParDate->get($date);

            if ($jour === null) {
                $jour = $transport->jours()->create([
                    'date' => $date,
                    'numero_jour' => $jourProgramme['numero'],
                    'ordre' => $jourProgramme['numero'],
                    'extra_seulement' => false,
                ]);
                $transport->jours->push($jour);
            }

            $jours->put($jour->id, $jour);
            $prixParId[$jour->id] = $prixParDate[$date] ?? [];
        }

        return [$jours, $prixParId];
    }

    /** @return list<array<string, mixed>> */
    private function instantaneCircuit(Transport $transport): array
    {
        return array_map(fn (array $jour): array => ['id' => $jour['prix_id'] ?? $jour['id']] + $jour, $this->circuit($transport));
    }

    private function actualiserComplement(TransportDevis $devis): void
    {
        if ($devis->type_devis !== 'complementaire' || $devis->statut !== 'soumis'
            || $devis->extras()->where('statut', 'propose')->exists()) {
            return;
        }

        $accepte = $devis->extras()->where('statut', 'accepte')->exists();
        $devis->update(['statut' => $accepte ? 'accepte' : 'refuse', 'accepte_le' => $accepte ? now() : null]);
    }
}
