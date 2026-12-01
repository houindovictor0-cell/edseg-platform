<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Support\Directeur;
use App\Models\These;
use App\Models\Laboratoire;

class RechercheController extends Controller
{
    public function axes()
{
    $axes = \App\Models\AxeRecherche::where('actif', true)->orderBy('ordre')->orderBy('id')->get();
    $publications = \App\Models\Publication::with('enseignant')
        ->orderByDesc('annee_publication')
        ->orderByDesc('created_at')
        ->paginate(9);
    return view('pages.recherche.axes', compact('axes', 'publications'));
}

    public function laboratoires()
    {
        // Le laboratoire du directeur de l'École est présenté en premier.
        $laboratoires = Directeur::enTete(Laboratoire::orderBy('nom')->get(), fn ($labo) => $labo->responsable);
        return view('pages.recherche.laboratoires', compact('laboratoires'));
    }

    public function projets()
{
    $projets = \App\Models\ProjetRecherche::with('laboratoire')
        ->where('publie', true)
        ->orderBy('ordre')
        ->get();

    return view('pages.recherche.projets', compact('projets'));
}
    public function theses(Request $request)
    {
        $recherche = trim((string) $request->query('q', ''));
        $soutenues = These::where('publiee', true)->where('statut', 'soutenue');
        $totalSoutenues = (clone $soutenues)->count();

        // Chaque mot saisi doit se trouver dans au moins un champ de la thèse.
        foreach (array_slice(preg_split('/\s+/u', $recherche, -1, PREG_SPLIT_NO_EMPTY), 0, 8) as $mot) {
            $motif = '%'.addcslashes($mot, '%_\\').'%';

            $soutenues->where(function ($q) use ($motif) {
                $q->where('titre', 'like', $motif)
                    ->orWhere('auteur', 'like', $motif)
                    ->orWhere('mot_cles', 'like', $motif)
                    ->orWhere('jury', 'like', $motif)
                    ->orWhereHas('doctorant', fn ($d) => $d->where('nom', 'like', $motif)->orWhere('prenom', 'like', $motif))
                    ->orWhereHas('directeur', fn ($d) => $d->where('nom', 'like', $motif)->orWhere('prenom', 'like', $motif));
            });
        }

        $theses = $soutenues->with(['doctorant', 'directeur'])
            ->orderBy('date_soutenance', 'desc')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.recherche.theses', compact('theses', 'recherche', 'totalSoutenues'));
    }

    public function these($id)
    {

    $these = These::with(['doctorant', 'directeur', 'documents'])->findOrFail($id);
        $these = These::where('publiee', true)
            ->where('statut', 'soutenue')
            ->with(['doctorant', 'directeur'])
            ->findOrFail($id);

        $autresTheses = These::where('publiee', true)
            ->where('statut', 'soutenue')
            ->where('id', '!=', $id)
            ->with(['doctorant', 'directeur'])
            ->orderBy('date_soutenance', 'desc')
            ->take(3)->get();

        return view('pages.recherche.these-detail', compact('these', 'autresTheses'));
    }

    public function ethique() { return view('pages.recherche.ethique'); }
}
