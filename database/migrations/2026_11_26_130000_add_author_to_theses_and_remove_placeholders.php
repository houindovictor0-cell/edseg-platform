<?php

use App\Services\CorrectionTheses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le nom de l'auteur aux thèses (les thèses d'archive ne sont liées à aucun doctorant),
     * le rétablit depuis les listes d'origine et retire les mots-clés fictifs identiques.
     */
    public function up(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            $table->string('auteur')->nullable()->after('titre');
        });

        (new CorrectionTheses)->appliquer();
    }

    public function down(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            $table->dropColumn('auteur');
        });
    }
};
