<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * L'ED-SEG a été créée en 2008, et non en 2006.
     * Seule l'expression « création en 2006 » est remplacée : le reste des textes
     * (y compris les modifications faites par l'administrateur) est conservé.
     */
    public function up(): void
    {
        $lignes = DB::table('infos_ecole')->where('valeur', 'like', '%création en 2006%')->get(['id', 'valeur']);

        foreach ($lignes as $ligne) {
            DB::table('infos_ecole')->where('id', $ligne->id)->update([
                'valeur' => str_replace('création en 2006', 'création en 2008', $ligne->valeur),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne restaure pas une date erronée.
    }
};
