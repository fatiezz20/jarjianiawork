<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use App\Models\Voyage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_settings_page_lists_users_and_permissions(): void
    {
        $user = User::factory()->create([
            'name' => 'Sara Alaoui',
            'email' => 'sara@jarjinia.local',
            'role' => 'manager',
            'permissions' => ['voyages', 'dossiers'],
            'is_active' => true,
        ]);

        $this->get(route('settings.users.index'))
            ->assertOk()
            ->assertSeeText('Utilisateurs')
            ->assertSeeText('Sara Alaoui')
            ->assertSeeText('Destinations');

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Utilisateurs & droits');
    }

    public function test_user_form_offers_only_the_three_current_roles(): void
    {
        $this->get(route('settings.users.create'))
            ->assertOk()
            ->assertSeeText('Super Admin')
            ->assertSeeText('Admin')
            ->assertSeeText('Destination Manager')
            ->assertDontSee('value="staff"', false);
    }

    public function test_admin_can_create_a_user_with_selected_modules(): void
    {
        $response = $this->post(route('settings.users.store'), [
            'name' => 'Nadia Idrissi',
            'email' => 'nadia@jarjinia.local',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'manager',
            'permissions' => ['voyages', 'hotels'],
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('settings.users.index'))
            ->assertSessionHas('success', 'L’utilisateur a été ajouté.');

        $this->assertDatabaseHas('users', [
            'name' => 'Nadia Idrissi',
            'email' => 'nadia@jarjinia.local',
            'role' => 'manager',
            'is_active' => true,
        ]);

        $user = User::query()->where('email', 'nadia@jarjinia.local')->firstOrFail();
        $this->assertSame(['voyages', 'hotels'], $user->permissions);
    }

    public function test_admin_can_update_a_user_and_disable_the_account(): void
    {
        $user = User::factory()->create([
            'role' => 'manager',
            'permissions' => ['dossiers'],
            'is_active' => true,
        ]);

        $response = $this->put(route('settings.users.update', $user), [
            'name' => 'Compte modifié',
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'manager',
            'permissions' => ['voyages', 'programmes'],
        ]);

        $response->assertRedirect(route('settings.users.index'))
            ->assertSessionHas('success', 'L’utilisateur a été modifié.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Compte modifié',
            'role' => 'manager',
            'is_active' => false,
        ]);

        $this->assertSame(['voyages', 'programmes'], $user->fresh()->permissions);
    }

    public function test_user_store_rejects_a_legacy_role_and_duplicate_email(): void
    {
        User::factory()->create(['email' => 'existing@jarjinia.local']);

        $this->from(route('settings.users.create'))
            ->post(route('settings.users.store'), [
                'name' => 'Utilisateur',
                'email' => 'existing@jarjinia.local',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role' => 'staff',
                'permissions' => ['voyages'],
                'is_active' => '1',
            ])
            ->assertRedirect(route('settings.users.create'))
            ->assertSessionHasErrors(['email', 'role']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_module_permission_rejects_an_inactive_or_unpermitted_user_in_production(): void
    {
        app()->detectEnvironment(fn (): string => 'production');
        $user = User::factory()->create([
            'role' => 'manager',
            'permissions' => ['dossiers'],
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/voyages')
            ->assertForbidden();

        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get('/dossiers')
            ->assertRedirect(route('login'));
    }

    public function test_only_super_admin_can_manage_users_and_admin_keeps_module_access(): void
    {
        app()->detectEnvironment(fn (): string => 'production');
        $admin = User::factory()->create([
            'role' => 'admin',
            'permissions' => [],
            'is_active' => true,
        ]);
        $superAdmin = User::factory()->create([
            'role' => 'super',
            'permissions' => [],
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('settings.users.index'))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('voyages.index'))
            ->assertOk();
        $this->actingAs($superAdmin)
            ->get(route('settings.users.index'))
            ->assertOk();
    }

    public function test_destination_manager_can_only_view_assigned_module_data(): void
    {
        app()->detectEnvironment(fn (): string => 'production');
        $destination = Destination::create(['nom' => 'Europe', 'slug' => 'europe']);
        $manager = User::factory()->create([
            'role' => 'manager',
            'permissions' => ['voyages'],
            'destination_ids' => [$destination->id],
            'is_active' => true,
        ]);

        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->actingAs($manager)
            ->get(route('voyages.index'))
            ->assertOk();
        $this->actingAs($manager)
            ->get(route('voyages.create'))
            ->assertForbidden();
        $this->actingAs($manager)
            ->post(route('voyages.store'))
            ->assertForbidden();
    }

    public function test_destination_scoped_user_sees_only_assigned_destination_voyages(): void
    {
        app()->detectEnvironment(fn (): string => 'production');
        $europe = Destination::create(['nom' => 'Europe', 'slug' => 'europe']);
        $asia = Destination::create(['nom' => 'Asie', 'slug' => 'asie']);
        Voyage::create([
            'nom' => 'Circuit Europe',
            'destination' => 'Europe',
            'destination_id' => $europe->id,
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        Voyage::create([
            'nom' => 'Circuit Asie',
            'destination' => 'Asie',
            'destination_id' => $asia->id,
            'duree_jours' => 10,
            'statut' => 'actif',
        ]);
        $ahmed = User::factory()->create([
            'role' => 'manager',
            'permissions' => ['voyages'],
            'destination_ids' => [$europe->id],
            'is_active' => true,
        ]);

        $this->actingAs($ahmed)
            ->get(route('voyages.index'))
            ->assertOk()
            ->assertSeeText('Circuit Europe')
            ->assertDontSeeText('Circuit Asie');
    }

    public function test_destination_manager_without_assigned_destinations_sees_no_voyages(): void
    {
        app()->detectEnvironment(fn (): string => 'production');
        $destination = Destination::create(['nom' => 'Europe', 'slug' => 'europe']);
        Voyage::create([
            'nom' => 'Circuit Europe',
            'destination' => 'Europe',
            'destination_id' => $destination->id,
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $manager = User::factory()->create([
            'role' => 'manager',
            'permissions' => ['voyages'],
            'destination_ids' => [],
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('voyages.index'))
            ->assertOk()
            ->assertDontSeeText('Circuit Europe');
    }

    public function test_destination_manager_cannot_download_a_program_from_an_unassigned_destination(): void
    {
        app()->detectEnvironment(fn (): string => 'production');
        Storage::fake('local');
        $asia = Destination::create(['nom' => 'Asie', 'slug' => 'asie']);
        $voyage = Voyage::create([
            'nom' => 'Circuit Asie',
            'destination' => 'Asie',
            'destination_id' => $asia->id,
            'duree_jours' => 10,
            'programme_pdf_path' => 'programmes/circuit-asie.pdf',
            'statut' => 'actif',
        ]);
        Storage::disk('local')->put('programmes/circuit-asie.pdf', 'PDF');
        $manager = User::factory()->create([
            'role' => 'manager',
            'permissions' => ['voyages'],
            'destination_ids' => [],
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('voyages.programme', $voyage))
            ->assertNotFound();
    }
}
