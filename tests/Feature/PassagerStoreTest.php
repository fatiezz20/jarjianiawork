<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\DocumentPassager;
use App\Models\DossierClient;
use App\Models\Groupe;
use App\Models\GroupeAgence;
use App\Models\Passager;
use App\Models\Voyage;
use App\Models\VoyageAgence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PassagerStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_adds_a_passenger_to_the_selected_dossier_and_displays_escaped_name(): void
    {
        $dossier = $this->createDossier('DOS-PASSAGER-001');
        $otherDossier = $this->createDossier('DOS-PASSAGER-002');

        $response = $this->post(route('dossiers.passagers.store', $dossier), [
            'prenom' => "<script>alert('x')</script>",
            'nom' => 'Alaoui',
            'dossier_client_id' => $otherDossier->id,
        ]);

        $response->assertRedirect(route('dossiers.show', $dossier))
            ->assertSessionHas('success', 'Le passager a été ajouté.');

        $passager = Passager::query()->where('nom', 'Alaoui')->firstOrFail();
        $this->assertSame($dossier->id, $passager->dossier_client_id);
        $this->assertDatabaseCount('passagers', 1);

        $this->get(route('dossiers.show', $dossier))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertSeeText('Alaoui');
    }

    public function test_store_rejects_missing_passenger_names_without_creating_a_record(): void
    {
        $dossier = $this->createDossier('DOS-PASSAGER-EMPTY');
        $formUrl = route('dossiers.passagers.create', $dossier);

        $response = $this->from($formUrl)
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
            ]);

        $response->assertRedirect($formUrl)
            ->assertSessionHasErrors('nom');

        $this->assertDatabaseCount('passagers', 0);
    }

    public function test_store_rejects_a_passenger_name_longer_than_the_database_column_limit(): void
    {
        $dossier = $this->createDossier('DOS-PASSAGER-LONG');
        $formUrl = route('dossiers.passagers.create', $dossier);

        $response = $this->from($formUrl)
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => str_repeat('a', 256),
                'nom' => 'Alaoui',
            ]);

        $response->assertRedirect($formUrl)
            ->assertSessionHasErrors('prenom');

        $this->assertDatabaseCount('passagers', 0);
    }

    public function test_update_displays_the_passenger_and_saves_name_changes(): void
    {
        $dossier = $this->createDossier('DOS-PASSAGER-EDIT');
        $passager = $dossier->passagers()->create([
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);

        $this->get(route('dossiers.passagers.edit', [$dossier, $passager]))
            ->assertOk()
            ->assertSeeText('Modifier le passager')
            ->assertSee('value="Sara"', false)
            ->assertSee('value="Alaoui"', false)
            ->assertSeeText('Sélectionnez les fichiers à ajouter ou à remplacer.');

        $response = $this->put(route('dossiers.passagers.update', [$dossier, $passager]), [
            'prenom' => 'Nadia',
            'nom' => 'Idrissi',
        ]);

        $response->assertRedirect(route('dossiers.show', $dossier))
            ->assertSessionHas('success', 'Le passager a été modifié.');

        $this->assertDatabaseHas('passagers', [
            'id' => $passager->id,
            'dossier_client_id' => $dossier->id,
            'prenom' => 'Nadia',
            'nom' => 'Idrissi',
        ]);
    }

    public function test_edit_can_add_and_replace_passenger_documents(): void
    {
        $disk = Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-EDIT-DOCUMENTS');
        $passager = $dossier->passagers()->create(['prenom' => 'Sara', 'nom' => 'Alaoui']);
        $directory = "passagers/{$passager->id}/documents";
        $passport = $passager->documents()->create([
            'type_document' => 'passeport',
            'fichier_path' => "$directory/passeport.pdf",
            'mime_type' => 'application/pdf',
        ]);
        $cin = $passager->documents()->create([
            'type_document' => 'cin',
            'fichier_path' => "$directory/cin.pdf",
            'mime_type' => 'application/pdf',
        ]);
        $visa = $passager->documents()->create([
            'type_document' => 'visa',
            'fichier_path' => "$directory/visa.pdf",
            'mime_type' => 'application/pdf',
        ]);
        foreach ([$passport, $cin, $visa] as $document) {
            $disk->put($document->fichier_path, '%PDF-1.4 test');
        }

        $this->get(route('dossiers.passagers.edit', [$dossier, $passager]))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="passeport"', false)
            ->assertSee('name="documents_supplementaires[0][fichier]"', false)
            ->assertSee(route('passager-documents.preview', [$passager, $passport]), false)
            ->assertSee(route('passager-documents.preview', [$passager, $cin]), false);

        $this->post(route('dossiers.passagers.update', [$dossier, $passager]), [
            '_method' => 'PUT',
            'prenom' => 'Nadia',
            'nom' => 'Alaoui',
            'passeport' => UploadedFile::fake()->image('nouveau-passeport.jpg'),
            'photo' => UploadedFile::fake()->image('photo.png'),
            'documents_supplementaires' => [
                ['type' => 'cin', 'fichier' => UploadedFile::fake()->create('nouvelle-cin.pdf', 10, 'application/pdf')],
            ],
        ])->assertRedirect(route('dossiers.show', $dossier))
            ->assertSessionHas('success', 'Le passager a été modifié.');

        $this->assertDatabaseHas('passagers', ['id' => $passager->id, 'prenom' => 'Nadia']);
        $this->assertDatabaseCount('documents_passagers', 4);
        $this->assertDatabaseHas('documents_passagers', ['id' => $passport->id, 'mime_type' => 'image/jpeg']);
        $photo = $passager->documents()->where('type_document', 'photo')->firstOrFail();

        $disk->assertExists([$passport->fresh()->fichier_path, $cin->fresh()->fichier_path, $photo->fichier_path, $visa->fichier_path]);
        $disk->assertMissing([$passport->fichier_path, $cin->fichier_path]);
    }

    public function test_update_rejects_an_additional_document_without_a_type(): void
    {
        $disk = Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-EDIT-DOCUMENT-TYPE');
        $passager = $dossier->passagers()->create(['prenom' => 'Sara', 'nom' => 'Alaoui']);
        $editUrl = route('dossiers.passagers.edit', [$dossier, $passager]);

        $this->from($editUrl)->put(route('dossiers.passagers.update', [$dossier, $passager]), [
            'prenom' => 'Nadia',
            'nom' => 'Alaoui',
            'documents_supplementaires' => [
                ['fichier' => UploadedFile::fake()->create('cin.pdf', 10, 'application/pdf')],
            ],
        ])->assertRedirect($editUrl)
            ->assertSessionHasErrors(['documents_supplementaires.0.type' => 'Veuillez choisir le type de ce document supplémentaire.']);

        $this->assertDatabaseHas('passagers', ['id' => $passager->id, 'prenom' => 'Sara']);
        $this->assertDatabaseCount('documents_passagers', 0);
        $disk->assertEmpty();
    }

    public function test_update_keeps_the_original_document_when_saving_a_replacement_fails(): void
    {
        $disk = Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-EDIT-DOCUMENT-FAILURE');
        $passager = $dossier->passagers()->create(['prenom' => 'Sara', 'nom' => 'Alaoui']);
        $documentPath = "passagers/{$passager->id}/documents/passeport.pdf";
        $document = $passager->documents()->create([
            'type_document' => 'passeport',
            'fichier_path' => $documentPath,
            'mime_type' => 'application/pdf',
        ]);
        $disk->put($documentPath, '%PDF-1.4 test');
        DocumentPassager::saving(fn (DocumentPassager $document): ?bool => $document->type_document === 'visa' ? false : null);

        $this->put(route('dossiers.passagers.update', [$dossier, $passager]), [
            'prenom' => 'Nadia',
            'nom' => 'Alaoui',
            'passeport' => UploadedFile::fake()->create('nouveau-passeport.pdf', 10, 'application/pdf'),
            'visa' => UploadedFile::fake()->create('visa.pdf', 10, 'application/pdf'),
        ])->assertServerError();

        $this->assertDatabaseHas('passagers', ['id' => $passager->id, 'prenom' => 'Sara']);
        $this->assertDatabaseHas('documents_passagers', ['id' => $document->id, 'fichier_path' => $documentPath]);
        $this->assertDatabaseCount('documents_passagers', 1);
        $disk->assertExists($documentPath);
        $disk->assertCount(dirname($documentPath), 1);
    }

    public function test_update_rejects_missing_passenger_names(): void
    {
        $dossier = $this->createDossier('DOS-PASSAGER-EDIT-INVALID');
        $passager = $dossier->passagers()->create([
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);
        $editUrl = route('dossiers.passagers.edit', [$dossier, $passager]);

        $response = $this->from($editUrl)
            ->put(route('dossiers.passagers.update', [$dossier, $passager]), [
                'prenom' => '',
                'nom' => 'Alaoui',
            ]);

        $response->assertRedirect($editUrl)
            ->assertSessionHasErrors('prenom');

        $this->assertDatabaseHas('passagers', [
            'id' => $passager->id,
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);
    }

    public function test_destroy_removes_the_passenger_and_private_documents(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DELETE');
        $passager = $dossier->passagers()->create([
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);
        $documentPath = "passagers/{$passager->id}/documents/passeport.pdf";
        $passager->documents()->create([
            'type_document' => 'passeport',
            'fichier_path' => $documentPath,
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('local')->put($documentPath, '%PDF-1.4 test');

        $response = $this->delete(route('dossiers.passagers.destroy', [$dossier, $passager]));

        $response->assertRedirect(route('dossiers.show', $dossier))
            ->assertSessionHas('success', 'Le passager et ses documents ont été supprimés.');

        $this->assertDatabaseMissing('passagers', ['id' => $passager->id]);
        $this->assertDatabaseCount('documents_passagers', 0);
        Storage::disk('local')->assertMissing($documentPath);
    }

    public function test_nested_passenger_routes_do_not_access_another_dossiers_passenger(): void
    {
        $dossier = $this->createDossier('DOS-PASSAGER-SCOPE-ONE');
        $otherDossier = $this->createDossier('DOS-PASSAGER-SCOPE-TWO');
        $passager = $otherDossier->passagers()->create([
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);

        $this->get(route('dossiers.passagers.edit', [$dossier, $passager]))
            ->assertNotFound();
        $this->put(route('dossiers.passagers.update', [$dossier, $passager]), [
            'prenom' => 'Nadia',
            'nom' => 'Idrissi',
        ])->assertNotFound();
        $this->delete(route('dossiers.passagers.destroy', [$dossier, $passager]))
            ->assertNotFound();

        $this->assertDatabaseHas('passagers', [
            'id' => $passager->id,
            'dossier_client_id' => $otherDossier->id,
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);
    }

    public function test_store_saves_passenger_documents_and_displays_preview_and_download_links(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENTS');

        $this->get(route('dossiers.passagers.create', $dossier))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="passeport"', false)
            ->assertSee('name="documents_supplementaires[0][type]"', false)
            ->assertDontSeeText('Ajouter un document supplémentaire')
            ->assertSeeText('Formats acceptés : PDF, JPG et PNG.');

        $response = $this->post(route('dossiers.passagers.store', $dossier), [
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
            'passeport' => UploadedFile::fake()->create('passeport.pdf', 10, 'application/pdf'),
            'visa' => UploadedFile::fake()->create('visa.pdf', 10, 'application/pdf'),
            'photo' => UploadedFile::fake()->image('photo.png'),
            'documents_supplementaires' => [
                [
                    'type' => 'cin',
                    'fichier' => UploadedFile::fake()->create('cin.pdf', 10, 'application/pdf'),
                ],
                [
                    'type' => 'releve_bancaire',
                    'fichier' => UploadedFile::fake()->create('releve.pdf', 10, 'application/pdf'),
                ],
                [
                    'type' => 'prise_en_charge',
                    'fichier' => UploadedFile::fake()->create('prise-en-charge.pdf', 10, 'application/pdf'),
                ],
            ],
        ]);

        $response->assertRedirect(route('dossiers.show', $dossier))
            ->assertSessionHas('success', 'Le passager a été ajouté.');

        $passager = Passager::query()->where('nom', 'Alaoui')->firstOrFail();
        $this->assertDatabaseCount('documents_passagers', 6);
        $this->assertDatabaseHas('documents_passagers', [
            'passager_id' => $passager->id,
            'type_document' => 'cin',
            'mime_type' => 'application/pdf',
        ]);
        $this->assertDatabaseHas('documents_passagers', [
            'passager_id' => $passager->id,
            'type_document' => 'releve_bancaire',
        ]);
        $this->assertDatabaseHas('documents_passagers', [
            'passager_id' => $passager->id,
            'type_document' => 'prise_en_charge',
        ]);

        $passport = $passager->documents()->where('type_document', 'passeport')->firstOrFail();
        Storage::disk('local')->assertExists($passport->fichier_path);

        $this->get(route('dossiers.show', $dossier))
            ->assertOk()
            ->assertSee(route('passager-documents.preview', [$passager, $passport]), false)
            ->assertSeeText('CIN')
            ->assertSeeText('Voir le document');

        $this->get(route('passager-documents.preview', [$passager, $passport]))
            ->assertOk()
            ->assertSeeText('Télécharger')
            ->assertSee(route('passager-documents.file', [$passager, $passport]), false);

        $fileResponse = $this->get(route('passager-documents.file', [$passager, $passport]));
        $fileResponse
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith(
            'inline;',
            $fileResponse->headers->get('content-disposition')
        );

        $downloadResponse = $this->get(route('passager-documents.file', [
            'passager' => $passager,
            'document' => $passport,
            'download' => 1,
        ]));
        $downloadResponse->assertOk();
        $this->assertStringStartsWith(
            'attachment;',
            $downloadResponse->headers->get('content-disposition')
        );
    }

    public function test_store_rejects_a_document_with_a_mismatched_extension(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-EXTENSION');

        $response = $this->from(route('dossiers.passagers.create', $dossier))
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
                'nom' => 'Alaoui',
                'passeport' => UploadedFile::fake()->create('passeport.txt', 10, 'application/pdf'),
            ]);

        $response->assertRedirect(route('dossiers.passagers.create', $dossier))
            ->assertSessionHasErrors('passeport');

        $this->assertDatabaseCount('passagers', 0);
        $this->assertDatabaseCount('documents_passagers', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_rejects_a_document_with_an_invalid_mime_type(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-MIME');

        $response = $this->from(route('dossiers.passagers.create', $dossier))
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
                'nom' => 'Alaoui',
                'passeport' => UploadedFile::fake()->create('passeport.pdf', 10, 'text/plain'),
            ]);

        $response->assertRedirect(route('dossiers.passagers.create', $dossier))
            ->assertSessionHasErrors('passeport');

        $this->assertDatabaseCount('passagers', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_rejects_an_unsupported_additional_document_type(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-TYPE');

        $response = $this->from(route('dossiers.passagers.create', $dossier))
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
                'nom' => 'Alaoui',
                'documents_supplementaires' => [
                    [
                        'fichier' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
                        'type' => 'autre',
                    ],
                ],
            ]);

        $response->assertRedirect(route('dossiers.passagers.create', $dossier))
            ->assertSessionHasErrors('documents_supplementaires.0.type');

        $this->assertDatabaseCount('passagers', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_rejects_the_same_additional_document_type_more_than_once(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DUPLICATE-DOCUMENT-TYPE');

        $response = $this->from(route('dossiers.passagers.create', $dossier))
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
                'nom' => 'Alaoui',
                'documents_supplementaires' => [
                    [
                        'type' => 'cin',
                        'fichier' => UploadedFile::fake()->create('cin.pdf', 10, 'application/pdf'),
                    ],
                    [
                        'type' => 'cin',
                        'fichier' => UploadedFile::fake()->create('cin-2.pdf', 10, 'application/pdf'),
                    ],
                ],
            ]);

        $response->assertRedirect(route('dossiers.passagers.create', $dossier))
            ->assertSessionHasErrors([
                'documents_supplementaires.1.type' => 'Ce type de document a déjà été ajouté.',
            ]);

        $this->assertDatabaseCount('passagers', 0);
        $this->assertDatabaseCount('documents_passagers', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_requires_an_additional_document_type_when_a_file_is_uploaded(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-MISSING-TYPE');

        $response = $this->from(route('dossiers.passagers.create', $dossier))
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
                'nom' => 'Alaoui',
                'documents_supplementaires' => [
                    [
                        'fichier' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
                    ],
                ],
            ]);

        $response->assertRedirect(route('dossiers.passagers.create', $dossier))
            ->assertSessionHasErrors('documents_supplementaires.0.type');

        $this->assertDatabaseCount('passagers', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_requires_an_additional_document_file_when_a_type_is_selected(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-MISSING-FILE');

        $response = $this->from(route('dossiers.passagers.create', $dossier))
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
                'nom' => 'Alaoui',
                'documents_supplementaires' => [
                    [
                        'type' => 'cin',
                    ],
                ],
            ]);

        $response->assertRedirect(route('dossiers.passagers.create', $dossier))
            ->assertSessionHasErrors('documents_supplementaires.0.fichier');

        $this->assertDatabaseCount('passagers', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_rejects_documents_larger_than_ten_megabytes(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-SIZE');

        $response = $this->from(route('dossiers.passagers.create', $dossier))
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Sara',
                'nom' => 'Alaoui',
                'passeport' => UploadedFile::fake()->create('passeport.pdf', 10241, 'application/pdf'),
            ]);

        $response->assertRedirect(route('dossiers.passagers.create', $dossier))
            ->assertSessionHasErrors([
                'passeport' => 'Le passeport ne peut pas dépasser 10 Mo.',
            ]);

        $this->assertDatabaseCount('passagers', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_document_upload_and_file_routes_return_not_found_outside_local_and_testing(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-ENVIRONMENT');
        $passager = $dossier->passagers()->create([
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);
        $document = $passager->documents()->create([
            'type_document' => 'passeport',
            'fichier_path' => 'passagers/'.$passager->id.'/documents/passeport.pdf',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('local')->put($document->fichier_path, '%PDF-1.4 test');
        app()->detectEnvironment(fn (): string => 'production');

        $this->get(route('passager-documents.file', [$passager, $document]))
            ->assertNotFound();

        $this->get(route('dossiers.passagers.create', $dossier))
            ->assertOk()
            ->assertDontSee('name="passeport"', false)
            ->assertSeeText('La gestion des documents est disponible uniquement en environnement local ou de test.');

        $this->get(route('dossiers.passagers.edit', [$dossier, $passager]))
            ->assertOk()
            ->assertDontSee('name="passeport"', false)
            ->assertDontSee(route('passager-documents.preview', [$passager, $document]), false);

        $csrfToken = 'document-upload-csrf-token';
        $this->withSession(['_token' => $csrfToken])
            ->withHeader('X-CSRF-TOKEN', $csrfToken)
            ->post(route('dossiers.passagers.store', $dossier), [
                'prenom' => 'Nadia',
                'nom' => 'Idrissi',
                'passeport' => UploadedFile::fake()->create('passeport.pdf', 10, 'application/pdf'),
            ])
            ->assertNotFound();

        $this->put(route('dossiers.passagers.update', [$dossier, $passager]), [
            'prenom' => 'Nadia',
            'nom' => 'Idrissi',
            'passeport' => UploadedFile::fake()->create('passeport.pdf', 10, 'application/pdf'),
        ])->assertNotFound();

        $this->assertDatabaseCount('passagers', 1);
        $this->assertDatabaseHas('passagers', ['id' => $passager->id, 'prenom' => 'Sara']);
        Storage::disk('local')->assertCount('passagers/'.$passager->id.'/documents', 1);
    }

    public function test_document_routes_do_not_expose_a_file_through_another_passenger(): void
    {
        Storage::fake('local');
        $dossier = $this->createDossier('DOS-PASSAGER-DOCUMENT-SCOPE');
        $owner = $dossier->passagers()->create([
            'prenom' => 'Sara',
            'nom' => 'Alaoui',
        ]);
        $otherPassager = $dossier->passagers()->create([
            'prenom' => 'Nadia',
            'nom' => 'Idrissi',
        ]);
        $document = $owner->documents()->create([
            'type_document' => 'passeport',
            'fichier_path' => 'passagers/'.$owner->id.'/documents/passeport.pdf',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('local')->put($document->fichier_path, '%PDF-1.4 test');

        $this->get(route('passager-documents.file', [$otherPassager, $document]))
            ->assertNotFound();
    }

    private function createDossier(string $reference): DossierClient
    {
        $voyage = Voyage::create([
            'nom' => 'Voyage Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);
        $groupe = Groupe::create([
            'voyage_id' => $voyage->id,
            'nom' => 'Groupe '.$reference,
            'reference' => 'GRP-'.$reference,
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ]);
        $voyageAgence = VoyageAgence::query()->create([
            'voyage_id' => $voyage->id,
            'agence_id' => $agence->id,
        ]);
        $groupeAgence = GroupeAgence::create([
            'groupe_id' => $groupe->id,
            'voyage_agence_id' => $voyageAgence->id,
        ]);

        return DossierClient::create([
            'groupe_agence_id' => $groupeAgence->id,
            'reference' => $reference,
            'nom_dossier' => $reference,
            'type_dossier' => 'famille',
            'statut' => 'en_attente',
        ]);
    }
}
