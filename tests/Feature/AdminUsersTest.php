<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Users;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_an_instructor_account(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->call('openCreate')
            ->set('role', 'formateur')
            ->set('name', 'Awa Koné')
            ->set('email', 'awa@example.com')
            ->set('password', 'MotDePasse2026')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('created.email', 'awa@example.com');

        $user = User::where('email', 'awa@example.com')->sole();
        $this->assertSame(Role::Formateur, $user->role);
        $this->assertTrue(Hash::check('MotDePasse2026', $user->password));

        // Le nouveau formateur peut se connecter et accéder à son espace.
        $this->post('/deconnexion');
        $this->actingAs($user->fresh())->get('/formateur')->assertOk();
    }

    public function test_validation_errors_on_create(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'pris@example.com']);

        Livewire::actingAs($admin)->test(Users::class)
            ->call('openCreate')
            ->set('name', '')
            ->set('email', 'pris@example.com')
            ->set('password', 'court')
            ->call('save')
            ->assertHasErrors(['name', 'email', 'password']);
    }

    public function test_admin_deletes_a_user(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->set('confirmingDelete', $student->id)
            ->assertSee('Supprimer '.$student->name)
            ->call('delete', $student->id);

        $this->assertModelMissing($student);
    }

    public function test_admin_cannot_delete_or_demote_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Users::class)->call('delete', $admin->id);
        $this->assertModelExists($admin);

        Livewire::actingAs($admin)->test(Users::class)
            ->call('openEdit', $admin->id)
            ->set('role', 'etudiant')
            ->call('save')
            ->assertHasErrors('role');
        $this->assertSame(Role::Admin, $admin->fresh()->role);
    }

    public function test_non_admin_cannot_use_the_users_component(): void
    {
        $this->actingAs(User::factory()->formateur()->create())->get('/admin/utilisateurs')->assertForbidden();
    }

    public function test_login_with_created_credentials(): void
    {
        User::factory()->create(['email' => 'etu@example.com', 'password' => Hash::make('secret123')]);

        Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('email', 'etu@example.com')
            ->set('password', 'mauvais')
            ->call('login')
            ->assertHasErrors('email');

        Livewire::test(\App\Livewire\Auth\Login::class)
            ->set('email', 'etu@example.com')
            ->set('password', 'secret123')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }
}
