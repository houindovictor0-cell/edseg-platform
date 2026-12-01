<?php

namespace Tests\Feature;

use App\Models\AxeRecherche;
use App\Models\Mention;
use App\Models\Specialite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialitesPageTest extends TestCase
{
    use RefreshDatabase;

    private function specialite(string $nom, string $code, array $surcharge = []): Specialite
    {
        return Specialite::create($surcharge + [
            'mention_id' => Mention::where('code', 'ECO')->value('id'),
            'nom' => $nom,
            'code' => $code,
            'duree_annees' => 3,
            'places_disponibles' => 17,
            'active' => true,
            'publiee' => true,
        ]);
    }

    public function test_toutes_les_specialites_sont_au_meme_format_sans_places(): void
    {
        $this->specialite('Alpha', 'A-1');
        $this->specialite('Beta', 'B-1');
        $this->specialite('Gamma', 'C-1');

        $html = $this->get(route('formation.filieres'))
            ->assertOk()
            ->assertSeeInOrder(['Alpha', 'Beta', 'Gamma'])
            ->assertDontSee('Spécialité phare')
            ->assertDontSee('17 places')
            ->assertDontSee('Nos mentions')
            ->assertDontSee('plusieurs voies')
            ->assertDontSee('laboratoires actifs')
            ->assertSee('Deux mentions vers l\'excellence', false)
            ->getContent();

        // Une carte par spécialité, avec la même mise en forme
        $this->assertSame(3, substr_count($html, 'class="group carte-survol'));
        // Survol sobre : aucune carte ne se remplit de couleur
        $this->assertStringNotContainsString('hover:bg-[#0B6E33] transition-all', $html);
        $this->assertStringNotContainsString('group-hover:text-white transition-colors', $html);
    }

    public function test_la_fiche_d_une_specialite_n_affiche_plus_les_places(): void
    {
        $s = $this->specialite('Alpha', 'A-1');

        $this->get(route('formation.filiere', $s->id))
            ->assertOk()
            ->assertSee('Durée')
            ->assertDontSee('Places disponibles')
            ->assertDontSee('places / an');
    }

    public function test_les_images_par_defaut_existent_dans_le_dossier_public(): void
    {
        $sansImage = [
            $this->specialite('Alpha', 'A-1'),
            new AxeRecherche,
        ];

        foreach ($sansImage as $modele) {
            $this->assertFileExists(public_path(ltrim($modele->image_url, '/')), get_class($modele));
        }
    }

    public function test_l_image_envoyee_depuis_l_admin_est_prioritaire(): void
    {
        $s = $this->specialite('Alpha', 'A-1', ['image' => 'specialites/photo.jpg']);

        $this->assertSame(asset('storage/specialites/photo.jpg'), $s->image_url);
    }
}
