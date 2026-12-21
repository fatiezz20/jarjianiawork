<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Groupe;
use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupeIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_groupes_page_displays_saved_groups_and_their_trip(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $groupe = Groupe::create([
            'voyage_id' => $voyage->id,
            'nom' => 'Groupe Printemps',
            'reference' => 'GRP-2026-01',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
            'capacite' => 18,
            'statut' => 'Préparation',
        ]);

        $response = $this->get(route('groupes.index'));

        $response->assertOk()
            ->assertSee(route('groupes.create'), false)
            ->assertSeeText('Ajouter un groupe')
            ->assertSeeTextInOrder([
                'Groupe Printemps',
                'GRP-2026-01',
                'Circuit Atlas',
                '10/04/2026',
                '17/04/2026',
                '18',
                'Préparation',
            ])
            ->assertSee(route('groupes.edit', $groupe), false)
            ->assertSee(route('groupes.destroy', $groupe), false)
            ->assertSee(route('groupes.index'), false);

        $this->assertModelExists($groupe);
    }

    public function test_groupes_page_shows_an_empty_state_when_no_groups_exist(): void
    {
        $this->get(route('groupes.index'))
            ->assertOk()
            ->assertSeeText('Aucun groupe enregistré')
            ->assertSeeText('0 groupes');
    }

    public function test_groups_menu_links_to_the_group_list(): void
    {
        $this->get(route('groupes.index'))
            ->assertOk()
            ->assertSee('href="'.route('groupes.index').'"', false)
            ->assertSeeText('Liste des groupes');
    }

    public function test_agency_filter_is_applied_when_the_selection_changes(): void
    {
        $this->get(route('groupes.index'))
            ->assertOk()
            ->assertSee('id="agence_id" name="agence_id" onchange="this.form.submit()"', false);
    }

    public function test_agency_filter_only_displays_groups_associated_with_the_selected_agency(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agenceAtlas = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);
        $agenceRif = Agence::create([
            'nom' => 'Agence Rif',
            'statut' => 'active',
        ]);

        $this->post(route('groupes.store'), [
            'voyage_id' => $voyage->id,
            'agence_ids' => [$agenceAtlas->id, $agenceRif->id],
            'statut' => 'preparation',
            'nom' => 'Groupe Atlas',
            'reference' => 'GRP-ATLAS',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ])->assertRedirect(route('groupes.index'));

        $agenceSahara = Agence::create([
            'nom' => 'Agence Sahara',
            'statut' => 'active',
        ]);
        $this->post(route('groupes.store'), [
            'voyage_id' => $voyage->id,
            'agence_ids' => [$agenceSahara->id],
            'statut' => 'preparation',
            'nom' => 'Groupe Sahara',
            'reference' => 'GRP-SAHARA',
            'date_depart' => '2026-05-10',
            'date_retour' => '2026-05-17',
        ])->assertRedirect(route('groupes.index'));

        $this->get(route('groupes.index', ['agence_id' => $agenceRif->id]))
            ->assertOk()
            ->assertSeeText('Groupe Atlas')
            ->assertDontSeeText('Groupe Sahara')
            ->assertSeeText('Agence Atlas')
            ->assertSeeText('Agence Rif');
    }
}
