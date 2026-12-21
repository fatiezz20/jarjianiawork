<?php

namespace Tests\Feature\Models;

use App\Models\Agence;
use App\Models\Groupe;
use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoyageAgencyRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_groups_can_link_to_a_voyage_agency_with_uuid_pivot_keys(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Séjour test',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence test',
        ]);

        $voyage->agences()->attach($agence->id);
        $linkedAgence = $voyage->agences()->firstOrFail();

        $groupe = Groupe::create([
            'voyage_id' => $voyage->id,
            'nom' => 'Groupe test',
            'reference' => 'GRP-TEST-001',
            'date_depart' => '2026-12-01',
            'date_retour' => '2026-12-08',
            'statut' => 'preparation',
        ]);
        $groupeAgence = $groupe->groupeAgences()->create([
            'voyage_agence_id' => $linkedAgence->pivot->id,
        ]);

        $this->assertTrue(Str::isUuid($linkedAgence->pivot->id));
        $this->assertSame($agence->id, $linkedAgence->id);
        $this->assertSame($voyage->id, $groupe->voyage->id);
        $this->assertTrue(Str::isUuid($groupeAgence->id));
        $this->assertSame($linkedAgence->pivot->id, $groupeAgence->voyageAgence->id);
    }
}
