<?php

namespace Tests\Feature;

use App\Models\Partenaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PartenairesPageTest extends TestCase
{
    use RefreshDatabase;

    private function partenaire(string $nom, array $images = []): void
    {
        Partenaire::create($images + [
            'nom' => $nom, 'type' => 'institution', 'portee' => 'national', 'pays' => 'Bénin',
        ]);
    }

    public function test_les_images_des_partenaires_sont_affichees(): void
    {
        $this->partenaire('Avec image fournie', ['image' => 'images/partenaires/logo-faseg.png']);
        $this->partenaire('Avec logo ajoute par admin', ['logo' => 'partenaires/logos/exemple.jpg']);

        $this->get(route('ecole.partenaires'))
            ->assertOk()
            ->assertSee(asset('images/partenaires/logo-faseg.png'), false)
            ->assertSee(asset('storage/partenaires/logos/exemple.jpg'), false)
            ->assertDontSee('🏛️');
    }

    public function test_les_pages_de_cooperation_utilisent_la_meme_presentation(): void
    {
        $this->partenaire('Partenaire national', ['logo' => 'partenaires/logos/nat.jpg']);
        $this->partenaire('Partenaire mondial', ['logo' => 'partenaires/logos/int.jpg', 'portee' => 'international']);

        foreach ([
            'cooperation.national' => ['Partenaire national', 'nat.jpg', 'Partenaire mondial'],
            'cooperation.international' => ['Partenaire mondial', 'int.jpg', 'Partenaire national'],
        ] as $route => [$present, $logo, $absent]) {
            $id = Partenaire::where('nom', $present)->value('id');

            $this->get(route($route))
                ->assertOk()
                ->assertSee('carte-partenaire', false)
                ->assertSee($logo, false)
                ->assertSee($present)
                ->assertSee(route('cooperation.partenaire', $id), false)
                ->assertDontSee($absent)
                ->assertDontSee('Partenaire principal');
        }
    }

    public function test_le_contenu_de_l_accord_n_est_plus_affiche_mais_reste_en_base(): void
    {
        $this->partenaire('Avec accord', [
            'accord' => 'Clause confidentielle de test',
            'description' => 'Description visible',
            'domaines_cooperation' => 'Recherche, Mobilité',
        ]);
        $p = Partenaire::firstOrFail();

        $this->get(route('cooperation.partenaire', $p->id))
            ->assertOk()
            ->assertSee('Description visible')
            ->assertSee('Domaines de coopération')
            ->assertDontSee('Contenu de l\'accord', false)
            ->assertDontSee('Clause confidentielle de test');

        $this->assertSame('Clause confidentielle de test', $p->fresh()->accord);
    }

    public function test_modifier_un_partenaire_dans_l_admin_conserve_le_texte_de_l_accord(): void
    {
        $this->partenaire('Avec accord', ['accord' => 'Texte conservé']);
        $p = Partenaire::firstOrFail();
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        $this->actingAs($admin)->get(route('admin.partenaires'))
            ->assertOk()
            ->assertDontSee('name="accord"', false);

        $this->actingAs($admin)->put(route('admin.partenaires.update', $p->id), ['nom' => 'Nouveau nom'])
            ->assertRedirect(route('admin.partenaires'));

        $this->assertSame(['Nouveau nom', 'Texte conservé'], [$p->fresh()->nom, $p->fresh()->accord]);
    }

    public function test_un_partenaire_sans_image_garde_l_icone_sans_photo_de_substitution(): void
    {
        $this->partenaire('Sans image');

        $html = $this->get(route('ecole.partenaires'))->assertOk()->assertSee('🏛️')->getContent();

        $this->assertStringNotContainsString('alt="Sans image"', $html);
    }
}
