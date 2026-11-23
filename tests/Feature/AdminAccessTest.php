<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function utilisateur(bool $admin, bool $approuve = true): User
    {
        $user = User::factory()->create(['is_approved' => $approuve]);

        if ($admin) {
            $user->assignRole(Role::findOrCreate('admin'));
        }

        return $user;
    }

    public static function urlsAdmin(): array
    {
        return [
            ['/admin'], ['/admin/candidatures'], ['/admin/utilisateurs'], ['/admin/chiffres'],
            ['/admin/filieres'], ['/admin/documents'], ['/admin/recherche'], ['/admin/projets-recherche'],
            ['/admin/publications'], ['/admin/laboratoires'], ['/admin/partenaires'], ['/admin/seminaires'],
            ['/admin/bourses'], ['/admin/theses'], ['/admin/ecole'], ['/admin/doctorants'],
            ['/admin/enseignants'], ['/admin/actualites'], ['/admin/photos'],
        ];
    }

    #[DataProvider('urlsAdmin')]
    public function test_visiteur_redirige_vers_la_connexion(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    #[DataProvider('urlsAdmin')]
    public function test_utilisateur_sans_role_admin_est_refuse(string $url): void
    {
        $this->actingAs($this->utilisateur(admin: false))->get($url)->assertForbidden();
    }

    #[DataProvider('urlsAdmin')]
    public function test_admin_acces_aux_ecrans(string $url): void
    {
        $this->actingAs($this->utilisateur(admin: true))->get($url)->assertOk();
    }

    public function test_compte_non_approuve_est_deconnecte(): void
    {
        $user = $this->utilisateur(admin: true, approuve: false);

        $this->actingAs($user)->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_dashboard_redirige_vers_admin(): void
    {
        $this->actingAs($this->utilisateur(admin: true))->get('/dashboard')->assertRedirect(route('admin.index'));
    }

    public function test_inscription_publique_desactivee(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->assertGuest();
    }
}
