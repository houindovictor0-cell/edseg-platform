<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\Logger;
use App\Models\InfoEcole;
use App\Services\LienGoogleMaps;
use Illuminate\Http\Request;

class EcoleAdminController extends Controller
{
    public function index()
    {
        $infos = InfoEcole::all()->keyBy('cle');
        return view('dashboard.admin-ecole', compact('infos'));
    }

    public function update(Request $request)
    {
        $modifies = [];
        $infos = $request->infos ?? [];
        $erreurCarte = null;

        // Le lien Google Maps n'est enregistré que si la carte peut en tirer un lieu.
        $saisie = trim((string) ($infos['google_maps_lien'] ?? ''));
        if ($saisie !== '' && $saisie !== InfoEcole::where('cle', 'google_maps_lien')->value('valeur')) {
            $lien = LienGoogleMaps::normaliser($saisie);

            if ($lien === null) {
                unset($infos['google_maps_lien']);
                $erreurCarte = 'Le lien Google Maps n\'a pas été enregistré : aucun lieu n\'a pu en être tiré. '
                    .'Utilisez le bouton « Partager » de Google Maps, ou l\'adresse affichée dans la barre du navigateur.';
            } else {
                $infos['google_maps_lien'] = $lien;
            }
        }

        foreach ($infos as $cle => $valeur) {
            InfoEcole::where('cle', $cle)->update(['valeur' => $valeur ?? '']);
            $modifies[] = $cle;
        }

        Logger::log(
            'Informations de l\'école mises à jour',
            'InfoEcole',
            null,
            'Champs : ' . implode(', ', $modifies)
        );

        return redirect()->route('admin.ecole')
            ->with('success', 'Informations mises à jour. Les pages publiques reflètent immédiatement les changements.')
            ->with('error', $erreurCarte);
    }
}

