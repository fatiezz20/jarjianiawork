<?php

namespace App\Http\Controllers;

use App\Models\DocumentPassager;
use App\Models\DossierClient;
use App\Models\Passager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;
use RuntimeException;
use Throwable;

class PassagerController extends Controller
{
    private const PRIMARY_DOCUMENT_TYPES = ['passeport', 'visa', 'photo'];

    public function create(DossierClient $dossier): View
    {
        $documentsEnabled = app()->environment(['local', 'testing']);
        $additionalDocumentTypes = DocumentPassager::ADDITIONAL_TYPES;

        return view('dossiers.passagers.create', compact(
            'additionalDocumentTypes',
            'documentsEnabled',
            'dossier',
        ));
    }

    public function edit(DossierClient $dossier, Passager $passager): View
    {
        $documentsEnabled = app()->environment(['local', 'testing']);
        $additionalDocumentTypes = DocumentPassager::ADDITIONAL_TYPES;
        $documents = $documentsEnabled ? $passager->documents()->get()->keyBy('type_document') : collect();

        return view('dossiers.passagers.edit', compact(
            'additionalDocumentTypes',
            'documents',
            'documentsEnabled',
            'dossier',
            'passager',
        ));
    }

    public function store(Request $request, DossierClient $dossier): RedirectResponse
    {
        $this->savePassenger($dossier, $this->validatePassenger($request));

        return redirect()
            ->route('dossiers.show', $dossier)
            ->with('success', 'Le passager a été ajouté.');
    }

    public function update(Request $request, DossierClient $dossier, Passager $passager): RedirectResponse
    {
        $this->savePassenger($dossier, $this->validatePassenger($request), $passager);

        return redirect()
            ->route('dossiers.show', $dossier)
            ->with('success', 'Le passager a été modifié.');
    }

    public function destroy(DossierClient $dossier, Passager $passager): RedirectResponse
    {
        $documentPaths = DB::transaction(function () use ($dossier, $passager): array {
            $passager = $dossier->passagers()->lockForUpdate()->findOrFail($passager->getKey());
            $documentPaths = $passager->documents()->pluck('fichier_path')->all();
            $passager->delete();

            return $documentPaths;
        });

        foreach ($documentPaths as $documentPath) {
            if (! Storage::disk('local')->delete($documentPath)) {
                throw new RuntimeException('Impossible de supprimer un document associé au passager.');
            }
        }

        return redirect()
            ->route('dossiers.show', $dossier)
            ->with('success', 'Le passager et ses documents ont été supprimés.');
    }

    private function validatePassenger(Request $request): array
    {
        $additionalDocumentFiles = $request->file('documents_supplementaires', []);
        $hasAdditionalUploads = is_array($additionalDocumentFiles)
            && collect($additionalDocumentFiles)->contains(
                fn (mixed $document): bool => is_array($document)
                    && ($document['fichier'] ?? null) instanceof UploadedFile
            );
        $hasUploads = collect(self::PRIMARY_DOCUMENT_TYPES)
            ->contains(fn (string $field): bool => $request->hasFile($field))
            || $hasAdditionalUploads;

        if ($hasUploads) {
            $this->ensureDocumentUploadsEnabled();
        }

        $validator = Validator::make($request->all(), [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'passeport' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240'],
            'visa' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:10240'],
            'documents_supplementaires' => ['nullable', 'array'],
            'documents_supplementaires.*' => ['array'],
            'documents_supplementaires.*.type' => [
                'nullable',
                'string',
                Rule::in(array_keys(DocumentPassager::ADDITIONAL_TYPES)),
            ],
            'documents_supplementaires.*.fichier' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ], [
            'passeport.max' => 'Le passeport ne peut pas dépasser 10 Mo.',
            'visa.max' => 'Le visa ne peut pas dépasser 10 Mo.',
            'photo.max' => 'La photo ne peut pas dépasser 10 Mo.',
            'documents_supplementaires.*.fichier.max' => 'Chaque document supplémentaire ne peut pas dépasser 10 Mo.',
            'documents_supplementaires.*.type.in' => 'Le type de document supplémentaire est invalide.',
        ]);
        $validator->after(function (ValidationValidator $validator): void {
            $additionalDocuments = $validator->getData()['documents_supplementaires'] ?? [];

            if (! is_array($additionalDocuments)) {
                return;
            }

            $seenAdditionalTypes = [];

            foreach ($additionalDocuments as $index => $document) {
                if (! is_array($document)) {
                    continue;
                }

                $type = $document['type'] ?? null;
                $hasType = is_string($type) && trim($type) !== '';
                $hasFile = ($document['fichier'] ?? null) instanceof UploadedFile;

                if ($hasType && ! $hasFile) {
                    $validator->errors()->add(
                        "documents_supplementaires.{$index}.fichier",
                        'Veuillez sélectionner le fichier de ce document supplémentaire.'
                    );
                } elseif (! $hasType && $hasFile) {
                    $validator->errors()->add(
                        "documents_supplementaires.{$index}.type",
                        'Veuillez choisir le type de ce document supplémentaire.'
                    );
                }

                if ($hasType && is_string($type) && array_key_exists($type, DocumentPassager::ADDITIONAL_TYPES)) {
                    if (isset($seenAdditionalTypes[$type])) {
                        $validator->errors()->add(
                            "documents_supplementaires.{$index}.type",
                            'Ce type de document a déjà été ajouté.'
                        );
                    } else {
                        $seenAdditionalTypes[$type] = true;
                    }
                }
            }
        });

        return $validator->validate();
    }

    /**
     * @param  array{
     *     nom: string,
     *     prenom: string,
     *     passeport?: UploadedFile|null,
     *     visa?: UploadedFile|null,
     *     photo?: UploadedFile|null,
     *     documents_supplementaires?: array<array{type?: string|null, fichier?: UploadedFile|null}>|null
     * }  $validated
     */
    private function savePassenger(DossierClient $dossier, array $validated, ?Passager $passager = null): void
    {
        $uploads = [];
        foreach (self::PRIMARY_DOCUMENT_TYPES as $type) {
            if (isset($validated[$type])) {
                $uploads[$type] = $validated[$type];
            }
        }

        foreach ($validated['documents_supplementaires'] ?? [] as $document) {
            if (isset($document['fichier'])) {
                $uploads[$document['type']] = $document['fichier'];
            }
        }

        $storedPaths = [];

        try {
            $replacedPaths = DB::transaction(function () use ($dossier, $passager, $validated, $uploads, &$storedPaths): array {
                $passager = $passager === null
                    ? $dossier->passagers()->make()
                    : $dossier->passagers()->lockForUpdate()->findOrFail($passager->getKey());

                if (! $passager->fill([
                    'nom' => $validated['nom'],
                    'prenom' => $validated['prenom'],
                ])->save()) {
                    throw new RuntimeException('Impossible d’enregistrer le passager.');
                }

                $replacedPaths = [];
                foreach ($uploads as $type => $file) {
                    $previousPath = $this->storeDocument($passager, $file, $type, $storedPaths);
                    if ($previousPath !== null) {
                        $replacedPaths[] = $previousPath;
                    }
                }

                return $replacedPaths;
            });
        } catch (Throwable $exception) {
            $cleanupFailed = false;

            foreach ($storedPaths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    $cleanupFailed = true;
                }
            }

            if ($cleanupFailed) {
                throw new RuntimeException('Impossible de nettoyer les fichiers après un échec d’enregistrement.', previous: $exception);
            }

            throw $exception;
        }

        foreach ($replacedPaths as $documentPath) {
            if (! Storage::disk('local')->delete($documentPath)) {
                report(new RuntimeException('Impossible de supprimer l’ancien fichier d’un document remplacé.'));
            }
        }
    }

    /**
     * @param  list<string>  $storedPaths
     */
    private function storeDocument(Passager $passager, UploadedFile $file, string $type, array &$storedPaths): ?string
    {
        $document = $passager->documents()->firstOrNew(['type_document' => $type]);
        $previousPath = $document->fichier_path;
        $path = $file->store("passagers/{$passager->getKey()}/documents", 'local');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException("Impossible d’enregistrer le document {$type}.");
        }

        $storedPaths[] = $path;
        $mimeType = $file->getMimeType();

        if (! is_string($mimeType) || $mimeType === '') {
            throw new RuntimeException("Impossible de déterminer le type du document {$type}.");
        }

        if (! $document->fill([
            'fichier_path' => $path,
            'mime_type' => $mimeType,
        ])->save()) {
            throw new RuntimeException("Impossible d’enregistrer le document {$type}.");
        }

        return $previousPath === $path ? null : $previousPath;
    }

    private function ensureDocumentUploadsEnabled(): void
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
    }
}
