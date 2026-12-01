<?php

namespace Tests\Feature;

use App\Models\Actualite;
use App\Models\Enseignant;
use App\Models\InfoEcole;
use App\Models\Laboratoire;
use App\Models\Publication;
use App\Models\These;
use App\Models\User;
use App\Support\Directeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DirecteurEtPaginationTest extends TestCase
{
    use RefreshDatabase;

    private function directeur(string $nom = 'Professeur Cossi Emmanuel HOUNKOU'): void
    {
        InfoEcole::updateOrCreate(['cle' => 'nom_directeur'], ['valeur' => $nom, 'label' => 'Directeur', 'type' => 'text']);
    }

    private function enseignant(string $nom, string $prenom, string $grade = 'Professeur Titulaire'): Enseignant
    {
        return Enseignant::create([
            'nom' => $nom, 'prenom' => $prenom, 'grade' => $grade,
            'specialite' => 'Gestion', 'est_directeur_these' => true,
        ]);
    }

    public function test_reconnaissance_du_directeur(): void
    {
        $this->directeur();
        $d = Directeur::actuel();

        $this->assertTrue($d->correspond('HOUNKOU Cossi Emmanuel'));
        $this->assertTrue($d->correspond('Professeur Titulaire Emmanuel Cossi HOUNKOU'));
        $this->assertFalse($d->correspond('QUENUM Cossi Venant'), 'Un prénom commun ne suffit pas.');
        $this->assertFalse($d->correspond('AUTRE Cossi Emmanuel'), 'Le nom de famille doit correspondre.');
        $this->assertFalse($d->correspond('À préciser'));
        $this->assertFalse($d->correspond(null));
    }

    public function test_le_directeur_est_premier_parmi_les_encadreurs(): void
    {
        $this->directeur();
        $this->enseignant('AAAA', 'Premier');
        $this->enseignant('BBBB', 'Deuxième');
        $this->enseignant('HOUNKOU', 'Cossi Emmanuel');

        $this->get(route('formation.encadrement'))
            ->assertOk()
            ->assertSeeInOrder(['Cossi Emmanuel HOUNKOU', 'Premier AAAA', 'Deuxième BBBB']);
    }

    public function test_le_laboratoire_du_directeur_est_en_tete(): void
    {
        $this->directeur();
        Laboratoire::create(['nom' => 'Alpha Laboratoire', 'description' => 'x', 'responsable' => 'À préciser']);
        Laboratoire::create(['nom' => 'Zeta Laboratoire', 'description' => 'x', 'responsable' => 'Professeur Titulaire Emmanuel Cossi HOUNKOU']);

        $this->get(route('recherche.laboratoires'))
            ->assertOk()
            ->assertSeeInOrder(['Zeta Laboratoire', 'Alpha Laboratoire']);
    }

    public function test_un_changement_de_directeur_est_pris_en_compte(): void
    {
        $this->directeur('Professeur Awa NOUVELLE');
        $this->enseignant('HOUNKOU', 'Cossi Emmanuel');
        $this->enseignant('NOUVELLE', 'Awa');

        $this->get(route('formation.encadrement'))->assertSeeInOrder(['Awa NOUVELLE', 'Cossi Emmanuel HOUNKOU']);
    }

    public function test_sans_reglage_l_ordre_habituel_est_conserve(): void
    {
        $this->enseignant('AAAA', 'Premier');
        $this->enseignant('HOUNKOU', 'Cossi Emmanuel');

        $this->get(route('formation.encadrement'))->assertSeeInOrder(['Premier AAAA', 'Cossi Emmanuel HOUNKOU']);
    }

    public function test_le_directeur_est_premier_dans_le_corps_enseignant_et_dans_l_admin(): void
    {
        $this->directeur();
        $this->enseignant('AAAA', 'Premier');
        $this->enseignant('HOUNKOU', 'Cossi Emmanuel');

        $html = $this->get(route('ecole.organisation'))->assertOk()->getContent();
        $tableau = substr($html, strpos($html, '<tbody>', strpos($html, 'Corps enseignant')));
        $this->assertLessThan(strpos($tableau, 'CHABOSSOU'), strpos($tableau, 'HOUNKOU Cossi Emmanuel'));

        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));
        $this->actingAs($admin)->get(route('admin.enseignants'))->assertSeeInOrder(['HOUNKOU', 'AAAA']);
    }

    public function test_la_pagination_est_en_francais(): void
    {
        $auteur = $this->enseignant('AAAA', 'Premier');
        for ($i = 1; $i <= 29; $i++) {
            Publication::create([
                'enseignant_id' => $auteur->id, 'titre' => "Publication {$i}", 'auteurs' => 'A',
                'type' => 'article', 'annee_publication' => 2020,
            ]);
        }

        $this->get(route('recherche.axes'))
            ->assertOk()
            ->assertSee('pagination-edseg', false)
            ->assertSee('Affichage de <strong>1</strong> à <strong>9</strong>', false)
            ->assertSee('sur <strong>29</strong> résultats', false)
            ->assertSee('Suivant ›')
            ->assertDontSee('Showing')
            ->assertDontSee('results');

        $this->get(route('recherche.axes', ['page' => 2]))->assertSee('rel="prev"', false);
    }

    public function test_la_pagination_francaise_s_applique_aux_theses_actualites_et_listes_admin(): void
    {
        for ($i = 1; $i <= 31; $i++) {
            These::create(['titre' => "Thèse {$i}", 'statut' => 'soutenue', 'publiee' => true, 'date_soutenance' => '2020-01-01']);
            Actualite::create(['titre' => "Actualité {$i}", 'contenu' => 'x', 'categorie' => 'actualite', 'publiee' => true, 'date_publication' => now(), 'user_id' => User::factory()->create()->id]);
            User::factory()->create(['is_approved' => true]);
        }
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        foreach (['recherche.theses', 'actualites.index', 'admin.utilisateurs', 'admin.actualites'] as $route) {
            $this->actingAs($admin)->get(route($route))
                ->assertOk()
                ->assertSee('pagination-edseg', false)
                ->assertSee('Suivant ›')
                ->assertDontSee('Showing');
        }
    }

    public function test_la_feuille_de_style_ne_redefinit_plus_les_elements_nav(): void
    {
        $css = file_get_contents(public_path('css/enseignant-theses.css'));

        $this->assertDoesNotMatchRegularExpression('/^\s*nav(\s|\{|\[|:)/m', $css);
        $this->assertStringContainsString('.badge-gold', $css, 'Les badges des séminaires restent stylés.');
    }
}
