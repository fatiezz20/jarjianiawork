<?php

namespace Tests\Feature;

use App\Models\Agence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgenceActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_agence_page_shows_the_agency_form(): void
    {
        $this->get(route('agences.create'))
            ->assertOk()
            ->assertSeeText('Ajouter une agence')
            ->assertSee('action="'.route('agences.store').'"', false)
            ->assertSee('name="nom"', false)
            ->assertSee('name="email"', false);
    }

    public function test_store_creates_an_agency_and_redirects_to_the_agency_list(): void
    {
        $response = $this->post(route('agences.store'), [
            'nom' => 'Agence Rif',
            'responsable' => 'Salma Amrani',
            'email' => 'contact@rif.test',
            'telephone' => '+212 5 39 00 00 00',
            'ville' => 'Tanger',
            'pays' => 'Maroc',
            'adresse' => 'Centre-ville',
            'notes' => 'Agence partenaire',
            'statut' => 'active',
        ]);

        $response->assertRedirect(route('agences.index'))
            ->assertSessionHas('success', 'L’agence a été ajoutée.');

        $this->assertDatabaseHas('agences', [
            'nom' => 'Agence Rif',
            'responsable' => 'Salma Amrani',
            'email' => 'contact@rif.test',
            'telephone' => '+212 5 39 00 00 00',
            'ville' => 'Tanger',
            'pays' => 'Maroc',
            'adresse' => 'Centre-ville',
            'notes' => 'Agence partenaire',
            'statut' => 'active',
        ]);

        $this->get(route('agences.index'))
            ->assertOk()
            ->assertSeeText('Agence Rif');
    }

    public function test_store_rejects_missing_name_invalid_email_and_unknown_status(): void
    {
        $response = $this->from(route('agences.create'))
            ->post(route('agences.store'), [
                'nom' => '',
                'email' => 'not-an-email',
                'statut' => 'pending',
            ]);

        $response->assertRedirect(route('agences.create'))
            ->assertSessionHasErrors(['nom', 'email', 'statut']);

        $this->assertDatabaseCount('agences', 0);
    }

    public function test_edit_page_displays_the_agency_for_editing(): void
    {
        $agence = Agence::create([
            'nom' => 'Agence Rif',
            'ville' => 'Tanger',
            'statut' => 'active',
        ]);

        $this->get(route('agences.edit', $agence))
            ->assertOk()
            ->assertSeeText('Modifier une agence')
            ->assertSee('value="Agence Rif"', false)
            ->assertSee('value="Tanger"', false);
    }

    public function test_update_modifies_an_agency(): void
    {
        $agence = Agence::create([
            'nom' => 'Agence Rif',
            'ville' => 'Tanger',
            'statut' => 'active',
        ]);

        $response = $this->put(route('agences.update', $agence), [
            'nom' => 'Agence Atlas',
            'ville' => 'Fès',
            'statut' => 'inactive',
        ]);

        $response->assertRedirect(route('agences.index'))
            ->assertSessionHas('success', 'L’agence a été modifiée.');

        $this->assertDatabaseHas('agences', [
            'id' => $agence->id,
            'nom' => 'Agence Atlas',
            'ville' => 'Fès',
            'statut' => 'inactive',
        ]);
    }

    public function test_destroy_soft_deletes_an_agency(): void
    {
        $agence = Agence::create([
            'nom' => 'Agence Rif',
            'statut' => 'active',
        ]);

        $response = $this->delete(route('agences.destroy', $agence));

        $response->assertRedirect(route('agences.index'))
            ->assertSessionHas('success', 'L’agence a été supprimée.');

        $this->assertSoftDeleted('agences', ['id' => $agence->id]);
    }
}
