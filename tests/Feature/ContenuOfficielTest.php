<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Garde-fous : le contenu public doit rester aligné sur les documents officiels de l'école
 * (communiqué n°597-2025/UAC/ED-SEG/D/DA/SA, liste des pièces, organigramme).
 */
class ContenuOfficielTest extends TestCase
{
    use RefreshDatabase;

    private const ANCIEN_BANDEAU = 'Inscriptions doctorat 2026–2027 ouvertes — Dossiers avant le 30 juin 2026';

    public function test_le_calendrier_reprend_le_communique_officiel_sans_dates_inventees(): void
    {
        $this->get(route('admission.calendrier'))
            ->assertOk()
            ->assertSee('Dernier appel à candidature')
            ->assertSee('28 août 2025')
            ->assertSee('Du 8 au 30 septembre 2025, 16 h')
            ->assertSee('Dates à annoncer')
            ->assertSee('ecoledoctoraleseguac@gmail.com')
            ->assertDontSee('1er avril 2026')
            ->assertDontSee('30 juin 2026')
            ->assertDontSee('2026–2027');
    }

    public function test_les_conditions_listent_les_pieces_et_frais_officiels(): void
    {
        $this->get(route('admission.conditions'))
            ->assertOk()
            ->assertSeeInOrder([
                'Diplôme requis',
                'Master obtenu en Sciences Économiques et de Gestion.',
                'Moyenne requise et réussite au test',
                'Obtenir une moyenne de 14/20 pour le diplôme requis.',
                'Aptitude au cours préparatoire',
                'Formation doctorale proprement dite',
                'des évaluations des cours préparatoires débute la formation doctorale proprement dite.',
            ])
            ->assertDontSee('suivre un an de cours préparatoire')
            ->assertDontSee('pour être définitivement admis')
            ->assertSee('Certificat de nationalité')
            ->assertSee('Photocopie légalisée de l\'acte de naissance')
            ->assertSee('HAPPY SCIENCE')
            ->assertSee('20 000 FCFA')
            ->assertSee('2 000 FCFA')
            ->assertSee('01 97 77 50 79')
            ->assertDontSee('lettres de recommandation');
    }

    public function test_la_candidature_rappelle_le_depot_au_secretariat(): void
    {
        $this->get(route('admission.candidature'))
            ->assertOk()
            ->assertSee('Secrétariat Administratif')
            ->assertDontSee('2026–2027');
    }

    public function test_la_page_organisation_affiche_l_organigramme(): void
    {
        $this->get(route('ecole.organisation'))
            ->assertOk()
            ->assertSee('/images/organigramme-ed-seg-v2.png', false)
            ->assertSee('postes à pourvoir');

        $this->assertFileExists(public_path('images/organigramme-ed-seg-v2.png'));
    }

    public function test_l_organisation_liste_les_postes_et_organes_sans_description(): void
    {
        $this->get(route('ecole.organisation'))
            ->assertOk()
            ->assertSeeInOrder([
                'Directeur',
                'Directeur-Adjoint',
                'Secrétaire Administratif',
                'Comptable',
                'Comptable des Matières et Services Généraux',
                'Coordination Recherche en Sciences Économiques',
                'Coordination Recherche en Sciences de Gestion',
                'Comité de Direction',
                'Comité Pédagogique',
                'Comité Scientifique',
            ])
            ->assertDontSee('Responsable scientifique et administratif')
            ->assertDontSee('Gestion financière et budgétaire')
            ->assertDontSee('Organe de concertation et de délibération')
            ->assertDontSee('Chargé de la coordination des activités scientifiques');
    }

    public function test_aucune_vue_ne_contient_l_email_ou_le_domaine_inventes(): void
    {
        $fichiers = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($fichiers as $fichier) {
            if (! $fichier->isFile() || ! str_ends_with($fichier->getFilename(), '.php')) {
                continue;
            }
            $contenu = file_get_contents($fichier->getPathname());
            $this->assertStringNotContainsString('edseg-uac.bj', $contenu, $fichier->getPathname());
        }
    }

    public function test_la_presentation_indique_2008_et_la_nouvelle_phrase_d_accroche(): void
    {
        $this->get(route('ecole.presentation'))
            ->assertOk()
            ->assertSee('Depuis 2008')
            ->assertSee('Former les chercheurs de haut niveau tout en garantissant leur niveau intellectuel')
            ->assertDontSee('Depuis 2006');
    }

    public function test_l_accueil_affiche_deux_photos_et_un_seul_texte_dans_le_carrousel(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'class="hero-slide '));
        $this->assertSame(2, substr_count($html, 'class="hero-dot '));
        // Les textes superposés invisibles interceptaient les clics sur les boutons.
        $this->assertSame(1, substr_count($html, 'class="hero-text '));
        $this->assertStringContainsString('Former les chercheurs de demain', $html);
    }

    public function test_la_migration_corrige_l_annee_de_creation_sans_ecraser_le_reste(): void
    {
        DB::table('infos_ecole')->updateOrInsert(
            ['cle' => 'presentation'],
            ['valeur' => 'Texte ajouté par l\'admin. Depuis sa création en 2006, l\'école. Publication de 2006.', 'label' => 'Présentation', 'type' => 'textarea']
        );

        (require database_path('migrations/2026_11_25_100000_fix_school_creation_year.php'))->up();

        $this->assertSame(
            'Texte ajouté par l\'admin. Depuis sa création en 2008, l\'école. Publication de 2006.',
            DB::table('infos_ecole')->where('cle', 'presentation')->value('valeur')
        );
    }

    private function migrationBandeau(): void
    {
        (require database_path('migrations/2026_11_21_110000_replace_invented_admission_banner.php'))->up();
    }

    private function bandeau(string $valeur): void
    {
        DB::table('infos_ecole')->updateOrInsert(
            ['cle' => 'bandeau_annonce'],
            ['valeur' => $valeur, 'label' => 'Bandeau', 'type' => 'text', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function test_la_migration_remplace_le_bandeau_invente(): void
    {
        $this->bandeau(self::ANCIEN_BANDEAU);

        $this->migrationBandeau();

        $this->assertDatabaseHas('infos_ecole', [
            'cle' => 'bandeau_annonce',
            'valeur' => "Plateforme d'excellence académique et de recherche doctorale de l'UAC",
        ]);
    }

    public function test_la_migration_conserve_un_bandeau_modifie_par_l_admin(): void
    {
        $this->bandeau('Appel à candidature ouvert du 8 au 30 septembre');

        $this->migrationBandeau();

        $this->assertDatabaseHas('infos_ecole', [
            'cle' => 'bandeau_annonce',
            'valeur' => 'Appel à candidature ouvert du 8 au 30 septembre',
        ]);
    }
}
