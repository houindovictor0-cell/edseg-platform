<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OFFICIELLE = 'Fidjrossè, Cotonou – Bénin';

    /** Valeurs connues : celle du site en ligne et celle des anciens scripts de données. */
    private const REMPLACEES = [
        'Campus Universitaire de Cotonou – Fidjrossè, Bénin',
        'Campus Universitaire de Cotonou – Gbégamey 01 BP 1287 Cotonou, Bénin',
    ];

    /**
     * L'École n'est plus à Gbégamey (adresse confirmée le 01/12/2026).
     * Une adresse saisie autrement par l'administrateur ne change que pour le nom de l'ancien quartier.
     */
    public function up(): void
    {
        $ligne = DB::table('infos_ecole')->where('cle', 'adresse')->first();

        if (! $ligne) {
            return; // Base neuve : la valeur vient d'InfosEcoleSeeder.
        }

        $actuelle = trim((string) $ligne->valeur);

        $nouvelle = in_array($actuelle, self::REMPLACEES, true)
            ? self::OFFICIELLE
            : preg_replace('/Gb[eé]gamey/iu', 'Fidjrossè', $actuelle);

        if ($nouvelle !== $actuelle) {
            DB::table('infos_ecole')->where('id', $ligne->id)->update(['valeur' => $nouvelle, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Volontairement vide : l'adresse reste modifiable dans « Infos de l'école ».
    }
};
