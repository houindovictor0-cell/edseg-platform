<?php

namespace Tests\Feature;

use App\Models\Doctorant;
use App\Models\Enseignant;
use App\Models\These;
use App\Models\User;
use App\Services\CorrectionTheses;
use Database\Seeders\EnseignantSeeder;
use Database\Seeders\TheseGestionSeeder;
use Database\Seeders\TheseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ThesesBibliothequeTest extends TestCase
{
    use RefreshDatabase;

    private function these(array $champs = []): These
    {
        return These::create($champs + [
            'titre' => 'Titre', 'statut' => 'soutenue', 'publiee' => true, 'date_soutenance' => '2019-06-30',
        ]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        return $admin;
    }

    private function enseignant(string $nom, string $prenom): Enseignant
    {
        return Enseignant::create(['nom' => $nom, 'prenom' => $prenom, 'grade' => 'Professeur', 'specialite' => 'Gestion']);
    }

    public function test_la_liste_affiche_l_auteur_et_l_annee_sans_mention_vide(): void
    {
        $these = $this->these(['titre' => 'Archive sans directeur', 'auteur' => 'Awa TESTEUSE']);

        $this->get(route('recherche.theses'))
            ->assertOk()
            ->assertSee('Awa TESTEUSE')
            ->assertSee('2019')
            ->assertDontSee('Dir.')
            ->assertDontSee('30 juin')
            ->assertDontSee('30 Jun');

        $this->get(route('recherche.these', $these->id))
            ->assertOk()
            ->assertSee('Awa TESTEUSE')
            ->assertSee('Soutenue en 2019')
            ->assertDontSee('30 juin')
            ->assertDontSee('>Directeur<', false)
            ->assertDontSee('Mots-clés');
    }

    public function test_le_directeur_vient_de_la_mention_d_archive_avec_les_co_directions(): void
    {
        $lanha = $this->enseignant('LANHA', 'Magloire');
        $autre = $this->enseignant('EGGOH', 'Jude');

        $archive = $this->these(['directeur_id' => null, 'jury' => 'Dir. : LANHA Magloire et ACACHA Hortensia']);
        $this->assertSame('LANHA Magloire et ACACHA Hortensia', $archive->nom_directeur);
        $this->assertNull($archive->composition_jury);

        $coherente = $this->these(['directeur_id' => $lanha->id, 'jury' => 'Dir. : LANHA Magloire et ACACHA Hortensia']);
        $this->assertSame('LANHA Magloire et ACACHA Hortensia', $coherente->nom_directeur);

        // Directeur changé dans l'admin : il l'emporte sur l'ancienne mention.
        $coherente->update(['directeur_id' => $autre->id]);
        $this->assertSame('Jude EGGOH', $coherente->fresh()->nom_directeur);

        $this->assertSame('Président : X', $this->these(['jury' => 'Président : X'])->composition_jury);
    }

    public function test_la_recherche_porte_sur_toutes_les_theses(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->these(['titre' => "Finance publique {$i}", 'date_soutenance' => '2024-01-01']);
        }
        // La plus ancienne : elle n'est pas sur la première page.
        $this->these(['titre' => 'Agriculture vivrière', 'auteur' => 'Kofi LOINTAIN', 'date_soutenance' => '2001-01-01']);

        $this->get(route('recherche.theses'))->assertDontSee('Agriculture vivrière');

        foreach (['vivrière', 'LOINTAIN', 'Kofi agriculture'] as $q) {
            $this->get(route('recherche.theses', ['q' => $q]))
                ->assertOk()
                ->assertSee('Agriculture vivrière')
                ->assertDontSee('Finance publique 1')
                ->assertSee('1 résultat pour')
                ->assertSee('16 thèse(s) soutenue(s)');
        }

        // La pagination conserve la recherche.
        $this->get(route('recherche.theses', ['q' => 'Finance']))->assertSee('q=Finance&amp;page=2', false);
    }

    public function test_recherche_sans_resultat_et_caracteres_speciaux(): void
    {
        $this->these(['titre' => 'Une thèse']);

        $this->get(route('recherche.theses', ['q' => 'introuvable']))->assertOk()->assertSee('Aucune thèse ne correspond');
        $this->get(route('recherche.theses', ['q' => "%_'\"<script>"]))->assertOk()->assertDontSee('<script>"', false);
    }

    public function test_les_theses_non_publiees_ne_sortent_pas_de_la_recherche(): void
    {
        $this->these(['titre' => 'Secrète', 'publiee' => false]);

        $this->get(route('recherche.theses', ['q' => 'Secrète']))->assertDontSee('these-item', false);
    }

    public function test_les_scripts_d_origine_enregistrent_l_auteur_sans_mots_cles_fictifs(): void
    {
        $this->seed([EnseignantSeeder::class, TheseSeeder::class, TheseGestionSeeder::class]);

        $this->assertSame(count(TheseSeeder::donnees()) + count(TheseGestionSeeder::donnees()), These::count());
        $this->assertSame(0, These::whereNull('auteur')->count());
        $this->assertSame(0, These::whereNotNull('mot_cles')->count());
    }

    public function test_la_correction_repare_les_donnees_existantes_sans_toucher_aux_saisies(): void
    {
        $origine = TheseGestionSeeder::donnees()[0];
        $abimee = $this->these([
            'titre' => $origine['titre'], 'date_soutenance' => "{$origine['annee']}-06-30",
            'mot_cles' => CorrectionTheses::MOTS_CLES_FICTIFS[0],
        ]);
        $deuxieme = TheseGestionSeeder::donnees()[1];
        $saisie = $this->these([
            'titre' => $deuxieme['titre'], 'date_soutenance' => "{$deuxieme['annee']}-06-30",
            'auteur' => 'Saisi à la main', 'mot_cles' => 'mots choisis par l\'admin',
        ]);
        $liee = $this->these(['titre' => TheseGestionSeeder::donnees()[2]['titre'],
            'date_soutenance' => TheseGestionSeeder::donnees()[2]['annee'].'-06-30',
            'doctorant_id' => Doctorant::create(['nom' => 'LIE', 'prenom' => 'Doc', 'annee_inscription' => 2020])->id,
        ]);

        (new CorrectionTheses)->appliquer();

        $this->assertSame(CorrectionTheses::nomComplet($origine), $abimee->fresh()->auteur);
        $this->assertNull($abimee->fresh()->mot_cles);
        $this->assertSame('Saisi à la main', $saisie->fresh()->auteur);
        $this->assertSame('mots choisis par l\'admin', $saisie->fresh()->mot_cles);
        $this->assertNull($liee->fresh()->auteur);
    }

    public function test_modifier_une_these_d_archive_ne_lui_attribue_personne(): void
    {
        $this->enseignant('LANHA', 'Magloire');
        Doctorant::create(['nom' => 'PREMIER', 'prenom' => 'Doc', 'annee_inscription' => 2020]);
        $these = $this->these(['auteur' => 'Awa TESTEUSE']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.theses'))
            ->assertOk()
            ->assertSee('— Aucun —')
            ->assertSee('Awa TESTEUSE');

        $this->actingAs($admin)->put(route('admin.theses.update', $these->id), [
            'titre' => 'Titre corrigé', 'auteur' => 'Awa TESTEUSE', 'doctorant_id' => '', 'directeur_id' => '',
            'statut' => 'soutenue', 'publiee' => '1',
        ])->assertSessionHasNoErrors();

        $these->refresh();
        $this->assertSame(['Titre corrigé', null, null], [$these->titre, $these->doctorant_id, $these->directeur_id]);
    }

    public function test_les_dates_du_site_sont_en_francais(): void
    {
        $this->assertSame('30 juin 2025', Carbon::create(2025, 6, 30)->translatedFormat('d M Y'));

        foreach (glob(resource_path('views/pages/*/*.blade.php')) as $vue) {
            $this->assertStringNotContainsString("->format('d M Y')", file_get_contents($vue), $vue);
        }
    }
}
