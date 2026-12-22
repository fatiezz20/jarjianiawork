<?php

namespace App\Http\Controllers;

use App\Models\DocumentPassager;
use App\Models\Passager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PassagerDocumentController extends Controller
{
    public function preview(Passager $passager, DocumentPassager $document): View
    {
        $this->ensureDocumentAccessEnabled();
        $this->ensureDestinationAccess($passager);
        $this->ensureDocumentExists($document);

        $label = DocumentPassager::TYPES[$document->type_document];
        $fileUrl = route('passager-documents.file', [$passager, $document]);
        $downloadUrl = route('passager-documents.file', [
            'passager' => $passager,
            'document' => $document,
            'download' => 1,
        ]);
        $backUrl = route('dossiers.show', $passager->dossierClient);

        return view('dossiers.document-preview', compact(
            'backUrl',
            'downloadUrl',
            'document',
            'fileUrl',
            'label',
        ));
    }

    public function file(Request $request, Passager $passager, DocumentPassager $document): StreamedResponse
    {
        $this->ensureDocumentAccessEnabled();
        $this->ensureDestinationAccess($passager);
        $this->ensureDocumentExists($document);

        $label = DocumentPassager::TYPES[$document->type_document];
        $extension = pathinfo($document->fichier_path, PATHINFO_EXTENSION);
        $filename = Str::slug($label).'.'.$extension;
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return Storage::disk('local')->response(
            $document->fichier_path,
            $filename,
            [
                'Content-Type' => $document->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            $disposition
        );
    }

    private function ensureDocumentExists(DocumentPassager $document): void
    {
        abort_unless(
            array_key_exists($document->type_document, DocumentPassager::TYPES)
                && Storage::disk('local')->exists($document->fichier_path),
            404
        );
    }

    private function ensureDestinationAccess(Passager $passager): void
    {
        $user = auth()->user();

        if (! $user?->isScopedByDestination()) {
            return;
        }

        $passager->loadMissing('dossierClient.groupeAgence.groupe.voyage');
        $destinationId = $passager->dossierClient?->groupeAgence?->groupe?->voyage?->destination_id;

        abort_unless(
            is_string($destinationId) && $user->canAccessDestination($destinationId),
            404
        );
    }

    private function ensureDocumentAccessEnabled(): void
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
    }
}
