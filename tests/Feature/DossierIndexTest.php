<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\DossierClient;
use App\Models\Groupe;
use App\Models\GroupeAgence;
use App\Models\Passager;
use App\Models\Voyage;
use App\Models\VoyageAgence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DossierIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_opens_the_dossiers_overview(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('dossiers.index').'"', false);
    }

    public function test_overview_displays_categories_and_links_to_separate_category_pages(): void
    {
        $this->get(route('dossiers.index'))
            ->assertOk()
            ->assertSeeText('Dossiers clients')
            ->assertSeeText('Gestion des réservations et passagers')
            ->assertSeeText('Tous les voyages')
            ->assertSeeText('Toutes les agences')
            ->assertSeeText('Tous les groupes')
            ->assertSeeText('Catégories de dossiers')
            ->assertSeeText('Familles')
            ->assertSeeText('Couples')
            ->assertSeeText('Individuels')
            ->assertSeeText('Friends')
            ->assertSeeText('0 dossiers · 0 passagers')
            ->assertSee('href="'.route('dossiers.category', ['categorie' => 'famille']).'"', false)
            ->assertDontSeeText('Liste — Familles');
    }

    public function test_category_page_lists_its_dossiers_without_opening_passengers(): void
    {
        $this->createDossier('famille', 'DOS-FAM-001', 'Famille Casablanca', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', [
            ['prenom' => 'Sara', 'nom' => 'Alaoui'],
        ]);
        $this->createDossier('famille', 'DOS-FAM-002', 'Famille Rabat', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', []);
        $this->createDossier('amis', 'DOS-AMIS-001', 'Friends Tanger', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', []);

        $this->get(route('dossiers.category', ['categorie' => 'famille']))
            ->assertOk()
            ->assertSeeText('Dossiers — Familles')
            ->assertSeeText('Liste — Familles')
            ->assertSeeText('2 dossier(s)')
            ->assertSeeText('Famille Casablanca')
            ->assertSeeText('DOS-FAM-001 · 1 passager')
            ->assertSeeText('Famille Rabat')
            ->assertDontSeeText('Friends Tanger')
            ->assertDontSeeText('Passagers —');
    }

    public function test_opening_a_dossier_displays_passengers_and_links_to_the_separate_create_page(): void
    {
        $dossier = $this->createDossier('famille', 'DOS-FAM-005', 'Famille Casablanca', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', [
            ['prenom' => 'Salma', 'nom' => 'Amrani'],
            ['prenom' => 'Adam', 'nom' => 'Tazi'],
        ]);
        $this->createDossier('famille', 'DOS-FAM-006', 'Famille Rabat', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', [
            ['prenom' => 'Ines', 'nom' => 'Bennani'],
        ]);
        $salma = $dossier->passagers()->where('nom', 'Amrani')->firstOrFail();

        $this->get(route('dossiers.show', $dossier))
            ->assertOk()
            ->assertSeeText('Famille Casablanca')
            ->assertSeeText('Passagers')
            ->assertSeeText('2 passagers')
            ->assertSee('href="'.route('dossiers.edit', $dossier).'"', false)
            ->assertSee(route('dossiers.destroy', $dossier), false)
            ->assertSee('href="'.route('dossiers.passagers.create', $dossier).'"', false)
            ->assertSee(route('dossiers.passagers.edit', [$dossier, $salma]), false)
            ->assertSee(route('dossiers.passagers.destroy', [$dossier, $salma]), false)
            ->assertSeeText('Salma Amrani')
            ->assertSeeText('Adam Tazi')
            ->assertSeeText('Documents supplémentaires')
            ->assertSee('aria-label="Passeport : à ajouter"', false)
            ->assertSee('aria-label="Visa : à ajouter"', false)
            ->assertSee('aria-label="Photo d’identité : à ajouter"', false)
            ->assertDontSee('name="passeport"', false)
            ->assertDontSeeText('Ines Bennani');
    }

    public function test_passenger_create_page_displays_the_document_upload_form(): void
    {
        $dossier = $this->createDossier('famille', 'DOS-FAM-007', 'Famille Casablanca', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', []);

        $this->get(route('dossiers.passagers.create', $dossier))
            ->assertOk()
            ->assertSeeText('Ajouter un passager')
            ->assertSeeText('DOS-FAM-007')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee(route('dossiers.passagers.store', $dossier), false)
            ->assertSee('id="passager-passeport" name="passeport" type="file"', false)
            ->assertSee('id="passager-visa" name="visa" type="file"', false)
            ->assertSee('id="passager-photo" name="photo" type="file"', false)
            ->assertSee('name="documents_supplementaires[0][type]"', false)
            ->assertSee('name="documents_supplementaires[0][fichier]"', false)
            ->assertSeeText('CIN')
            ->assertSeeText('Relevé bancaire')
            ->assertSeeText('Prise en charge')
            ->assertSee('disabled>', false)
            ->assertSee('href="'.route('dossiers.show', $dossier).'"', false);
    }

    public function test_category_filters_limit_the_dossier_list_to_trip_agency_and_group(): void
    {
        $matchingDossier = $this->createDossier('famille', 'DOS-MATCH', 'Dossier Atlas', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', []);
        $this->createDossier('famille', 'DOS-OTHER', 'Dossier Rif', 'Voyage Rif', 'Agence Rif', 'GRP-RIF', []);
        $groupeAgence = $matchingDossier->groupeAgence()->with(['groupe', 'voyageAgence'])->firstOrFail();
        $voyageId = $groupeAgence->voyageAgence->voyage_id;
        $agenceId = $groupeAgence->voyageAgence->agence_id;
        $groupeId = $groupeAgence->groupe_id;

        $this->get(route('dossiers.category', [
            'categorie' => 'famille',
            'voyage_id' => $voyageId,
            'agence_id' => $agenceId,
            'groupe_id' => $groupeId,
        ]))
            ->assertOk()
            ->assertSeeText('Dossier Atlas')
            ->assertDontSeeText('Dossier Rif')
            ->assertSee('name="voyage_id" value="'.$voyageId.'"', false)
            ->assertSee('name="agence_id" value="'.$agenceId.'"', false)
            ->assertSee('name="groupe_id" value="'.$groupeId.'"', false);
    }

    public function test_search_limits_the_category_page_by_dossier_name_or_reference(): void
    {
        $this->createDossier('couple', 'DOS-COUPLE-001', 'Couple Casablanca', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', []);
        $this->createDossier('couple', 'DOS-COUPLE-002', 'Couple Rabat', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', []);

        $this->get(route('dossiers.category', [
            'categorie' => 'couple',
            'q' => 'DOS-COUPLE-001',
        ]))
            ->assertOk()
            ->assertSeeText('Couple Casablanca')
            ->assertDontSeeText('Couple Rabat');
    }

    public function test_show_does_not_expose_a_dossier_outside_the_selected_filters(): void
    {
        $dossier = $this->createDossier('famille', 'DOS-FAM-SCOPED', 'Dossier Atlas', 'Voyage Atlas', 'Agence Atlas', 'GRP-ATLAS', []);
        $otherDossier = $this->createDossier('famille', 'DOS-FAM-OTHER', 'Dossier Rif', 'Voyage Rif', 'Agence Rif', 'GRP-RIF', []);
        $otherGroupeAgence = $otherDossier->groupeAgence()->with('voyageAgence')->firstOrFail();

        $this->get(route('dossiers.show', [
            'dossier' => $dossier,
            'voyage_id' => $otherGroupeAgence->voyageAgence->voyage_id,
        ]))
            ->assertNotFound();
    }

    public function test_unknown_category_page_returns_not_found(): void
    {
        $this->get(route('dossiers.category', ['categorie' => 'voyageur']))
            ->assertNotFound();
    }

    /**
     * @param  list<array{prenom: string, nom: string}>  $passagers
     */
    private function createDossier(
        string $type,
        string $reference,
        string $nom,
        string $voyageNom,
        string $agenceNom,
        string $groupeReference,
        array $passagers
    ): DossierClient {
        $voyage = Voyage::query()->firstOrCreate(
            ['nom' => $voyageNom],
            [
                'destination' => 'Maroc',
                'duree_jours' => 7,
                'statut' => 'actif',
            ]
        );
        $agence = Agence::query()->firstOrCreate(
            ['nom' => $agenceNom],
            ['statut' => 'active']
        );
        $groupe = Groupe::query()->firstOrCreate(
            ['reference' => $groupeReference],
            [
                'voyage_id' => $voyage->id,
                'nom' => $groupeReference,
                'date_depart' => '2026-04-10',
                'date_retour' => '2026-04-17',
                'statut' => 'preparation',
            ]
        );
        $voyageAgence = VoyageAgence::query()->firstOrCreate([
            'voyage_id' => $voyage->id,
            'agence_id' => $agence->id,
        ]);
        $groupeAgence = GroupeAgence::query()->firstOrCreate([
            'groupe_id' => $groupe->id,
            'voyage_agence_id' => $voyageAgence->id,
        ]);
        $dossier = DossierClient::create([
            'groupe_agence_id' => $groupeAgence->id,
            'reference' => $reference,
            'nom_dossier' => $nom,
            'type_dossier' => $type,
            'statut' => 'en_attente',
        ]);

        foreach ($passagers as $passager) {
            Passager::create([
                'dossier_client_id' => $dossier->id,
                ...$passager,
            ]);
        }

        return $dossier;
    }
}
