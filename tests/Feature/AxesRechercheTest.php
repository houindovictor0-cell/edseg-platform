<?php

namespace Tests\Feature;

use App\Models\AxeRecherche;
use App\Models\User;
use Database\Seeders\AxesRechercheSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AxesRechercheTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['is_approved' => true]);
        $admin->assignRole(Role::findOrCreate('admin'));

        return $admin;
    }

    private function axe(string $titre, int $ordre, ?string $image = null): AxeRecherche
    {
        return AxeRecherche::create([
            'titre' => $titre, 'description' => 'Texte', 'actif' => true, 'ordre' => $ordre, 'image' => $image,
        ]);
    }

    public function test_vider_la_description_affiche_un_message_au_lieu_d_une_erreur_500(): void
    {
        $axe = $this->axe('Axe', 1);
        $admin = $this->admin();

        $this->actingAs($admin)->from(route('admin.recherche'))
            ->put(route('admin.recherche.update', $axe->id), ['titre' => 'Axe', 'description' => '', 'actif' => '1'])
            ->assertRedirect(route('admin.recherche'))
            ->assertSessionHasErrors('description');

        $this->assertSame('Texte', $axe->fresh()->description);
        $this->actingAs($admin)->get(route('admin.recherche'))
            ->assertSee('La description de l\'axe est obligatoire.');
    }

    public function test_une_image_trop_lourde_est_signalee(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->from(route('admin.recherche'))
            ->post(route('admin.recherche.store'), [
                'titre' => 'Axe', 'description' => 'Texte',
                'image' => UploadedFile::fake()->create('photo.jpg', 5000, 'image/jpeg'),
            ])
            ->assertSessionHasErrors(['image' => 'L\'image ne doit pas dépasser 4 Mo.']);

        $this->assertSame(0, AxeRecherche::count());
    }

    public function test_l_ordre_est_modifiable_et_respecte_sur_le_site(): void
    {
        $premier = $this->axe('Alpha', 1);
        $this->axe('Beta', 2);
        $this->get(route('recherche.axes'))->assertSeeInOrder(['Alpha', 'Beta']);

        $this->actingAs($this->admin())->put(route('admin.recherche.update', $premier->id), [
            'titre' => 'Alpha', 'description' => 'Texte', 'actif' => '1', 'ordre' => 5,
        ])->assertSessionHasNoErrors();

        $this->get(route('recherche.axes'))->assertSeeInOrder(['Beta', 'Alpha']);
    }

    public function test_sans_ordre_un_nouvel_axe_va_a_la_fin_et_une_modification_garde_sa_place(): void
    {
        $existant = $this->axe('Alpha', 3);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.recherche.store'), ['titre' => 'Nouveau', 'description' => 'Texte', 'ordre' => '']);
        $this->assertSame(4, AxeRecherche::where('titre', 'Nouveau')->value('ordre'));

        $this->actingAs($admin)->put(route('admin.recherche.update', $existant->id), ['titre' => 'Alpha', 'description' => 'Texte', 'ordre' => '']);
        $this->assertSame(3, $existant->fresh()->ordre);
        $this->assertFalse($existant->fresh()->actif, 'Case « actif » décochée = axe masqué.');
    }

    public function test_les_axes_d_origine_ont_chacun_une_illustration_existante(): void
    {
        $this->seed(AxesRechercheSeeder::class);

        $images = AxeRecherche::pluck('image');
        $this->assertCount(8, $images->unique());

        foreach ($images as $image) {
            $this->assertStringStartsWith('images/axes/illustrations/', $image);
            $this->assertFileExists(public_path($image));
            $this->assertNotFalse(simplexml_load_file(public_path($image)), "SVG invalide : {$image}");
        }
    }

    public function test_la_migration_remplace_les_photos_d_origine_et_garde_les_images_de_l_admin(): void
    {
        $origine = $this->axe('Origine', 1, 'images/axes/axe-3-finance.jpg');
        $perso = $this->axe('Perso', 2, 'axes/ma-photo.jpg');

        (require database_path('migrations/2026_11_26_120000_use_illustrations_for_research_axes.php'))->up();

        $this->assertSame('images/axes/illustrations/finance.svg', $origine->fresh()->image);
        $this->assertSame('axes/ma-photo.jpg', $perso->fresh()->image);
    }
}
