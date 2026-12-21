<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransportDevisRequest;
use App\Models\TransportLienPartage;
use App\Services\TransportCircuitPdf;
use App\Services\TransportDevisService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransportPortailController extends Controller
{
    public function __construct(private TransportDevisService $devisService) {}

    public function show(Request $request, string $token): View
    {
        $lien = $this->lien($request);
        $transport = $lien->transport;
        $type = $request->query('type');
        abort_unless($type === null || in_array($type, ['initial', 'complementaire'], true), 404);
        abort_if($lien->saisie_tarifs && $type === 'complementaire', 404);

        $etat = $this->devisService->formulaire($transport, $lien->saisie_tarifs ? 'initial' : $type, $lien);
        $circuit = $this->devisService->circuit($transport);
        $page = $lien->saisie_tarifs ? 'transport.saisie-lien' : 'transport.portail';

        return view($page, compact('token', 'transport', 'etat', 'circuit'));
    }

    public function update(TransportDevisRequest $request, string $token): RedirectResponse
    {
        $lien = $this->lien($request);
        $data = $request->validated();
        $url = TransportLienPartage::url($token, $data['type_devis']);

        try {
            $devis = $this->devisService->enregistrer($lien->transport, $data, $lien, saisieLimitee: $lien->saisie_tarifs ?? false);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($url);
        }

        return redirect()->away($url)
            ->with('success', $devis->statut === 'soumis' ? 'Votre devis a été envoyé.' : 'Votre brouillon a été enregistré.');
    }

    public function pdf(Request $request, TransportCircuitPdf $pdf): StreamedResponse
    {
        $lien = $this->lien($request);
        abort_if($lien->saisie_tarifs, 404);
        $transport = $lien->transport;
        $version = $request->query('version');
        abort_unless($version === null || (is_string($version) && Str::isUuid($version)), 404);
        $devis = $version === null ? null : $transport->devis()
            ->where('transport_lien_partage_id', $lien->id)
            ->with(['jours', 'extras.extra'])
            ->findOrFail($version);

        return $pdf->download($transport, $devis);
    }

    private function lien(Request $request): TransportLienPartage
    {
        return $request->attributes->get('transportShare');
    }
}
