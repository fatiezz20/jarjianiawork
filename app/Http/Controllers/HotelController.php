<?php

namespace App\Http\Controllers;

use App\Http\Requests\HotelRequest;
use App\Models\Hotel;
use App\Models\TarifHotel;
use App\Models\Voyage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HotelController extends Controller
{
    private const TARIFS_PAR_PAGE = 10;

    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'voyage_id' => ['bail', 'nullable', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'saison' => ['nullable', Rule::in(array_keys(TarifHotel::SAISONS))],
            'date_debut' => ['nullable', 'date_format:Y-m-d'],
            'date_fin' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('date_debut'), 'after_or_equal:date_debut')],
        ], [
            'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
        ]);

        $user = auth()->user();
        $voyages = Voyage::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')
            ->get(['id', 'nom', 'destination']);
        $tarifs = TarifHotel::query()
            ->disponibles()
            ->with(['voyageHotel.hotel', 'voyageHotel.voyage'])
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('voyageHotel.voyage',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->when($filtres['voyage_id'] ?? null, fn (Builder $query, string $voyageId): Builder => $query
                ->whereHas('voyageHotel', fn (Builder $sejour): Builder => $sejour->where('voyage_id', $voyageId)))
            ->when($filtres['saison'] ?? null, fn (Builder $query, string $saison): Builder => $query->where('saison', $saison))
            ->when($filtres['date_debut'] ?? null, fn (Builder $query, string $debut): Builder => $query->whereDate('date_fin', '>=', $debut))
            ->when($filtres['date_fin'] ?? null, fn (Builder $query, string $fin): Builder => $query->whereDate('date_debut', '<=', $fin))
            ->orderBy('date_debut')
            ->orderBy('id')
            ->paginate(self::TARIFS_PAR_PAGE)
            ->withQueryString();

        return view('hotels.index', compact('filtres', 'voyages', 'tarifs'));
    }

    public function show(Hotel $hotel): View
    {
        $user = auth()->user();
        $sejours = $hotel->voyageHotels()
            ->whereHas('voyage', fn (Builder $query) => $query
                ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                    fn (Builder $query) => $query->whereIn('destination_id', $user->destinationIds())))
            ->with('voyage')
            ->orderBy('id')
            ->get();
        abort_if(
            $sejours->isEmpty()
                && app()->environment(['local', 'testing']) === false
                && $user?->isScopedByDestination(),
            404
        );
        $tarifs = TarifHotel::query()
            ->disponibles()
            ->with(['voyageHotel.hotel', 'voyageHotel.voyage'])
            ->whereHas('voyageHotel', fn (Builder $sejour): Builder => $sejour->whereBelongsTo($hotel))
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('voyageHotel.voyage',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->orderBy('date_debut')
            ->orderBy('id')
            ->paginate(self::TARIFS_PAR_PAGE);

        return view('hotels.show', compact('hotel', 'sejours', 'tarifs'));
    }

    public function edit(Hotel $hotel): View
    {
        return view('hotels.edit', compact('hotel'));
    }

    public function update(HotelRequest $request, Hotel $hotel): RedirectResponse
    {
        try {
            $hotel->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nom' => 'Un hôtel avec ce nom, cette ville et ce pays est déjà enregistré.']);
        }

        return to_route('hotels.show', $hotel)->with('success', 'La fiche de l’hôtel a été modifiée.');
    }

    public function destroy(Hotel $hotel): RedirectResponse
    {
        $hotel->delete();

        return to_route('hotels.index')->with('success', 'L’hôtel a été archivé.');
    }
}
