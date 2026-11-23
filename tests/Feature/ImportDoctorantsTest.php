<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Doctorant;
use App\Models\Enseignant;
use App\Models\Mention;
use App\Models\User;
use App\Services\DoctorantImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ImportDoctorantsTest extends TestCase
{
    use RefreshDatabase;

    private string $csv;

    protected function setUp(): void
    {
        parent::setUp();

        $this->csv = tempnam(sys_get_temp_dir(), 'doc');

        foreach ([
            ['DUPONT', 'Jean Marc'],
            ['SOGLO', 'Aimée'],
            ['SOGLO', 'Yves Yao'],
            ['MARTIN BOCCO', 'Bertrand'],
            ['QUENUM', 'Cossi Venant'],
            ['WOROU HOUNDEKON', 'Dado Rosaline'],
        ] as [$nom, $prenom]) {
            Enseignant::create([
                'nom' => $nom, 'prenom' => $prenom,
                'grade' => 'Professeur Titulaire', 'specialite' => 'Gestion',
            ]);
        }
    }

    protected function tearDown(): void
    {
        @unlink($this->csv);
        parent::tearDown();
    }

    private function ecrireCsv(array $lignes, ?string $entete = null): void
    {
        file_put_contents(
            $this->csv,
            ($entete ?? implode('|', DoctorantImporter::COLONNES))."\n".implode("\n", $lignes)."\n"
        );
    }

    /** @return array<int, array{0:string,1:string,2:string}> */
    public static function nomsADecouper(): array
    {
        return [
            'cas simple' => ['AHOUANGAN Etienne', 'AHOUANGAN', 'Etienne'],
            'nom composé' => ['KORA GOUNOU Yaya', 'KORA GOUNOU', 'Yaya'],
            'nom avec tiret' => ['DOSSOU-YOVO Arsène Romuald', 'DOSSOU-YOVO', 'Arsène Romuald'],
            'nom en fin de chaîne' => ['Abdou Rafiou BELLO', 'BELLO', 'Abdou Rafiou'],
            'initiale pointée' => ['HOUNKYDET A. Gérard', 'HOUNKYDET', 'A. Gérard'],
            'initiale en fin' => ['Said A. AKOUGBE', 'AKOUGBE', 'Said A.'],
            'initiales multiples' => ['YESSOUFOU Moulik A.I.C.', 'YESSOUFOU', 'Moulik A.I.C.'],
            'accents majuscules' => ['SEÏDOU Hafissou', 'SEÏDOU', 'Hafissou'],
            'nom sans prénom' => ['NADJOMBE POMDIKPA', 'NADJOMBE POMDIKPA', ''],
        ];
    }

    #[DataProvider('nomsADecouper')]
    public function test_decoupage_des_noms(string $complet, string $nom, string $prenom): void
    {
        $this->assertSame([$nom, $prenom], DoctorantImporter::decouperNom($complet));
    }

    public function test_rapprochement_des_encadreurs(): void
    {
        $importer = new DoctorantImporter;

        [$e, $statut] = $importer->trouverEnseignant('SOGLO Yao');
        $this->assertSame(['Yves Yao', 'ok'], [$e->prenom, $statut], 'Le prénom départage deux homonymes.');

        [$e] = $importer->trouverEnseignant('SOGLO Aimée');
        $this->assertSame('Aimée', $e->prenom);

        [$e, $statut] = $importer->trouverEnseignant('Pr Bertrand MARTIN');
        $this->assertSame(['MARTIN BOCCO', 'ok'], [$e->nom, $statut], 'Un nom composé peut être cité partiellement.');

        [$e, $statut] = $importer->trouverEnseignant('Pr Rosaline Dado WOROU HOUNDEKON');
        $this->assertSame(['WOROU HOUNDEKON', 'ok'], [$e->nom, $statut]);

        [$e, $statut] = $importer->trouverEnseignant('QUENUM Célestin');
        $this->assertSame(['QUENUM', 'prenom_different'], [$e->nom, $statut]);

        $this->assertSame([null, 'ambigu'], $importer->trouverEnseignant('SOGLO'));
        $this->assertSame([null, 'introuvable'], $importer->trouverEnseignant('Pr Inconnu ZZZZ'));
    }

    public function test_import_cree_les_doctorants_avec_les_bons_champs(): void
    {
        $this->ecrireCsv([
            '1|economie|1|ADEYE F. Georges|SOGLO Yao|AZOMAHOU Théophile|Université de Parakou',
            '3|gestion|2|Abdou Rafiou BELLO|Pr Bertrand MARTIN||',
        ]);

        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])
            ->assertSuccessful();

        $this->assertSame(2, Doctorant::count());

        $a = Doctorant::where('nom', 'ADEYE')->firstOrFail();
        $this->assertSame('EDSEG-2024-ECO-001', $a->matricule);
        $this->assertSame('F. Georges', $a->prenom);
        $this->assertSame(Mention::where('code', 'ECO')->value('id'), $a->mention_id);
        $this->assertSame(1, $a->annee_etude);
        $this->assertSame(2024, (int) $a->annee_inscription);
        $this->assertSame('Yves Yao', $a->directeur->prenom);
        $this->assertSame('AZOMAHOU Théophile', $a->co_encadreur);
        $this->assertSame('Université de Parakou', $a->provenance);
        $this->assertSame('actif', $a->statut);
        $this->assertNull($a->specialite);
        $this->assertNull($a->user_id);
        $this->assertStringContainsString('n°96', $a->notes);

        $b = Doctorant::where('nom', 'BELLO')->firstOrFail();
        $this->assertSame('EDSEG-2022-GES-002', $b->matricule, 'La 3e année est entrée en 2022 pour la liste 2024-2025.');
        $this->assertSame(3, $b->annee_etude);
        $this->assertSame('MARTIN BOCCO', $b->directeur->nom);
        $this->assertNull($b->co_encadreur);
        $this->assertStringContainsString('n°95', $b->notes);

        $this->assertDatabaseHas('activity_logs', ['modele' => 'Doctorant']);
    }

    public function test_import_est_idempotent_et_ne_touche_pas_aux_modifications_manuelles(): void
    {
        $this->ecrireCsv(['2|gestion|1|AGANI Roland|Pr Bertrand MARTIN||']);
        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])->assertSuccessful();

        Doctorant::firstOrFail()->update(['titre_these' => 'Titre saisi à la main', 'telephone' => '+229 00 00 00 00']);

        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])->assertSuccessful();

        $this->assertSame(1, Doctorant::count());
        $this->assertSame('Titre saisi à la main', Doctorant::firstOrFail()->titre_these);
    }

    public function test_option_update_rafraichit_sans_ecraser_les_champs_non_importes(): void
    {
        $this->ecrireCsv(['2|gestion|1|AGANI Roland|Pr Bertrand MARTIN||']);
        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])->assertSuccessful();
        Doctorant::firstOrFail()->update(['titre_these' => 'Titre saisi à la main']);

        $this->ecrireCsv(['2|gestion|1|AGANI Roland|Pr Bertrand MARTIN|Pr Co ENCADREUR|Université de Kara']);
        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv, '--update' => true])->assertSuccessful();

        $d = Doctorant::firstOrFail();
        $this->assertSame('Pr Co ENCADREUR', $d->co_encadreur);
        $this->assertSame('Université de Kara', $d->provenance);
        $this->assertSame('Titre saisi à la main', $d->titre_these);
    }

    public function test_dry_run_n_ecrit_rien(): void
    {
        $this->ecrireCsv(['1|economie|1|ADEYE F. Georges|SOGLO Yao||']);

        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv, '--dry-run' => true])
            ->expectsOutputToContain('SIMULATION')
            ->assertSuccessful();

        $this->assertSame(0, Doctorant::count());
        $this->assertSame(0, ActivityLog::count());
    }

    public function test_encadreur_introuvable_est_signale_mais_le_doctorant_est_importe(): void
    {
        $this->ecrireCsv(['1|economie|1|ADEYE F. Georges|Pr Inconnu ZZZZ||']);

        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])
            ->expectsOutputToContain('INTROUVABLES')
            ->assertSuccessful();

        $this->assertNull(Doctorant::firstOrFail()->directeur_id);
    }

    public function test_entete_invalide_echoue_sans_rien_ecrire(): void
    {
        $this->ecrireCsv(['1|economie|1|ADEYE F. Georges|SOGLO Yao||'], 'colonne_a|colonne_b');

        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])->assertFailed();

        $this->assertSame(0, Doctorant::count());
    }

    public function test_ligne_invalide_annule_tout_l_import(): void
    {
        $this->ecrireCsv([
            '1|economie|1|ADEYE F. Georges|SOGLO Yao||',
            '9|economie|2|AUTRE Personne|SOGLO Yao||',
        ]);

        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])->assertFailed();

        $this->assertSame(0, Doctorant::count(), 'La transaction doit annuler la première ligne.');
    }

    public function test_fichier_introuvable(): void
    {
        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv.'.absent'])->assertFailed();
    }

    public function test_l_admin_peut_creer_un_doctorant_sans_specialite(): void
    {
        // Régression : doctorants.specialite était NOT NULL alors que le formulaire l'envoie à null.
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        $this->actingAs($admin)->post(route('admin.doctorants.store'), [
            'nom' => 'TEST', 'prenom' => 'Probe', 'matricule' => 'M-1',
            'statut' => 'actif', 'annee_inscription' => 2024,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('doctorants', ['matricule' => 'M-1', 'specialite' => null]);
    }

    public function test_la_liste_admin_affiche_mention_co_encadreur_et_annee_d_etude(): void
    {
        $this->ecrireCsv(['2|economie|1|ADEYE F. Georges|SOGLO Yao|Pr Co ENCADREUR|']);
        $this->artisan('edseg:import-doctorants', ['fichier' => $this->csv])->assertSuccessful();

        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        $this->actingAs($admin)->get(route('admin.doctorants'))
            ->assertOk()
            ->assertSee('Économie')
            ->assertSee('Co-encadreur : Pr Co ENCADREUR')
            ->assertSee('ᵉ année');
    }
}
