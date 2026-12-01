<?php

namespace Tests\Feature;

use App\Models\Actualite;
use App\Models\AxeRecherche;
use App\Models\Doctorant;
use App\Models\Enseignant;
use App\Models\InfoEcole;
use App\Models\Laboratoire;
use App\Models\Partenaire;
use App\Models\Publication;
use App\Models\Seminaire;
use App\Models\Specialite;
use App\Models\These;
use App\Models\User;
use Database\Seeders\ActualiteSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DoctorantSeeder;
use Database\Seeders\EnseignantSeeder;
use Database\Seeders\TheseGestionSeeder;
use Database\Seeders\TheseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Les données initiales proviennent de l'École et peuvent être rechargées sans dégât. */
class InformationsOfficiellesTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_12_01_100000_replace_example_content_with_official_information.php';

    private function compteurs(): array
    {
        return array_map(fn (string $m) => $m::count(), [
            User::class, Enseignant::class, These::class, Publication::class, Partenaire::class,
            Actualite::class, Specialite::class, AxeRecherche::class, Laboratoire::class,
            Seminaire::class, InfoEcole::class,
        ]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        return $admin;
    }

    private function actualite(array $champs = []): Actualite
    {
        return Actualite::create($champs + [
            'titre' => 'Titre', 'contenu' => 'Contenu', 'categorie' => 'actualite',
            'publiee' => true, 'date_publication' => now(), 'user_id' => $this->admin()->id,
        ]);
    }

    public function test_les_seeders_chargent_uniquement_les_donnees_de_l_ecole(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(58, Enseignant::count());
        $this->assertSame(19, Enseignant::where('provenance', 'international')->count());
        $this->assertSame(count(TheseSeeder::donnees()) + count(TheseGestionSeeder::donnees()), These::count());
        $this->assertSame([ActualiteSeeder::communique()['titre']], Actualite::pluck('titre')->all());
        $this->assertEqualsCanonicalizing(
            ['EM-ECO', 'CCG-GES', 'EI-GES', 'FIN-GES', 'GRHO-GES', 'MARK-GES'],
            Specialite::pluck('code')->all()
        );
        $this->assertSame(0, Specialite::whereNull('mention_id')->count());
        $this->assertSame(6, Partenaire::count());
        $this->assertSame(8, Laboratoire::count());
        $this->assertSame('Togo', Enseignant::where('nom', 'GNOUFOUGOU')->value('pays'));

        foreach (Partenaire::all() as $p) {
            $chemin = $p->logo ?: $p->image;
            $this->assertFileExists(public_path($chemin), $p->nom);
        }
    }

    public function test_relancer_les_seeders_ne_duplique_rien_et_respecte_les_saisies(): void
    {
        $this->seed(DatabaseSeeder::class);
        $avant = $this->compteurs();

        InfoEcole::where('cle', 'adresse')->update(['valeur' => 'Adresse corrigée par l\'admin']);
        Specialite::where('code', 'FIN-GES')->update(['nom' => 'Finance (modifiée)']);
        User::first()->update(['password' => Hash::make('mot-de-passe-choisi')]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($avant, $this->compteurs());
        $this->assertSame('Adresse corrigée par l\'admin', InfoEcole::where('cle', 'adresse')->value('valeur'));
        $this->assertSame('Finance (modifiée)', Specialite::where('code', 'FIN-GES')->value('nom'));
        $this->assertTrue(Hash::check('mot-de-passe-choisi', User::first()->password));
    }

    public function test_aucun_mot_de_passe_n_est_ecrit_dans_le_code(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertFalse(Hash::check('Admin@ED-SEG2026', User::first()->password));
        $this->assertStringNotContainsString('Admin@', file_get_contents(database_path('seeders/UserSeeder.php')));
    }

    public function test_le_seeder_des_doctorants_charge_le_fichier_s_il_existe(): void
    {
        $this->seed(EnseignantSeeder::class);
        $csv = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($csv, "annee_etude|option|ordre|nom_prenoms|encadreur|co_encadreur|provenance\n"
            ."1|gestion|1|AGANI Roland|Pr Bertrand SOGBOSSI||\n");

        (new DoctorantSeeder($csv.'.absent'))->run();
        $this->assertSame(0, Doctorant::count());

        (new DoctorantSeeder($csv))->run();
        (new DoctorantSeeder($csv))->run();
        $this->assertSame(1, Doctorant::count());

        unlink($csv);
    }

    public function test_la_commande_change_le_mot_de_passe(): void
    {
        $user = $this->admin();

        $this->artisan('edseg:mot-de-passe', ['email' => $user->email])
            ->expectsQuestion('Nouveau mot de passe (12 caractères minimum)', 'un-nouveau-secret-long')
            ->expectsQuestion('Confirmez le mot de passe', 'un-nouveau-secret-long')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('un-nouveau-secret-long', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['modele' => 'User', 'modele_id' => $user->id]);
    }

    public function test_la_commande_refuse_un_mot_de_passe_faible_ou_mal_confirme(): void
    {
        $user = $this->admin();
        $ancien = $user->password;

        $this->artisan('edseg:mot-de-passe', ['email' => $user->email])
            ->expectsQuestion('Nouveau mot de passe (12 caractères minimum)', 'court')
            ->assertFailed();

        $this->artisan('edseg:mot-de-passe', ['email' => $user->email])
            ->expectsQuestion('Nouveau mot de passe (12 caractères minimum)', 'un-nouveau-secret-long')
            ->expectsQuestion('Confirmez le mot de passe', 'autre-chose-de-long')
            ->assertFailed();

        $this->artisan('edseg:mot-de-passe', ['email' => 'inconnu@example.com'])->assertFailed();
        $this->assertSame($ancien, $user->fresh()->password);
    }

    public function test_la_liste_publique_masque_les_actualites_depubliees(): void
    {
        $this->actualite(['titre' => 'Visible']);
        $this->actualite(['titre' => 'Masquee', 'publiee' => false]);

        $this->get(route('actualites.index'))->assertOk()->assertSee('Visible')->assertDontSee('Masquee');
    }

    public function test_la_migration_depublie_les_exemples_intacts_et_publie_le_communique(): void
    {
        $contenuExemple = "L'Université de Bordeaux offre des bourses de mobilité aux doctorants des universités partenaires africaines. Dossiers à soumettre avant le 15 mai 2026.";
        $exemple = $this->actualite(['titre' => 'Bourse de mobilité — Université de Bordeaux 2026', 'contenu' => $contenuExemple]);
        $modifie = $this->actualite(['titre' => 'Bourse de mobilité — Université de Bordeaux 2026', 'contenu' => $contenuExemple.' Mise à jour.']);
        $autre = $this->actualite(['titre' => 'Actualité de l\'école']);
        Enseignant::create(['nom' => 'GNOUFOUGOU', 'prenom' => 'Doman', 'grade' => 'MCA', 'specialite' => 'Économie', 'pays' => 'Lomé']);

        (require database_path(self::MIGRATION))->up();
        (require database_path(self::MIGRATION))->up();

        $this->assertFalse($exemple->fresh()->publiee);
        $this->assertTrue($modifie->fresh()->publiee);
        $this->assertTrue($autre->fresh()->publiee);
        $this->assertSame(1, Actualite::where('titre', ActualiteSeeder::communique()['titre'])->count());
        $this->assertSame('Togo', DB::table('enseignants')->where('nom', 'GNOUFOUGOU')->value('pays'));
        $this->get(route('actualites.index'))->assertSee('Appel à candidature');
    }

    public function test_la_tuile_professeurs_etrangers_compte_les_professeurs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-target="19"', false)
            ->assertSee('Professeurs étrangers')
            ->assertDontSee('85 thèses');
    }

    public function test_le_corps_enseignant_affiche_ne_contient_que_les_lignes_des_documents(): void
    {
        $html = $this->get(route('ecole.organisation'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'TAHIROU YOUNOUSSI MEDA Adama'));
    }

    public function test_un_resultat_sans_type_n_empeche_pas_d_ouvrir_les_documents(): void
    {
        DB::table('documents')->insert(['titre' => 'Ancien', 'fichier' => 'documents/x.pdf', 'categorie' => 'resultat', 'acces' => 'public']);

        $this->actingAs($this->admin())->get(route('admin.documents'))->assertOk();
    }
}
