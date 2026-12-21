<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Groupe;
use App\Models\GroupeAgence;
use App\Models\Voyage;
use App\Models\VoyageAgence;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GroupeController extends Controller
{
    private const STATUTS = [
        'preparation' => 'Préparation',
        'confirme' => 'Confirmé',
        'termine' => 'Terminé',
        'annule' => 'Annulé',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'agence_id' => ['nullable', Rule::exists('agences', 'id')->whereNull('deleted_at')],
        ]);
        $agenceId = $validated['agence_id'] ?? null;
        $user = auth()->user();

        $groupes = Groupe::query()
            ->with(['voyage', 'groupeAgences.voyageAgence.agence'])
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('voyage',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->when($agenceId, function (Builder $query) use ($agenceId): void {
                $query->whereHas('groupeAgences.voyageAgence', function (Builder $query) use ($agenceId): void {
                    $query->where('agence_id', $agenceId);
                });
            })
            ->orderBy('date_depart')
            ->orderBy('nom')
            ->get();

        $agences = Agence::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('voyages',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->orderBy('nom')
            ->get();
        $statuts = self::STATUTS;

        return view('groupes.index', compact('agences', 'agenceId', 'groupes', 'statuts'));
    }

    public function create(): View
    {
        $user = auth()->user();
        $voyages = Voyage::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')
            ->get();
        $agences = Agence::query()
            ->orderBy('nom')
            ->get();
        $groupe = new Groupe;
        $statuts = self::STATUTS;

        return view('groupes.create', compact('agences', 'groupe', 'statuts', 'voyages'));
    }

    public function edit(Groupe $groupe): View
    {
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $groupe->voyage()->whereIn('destination_id', $user->destinationIds())->exists()) {
            abort(404);
        }
        $groupe->load('groupeAgences.voyageAgence');
        $agenceIds = $groupe->groupeAgences
            ->map(fn (GroupeAgence $groupeAgence): ?string => $groupeAgence->voyageAgence?->agence_id)
            ->filter()
            ->values()
            ->all();
        $voyages = Voyage::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')
            ->get();
        $agences = Agence::query()
            ->orderBy('nom')
            ->get();
        $statuts = self::STATUTS;

        return view('groupes.edit', compact('agenceIds', 'agences', 'groupe', 'statuts', 'voyages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! Voyage::query()->whereKey($validated['voyage_id'])->whereIn('destination_id', $user->destinationIds())->exists()) {
            abort(403);
        }

        $agenceIds = $validated['agence_ids'];
        unset($validated['agence_ids']);

        DB::transaction(function () use ($validated, $agenceIds): void {
            $groupe = Groupe::create($validated);

            $this->syncAgencies($groupe, $validated['voyage_id'], $agenceIds);
        });

        return redirect()
            ->route('groupes.index')
            ->with('success', 'Le groupe a été ajouté.');
    }

    public function update(Request $request, Groupe $groupe): RedirectResponse
    {
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $groupe->voyage()->whereIn('destination_id', $user->destinationIds())->exists()) {
            abort(404);
        }
        $validated = $request->validate($this->rules($groupe));
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! Voyage::query()->whereKey($validated['voyage_id'])->whereIn('destination_id', $user->destinationIds())->exists()) {
            abort(403);
        }

        $agenceIds = $validated['agence_ids'];
        unset($validated['agence_ids']);

        DB::transaction(function () use ($groupe, $validated, $agenceIds): void {
            $groupe->update($validated);

            $this->syncAgencies($groupe, $validated['voyage_id'], $agenceIds);
        });

        return redirect()
            ->route('groupes.index')
            ->with('success', 'Le groupe a été modifié.');
    }

    public function destroy(Groupe $groupe): RedirectResponse
    {
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $groupe->voyage()->whereIn('destination_id', $user->destinationIds())->exists()) {
            abort(404);
        }
        $groupe->delete();

        return redirect()
            ->route('groupes.index')
            ->with('success', 'Le groupe a été supprimé.');
    }

    private function rules(?Groupe $groupe = null): array
    {
        $referenceRule = Rule::unique('groupes', 'reference');

        if ($groupe !== null) {
            $referenceRule->ignore($groupe);
        }

        return [
            'voyage_id' => ['required', Rule::exists('voyages', 'id')->withoutTrashed()],
            'agence_ids' => ['required', 'array', 'min:1', 'max:5'],
            'agence_ids.*' => ['required', 'uuid', 'distinct', Rule::exists('agences', 'id')->whereNull('deleted_at')],
            'nom' => ['required', 'string', 'max:255'],
            'reference' => ['required', 'string', 'max:255', $referenceRule],
            'date_depart' => ['required', 'date'],
            'date_retour' => ['required', 'date', 'after_or_equal:date_depart'],
            'statut' => ['required', Rule::in(array_keys(self::STATUTS))],
            'capacite' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @param  list<string>  $agenceIds
     */
    private function syncAgencies(Groupe $groupe, string $voyageId, array $agenceIds): void
    {
        Voyage::findOrFail($voyageId)->agences()->syncWithoutDetaching($agenceIds);

        $voyageAgences = VoyageAgence::query()
            ->where('voyage_id', $voyageId)
            ->whereIn('agence_id', $agenceIds)
            ->get();

        $groupe->groupeAgences()->delete();
        $groupe->groupeAgences()->createMany(
            $voyageAgences->map(fn (VoyageAgence $voyageAgence): array => [
                'voyage_agence_id' => $voyageAgence->getKey(),
            ])->all()
        );
    }
}
