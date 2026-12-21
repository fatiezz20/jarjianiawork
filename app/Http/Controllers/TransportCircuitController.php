<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransportCircuitRequest;
use App\Models\Transport;
use App\Models\TransportTip;
use App\Services\TransportCircuitPdf;
use App\Services\TransportDevisService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransportCircuitController extends Controller
{
    public function __construct(private TransportDevisService $devisService) {}

    public function edit(Transport $transport): View|RedirectResponse
    {
        $transport->load(['groupe.voyage', 'jours.etapes', 'jours.extras', 'devis.jours']);
        abort_unless($transport->disponible(), 404);

        if ($this->devisService->programme($transport) !== null) {
            return to_route('transport.show', $transport);
        }

        $etat = $this->devisService->formulaire($transport, 'initial');

        return view('transport.circuit', compact('transport', 'etat'));
    }

    public function update(TransportCircuitRequest $request, Transport $transport): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);
        $saisie = $request->validated();
        $jours = $saisie['jours'];

        DB::transaction(function () use ($transport, $jours, $saisie): void {
            $transport = Transport::query()->lockForUpdate()->findOrFail($transport->id);
            abort_if($this->devisService->programme($transport) !== null, 404);
            $existants = $transport->jours()->get()->keyBy('id');
            $conserves = collect($jours)->pluck('id')->filter();

            if ($conserves->diff($existants->keys())->isNotEmpty()) {
                throw ValidationException::withMessages(['jours' => 'Une journée ne fait pas partie de ce circuit. Rechargez la page.']);
            }

            foreach ($existants->except($conserves->all()) as $jour) {
                if ($jour->extras()->exists()) {
                    throw ValidationException::withMessages(['jours' => 'Une journée associée à un trajet EXTRA doit être conservée.']);
                }

                $jour->delete();
            }

            $prix = [];
            $etat = $this->devisService->formulaire($transport, 'initial');

            foreach ($jours as $index => $data) {
                $position = $index + 1;
                $jour = $existants->get($data['id'] ?? '') ?? $transport->jours()->make();
                $jour->fill(Arr::only($data, ['date', 'titre', 'notes']) + ['numero_jour' => $position, 'ordre' => $position])->save();
                $jour->etapes()->delete();

                foreach ($data['etapes'] ?? [] as $etapeIndex => $etape) {
                    $jour->etapes()->create($etape + ['ordre' => $etapeIndex + 1]);
                }

                $prix[$jour->id] = ['prix' => $data['prix'] ?? null, 'notes' => $etat['prixJours']->get($jour->id)?->notes];
            }

            if (isset($saisie['enregistrer_prix'])) {
                $this->devisService->enregistrer($transport, [
                    'type_devis' => 'initial',
                    'action' => 'brouillon',
                    'brouillon_id' => $saisie['brouillon_id'] ?? null,
                    'revision' => $saisie['revision'] ?? null,
                    'prix_forfait' => $saisie['prix_forfait'] ?? null,
                    'notes_generales' => $etat['source']?->notes_generales,
                    'jours' => $prix,
                    'extras' => $etat['prixExtras']->intersectByKeys($etat['extrasOuverts'])->map(fn ($proposition): array => [
                        'prix' => $proposition->prix_propose, 'devise' => $proposition->devise,
                    ])->all(),
                ]);
            }
        }, attempts: 3);

        return to_route('transport.show', $transport)->with('success', 'Le circuit a été enregistré.');
    }

    public function ajouterExtra(Request $request, Transport $transport): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);
        $data = $request->validate([
            'transport_jour_id' => ['nullable', 'uuid'],
            'date' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'max:255'],
            'itineraire' => ['nullable', 'string', 'max:4000'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        DB::transaction(function () use ($transport, $data): void {
            $transport = Transport::query()->lockForUpdate()->findOrFail($transport->id);
            abort_if($this->devisService->programme($transport) !== null, 404);

            if (isset($data['transport_jour_id'])) {
                $jour = $transport->jours()->findOrFail($data['transport_jour_id']);
            } else {
                $ordre = $transport->jours()->reorder()->max('ordre') + 1;
                $jour = $transport->jours()->create([
                    'numero_jour' => $ordre, 'ordre' => $ordre, 'date' => $data['date'], 'titre' => 'Journée supplémentaire',
                    'extra_seulement' => true,
                ]);
            }

            $transport->extras()->create(array_replace($data, ['transport_jour_id' => $jour->id, 'statut' => 'en_attente']));
        }, attempts: 3);

        return back()->with('success', 'Le trajet EXTRA a été ajouté.');
    }

    public function enregistrerTip(Request $request, Transport $transport, ?TransportTip $tip = null): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);
        $data = $request->validate([
            'nom_chauffeur' => ['nullable', 'string', 'max:150'],
            'montant' => ['required', 'regex:/^\d{1,10}(\.\d{1,4})?$/D', 'numeric', 'gt:0'],
            'devise' => ['required', 'regex:/^[A-Z]{3}$/D'],
            'date_versement' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        DB::transaction(function () use ($transport, $tip, $data): void {
            $tips = Transport::query()->lockForUpdate()->findOrFail($transport->id)->tips();
            $pourboire = $tip === null ? $tips->make() : $tips->findOrFail($tip->id);
            $pourboire->fill($data)->save();
        }, attempts: 3);

        return back()->with('success', 'Le pourboire a été enregistré.');
    }

    public function supprimerTip(Transport $transport, TransportTip $tip): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);

        DB::transaction(function () use ($transport, $tip): void {
            Transport::query()->lockForUpdate()->findOrFail($transport->id)->tips()->findOrFail($tip->id)->delete();
        }, attempts: 3);

        return back()->with('success', 'Le pourboire a été supprimé.');
    }

    public function pdf(Request $request, Transport $transport, TransportCircuitPdf $pdf): StreamedResponse
    {
        abort_unless($transport->disponible(), 404);
        $transport->loadMissing('groupe.voyage');
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ($transport->groupe?->voyage === null
                || ! $user->canAccessDestination((string) $transport->groupe->voyage->destination_id))) {
            abort(404);
        }

        $devis = null;

        if ($request->routeIs('transport.circuit.devis-pdf')) {
            $version = $request->validate(['version' => ['required', 'uuid']])['version'];
            $devis = $transport->devis()->with(['jours', 'extras.extra'])->findOrFail($version);
        }

        return $pdf->download($transport, $devis);
    }
}
