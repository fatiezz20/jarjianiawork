<?php

namespace App\Http\Controllers;

use App\Http\Requests\TarifHotelRequest;
use App\Models\Hotel;
use App\Models\TarifHotel;
use App\Models\Voyage;
use App\Models\VoyageHotel;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TarifHotelController extends Controller
{
    public function create(Request $request): View
    {
        $selection = $request->validate([
            'sejour' => ['nullable', 'uuid'],
            'voyage_id' => ['bail', 'nullable', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'hotel_id' => ['bail', 'nullable', 'uuid', Rule::exists('hotels', 'id')->withoutTrashed()],
            'saison' => ['nullable', Rule::in(array_keys(TarifHotel::SAISONS))],
        ]);
        $sejours = VoyageHotel::query()->whereHas('voyage')->whereHas('hotel')
            ->get(['id', 'voyage_id', 'hotel_id', 'nombre_nuits']);
        $sejour = isset($selection['sejour'])
            ? $sejours->firstWhere('id', $selection['sejour'])
            : null;
        abort_if(isset($selection['sejour']) && $sejour === null, 404);

        $nuitsParHotel = $sejours->groupBy('voyage_id')
            ->map(fn (Collection $sejoursVoyage): Collection => $sejoursVoyage->pluck('nombre_nuits', 'hotel_id'));
        $voyages = Voyage::query()->orderBy('nom')->get(['id', 'nom', 'destination']);
        $hotels = Hotel::query()->orderBy('ville')->orderBy('nom')->get(['id', 'nom', 'ville', 'pays']);
        $tarif = new TarifHotel(['saison' => $selection['saison'] ?? null]);
        $voyageId = $sejour?->voyage_id ?? $selection['voyage_id'] ?? '';
        $hotelId = $sejour?->hotel_id ?? $selection['hotel_id'] ?? '';
        $nombreNuits = $nuitsParHotel->get($voyageId)?->get($hotelId);

        return view('hotels.tarifs.create', compact('voyages', 'hotels', 'tarif', 'nuitsParHotel', 'voyageId', 'hotelId', 'nombreNuits'));
    }

    public function store(TarifHotelRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $voyage = Voyage::query()->lockForUpdate()->findOrFail($data['voyage_id']);

            if ($data['hotel_mode'] === 'nouveau') {
                try {
                    $hotel = Hotel::create($data['hotel']);
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages(['hotel.nom' => 'Un hôtel avec ce nom, cette ville et ce pays est déjà enregistré.']);
                }
            } else {
                $hotel = Hotel::query()->lockForUpdate()->findOrFail($data['hotel_id']);
            }

            $sejour = $voyage->voyageHotels()->whereBelongsTo($hotel)->lockForUpdate()->first()
                ?? $voyage->voyageHotels()->create(['hotel_id' => $hotel->id, 'nombre_nuits' => $data['nombre_nuits']]);

            $this->saveTarif($sejour, $sejour->tarifs()->make(), $data);
        }, attempts: 3);

        return to_route('hotels.index', ['voyage_id' => $data['voyage_id'], 'saison' => $data['saison']])
            ->with('success', 'La période tarifaire a été ajoutée.');
    }

    public function show(Request $request, TarifHotel $tarif): View
    {
        $tarif = $this->tarifDisponible($tarif);
        $sejour = $tarif->voyageHotel;
        $hotel = $sejour->hotel;
        $prixSejour = $tarif->prixSejourParPersonne();
        $parametres = array_filter($request->only(['voyage_id', 'saison', 'date_debut', 'date_fin', 'page']), 'is_string');
        $retour = $request->query('origine') === 'fiche'
            ? route('hotels.show', ['hotel' => $hotel, 'page' => $parametres['page'] ?? null])
            : route('hotels.index', $parametres);

        return view('hotels.tarifs.show', compact('hotel', 'prixSejour', 'retour', 'sejour', 'tarif'));
    }

    public function edit(TarifHotel $tarif): View
    {
        $tarif = $this->tarifDisponible($tarif);
        $sejour = $tarif->voyageHotel;
        $nombreNuits = $sejour->nombre_nuits;

        return view('hotels.tarifs.edit', compact('tarif', 'sejour', 'nombreNuits'));
    }

    public function update(TarifHotelRequest $request, TarifHotel $tarif): RedirectResponse
    {
        $data = $request->validated();

        $voyageId = DB::transaction(function () use ($tarif, $data): string {
            $sejour = VoyageHotel::query()->whereHas('voyage')->whereHas('hotel')
                ->lockForUpdate()->findOrFail($tarif->voyage_hotel_id);
            $this->saveTarif($sejour, $sejour->tarifs()->findOrFail($tarif->id), $data);

            return $sejour->voyage_id;
        }, attempts: 3);

        return to_route('hotels.index', ['voyage_id' => $voyageId, 'saison' => $data['saison']])
            ->with('success', 'La période tarifaire a été modifiée.');
    }

    public function destroy(TarifHotel $tarif): RedirectResponse
    {
        $hotelId = DB::transaction(function () use ($tarif): string {
            $sejour = VoyageHotel::query()->whereHas('voyage')->whereHas('hotel')
                ->lockForUpdate()->findOrFail($tarif->voyage_hotel_id);
            $sejour->tarifs()->findOrFail($tarif->id)->delete();

            return $sejour->hotel_id;
        }, attempts: 3);

        return to_route('hotels.show', $hotelId)->with('success', 'La période tarifaire a été supprimée.');
    }

    private function tarifDisponible(TarifHotel $tarif): TarifHotel
    {
        $user = auth()->user();

        return TarifHotel::query()->disponibles()
            ->with(['voyageHotel.hotel', 'voyageHotel.voyage'])
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereHas('voyageHotel.voyage',
                    fn ($voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->findOrFail($tarif->id);
    }

    /** @param array<string, mixed> $data */
    private function saveTarif(VoyageHotel $sejour, TarifHotel $tarif, array $data): void
    {
        $sejour->update(['nombre_nuits' => $data['nombre_nuits']]);
        $tarif->fill(Arr::except($data, ['nombre_nuits', 'voyage_id', 'hotel_mode', 'hotel_id', 'hotel']));

        try {
            $tarif->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['date_fin' => 'Cette saison et cette période existent déjà pour cet hôtel et ce voyage.']);
        }
    }
}
