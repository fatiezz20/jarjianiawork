<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Voyage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class VoyageController extends Controller
{
    public function index(): View
    {
        $destinationId = request()->query('destination_id');
        $user = auth()->user();
        $voyages = Voyage::query()
            ->with('destinationRelation')
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->when(is_string($destinationId) && $destinationId !== '', fn ($query) => $query->where('destination_id', $destinationId))
            ->get();
        $destinations = Destination::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereIn('id', $user->destinationIds()))
            ->orderBy('nom')
            ->get();

        return view('voyages.index', compact('destinations', 'destinationId', 'voyages'));
    }

    public function create(): View
    {
        $user = auth()->user();
        $destinations = Destination::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereIn('id', $user->destinationIds()))
            ->orderBy('nom')
            ->get();

        return view('voyages.create', [
            'voyage' => new Voyage,
            'destinations' => $destinations,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->donneesValidees($request);
        $destinationId = Arr::pull($validated, 'destination_id');
        if (is_string($destinationId) && $destinationId !== '') {
            $destination = Destination::query()->findOrFail($destinationId);
            $user = auth()->user();
            if (app()->environment(['local', 'testing']) === false
                && $user?->isScopedByDestination()
                && ! $user->canAccessDestination($destination->id)) {
                abort(403);
            }
            $user = auth()->user();
            if (app()->environment(['local', 'testing']) === false
                && $user?->isScopedByDestination()
                && ! $user->canAccessDestination($destination->id)) {
                abort(403);
            }
            $validated['destination'] = $destination->nom;
            $validated['destination_id'] = $destination->id;
        }
        unset($validated['programme_groupe_id'], $validated['programme_date_debut']);
        $programmePath = $this->storeProgramme($request);
        $validated['programme_pdf_path'] = $programmePath;

        try {
            DB::transaction(function () use ($validated): void {
                Voyage::create($validated);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($programmePath !== null) {
                Storage::disk('local')->delete($programmePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('voyages.index')
            ->with('success', 'Le voyage a été ajouté.');
    }

    public function edit(Request $request, Voyage $voyage): View
    {
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $user->canAccessDestination((string) $voyage->destination_id)) {
            abort(404);
        }
        $groupesProgramme = $this->groupesProgramme($voyage);
        $groupeDemande = $request->query('groupe_id');
        $groupeProgrammeId = is_string($groupeDemande) && $groupesProgramme->contains('id', $groupeDemande)
            ? $groupeDemande
            : ($groupesProgramme->count() === 1 ? $groupesProgramme->first()->id : null);
        $hotelsProgramme = $this->hotelsProgramme($voyage);

        $destinations = Destination::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereIn('id', $user->destinationIds()))
            ->orderBy('nom')
            ->get();

        return view('voyages.edit', compact('voyage', 'destinations', 'groupesProgramme', 'groupeProgrammeId', 'hotelsProgramme'));
    }

    public function update(Request $request, Voyage $voyage): RedirectResponse
    {
        $validated = $this->donneesValidees($request, $voyage);
        $destinationId = Arr::pull($validated, 'destination_id');
        if (is_string($destinationId) && $destinationId !== '') {
            $destination = Destination::query()->findOrFail($destinationId);
            $validated['destination'] = $destination->nom;
            $validated['destination_id'] = $destination->id;
        }
        $groupeId = array_key_exists('programme_date_debut', $validated) ? ($validated['programme_groupe_id'] ?? null) : null;
        $dateProgramme = $validated['programme_date_debut'] ?? null;
        unset($validated['programme_groupe_id'], $validated['programme_date_debut']);
        $newProgrammePath = $this->storeProgramme($request);

        if ($newProgrammePath !== null) {
            $validated['programme_pdf_path'] = $newProgrammePath;
        }

        try {
            $oldProgrammePath = DB::transaction(function () use ($voyage, $validated, $groupeId, $dateProgramme): ?string {
                $voyage = Voyage::query()->lockForUpdate()->findOrFail($voyage->id);
                $oldProgrammePath = $voyage->programme_pdf_path;

                if ($groupeId !== null) {
                    $groupe = $voyage->groupes()->lockForUpdate()->find($groupeId);

                    if ($groupe === null) {
                        throw ValidationException::withMessages(['programme_groupe_id' => 'Sélectionnez un groupe de ce voyage.']);
                    }

                    $depart = $groupe->date_depart->toDateString();

                    if ($dateProgramme !== null && ($dateProgramme < $depart || $dateProgramme > $groupe->date_retour->toDateString())) {
                        throw ValidationException::withMessages(['programme_date_debut' => 'La date du Jour 1 doit être comprise dans la période du groupe.']);
                    }

                    $groupe->update(['programme_date_debut' => $dateProgramme === $depart ? null : $dateProgramme]);
                }

                $voyage->update($validated);

                return $oldProgrammePath;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($newProgrammePath !== null) {
                Storage::disk('local')->delete($newProgrammePath);
            }

            throw $exception;
        }

        if ($newProgrammePath !== null && $oldProgrammePath !== null) {
            Storage::disk('local')->delete($oldProgrammePath);
        }

        return redirect()
            ->route('voyages.index')
            ->with('success', 'Le voyage a été modifié.');
    }

    public function downloadProgramme(Voyage $voyage): StreamedResponse
    {
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $user->canAccessDestination((string) $voyage->destination_id)) {
            abort(404);
        }

        abort_unless(
            $voyage->programme_pdf_path !== null
                && Storage::disk('local')->exists($voyage->programme_pdf_path),
            404
        );

        return Storage::disk('local')->response(
            $voyage->programme_pdf_path,
            basename($voyage->programme_pdf_path),
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    public function destroy(Voyage $voyage): RedirectResponse
    {
        $voyage->delete();

        return redirect()
            ->route('voyages.index')
            ->with('success', 'Le voyage a été supprimé.');
    }

    /**
     * @return array<string, list<string|\Stringable>>
     */
    private function rules(?Voyage $voyage): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'destination' => ['required_without:destination_id', 'string', 'max:255'],
            'destination_id' => ['required_without:destination', 'nullable', 'uuid', Rule::exists('destinations', 'id')],
            'duree_jours' => ['required', 'integer', 'min:1'],
            'programme_pdf' => ['nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:10240'],
            'programme_groupe_id' => $voyage === null ? ['prohibited'] : ['bail', 'nullable', 'required_with:programme_date_debut', 'uuid',
                Rule::exists('groupes', 'id')->withoutTrashed()->where('voyage_id', $voyage->id)],
            'programme_date_debut' => $voyage === null ? ['prohibited'] : ['nullable', 'date_format:Y-m-d'],
            'programme_inclus' => ['nullable', 'string', 'max:6000'],
            'programme_non_inclus' => ['nullable', 'string', 'max:6000'],
            'programme_modifie' => ['sometimes', 'accepted'],
            'programme_jours' => ['sometimes', 'array', 'list', 'max:100'],
            'programme_jours.*' => ['required', 'array:titre,description'],
            'programme_jours.*.titre' => ['required', 'string', 'max:160'],
            'programme_jours.*.description' => ['nullable', 'string', 'max:4000'],
            'statut' => ['required', Rule::in(['brouillon', 'actif'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'programme_pdf.max' => 'Le programme PDF ne peut pas dépasser 10 Mo.',
            'programme_groupe_id.required_with' => 'Sélectionnez le groupe dont vous réglez la date du programme.',
            'programme_groupe_id.exists' => 'Sélectionnez un groupe de ce voyage.',
            'programme_jours.*.titre.required' => 'Renseignez le titre du jour :position.',
        ];
    }

    /** @return array<string, mixed> */
    private function donneesValidees(Request $request, ?Voyage $voyage = null): array
    {
        $validated = $request->validate($this->rules($voyage), $this->messages());

        if (isset($validated['programme_modifie'])) {
            $validated['programme_jours'] ??= [];
        }

        unset($validated['programme_pdf'], $validated['programme_modifie']);

        return $validated;
    }

    private function groupesProgramme(?Voyage $voyage): Collection
    {
        return $voyage?->groupes()->orderBy('nom')->orderBy('id')
            ->get(['id', 'nom', 'date_depart', 'date_retour', 'programme_date_debut']) ?? collect();
    }

    private function hotelsProgramme(?Voyage $voyage): Collection
    {
        return $voyage?->hotels()->orderBy('hotels.ville')->orderBy('hotels.nom')
            ->get(['hotels.id', 'hotels.nom', 'hotels.ville', 'hotels.pays']) ?? collect();
    }

    private function storeProgramme(Request $request): ?string
    {
        if (! $request->hasFile('programme_pdf')) {
            return null;
        }

        $path = $request->file('programme_pdf')->store('programmes', 'local');

        if ($path === false) {
            throw new RuntimeException('Le programme PDF n’a pas pu être enregistré.');
        }

        return $path;
    }
}
