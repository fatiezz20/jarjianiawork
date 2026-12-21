<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_dashboard_renders_an_empty_voyages_table_with_the_requested_columns(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<table', false)
            ->assertSeeInOrder(['Destination', 'Dates', 'Transport', 'Statut'])
            ->assertSee('Aucun voyage pour le moment');
    }

    public function test_sidebar_lists_services_in_an_expandable_menu(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-controls="sidebar-services"', false)
            ->assertSee('id="sidebar-services" class="sidebar-subnav" x-show="open"', false)
            ->assertSeeTextInOrder([
                'Services & Prestataires',
                'Hôtels',
                'Tarifs et réservations',
                'Transport',
                'Autocars, transferts et chauffeurs',
                'Guides & Accompagnateurs',
                'Guides locaux et escortes',
                'Entrées & Activités',
                'Tickets, excursions et visites',
            ])
            ->assertSee('href="'.route('hotels.index').'" class="nav-pill"', false)
            ->assertSee('href="'.route('transport.index').'" class="nav-pill"', false)
            ->assertDontSee('id="dashboard-services-title"', false);
    }

    public function test_dashboard_shows_organization_sections_before_client_dossiers(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Tableau de bord',
                'Organisation',
                'Voyages',
                'Agences',
                'Groupes',
                'Programme',
                'Dossier client',
            ])
            ->assertSee('href="'.route('programmes.index').'" class="nav-pill"', false)
            ->assertSee('aria-disabled="true"', false);
    }
}
