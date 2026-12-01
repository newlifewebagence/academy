<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertOk()->assertSee('NewLife');
        $this->get('/cours')->assertOk();
        $this->get('/connexion')->assertOk()->assertSee('Connexion');
    }

    public function test_each_space_renders_for_its_role(): void
    {
        $admin = User::factory()->admin()->create();
        $formateur = User::factory()->formateur()->create();
        $etudiant = User::factory()->create();

        $this->actingAs($admin);
        foreach (['/admin', '/admin/utilisateurs', '/admin/cours', '/admin/categories', '/formateur/cours', '/mon-espace', '/profil'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($formateur);
        foreach (['/formateur', '/formateur/cours', '/formateur/etudiants', '/mon-espace'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($etudiant)->get('/mon-espace')->assertOk();
    }

    public function test_dashboard_redirects_according_to_role(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/tableau-de-bord')->assertRedirect(route('admin.dashboard'));
        $this->actingAs(User::factory()->formateur()->create())->get('/tableau-de-bord')->assertRedirect(route('formateur.dashboard'));
        $this->actingAs(User::factory()->create())->get('/tableau-de-bord')->assertRedirect(route('etudiant.dashboard'));
    }
}
