<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Connexion et première ouverture (création du compte d'administration).
 */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_seules_les_filieres_sont_creees_au_depart(): void
    {
        $this->seed();

        $this->assertDatabaseCount('filieres', 10);
        $this->assertDatabaseCount('classes', 0);
        $this->assertDatabaseCount('matieres', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('cahiers', 0);
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion(): void
    {
        $this->get('/tableau-de-bord')->assertRedirect(route('login'));
    }

    public function test_sans_administrateur_la_connexion_mene_a_l_installation(): void
    {
        $this->get(route('login'))->assertRedirect(route('installation'));
        $this->get(route('installation'))->assertOk()->assertSee('Créer le compte');
    }

    public function test_l_installation_cree_le_compte_d_administration_une_seule_fois(): void
    {
        $this->post(route('installation.store'), [
            'name' => 'RAMDE Arthur', 'email' => 'admin@utm.bf',
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame(User::ADMIN, User::where('email', 'admin@utm.bf')->value('role'));

        // Une fois l'admin créé, la page d'installation ne sert plus
        auth()->logout();
        $this->get(route('installation'))->assertRedirect(route('login'));
        $this->post(route('installation.store'), [
            'name' => 'Intrus', 'email' => 'intrus@utm.bf',
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
        ])->assertRedirect(route('login'));
        $this->assertSame(1, User::count());
    }

    public function test_la_page_de_connexion_s_affiche(): void
    {
        User::factory()->create(['role' => User::ADMIN]);

        $this->get(route('login'))->assertOk()->assertSee('Connexion')->assertDontSee('Comptes de démonstration');
    }

    public function test_l_admin_voit_les_premiers_pas_quand_l_application_est_vide(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => User::ADMIN]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Premiers pas')
            ->assertSee('Créer les licences');

        $this->actingAs($admin)->get(route('admin.cahiers.create'))->assertOk()->assertSee('créez d\'abord une licence', false);
        $this->actingAs($admin)->get(route('admin.utilisateurs.create'))->assertOk()->assertDontSee('value="admin"', false);
    }
}
