<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const AVANT = ['formulaire', 'guide', 'charte', 'rapport', 'resultat', 'autre'];

    /** Ajoute les catégories « texte » et « arrete » (page publique « Textes et Arrêtés »). */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->enum('categorie', [...self::AVANT, 'texte', 'arrete'])->default('autre')->change();
        });
    }

    public function down(): void
    {
        // Les documents concernés sont conservés, rangés dans « autre ».
        DB::table('documents')->whereIn('categorie', ['texte', 'arrete'])->update(['categorie' => 'autre']);

        Schema::table('documents', function (Blueprint $table) {
            $table->enum('categorie', self::AVANT)->default('autre')->change();
        });
    }
};
