<?php

namespace App\Http\Controllers;

use App\Http\Requests\FicheActivitesRequest;
use App\Models\FicheActivites;
use App\Models\Groupe;
use App\Models\Voyage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class FicheActivitesController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $voyages = Voyage::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')->get(['id', 'nom']);
        $voyage = $voyages->find($request->query('voyage_id'));
        $groupes = $voyage instanceof Voyage ? $voyage->groupes()->orderBy('nom')->orderBy('reference')->get() : new Collection;
        $groupe = $groupes->find($request->query('groupe_id'));
        $voyageId = $voyage instanceof Voyage ? $voyage->id : null;
        $groupeId = $groupe instanceof Groupe ? $groupe->id : null;
        $fichesSelectionnees = FicheActivites::query()
            ->whereHas('groupe.voyage')
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereHas('groupe.voyage',
                    fn ($voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->when($voyageId, fn ($query) => $query->whereHas('groupe', fn ($groupes) => $groupes->where('voyage_id', $voyageId)))
            ->when($groupeId, fn ($query) => $query->where('groupe_id', $groupeId));
        $paysDisponibles = (clone $fichesSelectionnees)->distinct()->orderBy('pays')->pluck('pays');
        $paysDemande = $request->query('pays');
        $pays = is_string($paysDemande) && $paysDisponibles->containsStrict($paysDemande) ? $paysDemande : null;
        $filtres = array_filter(['voyage_id' => $voyageId, 'groupe_id' => $groupeId, 'pays' => $pays], fn (?string $valeur): bool => $valeur !== null);

        $fiches = $fichesSelectionnees
            ->when($pays !== null, fn ($query) => $query->where('pays', $pays))
            ->with(['groupe:id,nom', 'entrees'])
            ->latest()->orderByDesc('id')
            ->paginate(10)->appends($filtres);

        return view('activites.index', compact('fiches', 'voyages', 'groupes', 'voyageId', 'groupeId', 'paysDisponibles', 'pays', 'filtres'));
    }

    public function create(Request $request): View
    {
        return $this->formulaire(new FicheActivites, $request);
    }

    public function store(FicheActivitesRequest $request): RedirectResponse
    {
        $fiche = $this->enregistrer($request);

        return to_route('activites.show', $fiche)->with('success', 'Les entrées et activités ont été enregistrées.');
    }

    public function show(FicheActivites $fiche): View
    {
        $this->chargerFiche($fiche);
        $totaux = $fiche->totaux();

        return view('activites.show', compact('fiche', 'totaux'));
    }

    public function edit(Request $request, FicheActivites $fiche): View
    {
        $this->chargerFiche($fiche);

        return $this->formulaire($fiche, $request);
    }

    public function update(FicheActivitesRequest $request, FicheActivites $fiche): RedirectResponse
    {
        $this->chargerFiche($fiche);
        $this->enregistrer($request, $fiche);

        return to_route('activites.show', $fiche)->with('success', 'Les entrées et activités ont été mises à jour.');
    }

    public function destroy(Request $request, FicheActivites $fiche): RedirectResponse
    {
        $filtres = $request->validate([
            'voyage_id' => ['nullable', 'uuid'],
            'groupe_id' => ['nullable', 'uuid'],
            'pays' => ['nullable', 'string', 'max:120'],
        ]);
        abort_unless($fiche->groupe()->whereHas('voyage')->exists(), 404);

        $fiche->delete();

        return to_route('activites.index', $filtres)->with('success', 'La fiche et ses activités ont été supprimées.');
    }

    private function formulaire(FicheActivites $fiche, Request $request): View
    {
        $voyages = Voyage::query()->whereHas('groupes')->orderBy('nom')
            ->with(['groupes' => fn ($groupes) => $groupes->select('id', 'voyage_id', 'nom')->orderBy('nom')->orderBy('reference')])
            ->get(['id', 'nom']);
        $voyageId = $fiche->groupe?->voyage_id ?? $request->query('voyage_id');
        $groupeId = $fiche->groupe_id ?? $request->query('groupe_id');
        $entrees = $fiche->exists ? $fiche->entrees->map->only(['nom', 'prix_initial', 'prix_final'])->all() : [];

        return view('activites.form', compact('fiche', 'voyages', 'voyageId', 'groupeId', 'entrees'));
    }

    private function chargerFiche(FicheActivites $fiche): void
    {
        $fiche->load(['groupe.voyage', 'entrees']);
        abort_if($fiche->groupe?->voyage === null, 404);
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $user->canAccessDestination((string) $fiche->groupe->voyage->destination_id)) {
            abort(404);
        }
    }

    private function enregistrer(FicheActivitesRequest $request, ?FicheActivites $fiche = null): FicheActivites
    {
        $data = $request->validated();

        return DB::transaction(function () use ($data, $fiche): FicheActivites {
            $groupe = Groupe::query()->where('voyage_id', $data['voyage_id'])
                ->whereHas('voyage')->lockForUpdate()->findOrFail($data['groupe_id']);

            $fiche = $fiche === null ? new FicheActivites : FicheActivites::query()->lockForUpdate()->findOrFail($fiche->id);
            $fiche->fill(Arr::except($data, ['entrees', 'voyage_id']));
            $fiche->groupe()->associate($groupe);
            $fiche->save();
            $fiche->entrees()->delete();

            $entrees = [];
            foreach (array_values($data['entrees']) as $index => $entree) {
                $entrees[] = ['ordre' => $index + 1, ...$entree];
            }
            $fiche->entrees()->createMany($entrees);

            return $fiche;
        }, attempts: 3);
    }
}
