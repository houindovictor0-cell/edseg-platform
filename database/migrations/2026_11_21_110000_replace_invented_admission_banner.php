<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ANCIEN = 'Inscriptions doctorat 2026–2027 ouvertes — Dossiers avant le 30 juin 2026';

    private const NOUVEAU = "Plateforme d'excellence académique et de recherche doctorale de l'UAC";

    /**
     * Le bandeau annonçait des dates d'inscription qui ne figurent dans aucun document officiel.
     * On ne remplace la valeur que si elle n'a pas été modifiée depuis le seeder
     * (une valeur saisie par l'administrateur est conservée).
     */
    public function up(): void
    {
        DB::table('infos_ecole')
            ->where('cle', 'bandeau_annonce')
            ->where('valeur', self::ANCIEN)
            ->update(['valeur' => self::NOUVEAU]);
    }

    public function down(): void
    {
        // Volontairement vide : on ne restaure pas des dates inventées.
    }
};
