<?php

use App\Services\LienGoogleMaps;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LIEN = 'https://maps.google.com/?q=6.351452,2.361678';

    /**
     * Renseigne l'emplacement de l'École transmis le 25/11/2026.
     * Un lien déjà exploitable (saisi par l'administrateur) est conservé.
     */
    public function up(): void
    {
        $ligne = DB::table('infos_ecole')->where('cle', 'google_maps_lien')->first();

        if (! $ligne) {
            return; // Base neuve : la valeur vient d'InfosEcoleSeeder.
        }

        $actuel = trim((string) $ligne->valeur);

        if (LienGoogleMaps::estUnLienIntegrable($actuel)
            || (LienGoogleMaps::estUnLienGoogle($actuel) && LienGoogleMaps::coordonnees($actuel))) {
            return;
        }

        DB::table('infos_ecole')->where('id', $ligne->id)->update(['valeur' => self::LIEN, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Volontairement vide : l'emplacement reste modifiable dans « Infos de l'école ».
    }
};
