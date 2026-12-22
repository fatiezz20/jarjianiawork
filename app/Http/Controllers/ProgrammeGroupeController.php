<?php

namespace App\Http\Controllers;

use App\Models\Groupe;
use App\Models\Hotel;
use App\Models\Voyage;
use App\Services\ProgrammeGroupe;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProgrammeGroupeController extends Controller
{
    private const CHAMPS_JOUR = ['titre', 'trajets', 'hotel_id', 'trajets_extra'];

    public function __construct(private ProgrammeGroupe $programme) {}

    public function index(): View
    {
        $programmes = $this->programmesEnregistres()
            ->with('voyage:id,nom,programme_jours')
            ->orderByDesc('date_depart')
            ->orderBy('nom')
            ->orderBy('id')
            ->paginate(10);

        $periodes = [];
        foreach ($programmes as $groupe) {
            $debut = $groupe->dateProgramme();
            $jours = $groupe->programme_jours ?? $groupe->voyage->programme_jours ?? [];
            $periodes[$groupe->id] = ['debut' => $debut, 'fin' => $this->programme->dateFin($groupe, $debut, $jours)];
        }

        return view('voyages.programmes', compact('programmes', 'periodes'));
    }

    public function show(string $groupe): View
    {
        $groupe = $this->programmesEnregistres()
            ->with('voyage:id,nom,programme_jours,programme_inclus,programme_non_inclus')
            ->findOrFail($groupe);
        $voyage = $groupe->voyage;
        abort_if($voyage === null, 404);

        $programme = $this->details($groupe, $voyage);
        $calendrier = $this->programme->dates($programme['dateDebutProgramme'], $programme['dateFinProgramme']);
        $programme['jours'] = array_replace($calendrier, array_intersect_key($programme['jours'], $calendrier));

        return view('voyages.programme-show', $programme);
    }

    public function edit(Request $request): View
    {
        $voyageDemande = $request->query('voyage_id');
        $filtres = $request->validate([
            'voyage_id' => ['bail', 'nullable', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'groupe_id' => ['bail', 'nullable', 'uuid', Rule::exists('groupes', 'id')->withoutTrashed()
                ->where('voyage_id', is_string($voyageDemande) ? $voyageDemande : '')],
        ], ['groupe_id.exists' => 'Sélectionnez un groupe du voyage choisi.']);

        $user = auth()->user();
        $voyages = Voyage::query()
            ->when($user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')->orderBy('id')->get(['id', 'nom']);
        $voyage = isset($filtres['voyage_id'])
            ? Voyage::query()
                ->when($user?->isScopedByDestination(),
                    fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
                ->find($filtres['voyage_id'], ['id', 'nom', 'programme_jours', 'programme_inclus', 'programme_non_inclus'])
            : null;
        abort_if(isset($filtres['voyage_id']) && $voyage === null, 404);
        $groupes = $voyage?->groupes()->orderBy('nom')->orderBy('id')->get(['id', 'nom']) ?? collect();
        $groupe = isset($filtres['groupe_id']) ? $voyage?->groupes()->find($filtres['groupe_id']) : null;
        $selection = compact('voyages', 'voyage', 'groupes', 'groupe');

        return view('voyages.programme-groupe-form', $groupe === null ? $selection : $selection + $this->details($groupe, $voyage));
    }

    public function update(Request $request, Groupe $groupe): RedirectResponse
    {
        $user = auth()->user();
        if ($user?->isScopedByDestination()
            && ! $groupe->voyage()->whereIn('destination_id', $user->destinationIds())->exists()) {
            abort(404);
        }

        $this->decoderTrajetsExtra($request);

        $validated = $request->validate([
            'voyage_id' => ['bail', 'required', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'programme_titre' => ['required', 'string', 'max:160'],
            'programme_date_debut' => ['bail', 'required', 'date_format:Y-m-d'],
            'programme_date_fin' => ['bail', 'required', 'date_format:Y-m-d'],
            'programme_jours' => ['sometimes', 'array', 'max:'.ProgrammeGroupe::MAXIMUM_JOURS],
            'programme_jours.*' => ['array:'.implode(',', self::CHAMPS_JOUR)],
            'programme_jours.*.titre' => ['nullable', 'string', 'max:160'],
            'programme_jours.*.trajets' => ['nullable', 'string', 'max:4000'],
            'programme_jours.*.hotel_id' => ['nullable', 'uuid'],
            'programme_jours.*.trajets_extra' => ['sometimes', 'array', 'list'],
            'programme_jours.*.trajets_extra.*' => ['required', 'array:trajet,inclus'],
            'programme_jours.*.trajets_extra.*.trajet' => ['required', 'string', 'max:4000'],
            'programme_jours.*.trajets_extra.*.inclus' => ['required', 'boolean'],
            'programme_inclus' => ['nullable', 'string', 'max:6000'],
            'programme_non_inclus' => ['nullable', 'string', 'max:6000'],
        ]);

        $debut = Carbon::parse($validated['programme_date_debut']);
        $fin = Carbon::parse($validated['programme_date_fin']);
        $jours = $validated['programme_jours'] ?? [];

        DB::transaction(function () use ($groupe, $validated, $debut, $fin, $jours, $user): void {
            $voyage = Voyage::query()
                ->when($user?->isScopedByDestination(),
                    fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
                ->lockForUpdate()
                ->findOrFail($validated['voyage_id']);
            $groupe = $voyage->groupes()->lockForUpdate()->find($groupe->id);

            if ($groupe === null) {
                throw ValidationException::withMessages(['voyage_id' => 'Sélectionnez le voyage de ce groupe.']);
            }

            $calendrier = $this->calendrierValide($groupe, $debut, $fin);

            if (array_diff_key($jours, $calendrier) !== []) {
                throw ValidationException::withMessages(['programme_jours' => 'Chaque journée doit correspondre à une date du programme.']);
            }

            $this->verifierHotels($voyage, $jours);

            $joursPrecedents = $this->programme->joursParDate($groupe->programme_jours ?? $voyage->programme_jours ?? [], $groupe->dateProgramme());
            $joursDuGroupe = array_diff_key($joursPrecedents, $calendrier);

            foreach ($calendrier as $date => $_) {
                $ancien = Arr::except($joursPrecedents[$date] ?? [], self::CHAMPS_JOUR);
                $jour = array_filter($jours[$date] ?? [], filled(...));

                if (isset($jour['trajets_extra'])) {
                    $jour['trajets_extra'] = array_map(fn (array $extra): array => [
                        'trajet' => trim($extra['trajet']),
                        'inclus' => (bool) $extra['inclus'],
                    ], $jour['trajets_extra']);
                }

                if ($ancien !== [] || $jour !== []) {
                    $joursDuGroupe[$date] = $jour + $ancien;
                }
            }

            $groupe->update([
                'programme_titre' => $validated['programme_titre'],
                'programme_date_debut' => $debut,
                'programme_date_fin' => $fin,
                'programme_jours' => $joursDuGroupe,
            ]);
            $voyage->fill(Arr::only($validated, ['programme_inclus', 'programme_non_inclus']));

            if ($voyage->isDirty()) {
                $voyage->save();
            }
        }, attempts: 3);

        return to_route('programmes.show', $groupe)
            ->with('success', 'Le programme du groupe a été enregistré.');
    }

    private function decoderTrajetsExtra(Request $request): void
    {
        $jours = $request->input('programme_jours');

        if (! is_array($jours)) {
            return;
        }

        foreach ($jours as $date => $jour) {
            if (is_array($jour) && is_string($jour['trajets_extra'] ?? null)) {
                $json = ltrim($jour['trajets_extra']);
                $trajets = json_decode($json, true, 8);

                if (str_starts_with($json, '[') && is_array($trajets)) {
                    $jours[$date]['trajets_extra'] = $trajets;
                }
            }
        }

        $request->merge(['programme_jours' => $jours]);
    }

    /** @param array<string, array{hotel_id?: string|null}> $jours */
    private function verifierHotels(Voyage $voyage, array $jours): void
    {
        $hotelsDemandes = array_unique(array_filter(array_column($jours, 'hotel_id')));

        if ($hotelsDemandes === []) {
            return;
        }

        $hotelsAutorises = $voyage->hotels()->whereIn('hotels.id', $hotelsDemandes)->lockForUpdate()->pluck('hotels.id')->all();
        $erreurs = [];

        foreach ($jours as $date => $jour) {
            if (isset($jour['hotel_id']) && ! in_array($jour['hotel_id'], $hotelsAutorises, true)) {
                $erreurs['programme_jours.'.$date.'.hotel_id'] = 'Sélectionnez un hôtel associé à ce voyage.';
            }
        }

        if ($erreurs !== []) {
            throw ValidationException::withMessages($erreurs);
        }
    }

    /** @return Builder<Groupe> */
    private function programmesEnregistres(): Builder
    {
        $user = auth()->user();

        return Groupe::query()
            ->whereHas('voyage')
            ->when($user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('voyage',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->where(function (Builder $query): void {
                $query->whereNotNull('programme_titre')
                    ->orWhereNotNull('programme_date_fin')
                    ->orWhereRaw('programme_jours NOT IN (JSON_ARRAY(), JSON_OBJECT())')
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull('programme_jours')
                            ->whereHas('voyage', fn (Builder $voyages): Builder => $voyages->whereJsonLength('programme_jours', '>', 0));
                    });
            });
    }

    /**
     * @return array{
     *     voyage: Voyage, groupe: Groupe, hotelsProgramme: Collection<int, Hotel>, duree: int,
     *     dateDebutProgramme: Carbon, dateFinProgramme: Carbon, maximumJours: int,
     *     jours: array<string, array<string, mixed>>
     * }
     */
    private function details(Groupe $groupe, Voyage $voyage): array
    {
        $hotelsProgramme = $voyage->hotels()->orderBy('hotels.ville')->orderBy('hotels.nom')
            ->get(['hotels.id', 'hotels.nom', 'hotels.ville', 'hotels.pays']);
        $duree = (int) $groupe->date_depart->diff($groupe->date_retour)->days + 1;
        $joursStockes = $groupe->programme_jours ?? $voyage->programme_jours ?? [];
        $dateDebutProgramme = $groupe->dateProgramme();
        $dateFinProgramme = $this->programme->dateFin($groupe, $dateDebutProgramme, $joursStockes);
        $jours = $this->programme->joursParDate($joursStockes, $dateDebutProgramme);
        $jours = array_map(fn (array $jour): array => Arr::only($jour, self::CHAMPS_JOUR), $jours);
        $maximumJours = ProgrammeGroupe::MAXIMUM_JOURS;

        return compact('voyage', 'groupe', 'hotelsProgramme', 'duree', 'dateDebutProgramme', 'dateFinProgramme', 'jours', 'maximumJours');
    }

    /** @return array<string, array{}> */
    private function calendrierValide(Groupe $groupe, Carbon $debut, Carbon $fin): array
    {
        if ($debut < $groupe->date_depart || $debut > $groupe->date_retour) {
            throw ValidationException::withMessages(['programme_date_debut' => 'La date de début du programme doit être comprise dans la période du groupe.']);
        }

        if ($fin < $debut || $fin > $groupe->date_retour) {
            throw ValidationException::withMessages(['programme_date_fin' => 'La date de fin du programme doit être comprise entre son début et le retour du groupe.']);
        }

        if ($debut->diff($fin)->days + 1 > ProgrammeGroupe::MAXIMUM_JOURS) {
            throw ValidationException::withMessages(['programme_date_fin' => 'Le programme peut couvrir au maximum '.ProgrammeGroupe::MAXIMUM_JOURS.' jours.']);
        }

        return $this->programme->dates($debut, $fin);
    }
}
