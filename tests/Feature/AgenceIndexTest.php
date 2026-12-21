<?php

namespace Tests\Feature;

use App\Models\Agence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgenceIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_agences_page_displays_saved_agencies(): void
    {
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'responsable' => 'Salma Amrani',
            'email' => 'contact@atlas.test',
            'telephone' => '+212 5 22 00 00 00',
            'ville' => 'Casablanca',
            'pays' => 'Maroc',
            'statut' => 'active',
        ]);

        $response = $this->get(route('agences.index'));

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Agence Atlas',
                'Salma Amrani',
                'contact@atlas.test',
                '+212 5 22 00 00 00',
                'Casablanca',
                'Maroc',
                'active',
            ])
            ->assertSee(route('agences.create'), false)
            ->assertSeeText('Ajouter une agence')
            ->assertSee('<span class="material-symbols-rounded" aria-hidden="true">edit</span>', false)
            ->assertSee('<span class="material-symbols-rounded" aria-hidden="true">delete</span>', false)
            ->assertSee('aria-label="Modifier Agence Atlas"', false)
            ->assertSee('aria-label="Supprimer Agence Atlas"', false)
            ->assertSee(route('agences.edit', $agence), false)
            ->assertSee(route('agences.destroy', $agence), false)
            ->assertSee(route('agences.index'), false);

        $this->assertModelExists($agence);
    }

    public function test_agences_page_shows_an_empty_state_when_no_agency_exists(): void
    {
        $response = $this->get(route('agences.index'));

        $response->assertOk()
            ->assertSeeText('Aucune agence enregistrée')
            ->assertSeeText('0 agences');
    }
}
