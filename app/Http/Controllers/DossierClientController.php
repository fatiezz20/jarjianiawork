<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\DocumentPassager;
use App\Models\DossierClient;
use App\Models\Groupe;
use App\Models\GroupeAgence;
use App\Models\Voyage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use RuntimeException;

class DossierClientController extends Controller
{
    private const CATEGORIES = [
        'famille' => ['label' => 'Familles', 'icon' => 'groups'],
        'couple' => ['label' => 'Couples', 'icon' => 'favorite'],
        'individuel' => ['label' => 'Individuels', 'icon' => 'person'],
        'amis' => ['label' => 'Friends', 'icon' => 'diversity_3'],
    ];

    public function create(): View
    {
        $categoryLabels = collect(self::CATEGORIES)
            ->map(fn (array $category): string => $category['label']);
        $groupesAgences = $this->availableGroupAgencyPairs();
        $dossier = new DossierClient;

        return view('dossiers.create', compact('categoryLabels', 'dossier', 'groupesAgences'));
    }

    public function edit(DossierClient $dossier): View
    {
        $categoryLabels = collect(self::CATEGORIES)
            ->map(fn (array $category): string => $category['label']);
        $groupesAgences = $this->availableGroupAgencyPairs();

        return view('dossiers.edit', compact('categoryLabels', 'dossier', 'groupesAgences'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['reference'] = 'DOS-'.Str::ulid();
        $validated['statut'] = 'en_attente';

        $dossier = DossierClient::create($validated);

        return redirect()
            ->route('dossiers.category', ['categorie' => $dossier->type_dossier])
            ->with('success', 'Le dossier a été ajouté.');
    }

    public function update(Request $request, DossierClient $dossier): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $dossier->update($validated);

        return redirect()
            ->route('dossiers.show', $dossier)
            ->with('success', 'Le dossier a été modifié.');
    }

    public function destroy(DossierClient $dossier): RedirectResponse
    {
        $documentPaths = DocumentPassager::query()
            ->whereHas('passager', fn (Builder $query) => $query->where('dossier_client_id', $dossier->id))
            ->pluck('fichier_path')
            ->all();

        DB::transaction(function () use ($dossier): void {
            $dossier->passagers()->delete();
            $dossier->delete();
        });

        foreach ($documentPaths as $documentPath) {
            if (! Storage::disk('local')->delete($documentPath)) {
                throw new RuntimeException('Impossible de supprimer un document associé au dossier.');
            }
        }

        return redirect()
            ->route('dossiers.category', ['categorie' => $dossier->type_dossier])
            ->with('success', 'Le dossier et ses passagers ont été supprimés.');
    }

    public function index(Request $request): View
    {
        $validated = $this->validatedFilters($request);

        $voyageId = $validated['voyage_id'] ?? null;
        $agenceId = $validated['agence_id'] ?? null;
        $groupeId = $validated['groupe_id'] ?? null;
        $filterParams = $this->filterParams($validated);

        $matchingDossiers = $this->matchingDossiers($voyageId, $agenceId, $groupeId);
        $categoryRecords = (clone $matchingDossiers)
            ->select(['id', 'type_dossier'])
            ->withCount('passagers')
            ->get();
        $categoryCounts = collect(self::CATEGORIES)->map(
            fn (array $category): array => [
                ...$category,
                'dossiers_count' => 0,
                'passagers_count' => 0,
            ]
        );

        foreach ($categoryRecords as $record) {
            $counts = $categoryCounts->get($record->type_dossier);

            if ($counts !== null) {
                $counts['dossiers_count']++;
                $counts['passagers_count'] += $record->passagers_count;
                $categoryCounts->put($record->type_dossier, $counts);
            }
        }

        $totalDossiers = $categoryRecords->count();
        $totalPassagers = $categoryRecords->sum('passagers_count');

        $user = auth()->user();
        $isDestinationManager = $user?->isDestinationManager() ?? false;
        $isDestinationScoped = $user?->isScopedByDestination() ?? false;
        $voyages = Voyage::query()
            ->when($isDestinationScoped,
                fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')
            ->get($isDestinationManager ? ['id', 'nom'] : ['id', 'nom', 'destination']);
        $agences = $isDestinationManager
            ? collect()
            : Agence::query()
                ->when($isDestinationScoped,
                    fn (Builder $query) => $query->whereHas('voyages',
                        fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
                ->when($voyageId, function (Builder $query) use ($voyageId): void {
                    $query->whereHas('voyages', fn (Builder $query) => $query->whereKey($voyageId));
                })
                ->orderBy('nom')
                ->get(['id', 'nom']);
        $groupes = Groupe::query()
            ->when($isDestinationScoped,
                fn (Builder $query) => $query->whereHas('voyage',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->when($voyageId, fn (Builder $query) => $query->where('voyage_id', $voyageId))
            ->when($agenceId, function (Builder $query) use ($agenceId): void {
                $query->whereHas('groupeAgences.voyageAgence', fn (Builder $query) => $query->where('agence_id', $agenceId));
            })
            ->orderBy('nom')
            ->get(['id', 'nom']);

        return view('dossiers.index', compact(
            'agences',
            'agenceId',
            'categoryCounts',
            'filterParams',
            'groupeId',
            'groupes',
            'totalDossiers',
            'totalPassagers',
            'voyageId',
            'voyages',
        ));
    }

    public function category(Request $request, string $categorie): View
    {
        abort_unless(array_key_exists($categorie, self::CATEGORIES), 404);

        $validated = $this->validatedFilters($request);
        $search = trim($validated['q'] ?? '');
        $dossiers = $this->matchingDossiers(
            $validated['voyage_id'] ?? null,
            $validated['agence_id'] ?? null,
            $validated['groupe_id'] ?? null
        )
            ->where('type_dossier', $categorie)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('nom_dossier', "%{$search}%")
                        ->orWhereLike('reference', "%{$search}%");
                });
            })
            ->withCount('passagers')
            ->orderBy('nom_dossier')
            ->get();
        $categoryLabel = self::CATEGORIES[$categorie]['label'];
        $filterParams = $this->filterParams($validated);

        return view('dossiers.category', compact(
            'categorie',
            'categoryLabel',
            'dossiers',
            'filterParams',
            'search',
        ));
    }

    public function show(Request $request, DossierClient $dossier): View
    {
        $validated = $this->validatedFilters($request);
        $documentsEnabled = app()->environment(['local', 'testing']);
        $dossier = $this->matchingDossiers(
            $validated['voyage_id'] ?? null,
            $validated['agence_id'] ?? null,
            $validated['groupe_id'] ?? null
        )
            ->whereKey($dossier->id)
            ->with($documentsEnabled ? 'passagers.documents' : 'passagers')
            ->firstOrFail();
        $categoryLabel = self::CATEGORIES[$dossier->type_dossier]['label'];
        $filterParams = $this->filterParams($validated);
        $search = trim($validated['q'] ?? '');
        $backUrl = route('dossiers.category', array_merge(
            ['categorie' => $dossier->type_dossier],
            $filterParams,
            $search !== '' ? ['q' => $search] : []
        ));

        $documentTypes = DocumentPassager::TYPES;
        $additionalDocumentTypes = DocumentPassager::ADDITIONAL_TYPES;

        return view('dossiers.show', compact(
            'additionalDocumentTypes',
            'backUrl',
            'categoryLabel',
            'documentTypes',
            'documentsEnabled',
            'dossier',
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        $rules = [
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')->whereNull('deleted_at')],
            'groupe_id' => ['nullable', Rule::exists('groupes', 'id')->whereNull('deleted_at')],
            'q' => ['nullable', 'string', 'max:255'],
        ];

        if (! auth()->user()?->isDestinationManager()) {
            $rules['agence_id'] = ['nullable', Rule::exists('agences', 'id')->whereNull('deleted_at')];
        }

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, string>
     */
    private function filterParams(array $validated): array
    {
        return array_filter([
            'voyage_id' => $validated['voyage_id'] ?? null,
            'agence_id' => $validated['agence_id'] ?? null,
            'groupe_id' => $validated['groupe_id'] ?? null,
        ], fn (?string $value): bool => $value !== null);
    }

    private function matchingDossiers(?string $voyageId, ?string $agenceId, ?string $groupeId): Builder
    {
        $user = auth()->user();

        return DossierClient::query()
            ->whereHas('groupeAgence', function (Builder $query) use ($voyageId, $agenceId, $groupeId, $user): void {
                $query->when($groupeId, fn (Builder $query) => $query->where('groupe_id', $groupeId))
                    ->whereHas('groupe', function (Builder $query) use ($voyageId, $user): void {
                        $query->when($voyageId, fn (Builder $query) => $query->where('voyage_id', $voyageId));
                        if ($user?->isScopedByDestination()) {
                            $query->whereHas('voyage',
                                fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds()));
                        }
                    })
                    ->whereHas('voyageAgence', function (Builder $query) use ($voyageId, $agenceId): void {
                        $query->when($voyageId, fn (Builder $query) => $query->where('voyage_id', $voyageId))
                            ->when($agenceId, fn (Builder $query) => $query->where('agence_id', $agenceId));
                    });
            });
    }

    /**
     * @return Collection<int, GroupeAgence>
     */
    private function availableGroupAgencyPairs(): Collection
    {
        $user = auth()->user();

        return GroupeAgence::query()
            ->with(['groupe.voyage', 'voyageAgence.agence'])
            ->whereHas('groupe.voyage')
            ->whereHas('voyageAgence.agence')
            ->when($user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('groupe.voyage',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->get();
    }

    /**
     * @return array{
     *     groupe_agence_id: array{string, Exists},
     *     nom_dossier: array{string, string, string},
     *     type_dossier: array{string, In}
     * }
     */
    private function rules(): array
    {
        return [
            'groupe_agence_id' => ['required', Rule::exists('groupe_agences', 'id')],
            'nom_dossier' => ['required', 'string', 'max:255'],
            'type_dossier' => ['required', Rule::in(array_keys(self::CATEGORIES))],
        ];
    }
}
