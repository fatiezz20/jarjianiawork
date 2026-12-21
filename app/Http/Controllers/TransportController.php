<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransportRequest;
use App\Models\Groupe;
use App\Models\Transport;
use App\Models\Transporteur;
use App\Models\Voyage;
use App\Services\ProgrammeGroupe;
use App\Services\TransportCouts;
use App\Services\TransportDevisService;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransportController extends Controller
{
    public function __construct(private TransportCouts $couts, private ProgrammeGroupe $programme) {}

    public function index(Request $request): View
    {
        [$voyages, $voyage, $groupe] = $this->selection($request);
        $lignes = $groupe === null ? [] : $this->couts->parPays($this->transportsDuGroupe($groupe));

        return view('transport.index', compact('voyages', 'voyage', 'groupe', 'lignes'));
    }

    public function create(Request $request): View
    {
        [$voyages, $voyage, $groupe] = $this->selection($request, tousLesGroupes: true);
        $transporteurs = Transporteur::query()->orderBy('nom')->get();
        $programmesGroupes = [];

        foreach ($voyages as $optionVoyage) {
            foreach ($optionVoyage->groupes as $optionGroupe) {
                $programmesGroupes[$optionGroupe->id] = $this->programme->calendrier($optionGroupe, $optionVoyage);
            }
        }

        return view('transport.create', compact('voyages', 'voyage', 'groupe', 'transporteurs', 'programmesGroupes'));
    }

    public function store(TransportRequest $request, TransportDevisService $devis): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $devis): void {
            $groupe = Groupe::query()->where('voyage_id', $data['voyage_id'])->whereHas('voyage')
                ->lockForUpdate()->findOrFail($data['groupe_id']);
            $programme = $this->programme->calendrier($groupe);

            foreach ($data['prestations'] as $index => $prestation) {
                $transport = $groupe->transports()->make();
                $this->enregistrerPrestation($transport, $prestation, $index);
                $this->enregistrerPrixTrajetsExtra($transport, $programme, $prestation['prix_trajets_extra'] ?? [], "prestations.$index.prix_trajets_extra");

                $tarifs = $programme === []
                    ? $this->initialiserCircuit($transport, $prestation['jours'] ?? [], completerDates: ! isset($prestation['nombre_jours']))
                    : $this->tarifsProgramme($prestation, $programme, $index);
                if ($tarifs['extras'] !== [] || filled($prestation['prix_forfait'] ?? null) || collect($tarifs['jours'])->contains(fn (array $jour): bool => filled($jour['prix']))) {
                    $devis->enregistrer($transport, [
                        'type_devis' => 'initial', 'action' => 'brouillon',
                        'prix_forfait' => $prestation['prix_forfait'] ?? null,
                    ] + $tarifs);
                }

                if (filled($prestation['pourboire'] ?? null)) {
                    $transport->tips()->create(['montant' => $prestation['pourboire'], 'devise' => $transport->devise]);
                }
            }
        }, attempts: 3);

        return to_route('transport.index', Arr::only($data, ['voyage_id', 'groupe_id']))
            ->with('success', 'Les prestations de transport ont été enregistrées.');
    }

    /**
     * @param  list<array{date: string, titre?: ?string, notes?: ?string, prix?: string|int|float|null, etapes?: ?list<array{nom_lieu: string}>, extras?: ?list<array{description: string, prix?: string|int|float|null}>}>  $jours
     * @return array{jours: array<string, array{prix: string|int|float|null}>, extras: array<string, array{prix: string|int|float, devise: string}>}
     */
    private function initialiserCircuit(Transport $transport, array $jours, bool $completerDates): array
    {
        if ($jours === []) {
            return ['jours' => [], 'extras' => []];
        }

        $joursParDate = array_column($jours, null, 'date');
        if ($completerDates) {
            $dates = new DatePeriod(
                new DateTimeImmutable($transport->date_debut->toDateString()),
                new DateInterval('P1D'),
                new DateTimeImmutable($transport->date_fin->toDateString()),
                DatePeriod::INCLUDE_END_DATE,
            );

            foreach ($dates as $date) {
                $joursParDate[$date->format('Y-m-d')] ??= [];
            }
        }

        ksort($joursParDate);
        $prixJours = [];
        $prixExtras = [];

        foreach ($joursParDate as $date => $jourSaisi) {
            $numero = count($prixJours) + 1;
            $jour = $transport->jours()->create([
                'date' => $date, 'numero_jour' => $numero, 'ordre' => $numero,
                'titre' => $jourSaisi['titre'] ?? null, 'notes' => $jourSaisi['notes'] ?? null,
            ]);

            foreach ($jourSaisi['etapes'] ?? [] as $index => $etape) {
                $jour->etapes()->create(['nom_lieu' => $etape['nom_lieu'], 'ordre' => $index + 1]);
            }

            foreach ($jourSaisi['extras'] ?? [] as $extraSaisi) {
                $extra = $jour->extras()->create([
                    'transport_id' => $transport->id,
                    'date' => $jour->date,
                    'description' => $extraSaisi['description'],
                    'statut' => 'en_attente',
                ]);

                if (filled($extraSaisi['prix'] ?? null)) {
                    $prixExtras[$extra->id] = ['prix' => $extraSaisi['prix'], 'devise' => $transport->devise];
                }
            }

            $prixJours[$jour->id] = ['prix' => $jourSaisi['prix'] ?? null];
        }

        return ['jours' => $prixJours, 'extras' => $prixExtras];
    }

    public function show(Request $request, Transport $transport, TransportDevisService $devis): Response
    {
        $transport->load([
            'groupe.voyage', 'transporteur', 'zones', 'jours.etapes', 'jours.extras',
            'devis.jours', 'extras.propositions.devis', 'tips', 'liens',
        ]);
        abort_unless($transport->disponible(), 404);
        $this->ensureDestinationScope($transport->groupe);

        $lienChiffre = $request->session()->pull('lien_transport');
        $cout = $this->couts->prestation($transport);
        $etatTarifs = $devis->formulaire($transport, 'initial');
        $circuit = $devis->circuit($transport);
        $prixParJour = $etatTarifs['source'] === null
            ? ($cout['devis_initial']?->jours->pluck('prix', 'transport_jour_id') ?? collect())
            : $etatTarifs['prixJours']->map->prix;

        return response()->view('transport.show', [
            'transport' => $transport,
            'cout' => $cout,
            'modeTarification' => $etatTarifs['mode'],
            'prixParJour' => $prixParJour,
            'etatTarifs' => $etatTarifs,
            'circuit' => $circuit,
            'programmeAutomatique' => $etatTarifs['programme'] !== null,
            'extrasParId' => $transport->extras->keyBy('id'),
            'urlPartage' => $lienChiffre ? Crypt::decryptString($lienChiffre) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function updatePrix(Request $request, Transport $transport, TransportDevisService $devis): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);

        $data = $request->validate([
            'brouillon_id' => ['nullable', 'uuid'],
            'revision' => ['nullable', 'integer', 'min:0'],
            'jours' => ['required_without:prix_trajets_extra', 'array', 'max:100'],
            'jours.*' => ['array:prix'],
            'jours.*.prix' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,4})?$/D'],
            'prix_trajets_extra' => ['required_without:jours', 'array'],
            'prix_trajets_extra.*' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,4})?$/D'],
        ]);

        DB::transaction(function () use ($transport, $devis, $data): void {
            $transport = Transport::query()->lockForUpdate()->findOrFail($transport->id);
            abort_unless($transport->disponible(), 404);
            $etat = $devis->formulaire($transport, 'initial');
            $this->enregistrerPrixTrajetsExtra($transport, $etat['programme'] ?? [], $data['prix_trajets_extra'] ?? [], 'prix_trajets_extra');

            if (empty($data['jours'])) {
                return;
            }

            if ($etat['mode'] !== 'journalier') {
                throw ValidationException::withMessages(['jours' => 'Sélectionnez le mode Prix par jour dans le devis.']);
            }

            foreach ($devis->circuit($transport) as $jour) {
                $id = $jour['id'];
                $prixId = $jour['prix_id'] ?? $id;
                $prix = ($etat['prixJours']->get($id) ?? $etat['prixJours']->get($prixId))?->prix;

                if (! $jour['extra_seulement'] && $prix !== null && ! array_key_exists($id, $data['jours']) && ! array_key_exists($prixId, $data['jours'])) {
                    $data['jours'][$id] = ['prix' => $prix];
                }
            }

            $devis->enregistrer($transport, $data + ['type_devis' => 'initial', 'action' => 'brouillon'], saisieLimitee: true);
        }, attempts: 3);

        return to_route('transport.show', $transport)->with('success', 'Les prix de transport ont été enregistrés.');
    }

    public function edit(Transport $transport): View
    {
        $transport->load(['groupe.voyage', 'transporteur', 'zones']);
        abort_unless($transport->disponible(), 404);

        return view('transport.edit', [
            'transport' => $transport, 'groupe' => $transport->groupe, 'voyage' => $transport->groupe->voyage,
            'transporteurs' => Transporteur::query()->orderBy('nom')->get(),
            'tarificationVerrouillee' => $transport->devis()->exists(),
            'deviseVerrouillee' => filled($transport->prix_trajets_extra),
        ]);
    }

    public function update(TransportRequest $request, Transport $transport): RedirectResponse
    {
        $data = $request->validated();
        abort_unless($transport->groupe_id === $data['groupe_id'] && count($data['prestations']) === 1, 404);
        abort_unless($transport->disponible(), 404);

        DB::transaction(function () use ($data, $transport): void {
            $transport = Transport::query()->lockForUpdate()->findOrFail($transport->id);
            $prestation = $data['prestations'][0];
            $tarificationModifiee = $transport->mode_tarification_prevu !== $prestation['mode_tarification_prevu'] || $transport->devise !== $prestation['devise'];

            if ($tarificationModifiee && $transport->devis()->exists()) {
                throw ValidationException::withMessages(['prestations.0.devise' => 'La devise et le mode sont fixés dès le premier devis.']);
            }

            if ($transport->devise !== $prestation['devise'] && filled($transport->prix_trajets_extra)) {
                throw ValidationException::withMessages(['prestations.0.devise' => 'La devise est fixée par les prix des trajets extra enregistrés.']);
            }

            $this->enregistrerPrestation($transport, $prestation, 0);
        }, attempts: 3);

        return to_route('transport.show', $transport)->with('success', 'La prestation a été modifiée.');
    }

    public function showPays(Request $request, Groupe $groupe, string $cle): View
    {
        $groupe->loadMissing('voyage');
        abort_unless($groupe->voyage !== null, 404);
        $this->ensureDestinationScope($groupe);
        $ligne = $this->couts->parPays($this->transportsDuGroupe($groupe))[$cle] ?? null;
        abort_if($ligne === null, 404);
        $modifier = $request->routeIs('transport.pays.edit');

        return view('transport.pays', compact('groupe', 'cle', 'ligne', 'modifier'));
    }

    public function destroyPays(Request $request, Groupe $groupe, string $cle): RedirectResponse
    {
        $request->validate(['confirmer' => ['required', 'accepted']]);
        abort_unless($groupe->voyage !== null, 404);

        DB::transaction(function () use ($groupe, $cle): void {
            Groupe::query()->lockForUpdate()->findOrFail($groupe->id);
            $transports = $groupe->transports()->with('zones')->orderBy('id')->lockForUpdate()->get();
            $transports = $transports->filter(function (Transport $transport) use ($cle): bool {
                $pays = $transport->paysCouverts();

                return $cle === TransportCouts::NON_VENTILE
                    ? $pays->count() > 1
                    : $pays->contains(fn (string $nom): bool => TransportCouts::clePays($nom) === $cle);
            });

            abort_if($transports->isEmpty(), 404);

            foreach ($transports as $transport) {
                if ($cle !== TransportCouts::NON_VENTILE && $transport->paysCouverts()->count() > 1) {
                    throw ValidationException::withMessages(['confirmer' => 'Une prestation couvre plusieurs pays. Gérez-la depuis la ligne Transport multination.']);
                }

                if ($transport->devis()->exists() || $transport->jours()->withTrashed()->exists()
                    || filled($transport->prix_trajets_extra) || $transport->extras()->exists() || $transport->tips()->exists() || $transport->liens()->exists()) {
                    throw ValidationException::withMessages(['confirmer' => 'Une prestation contient des tarifs, un circuit, un devis, un lien, un extra ou un pourboire. Son historique est conservé.']);
                }
            }

            $transports->each->delete();
        }, attempts: 3);

        return to_route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id])
            ->with('success', 'Les prestations ont été supprimées.');
    }

    public function updateTransporteur(Request $request, Transport $transport): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);
        $transporteur = $transport->transporteur;
        abort_if($transporteur === null, 404);
        $data = $request->validate([
            'contact_nom' => ['nullable', 'string', 'max:150'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'retour' => ['nullable', 'in:edition'],
        ]);
        $transporteur->update(Arr::except($data, ['retour']));

        $destination = ($data['retour'] ?? null) === 'edition' ? 'transport.edit' : 'transport.show';

        return to_route($destination, $transport)->with('success', 'Les coordonnées de l’agence ont été mises à jour.');
    }

    /** @return array{Collection<int, Voyage>, ?Voyage, ?Groupe} */
    private function selection(Request $request, bool $tousLesGroupes = false): array
    {
        $data = $request->validate(['voyage_id' => ['nullable', 'uuid'], 'groupe_id' => ['nullable', 'uuid']]);
        $user = auth()->user();
        $voyages = Voyage::query()->select('id', 'nom')
            ->when($tousLesGroupes, fn ($query) => $query->addSelect('programme_jours'))
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->withExists('groupes')->orderBy('nom')->get();
        $voyage = isset($data['voyage_id'])
            ? $voyages->find($data['voyage_id'])
            : ($voyages->firstWhere('groupes_exists', true) ?? $voyages->first());
        abort_if(isset($data['voyage_id']) && $voyage === null, 404);

        $groupes = ['groupes' => fn ($query) => $query->select('id', 'voyage_id', 'nom', 'reference', 'date_depart', 'date_retour')
            ->when($tousLesGroupes, fn ($query) => $query->addSelect('programme_titre', 'programme_date_debut', 'programme_date_fin', 'programme_jours'))
            ->orderBy('date_depart')->orderBy('reference')];

        if ($tousLesGroupes) {
            $voyages->load($groupes);
        } else {
            $voyage?->load($groupes);
        }

        $groupe = isset($data['groupe_id']) ? $voyage?->groupes->find($data['groupe_id']) : $voyage?->groupes->first();
        abort_if(isset($data['groupe_id']) && $groupe === null, 404);

        return [$voyages, $voyage, $groupe];
    }

    private function ensureDestinationScope(?Groupe $groupe): void
    {
        $user = auth()->user();
        $voyage = $groupe?->voyage;

        if (app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination()
            && ($voyage === null || ! $user->canAccessDestination((string) $voyage->destination_id))) {
            abort(404);
        }
    }

    /** @return Collection<int, Transport> */
    private function transportsDuGroupe(Groupe $groupe): Collection
    {
        return $groupe->transports()->with(['zones', 'transporteur', 'devis.jours', 'extras.propositions', 'tips'])
            ->orderBy('id')->get();
    }

    /**
     * @param  array<string, mixed>  $prestation
     * @param  list<array{date: string, titre: ?string, trajet: ?string, trajets_extra: array<string, string>, numero: int}>  $programme
     * @return array{jours: array<string, array{prix: string|int|float|null}>, extras: array{}}
     */
    private function tarifsProgramme(array $prestation, array $programme, int $index): array
    {
        $datesProgramme = array_column($programme, 'date');
        $prix = [];

        foreach ($prestation['jours'] ?? [] as $position => $jour) {
            if (! in_array($jour['date'], $datesProgramme, true)) {
                throw ValidationException::withMessages(["prestations.$index.jours.$position.date" => 'Cette journée ne fait pas partie du programme du groupe.']);
            }

            $prix[$jour['date']] = ['prix' => $jour['prix'] ?? null];
        }

        return ['jours' => $prix, 'extras' => []];
    }

    /**
     * @param  list<array{date: string, trajets_extra: array<string, string>, ...}>  $programme
     * @param  array<string, string|int|float|null>  $saisie
     */
    private function enregistrerPrixTrajetsExtra(Transport $transport, array $programme, array $saisie, string $champ): void
    {
        if ($saisie === []) {
            return;
        }

        $debut = $transport->date_debut->toDateString();
        $fin = $transport->date_fin->toDateString();
        $trajets = [];

        foreach ($programme as $jour) {
            if ($jour['date'] >= $debut && $jour['date'] <= $fin) {
                $trajets += $jour['trajets_extra'];
            }
        }

        if (array_diff_key($saisie, $trajets) !== []) {
            throw ValidationException::withMessages([$champ => 'Un trajet extra ne fait plus partie du programme de cette prestation.']);
        }

        $prix = array_filter(array_replace($transport->prix_trajets_extra ?? [], $saisie), filled(...));
        $transport->update(['prix_trajets_extra' => $prix === [] ? null : array_map(strval(...), $prix)]);
    }

    /** @param array<string, mixed> $prestation */
    private function enregistrerPrestation(Transport $transport, array $prestation, int $index): void
    {
        $transporteur = null;
        $nouveau = $prestation['nouveau_transporteur'] ?? [];

        if (filled($prestation['transporteur_id'] ?? null)) {
            $transporteur = Transporteur::query()->findOrFail($prestation['transporteur_id']);
        } elseif (filled($nouveau['nom'] ?? null)) {
            $nouveau['nom'] = trim($nouveau['nom']);
            $transporteur = Transporteur::withTrashed()->createOrFirst(
                ['nom_normalise' => mb_strtolower($nouveau['nom'])],
                $nouveau,
            );
            if ($transporteur->trashed()) {
                throw ValidationException::withMessages(["prestations.$index.transporteur_id" => 'Cette agence est archivée.']);
            }
        }

        $transport->fill(Arr::only($prestation, [
            'mode_tarification_prevu', 'type_vehicule', 'modele_vehicule', 'annee_vehicule', 'capacite', 'date_debut', 'date_fin', 'devise',
        ]));
        $transport->transporteur()->associate($transporteur);
        $transport->save();

        $transport->zones()->delete();

        foreach ($prestation['zones'] as $ordre => $zone) {
            $transport->zones()->create([
                'pays' => trim($zone['pays']), 'ville' => filled($zone['ville'] ?? null) ? trim($zone['ville']) : null,
                'ordre' => $ordre + 1,
            ]);
        }
    }
}
