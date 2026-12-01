<?php

namespace Tests\Feature;

use App\Models\InfoEcole;
use App\Models\User;
use App\Services\LienGoogleMaps;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LocalisationTest extends TestCase
{
    use RefreshDatabase;

    private const LIEN_LIEU = 'https://www.google.com/maps/place/ED-SEG/@6.3600000,2.4000000,17z/data=!8m2!3d6.3654321!4d2.4183210';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();

        foreach (['adresse' => 'Campus de Test, Cotonou', 'google_maps_lien' => ''] as $cle => $valeur) {
            InfoEcole::updateOrCreate(['cle' => $cle], ['valeur' => $valeur, 'label' => $cle, 'type' => 'text']);
        }
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        return $admin;
    }

    private function enregistrer(string $lien)
    {
        return $this->actingAs($this->admin())->put(route('admin.ecole.update'), [
            'infos' => ['google_maps_lien' => $lien, 'adresse' => 'Nouvelle adresse'],
        ]);
    }

    private function valeur(string $cle): string
    {
        return (string) InfoEcole::where('cle', $cle)->value('valeur');
    }

    public static function liensAvecCoordonnees(): array
    {
        return [
            'repère prioritaire sur le centre de la vue' => [self::LIEN_LIEU, '6.3654321', '2.4183210'],
            'paramètre q' => ['https://www.google.com/maps?q=6.12,2.34', '6.12', '2.34'],
            'recherche avec +' => ['https://www.google.com/maps/search/6.12,+2.34?entry=tts', '6.12', '2.34'],
            'virgule encodée' => ['https://maps.google.com/?q=6.12%2C2.34', '6.12', '2.34'],
            'centre de la vue' => ['https://www.google.bj/maps/@6.12,-2.34,15z', '6.12', '-2.34'],
        ];
    }

    #[DataProvider('liensAvecCoordonnees')]
    public function test_lecture_des_coordonnees(string $lien, string $lat, string $lng): void
    {
        $this->assertSame([$lat, $lng], LienGoogleMaps::coordonnees($lien));
    }

    public function test_le_lien_partager_est_resolu_et_enregistre(): void
    {
        Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => self::LIEN_LIEU])]);

        $this->enregistrer('https://maps.app.goo.gl/AbC123')
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $this->assertSame(self::LIEN_LIEU, $this->valeur('google_maps_lien'));
    }

    public function test_la_page_de_consentement_google_est_traversee(): void
    {
        $consentement = 'https://consent.google.com/ml?continue='.urlencode(self::LIEN_LIEU).'&gl=CH';
        Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => $consentement])]);

        $this->assertSame(self::LIEN_LIEU, LienGoogleMaps::normaliser('https://maps.app.goo.gl/AbC123'));
    }

    public function test_une_redirection_hors_google_est_refusee(): void
    {
        Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => 'https://exemple.test/?q=6.1,2.1'])]);

        $this->assertNull(LienGoogleMaps::normaliser('https://maps.app.goo.gl/AbC123'));
    }

    public static function liensInutilisables(): array
    {
        return [
            'autre site' => ['https://exemple.test/maps?q=6.1,2.1'],
            'domaine imitant Google' => ['https://google.com.exemple.test/maps?q=6.1,2.1'],
            'Google sans lieu' => ['https://www.google.com/maps'],
        ];
    }

    #[DataProvider('liensInutilisables')]
    public function test_un_lien_inutilisable_est_signale_sans_perdre_les_autres_champs(string $lien): void
    {
        $this->enregistrer($lien)->assertSessionHas('error');

        $this->assertSame('', $this->valeur('google_maps_lien'));
        $this->assertSame('Nouvelle adresse', $this->valeur('adresse'));
    }

    public function test_un_echec_reseau_est_signale(): void
    {
        Http::fake(fn () => throw new ConnectionException('hors ligne'));

        $this->enregistrer('https://maps.app.goo.gl/AbC123')->assertSessionHas('error');

        $this->assertSame('', $this->valeur('google_maps_lien'));
    }

    public function test_on_peut_vider_le_lien(): void
    {
        InfoEcole::where('cle', 'google_maps_lien')->update(['valeur' => self::LIEN_LIEU]);

        $this->enregistrer('')->assertSessionMissing('error');

        $this->assertSame('', $this->valeur('google_maps_lien'));
    }

    public function test_la_page_contact_pointe_le_lieu_et_propose_l_itineraire(): void
    {
        InfoEcole::where('cle', 'google_maps_lien')->update(['valeur' => self::LIEN_LIEU]);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('https://www.google.com/maps?q=6.3654321,2.4183210&amp;z=17&amp;output=embed', false)
            ->assertSee('maps/dir/?api=1&amp;destination=6.3654321%2C2.4183210', false)
            ->assertSee('Itinéraire');
    }

    public function test_sans_lien_la_carte_cherche_l_adresse(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('maps?q=Campus+de+Test%2C+Cotonou&amp;output=embed', false)
            ->assertSee('destination=Campus+de+Test%2C+Cotonou', false);
    }

    public static function liensAvantMigration(): array
    {
        $emplacement = 'https://maps.google.com/?q=6.351452,2.361678';

        return [
            'vide' => ['', $emplacement],
            'lien court inexploitable' => ['https://maps.app.goo.gl/AbC123', $emplacement],
            'lien déjà exploitable conservé' => [self::LIEN_LIEU, self::LIEN_LIEU],
        ];
    }

    #[DataProvider('liensAvantMigration')]
    public function test_la_migration_place_l_ecole_sans_ecraser_un_lien_exploitable(string $avant, string $apres): void
    {
        InfoEcole::where('cle', 'google_maps_lien')->update(['valeur' => $avant]);

        (require database_path('migrations/2026_11_26_110000_set_school_map_location.php'))->up();

        $this->assertSame($apres, $this->valeur('google_maps_lien'));
    }

    public static function adressesAvantMigration(): array
    {
        $officielle = 'Fidjrossè, Cotonou – Bénin';

        return [
            'adresse en ligne' => ['Campus Universitaire de Cotonou – Fidjrossè, Bénin', $officielle],
            'ancienne adresse des scripts' => ['Campus Universitaire de Cotonou – Gbégamey 01 BP 1287 Cotonou, Bénin', $officielle],
            'saisie différente : seul le quartier change' => ['Bâtiment B, GBEGAMEY, Cotonou', 'Bâtiment B, Fidjrossè, Cotonou'],
            'autre adresse conservée' => ['Campus de Test, Cotonou', 'Campus de Test, Cotonou'],
        ];
    }

    #[DataProvider('adressesAvantMigration')]
    public function test_la_migration_situe_l_adresse_a_fidjrosse(string $avant, string $apres): void
    {
        InfoEcole::where('cle', 'adresse')->update(['valeur' => $avant]);

        (require database_path('migrations/2026_12_01_110000_set_school_address_fidjrosse.php'))->up();

        $this->assertSame($apres, $this->valeur('adresse'));
    }

    public function test_l_ancienne_adresse_n_apparait_plus_sur_les_pages_d_admission(): void
    {
        InfoEcole::where('cle', 'adresse')->delete();
        $this->seed(\Database\Seeders\InfosEcoleSeeder::class);

        $this->assertSame('Fidjrossè, Cotonou – Bénin', $this->valeur('adresse'));

        foreach (['contact', 'admission.candidature', 'admission.calendrier'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee('Gbégamey');
        }
    }

    public function test_un_lien_nomme_sans_coordonnees_cherche_ce_lieu(): void
    {
        $carte = LienGoogleMaps::carte('https://www.google.com/maps/place/Ecole+Doctorale+ED-SEG', 'Adresse');

        $this->assertStringContainsString('q=Ecole+Doctorale+ED-SEG', $carte['integration']);
    }
}
