<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\DossierClient;
use App\Models\Groupe;
use App\Models\GroupeAgence;
use App\Models\Voyage;
use App\Models\VoyageAgence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DossierStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_page_requests_a_group_linked_to_an_agency(): void
    {
        $this->get(route('dossiers.create'))
            ->assertOk()
            ->assertSeeText('Créez d’abord un groupe et associez-le à une agence')
            ->assertSee(route('groupes.create'), false);
    }

    public function test_create_page_lists_available_group_agency_pairs_and_categories(): void
    {
        $groupeAgence = $this->createGroupeAgence();

        $this->get(route('dossiers.create'))
            ->assertOk()
            ->assertSeeText('Ajouter un dossier')
            ->assertSeeText('Familles')
            ->assertSeeText('Voyage Atlas')
            ->assertSeeText('Agence Atlas')
            ->assertSee('value="'.$groupeAgence->id.'"', false)
            ->assertDontSee('name="reference"', false);
    }

    public function test_store_creates_a_pending_dossier_without_opening_it_automatically(): void
    {
        $groupeAgence = $this->createGroupeAgence();

        $response = $this->post(route('dossiers.store'), [
            'groupe_agence_id' => $groupeAgence->id,
            'nom_dossier' => 'Famille Atlas',
            'type_dossier' => 'famille',
        ]);

        $response->assertRedirect(route('dossiers.category', ['categorie' => 'famille']))
            ->assertSessionHas('success', 'Le dossier a été ajouté.');

        $dossier = DossierClient::query()->sole();
        $this->assertMatchesRegularExpression('/^DOS-[0-9A-HJKMNP-TV-Z]{26}$/i', $dossier->reference);
        $this->assertDatabaseHas('dossiers_clients', [
            'id' => $dossier->id,
            'groupe_agence_id' => $groupeAgence->id,
            'nom_dossier' => 'Famille Atlas',
            'type_dossier' => 'famille',
            'statut' => 'en_attente',
        ]);

        $this->get(route('dossiers.category', ['categorie' => 'famille']))
            ->assertOk()
            ->assertSeeText('Famille Atlas')
            ->assertSeeText($dossier->reference)
            ->assertDontSeeText('Passagers — Famille Atlas');

        $this->get(route('dossiers.show', $dossier))
            ->assertOk()
            ->assertSeeText('Passagers — Famille Atlas')
            ->assertSeeText('Aucun passager enregistré')
            ->assertSee(route('dossiers.passagers.store', $dossier), false);
    }

    public function test_store_rejects_missing_fields_and_unknown_group_or_category(): void
    {
        $this->createGroupeAgence();

        $response = $this->from(route('dossiers.create'))
            ->post(route('dossiers.store'), [
                'groupe_agence_id' => '00000000-0000-0000-0000-000000000000',
                'type_dossier' => 'voyageur',
            ]);

        $response->assertRedirect(route('dossiers.create'))
            ->assertSessionHasErrors(['nom_dossier', 'type_dossier', 'groupe_agence_id']);

        $this->assertDatabaseCount('dossiers_clients', 0);
    }

    public function test_store_generates_a_reference_when_one_is_submitted(): void
    {
        $groupeAgence = $this->createGroupeAgence();
        DossierClient::create([
            'groupe_agence_id' => $groupeAgence->id,
            'reference' => 'DOS-ATLAS-DUPLICATE',
            'nom_dossier' => 'Dossier existant',
            'type_dossier' => 'famille',
            'statut' => 'en_attente',
        ]);

        $response = $this->from(route('dossiers.create'))
            ->post(route('dossiers.store'), [
                'groupe_agence_id' => $groupeAgence->id,
                'reference' => 'DOS-ATLAS-DUPLICATE',
                'nom_dossier' => 'Deuxième dossier',
                'type_dossier' => 'famille',
            ]);

        $response->assertRedirect(route('dossiers.category', ['categorie' => 'famille']));

        $this->assertDatabaseCount('dossiers_clients', 2);
        $dossier = DossierClient::query()->where('nom_dossier', 'Deuxième dossier')->sole();
        $this->assertMatchesRegularExpression('/^DOS-[0-9A-HJKMNP-TV-Z]{26}$/i', $dossier->reference);
    }

    public function test_update_displays_the_current_dossier_and_saves_changes(): void
    {
        $groupeAgence = $this->createGroupeAgence();
        $dossier = DossierClient::create([
            'groupe_agence_id' => $groupeAgence->id,
            'reference' => 'DOS-ATLAS-EDIT',
            'nom_dossier' => 'Famille Atlas',
            'type_dossier' => 'famille',
            'statut' => 'en_attente',
        ]);

        $this->get(route('dossiers.edit', $dossier))
            ->assertOk()
            ->assertSeeText('Modifier le dossier')
            ->assertSeeText('DOS-ATLAS-EDIT')
            ->assertDontSee('name="reference"', false)
            ->assertSee('value="Famille Atlas"', false);

        $response = $this->put(route('dossiers.update', $dossier), [
            'groupe_agence_id' => $groupeAgence->id,
            'nom_dossier' => 'Famille Atlas modifiée',
            'type_dossier' => 'couple',
        ]);

        $response->assertRedirect(route('dossiers.show', $dossier))
            ->assertSessionHas('success', 'Le dossier a été modifié.');

        $this->assertDatabaseHas('dossiers_clients', [
            'id' => $dossier->id,
            'reference' => 'DOS-ATLAS-EDIT',
            'nom_dossier' => 'Famille Atlas modifiée',
            'type_dossier' => 'couple',
            'statut' => 'en_attente',
        ]);
    }

    public function test_update_keeps_the_original_reference_when_another_is_submitted(): void
    {
        $groupeAgence = $this->createGroupeAgence();
        $dossier = DossierClient::create([
            'groupe_agence_id' => $groupeAgence->id,
            'reference' => 'DOS-ATLAS-EDIT-ONE',
            'nom_dossier' => 'Premier dossier',
            'type_dossier' => 'famille',
            'statut' => 'en_attente',
        ]);
        DossierClient::create([
            'groupe_agence_id' => $groupeAgence->id,
            'reference' => 'DOS-ATLAS-EDIT-TWO',
            'nom_dossier' => 'Deuxième dossier',
            'type_dossier' => 'famille',
            'statut' => 'en_attente',
        ]);

        $response = $this->from(route('dossiers.edit', $dossier))
            ->put(route('dossiers.update', $dossier), [
                'groupe_agence_id' => $groupeAgence->id,
                'reference' => 'DOS-ATLAS-EDIT-TWO',
                'nom_dossier' => 'Nom modifié',
                'type_dossier' => 'couple',
            ]);

        $response->assertRedirect(route('dossiers.show', $dossier));

        $this->assertDatabaseHas('dossiers_clients', [
            'id' => $dossier->id,
            'reference' => 'DOS-ATLAS-EDIT-ONE',
            'nom_dossier' => 'Nom modifié',
        ]);
    }

    public function test_destroy_removes_the_dossier_passengers_and_private_documents(): void
    {
        Storage::fake('local');
        $groupeAgence = $this->createGroupeAgence();
        $dossier = DossierClient::create([
            'groupe_agence_id' => $groupeAgence->id,
            'reference' => 'DOS-ATLAS-DELETE',
            'nom_dossier' => 'Famille à supprimer',
            'type_dossier' => 'famille',
            'statut' => 'en_attente',
        ]);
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

        $response = $this->delete(route('dossiers.destroy', $dossier));

        $response->assertRedirect(route('dossiers.category', ['categorie' => 'famille']))
            ->assertSessionHas('success', 'Le dossier et ses passagers ont été supprimés.');

        $this->assertDatabaseMissing('dossiers_clients', ['id' => $dossier->id]);
        $this->assertDatabaseMissing('passagers', ['id' => $passager->id]);
        $this->assertDatabaseCount('documents_passagers', 0);
        Storage::disk('local')->assertMissing($documentPath);
    }

    private function createGroupeAgence(): GroupeAgence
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
            'nom' => 'Groupe Atlas',
            'reference' => 'GRP-ATLAS',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ]);
        $voyageAgence = VoyageAgence::query()->create([
            'voyage_id' => $voyage->id,
            'agence_id' => $agence->id,
        ]);

        return GroupeAgence::create([
            'groupe_id' => $groupe->id,
            'voyage_agence_id' => $voyageAgence->id,
        ]);
    }
}
