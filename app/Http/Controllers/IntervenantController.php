<?php

namespace App\Http\Controllers;

use App\Http\Requests\IntervenantRequest;
use App\Models\Groupe;
use App\Models\Intervenant;
use App\Models\Transport;
use App\Models\Voyage;
use App\Services\ProgrammeGroupe;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IntervenantController extends Controller
{
    public function __construct(private ProgrammeGroupe $programmes) {}

    public function index(Request $request): View
    {
        $user = auth()->user();
        $voyages = Voyage::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')->orderBy('id')->get(['id', 'nom']);
        $voyageDemande = $request->query('voyage_id');
        $voyage = is_string($voyageDemande) ? $voyages->find($voyageDemande) : null;
        $groupes = $voyage?->groupes()->orderBy('nom')->orderBy('id')->get(['id', 'nom']) ?? collect();
        $groupeDemande = $request->query('groupe_id');
        $groupe = is_string($groupeDemande) ? $groupes->firstWhere('id', $groupeDemande) : null;
        $voyageId = $voyage?->id;
        $groupeId = $groupe?->id;
        $filtres = array_filter(['voyage_id' => $voyageId, 'groupe_id' => $groupeId]);

        $intervenants = Intervenant::query()
            ->whereHas('groupe.voyage')
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('groupe.voyage',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->when($voyageId, fn (Builder $query) => $query->whereHas('groupe', fn (Builder $groupes) => $groupes->where('voyage_id', $voyageId)))
            ->when($groupeId, fn (Builder $query) => $query->where('groupe_id', $groupeId))
            ->with('groupe:id,nom')
            ->orderByDesc('date_debut')->orderBy('nom')->orderBy('id')
            ->paginate(10)->appends($filtres);

        return view('intervenants.index', compact('intervenants', 'voyages', 'groupes', 'voyageId', 'groupeId', 'filtres'));
    }

    public function create(Request $request): View
    {
        return $this->formulaire($request, new Intervenant);
    }

    public function store(IntervenantRequest $request): RedirectResponse
    {
        $intervenant = $this->enregistrer($request);

        return to_route('intervenants.show', $intervenant)->with('success', 'L’intervenant a été enregistré.');
    }

    public function show(Intervenant $intervenant): View
    {
        $intervenant->load(['groupe.voyage', 'transport.transporteur', 'transport.zones']);
        abort_if($intervenant->groupe?->voyage === null, 404);
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $user->canAccessDestination((string) $intervenant->groupe->voyage->destination_id)) {
            abort(404);
        }

        return view('intervenants.show', compact('intervenant'));
    }

    public function edit(Request $request, Intervenant $intervenant): View
    {
        $intervenant->load('groupe.voyage');
        abort_if($intervenant->groupe?->voyage === null, 404);

        return $this->formulaire($request, $intervenant);
    }

    public function update(IntervenantRequest $request, Intervenant $intervenant): RedirectResponse
    {
        $intervenant = $this->enregistrer($request, $intervenant);

        return to_route('intervenants.show', $intervenant)->with('success', 'L’intervenant a été modifié.');
    }

    private function formulaire(Request $request, Intervenant $intervenant): View
    {
        $voyages = Voyage::query()->whereHas('groupes')
            ->with(['groupes' => fn (HasMany $groupes) => $groupes->select(
                'id', 'voyage_id', 'nom', 'date_depart', 'date_retour', 'programme_date_debut',
                'programme_date_fin', 'programme_titre', 'programme_jours',
            )->orderBy('nom')->orderBy('id')])
            ->orderBy('nom')->orderBy('id')->get(['id', 'nom', 'programme_jours']);
        $groupesParVoyage = $voyages->mapWithKeys(fn (Voyage $voyage): array => [
            $voyage->id => $voyage->groupes->map(fn (Groupe $groupe): array => ['id' => $groupe->id, 'nom' => $groupe->nom])->all(),
        ])->all();
        $transportsParGroupe = Transport::query()
            ->whereIn('groupe_id', $voyages->flatMap(fn (Voyage $voyage) => $voyage->groupes->modelKeys()))
            ->with(['transporteur:id,nom', 'zones:id,transport_id,pays,ville,ordre'])
            ->orderBy('date_debut')->orderBy('id')->get(['id', 'groupe_id', 'transporteur_id', 'devise'])
            ->groupBy('groupe_id')->map(fn (Collection $transports): array => $transports->map($this->optionTransport(...))->all())->all();

        $voyageDemande = $request->query('voyage_id');
        $groupeDemande = $request->query('groupe_id');
        $voyageId = $intervenant->exists ? $intervenant->groupe->voyage_id : (is_string($voyageDemande) ? $voyageDemande : null);
        $groupeId = $intervenant->groupe_id ?? (is_string($groupeDemande) ? $groupeDemande : null);
        $programmesParGroupe = [];

        foreach ($voyages as $voyage) {
            foreach ($voyage->groupes as $groupe) {
                $programmesParGroupe[$groupe->id] = $this->programmeDuGroupe($groupe, $voyage);
            }
        }

        return view('intervenants.form', compact('intervenant', 'voyages', 'groupesParVoyage', 'transportsParGroupe', 'programmesParGroupe', 'voyageId', 'groupeId'));
    }

    /** @return array{id: string, libelle: string, devise: string} */
    private function optionTransport(Transport $transport): array
    {
        $depart = $transport->zones->first();
        $nom = $transport->transporteur?->nom ?? 'Transporteur à renseigner';
        $zone = $depart?->ville ?: $depart?->pays;

        return [
            'id' => $transport->id,
            'libelle' => $zone ? $nom.' — '.$zone : $nom,
            'devise' => $transport->devise,
        ];
    }

    private function enregistrer(IntervenantRequest $request, ?Intervenant $intervenant = null): Intervenant
    {
        $donnees = $request->donnees();

        return DB::transaction(function () use ($donnees, $intervenant): Intervenant {
            $voyage = Voyage::query()->lockForUpdate()->find($donnees['voyage_id']);
            $groupe = $voyage?->groupes()->lockForUpdate()->find($donnees['groupe_id']);

            if ($groupe === null) {
                throw ValidationException::withMessages(['groupe_id' => 'Ce groupe n’est plus disponible pour ce voyage.']);
            }

            if ($donnees['transport_id'] !== null && $groupe->transports()->lockForUpdate()->find($donnees['transport_id'], ['id']) === null) {
                throw ValidationException::withMessages(['transport_id' => 'Ce transport n’est plus disponible pour ce groupe.']);
            }

            $fiche = $intervenant === null ? new Intervenant : Intervenant::query()
                ->whereHas('groupe.voyage')->lockForUpdate()->findOrFail($intervenant->id);
            $fiche->fill($this->attributsAvecTarifs($fiche, $groupe, $voyage, $donnees));
            $fiche->save();

            return $fiche;
        }, attempts: 3);
    }

    /** @return list<array{date: string, titre: ?string, trajet: ?string, description: ?string, trajets_extra: array<string, string>, numero: int}> */
    private function programmeDuGroupe(Groupe $groupe, Voyage $voyage): array
    {
        $programme = $this->programmes->calendrier($groupe, $voyage);
        $jours = $this->programmes->joursParDate($groupe->programme_jours ?? $voyage->programme_jours ?? [], $groupe->dateProgramme());

        return array_map(fn (array $jour): array => $jour + ['description' => $jours[$jour['date']]['description'] ?? null], $programme);
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>
     */
    private function attributsAvecTarifs(Intervenant $fiche, Groupe $groupe, Voyage $voyage, array $donnees): array
    {
        $attributs = Arr::except($donnees, ['voyage_id', 'prix_programme', 'tarification_programme']) + ['tarifs_programme' => null];

        if ($donnees['mode_tarification'] !== 'journalier') {
            return $attributs;
        }

        $saisies = $donnees['prix_programme'] ?? null;
        $dateCouverte = fn (array $jour): bool => $jour['date'] >= $donnees['date_debut'] && $jour['date'] <= $donnees['date_fin'];

        if (empty($donnees['tarification_programme']) && $saisies === null) {
            if ($fiche->groupe_id === $groupe->id && $fiche->tarifs_programme !== null && $donnees['prix'] === null) {
                $jours = array_values(array_filter($fiche->tarifs_programme, $dateCouverte));

                return array_replace($attributs, ['tarifs_programme' => $jours, 'nombre_jours' => count($jours), 'devise' => $fiche->devise]);
            }

            return $attributs;
        }

        $programme = $this->programmeDuGroupe($groupe, $voyage);
        $jours = array_column(array_filter($programme, $dateCouverte), null, 'date');
        $saisies ??= [];

        if ($programme === [] || array_diff_key($saisies, $jours) !== []) {
            throw ValidationException::withMessages(['prix_programme' => 'Sélectionnez les journées du programme comprises dans la période de l’intervenant.']);
        }

        $tarifs = [];
        $montantsSaisis = false;
        $montant = fn (mixed $prix): ?string => filled($prix) ? (string) $prix : null;

        foreach ($jours as $date => $jour) {
            $saisie = $saisies[$date] ?? [];
            $prixExtras = $saisie['extras'] ?? [];

            if (array_diff_key($prixExtras, $jour['trajets_extra']) !== []) {
                throw ValidationException::withMessages(["prix_programme.$date.extras" => 'Une visite extra ne fait plus partie du programme de cette journée.']);
            }

            foreach ($jour['trajets_extra'] as $cle => $trajet) {
                $prixExtra = $montant($prixExtras[$cle] ?? null);
                $jour['trajets_extra'][$cle] = ['trajet' => $trajet, 'prix' => $prixExtra];
                $montantsSaisis = $montantsSaisis || $prixExtra !== null;
            }

            $jour['prix'] = $montant($saisie['prix'] ?? null);
            $montantsSaisis = $montantsSaisis || $jour['prix'] !== null;
            $tarifs[] = $jour;
        }

        if (! $montantsSaisis && $fiche->groupe_id === $groupe->id && $fiche->mode_tarification === 'journalier'
            && $fiche->tarifs_programme === null && $fiche->prix !== null) {
            return array_replace($attributs, [
                'prix' => $fiche->prix,
                'devise' => $fiche->devise,
                'nombre_jours' => min($fiche->nombre_jours ?? $donnees['nombre_jours'], $donnees['nombre_jours']),
            ]);
        }

        return array_replace($attributs, ['tarifs_programme' => $tarifs, 'prix' => null, 'nombre_jours' => count($tarifs)]);
    }
}
