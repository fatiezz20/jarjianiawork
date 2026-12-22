<?php

namespace App\Http\Controllers;

use App\Models\DossierClient;
use App\Models\Groupe;
use App\Models\Voyage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $isDestinationScoped = $user->isScopedByDestination();
        $destinationIds = $user->destinationIds();
        $firstName = str($user->name)->squish()->before(' ')->toString();
        $today = today()->toDateString();

        $voyagesQuery = Voyage::query();
        if ($isDestinationScoped) {
            $voyagesQuery->whereIn('destination_id', $destinationIds);
        }

        $groupesQuery = Groupe::query()->whereHas(
            'voyage',
            function (Builder $query) use ($destinationIds, $isDestinationScoped): void {
                if ($isDestinationScoped) {
                    $query->whereIn('destination_id', $destinationIds);
                }
            }
        );

        $dossiersQuery = DossierClient::query()->whereHas(
            'groupeAgence.groupe.voyage',
            function (Builder $query) use ($destinationIds, $isDestinationScoped): void {
                if ($isDestinationScoped) {
                    $query->whereIn('destination_id', $destinationIds);
                }
            }
        );

        $stats = collect([
            [
                'module' => 'voyages',
                'label' => 'Voyages',
                'value' => (clone $voyagesQuery)->count(),
                'icon' => 'flight_takeoff',
                'route' => 'voyages.index',
            ],
            [
                'module' => 'groupes',
                'label' => 'Groupes',
                'value' => (clone $groupesQuery)->count(),
                'icon' => 'groups',
                'route' => 'groupes.index',
            ],
            [
                'module' => 'dossiers',
                'label' => 'Dossiers clients',
                'value' => (clone $dossiersQuery)->count(),
                'icon' => 'folder_shared',
                'route' => 'dossiers.index',
            ],
            [
                'module' => 'groupes',
                'label' => 'Départs à venir',
                'value' => (clone $groupesQuery)
                    ->whereDate('date_depart', '>=', $today)
                    ->count(),
                'icon' => 'calendar_month',
                'route' => 'groupes.index',
            ],
        ])->filter(fn (array $stat): bool => $user->canAccessModule($stat['module']))
            ->values();

        $upcomingDepartures = $user->canAccessModule('groupes')
            ? (clone $groupesQuery)
                ->whereDate('date_depart', '>=', $today)
                ->with($isDestinationScoped
                    ? ['voyage:id,nom,destination_id']
                    : ['voyage:id,nom,destination,destination_id', 'voyage.destinationRelation:id,nom'])
                ->orderBy('date_depart')
                ->limit(5)
                ->get()
            : collect();

        return view('dashboard.index', compact(
            'firstName',
            'isDestinationScoped',
            'stats',
            'upcomingDepartures',
        ));
    }
}
