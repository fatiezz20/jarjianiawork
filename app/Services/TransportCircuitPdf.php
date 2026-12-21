<?php

namespace App\Services;

use App\Models\Transport;
use App\Models\TransportDevis;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransportCircuitPdf
{
    public function __construct(private TransportDevisService $devisService, private TransportCouts $couts) {}

    public function download(Transport $transport, ?TransportDevis $devis = null): StreamedResponse
    {
        $circuit = $devis?->circuit_snapshot ?? $this->devisService->circuit($transport);
        $prixJours = $devis?->jours->keyBy('transport_jour_id') ?? collect();
        $prixExtras = $devis?->extras->keyBy('transport_extra_id') ?? collect();
        $titre = $devis === null ? 'Circuit transport' : 'Circuit et devis - version '.$devis->version;
        $lignes = [[$titre, true], ['Groupe '.$transport->groupe->reference, false], ['', false]];

        if ($devis !== null && ($montant = $this->couts->montantDevis($devis)) !== null) {
            $lignes[] = ['Prix du devis : '.TransportCouts::formater($montant).' '.$devis->devise, true];
        }

        foreach ($circuit as $jour) {
            $lignes[] = ['', false];
            $lignes[] = [trim('Jour '.$jour['numero'].' - '.$jour['date'].' '.$jour['titre']), true];
            $prix = $prixJours->get($jour['id'])?->prix;

            if ($prix !== null) {
                $lignes[] = ['Prix de la journée : '.TransportCouts::formater(TransportCouts::unites($prix)).' '.$devis->devise, false];
            }

            foreach ($jour['etapes'] as $index => $etape) {
                $heure = $etape['horaire'] ? $etape['horaire'].' - ' : '';
                $lignes[] = [($index + 1).'. '.$heure.$etape['nom'], false];

                if (filled($etape['description'])) {
                    $lignes[] = [$etape['description'], false];
                }
            }

            if (filled($jour['notes'])) {
                $lignes[] = [$jour['notes'], false];
            }

            foreach ($jour['extras'] as $extra) {
                $lignes[] = ['EXTRA - '.$extra['date'].' - '.$extra['description'], true];

                if (filled($extra['itineraire'])) {
                    $lignes[] = [$extra['itineraire'], false];
                }

                $prix = $prixExtras->get($extra['id']);

                if ($prix !== null) {
                    $lignes[] = ['Prix EXTRA : '.TransportCouts::formater(TransportCouts::unites($prix->prix_propose)).' '.$prix->devise, false];
                }
            }
        }

        $pdf = $this->document($lignes);

        return response()->streamDownload(static function () use ($pdf): void {
            echo $pdf;
        }, $devis === null ? 'circuit-transport.pdf' : 'devis-transport-v'.$devis->version.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param list<array{string, bool}> $lignes */
    private function document(array $lignes): string
    {
        $objets = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $texte = [];

        foreach ($lignes as [$ligne, $gras]) {
            $ligne = str_replace([' ', "\r", "\t"], [' ', '', ' '], $ligne);
            $ligne = iconv('UTF-8', 'Windows-1252//TRANSLIT', $ligne) ?: $ligne;

            foreach (explode("\n", wordwrap($ligne, 48, "\n", true)) as $fragment) {
                $texte[] = [$fragment, $gras];
            }
        }

        $pages = [];
        $blocs = array_chunk($texte, 46);

        foreach ($blocs as $index => $bloc) {
            $page = count($objets) + 1;
            $stream = $page + 1;
            $pages[] = "$page 0 R";
            $instructions = "BT\n46 793 Td\n";
            foreach ($bloc as [$ligne, $gras]) {
                $font = $gras ? 'F2' : 'F1';
                $instructions .= "/$font 11 Tf\n<".bin2hex($ligne)."> Tj\n0 -15 Td\n";
            }
            $pied = bin2hex('Jarjinia Workspace   |   '.($index + 1).' / '.count($blocs));
            $instructions .= "ET\nBT /F1 9 Tf 46 35 Td <$pied> Tj ET\n";
            $objets[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $stream 0 R >>";
            $objets[$stream] = '<< /Length '.strlen($instructions).">>\nstream\n".$instructions.'endstream';
        }

        $objets[2] = '<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ', $pages).'] >>';
        $pdf = "%PDF-1.4\n";
        $index = "0000000000 65535 f \n";

        foreach ($objets as $numero => $objet) {
            $index .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$numero 0 obj\n$objet\nendobj\n";
        }

        return $pdf."xref\n0 ".(count($objets) + 1)."\n".$index."trailer\n<< /Size ".(count($objets) + 1)." /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
