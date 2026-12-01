<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TextesOfficielsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        return $admin;
    }

    private function document(string $titre, string $categorie, string $acces = 'public'): Document
    {
        return Document::create([
            'titre' => $titre, 'categorie' => $categorie, 'acces' => $acces,
            'fichier' => 'documents/exemple.pdf',
        ]);
    }

    private function envoi(array $surcharge = []): array
    {
        return array_merge([
            'titre' => 'Arrêté de test',
            'categorie' => 'arrete',
            'acces' => 'public',
            'annee' => '2026',
            'fichier' => UploadedFile::fake()->create('arrete.pdf', 300, 'application/pdf'),
        ], $surcharge);
    }

    public function test_le_menu_propose_la_page_avant_contact(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([route('textes.index'), 'Textes et Arrêtés', route('contact')], false);
    }

    public function test_la_page_publique_vide(): void
    {
        $this->get(route('textes.index'))
            ->assertOk()
            ->assertSee('Aucun texte ou arrêté publié pour le moment.');
    }

    public function test_la_page_publique_n_affiche_que_les_textes_et_arretes_publics(): void
    {
        $arrete = $this->document('Mon arrete public', 'arrete');
        $this->document('Mon texte public', 'texte');
        $this->document('Arrete reserve', 'arrete', 'membres');
        $this->document('Un resultat', 'resultat');

        $this->get(route('textes.index'))
            ->assertOk()
            ->assertSeeInOrder(['Arrêtés', 'Mon arrete public', 'Textes', 'Mon texte public'])
            ->assertSee(route('documents.telecharger', $arrete->id), false)
            ->assertDontSee('Arrete reserve')
            ->assertDontSee('Un resultat');
    }

    public function test_l_admin_charge_un_arrete_depuis_le_dashboard(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.documents.store'), $this->envoi())
            ->assertRedirect(route('admin.documents', ['rubrique' => 'textes']));

        $doc = Document::firstOrFail();
        $this->assertSame('arrete', $doc->categorie);
        Storage::disk('public')->assertExists($doc->fichier);
        $this->assertDatabaseHas('activity_logs', ['modele' => 'Document', 'modele_id' => $doc->id]);
        $this->get(route('textes.index'))->assertSee('Arrêté de test');
    }

    public function test_un_fichier_non_pdf_est_refuse_et_l_erreur_est_visible(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $url = route('admin.documents', ['rubrique' => 'textes']);

        $this->actingAs($admin)->from($url)
            ->post(route('admin.documents.store'), $this->envoi([
                'fichier' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
            ]))
            ->assertRedirect($url)
            ->assertSessionHasErrors('fichier');

        $this->assertSame(0, Document::count());
        $this->actingAs($admin)->get($url)->assertSee('alert-error', false);
    }

    public function test_les_deux_rubriques_admin_sont_separees(): void
    {
        $this->document('Mon arrete', 'arrete');
        $this->document('Mon guide', 'guide');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.documents', ['rubrique' => 'textes']))
            ->assertOk()->assertSee('Mon arrete')->assertDontSee('Mon guide')
            ->assertSee('value="arrete"', false)->assertDontSee('value="resultat"', false);

        $this->actingAs($admin)->get(route('admin.documents'))
            ->assertOk()->assertSee('Mon guide')->assertDontSee('Mon arrete')
            ->assertSee('value="resultat"', false);
    }

    public function test_modification_et_suppression_ramenent_a_la_rubrique_textes(): void
    {
        Storage::fake('public');
        $doc = $this->document('Ancien titre', 'texte');
        $admin = $this->admin();
        $retour = route('admin.documents', ['rubrique' => 'textes']);

        $this->actingAs($admin)->get(route('admin.documents.edit', $doc->id))
            ->assertOk()->assertSee('Textes &amp; Arrêtés', false);

        $this->actingAs($admin)->put(route('admin.documents.update', $doc->id), [
            'titre' => 'Nouveau titre', 'categorie' => 'texte', 'acces' => 'public',
        ])->assertRedirect($retour);
        $this->assertSame('Nouveau titre', $doc->fresh()->titre);

        $this->actingAs($admin)->delete(route('admin.documents.destroy', $doc->id))->assertRedirect($retour);
        $this->assertSame(0, Document::count());
    }
}
