<?php

namespace Tests\Feature;

use App\Mail\CompteApprouve;
use App\Mail\CompteRejete;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GestionUtilisateursTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        return $admin;
    }

    public function test_creation_d_un_compte_actif_envoie_l_email_et_attribue_le_role_admin(): void
    {
        Mail::fake();

        $this->actingAs($this->admin())->post(route('admin.utilisateurs.store'), [
            'name' => 'Nouvel Admin',
            'email' => 'nouveau@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'is_approved' => '1',
        ])->assertRedirect(route('admin.utilisateurs'));

        $nouveau = User::where('email', 'nouveau@example.com')->firstOrFail();
        $this->assertTrue($nouveau->is_approved);
        $this->assertTrue($nouveau->hasRole('admin'));
        Mail::assertSent(CompteApprouve::class, fn ($m) => $m->hasTo('nouveau@example.com'));
        $this->assertDatabaseHas('activity_logs', ['modele' => 'User', 'modele_id' => $nouveau->id]);
    }

    public function test_creation_d_un_compte_inactif_n_envoie_pas_d_email(): void
    {
        Mail::fake();

        $this->actingAs($this->admin())->post(route('admin.utilisateurs.store'), [
            'name' => 'En attente',
            'email' => 'attente@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ]);

        $this->assertFalse(User::where('email', 'attente@example.com')->firstOrFail()->is_approved);
        Mail::assertNothingSent();
    }

    public function test_creation_refuse_un_email_deja_utilise(): void
    {
        $existant = User::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.utilisateurs.store'), [
            'name' => 'Doublon',
            'email' => $existant->email,
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ])->assertSessionHasErrors('email');
    }

    public function test_approbation_active_le_compte_et_envoie_l_email(): void
    {
        Mail::fake();
        $cible = User::factory()->create(['is_approved' => false]);

        $this->actingAs($this->admin())->post(route('admin.utilisateurs.approuver', $cible->id))
            ->assertSessionHas('success');

        $cible->refresh();
        $this->assertTrue($cible->is_approved);
        $this->assertNotNull($cible->approved_at);
        $this->assertTrue($cible->hasRole('admin'));
        Mail::assertSent(CompteApprouve::class);
        $this->assertSame(1, ActivityLog::where('modele', 'User')->where('modele_id', $cible->id)->count());
    }

    public function test_rejet_desactive_le_compte_et_envoie_l_email(): void
    {
        Mail::fake();
        $cible = User::factory()->create(['is_approved' => true]);

        $this->actingAs($this->admin())->post(route('admin.utilisateurs.rejeter', $cible->id))
            ->assertSessionHas('success');

        $this->assertFalse($cible->fresh()->is_approved);
        Mail::assertSent(CompteRejete::class);
    }

    public function test_un_admin_ne_peut_pas_desactiver_son_propre_compte(): void
    {
        Mail::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.utilisateurs.rejeter', $admin->id))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');

        $this->assertTrue($admin->fresh()->is_approved);
        Mail::assertNothingSent();
        $this->assertDatabaseMissing('activity_logs', ['modele' => 'User', 'modele_id' => $admin->id]);
    }

    public function test_un_admin_peut_toujours_desactiver_un_autre_admin(): void
    {
        Mail::fake();
        $autre = $this->admin();

        $this->actingAs($this->admin())->post(route('admin.utilisateurs.rejeter', $autre->id))
            ->assertSessionHas('success');

        $this->assertFalse($autre->fresh()->is_approved);
    }

    public function test_la_liste_n_affiche_pas_le_bouton_desactiver_pour_soi_meme(): void
    {
        $moi = $this->admin();
        $autre = $this->admin();

        $html = $this->actingAs($moi)->get(route('admin.utilisateurs'))->assertOk()->getContent();

        $this->assertStringContainsString(route('admin.utilisateurs.rejeter', $autre->id), $html);
        $this->assertStringNotContainsString(route('admin.utilisateurs.rejeter', $moi->id), $html);
    }

    public function test_un_echec_d_envoi_d_email_ne_bloque_pas_l_approbation(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP indisponible'));
        $cible = User::factory()->create(['is_approved' => false]);

        $this->actingAs($this->admin())->post(route('admin.utilisateurs.approuver', $cible->id))
            ->assertSessionHas('success');

        $this->assertTrue($cible->fresh()->is_approved);
    }

    public function test_les_emails_de_compte_ne_mentionnent_plus_les_fonctions_supprimees(): void
    {
        $user = User::factory()->make(['name' => 'Test']);

        foreach ([new CompteApprouve($user), new CompteRejete($user)] as $mail) {
            $html = $mail->render();

            $this->assertStringContainsString('Test', $html);
            $this->assertStringNotContainsString("rapports d'avancement", $html);
            $this->assertStringNotContainsString('directeur de thèse', $html);
            $this->assertStringNotContainsString('matricule', $html);
        }
    }
}
