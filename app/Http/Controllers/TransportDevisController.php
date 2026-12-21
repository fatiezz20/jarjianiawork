<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransportDevisRequest;
use App\Models\Groupe;
use App\Models\Transport;
use App\Models\TransportDevis;
use App\Models\TransportDevisExtra;
use App\Models\TransportLienPartage;
use App\Services\TransportCouts;
use App\Services\TransportDevisService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransportDevisController extends Controller
{
    public function __construct(private TransportDevisService $devisService) {}

    public function edit(Request $request, Transport $transport, TransportCouts $couts): View
    {
        abort_unless($transport->disponible(), 404);
        $type = $request->validate(['type' => ['nullable', 'in:initial,complementaire']])['type'] ?? null;
        $etat = $this->devisService->formulaire($transport, $type);
        $circuit = $this->devisService->circuit($transport);
        $montants = $transport->devis->mapWithKeys(fn (TransportDevis $version): array => [
            $version->id => $couts->montantsDuDevisParDevise($version),
        ]);

        return view('transport.devis', compact('transport', 'etat', 'circuit', 'montants'));
    }

    public function update(TransportDevisRequest $request, Transport $transport): RedirectResponse
    {
        $devis = $this->devisService->enregistrer($transport, $request->validated());

        return to_route('transport.devis.edit', [$transport, 'type' => $devis->type_devis])
            ->with('success', $devis->statut === 'soumis' ? 'Le devis a été soumis.' : 'Le brouillon a été enregistré.');
    }

    public function choisirLien(Groupe $groupe, string $cle, TransportCouts $couts): RedirectResponse|View
    {
        $groupe->loadMissing('voyage');
        abort_unless($groupe->voyage !== null, 404);
        $user = auth()->user();
        if (app()->environment(['local', 'testing']) === false
            && $user?->isScopedByDestination()
            && ! $user->canAccessDestination((string) $groupe->voyage->destination_id)) {
            abort(404);
        }

        $transports = $groupe->transports()->with(['zones', 'transporteur', 'devis.jours', 'extras.propositions', 'tips'])->orderBy('id')->get();
        $ligne = $couts->parPays($transports)[$cle] ?? null;
        abort_if($ligne === null, 404);

        if (count($ligne['transports']) === 1) {
            return to_route('transport.lien.edit', $ligne['transports'][0]);
        }

        return view('transport.choisir-lien', compact('groupe', 'ligne'));
    }

    public function saisirLien(Request $request, Transport $transport): Response
    {
        abort_unless($transport->disponible(), 404);

        $etat = $this->devisService->formulaire($transport, 'initial');
        $circuit = $this->devisService->circuit($transport);
        $lienChiffre = $request->session()->pull('lien_transport_saisie.'.$transport->id);
        $urlPartage = $lienChiffre ? Crypt::decryptString($lienChiffre) : null;

        return response()->view('transport.saisie-lien', compact('transport', 'etat', 'circuit', 'urlPartage'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function enregistrerLien(TransportDevisRequest $request, Transport $transport): RedirectResponse
    {
        $url = route('transport.lien.edit', $transport);

        try {
            $devis = $this->devisService->enregistrer($transport, $request->validated(), saisieLimitee: true);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($url);
        }

        return redirect()->to($url)
            ->with('success', $devis->statut === 'soumis' ? 'Le devis a été soumis.' : 'Le brouillon a été enregistré.');
    }

    public function accepter(Transport $transport, TransportDevis $devis): RedirectResponse
    {
        $this->devisService->accepter($transport, $devis);

        return back()->with('success', 'Le devis initial a été accepté.');
    }

    public function deciderExtra(Request $request, Transport $transport, TransportDevisExtra $proposition): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:accepter,refuser']]);
        $this->devisService->deciderExtra($transport, $proposition, $data['decision'] === 'accepter');

        return back()->with('success', 'La décision concernant le prix de l’EXTRA a été enregistrée.');
    }

    public function creerLien(Request $request, Transport $transport): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);
        $data = $request->validate([
            'duree' => ['required', 'integer', 'between:1,90'],
            'saisie_tarifs' => ['sometimes', 'boolean'],
        ]);
        $saisieTarifs = (bool) ($data['saisie_tarifs'] ?? false);
        $url = rtrim((string) config('services.transport.portal_url'), '/');
        $adresse = parse_url($url);
        $hote = $adresse['host'] ?? null;
        $scheme = $adresse['scheme'] ?? null;
        $schemeAutorise = $scheme === 'https' || ($scheme === 'http' && app()->isLocal());

        if (! $hote || ! $schemeAutorise || strcasecmp($hote, $request->getHost()) === 0
            || strcasecmp($hote, (string) parse_url(config('app.url'), PHP_URL_HOST)) === 0
            || array_intersect(['user', 'pass', 'query', 'fragment', 'path'], array_keys($adresse)) !== []) {
            throw ValidationException::withMessages(['duree' => 'Configurez TRANSPORT_PORTAL_URL avec une origine dédiée au portail.']);
        }

        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($transport, $token, $data, $saisieTarifs): void {
            Transport::query()->lockForUpdate()->findOrFail($transport->id)->liens()->create([
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays((int) $data['duree']),
                'saisie_tarifs' => $saisieTarifs,
            ]);
        }, attempts: 3);

        $lienChiffre = Crypt::encryptString(TransportLienPartage::url($token));

        return $saisieTarifs
            ? to_route('transport.lien.edit', $transport)->with('lien_transport_saisie.'.$transport->id, $lienChiffre)
            : back()->with('lien_transport', $lienChiffre);
    }

    public function revoquerLien(Transport $transport, TransportLienPartage $lien): RedirectResponse
    {
        abort_unless($transport->disponible(), 404);

        DB::transaction(function () use ($transport, $lien): void {
            $lien = Transport::query()->lockForUpdate()->findOrFail($transport->id)->liens()->findOrFail($lien->id);
            $lien->update(['revoked_at' => $lien->revoked_at ?? now()]);
        }, attempts: 3);

        return back()->with('success', 'Le lien a été révoqué.');
    }
}
