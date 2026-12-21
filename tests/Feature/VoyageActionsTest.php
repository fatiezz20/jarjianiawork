<?php

namespace Tests\Feature;

use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoyageActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_a_voyage_and_redirects_to_the_list(): void
    {
        Storage::fake('local');

        $this->get(route('voyages.create'))
            ->assertOk()
            ->assertSeeText('Ajouter un voyage')
            ->assertDontSee('name="programme_pdf"', false)
            ->assertDontSeeText('Pays du voyage')
            ->assertDontSee('name="country_ids[]"', false)
            ->assertSee('name="programme_inclus"', false)
            ->assertSee('name="programme_non_inclus"', false)
            ->assertSee('<select id="statut" name="statut" required>', false)
            ->assertSeeTextInOrder(['Brouillon', 'Actif']);

        $response = $this->post(route('voyages.store'), [
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'programme_pdf' => UploadedFile::fake()->create('atlas.pdf', 5, 'application/pdf'),
            'statut' => 'brouillon',
        ]);

        $response->assertRedirect(route('voyages.index'))
            ->assertSessionHas('success', 'Le voyage a été ajouté.');

        $this->assertDatabaseHas('voyages', [
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'brouillon',
        ]);

        $voyage = Voyage::where('nom', 'Circuit Atlas')->firstOrFail();

        $this->assertNotNull($voyage->programme_pdf_path);
        Storage::disk('local')->assertExists($voyage->programme_pdf_path);
        $response = $this->get(route('voyages.programme', $voyage));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline;', $response->headers->get('content-disposition'));
    }

    public function test_store_rejects_a_non_pdf_programme(): void
    {
        Storage::fake('local');

        $response = $this->from(route('voyages.create'))
            ->post(route('voyages.store'), [
                'nom' => 'Circuit Atlas',
                'destination' => 'Maroc',
                'duree_jours' => 7,
                'programme_pdf' => UploadedFile::fake()->create('programme.pdf', 5, 'text/plain'),
                'statut' => 'brouillon',
            ]);

        $response->assertRedirect(route('voyages.create'))
            ->assertSessionHasErrors('programme_pdf');

        $this->assertDatabaseCount('voyages', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_rejects_a_pdf_mime_type_with_a_non_pdf_extension(): void
    {
        Storage::fake('local');

        $response = $this->from(route('voyages.create'))
            ->post(route('voyages.store'), [
                'nom' => 'Circuit Atlas',
                'destination' => 'Maroc',
                'duree_jours' => 7,
                'programme_pdf' => UploadedFile::fake()->create('programme.txt', 5, 'application/pdf'),
                'statut' => 'brouillon',
            ]);

        $response->assertRedirect(route('voyages.create'))
            ->assertSessionHasErrors('programme_pdf');

        $this->assertDatabaseCount('voyages', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_store_rejects_a_programme_larger_than_ten_megabytes(): void
    {
        Storage::fake('local');

        $response = $this->from(route('voyages.create'))
            ->post(route('voyages.store'), [
                'nom' => 'Circuit Atlas',
                'destination' => 'Maroc',
                'duree_jours' => 7,
                'programme_pdf' => UploadedFile::fake()->create('programme.pdf', 10241, 'application/pdf'),
                'statut' => 'brouillon',
            ]);

        $response->assertRedirect(route('voyages.create'))
            ->assertSessionHasErrors([
                'programme_pdf' => 'Le programme PDF ne peut pas dépasser 10 Mo.',
            ]);

        $this->assertDatabaseCount('voyages', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_download_returns_not_found_when_no_programme_pdf_is_stored(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'brouillon',
        ]);

        $this->get(route('voyages.programme', $voyage))
            ->assertNotFound();
    }

    public function test_store_returns_validation_errors_for_invalid_voyage_data(): void
    {
        $response = $this->from(route('voyages.create'))
            ->post(route('voyages.store'), [
                'nom' => '',
                'destination' => '',
                'duree_jours' => 0,
                'statut' => '',
            ]);

        $response->assertRedirect(route('voyages.create'))
            ->assertSessionHasErrors(['nom', 'destination', 'duree_jours', 'statut']);

        $this->assertDatabaseCount('voyages', 0);
    }

    public function test_update_displays_the_form_and_saves_changes(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('programmes/atlas.pdf', '%PDF-1.4 test');

        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'programme_pdf_path' => 'programmes/atlas.pdf',
            'statut' => 'brouillon',
        ]);

        $this->get(route('voyages.edit', $voyage))
            ->assertOk()
            ->assertSeeText('Modifier le voyage')
            ->assertSee('value="Circuit Atlas"', false);

        $response = $this->put(route('voyages.update', $voyage), [
            'nom' => 'Atlas et désert',
            'destination' => 'Maroc',
            'duree_jours' => 9,
            'statut' => 'actif',
        ]);

        $response->assertRedirect(route('voyages.index'))
            ->assertSessionHas('success', 'Le voyage a été modifié.');

        $this->assertDatabaseHas('voyages', [
            'id' => $voyage->id,
            'nom' => 'Atlas et désert',
            'destination' => 'Maroc',
            'duree_jours' => 9,
            'programme_pdf_path' => 'programmes/atlas.pdf',
            'statut' => 'actif',
        ]);

        Storage::disk('local')->assertExists('programmes/atlas.pdf');
    }

    public function test_update_replaces_an_existing_programme_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('programmes/old.pdf', '%PDF-1.4 old');

        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'programme_pdf_path' => 'programmes/old.pdf',
            'statut' => 'brouillon',
        ]);

        $response = $this->put(route('voyages.update', $voyage), [
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'programme_pdf' => UploadedFile::fake()->create('nouveau.pdf', 5, 'application/pdf'),
            'statut' => 'brouillon',
        ]);

        $response->assertRedirect(route('voyages.index'));

        $updatedVoyage = $voyage->fresh();

        $this->assertNotSame('programmes/old.pdf', $updatedVoyage->programme_pdf_path);
        Storage::disk('local')->assertMissing('programmes/old.pdf');
        Storage::disk('local')->assertExists($updatedVoyage->programme_pdf_path);
    }

    public function test_store_rejects_a_status_not_available_in_the_select_list(): void
    {
        $response = $this->post(route('voyages.store'), [
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'termine',
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors('statut');

        $this->assertDatabaseCount('voyages', 0);
    }

    public function test_destroy_soft_deletes_the_voyage(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'brouillon',
        ]);

        $response = $this->delete(route('voyages.destroy', $voyage));

        $response->assertRedirect(route('voyages.index'))
            ->assertSessionHas('success', 'Le voyage a été supprimé.');

        $this->assertSoftDeleted('voyages', ['id' => $voyage->id]);
    }
}
