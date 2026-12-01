<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Helpers\Logger;
use App\Models\AxeRecherche;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RechercheAdminController extends Controller
{
    public function index()
    {
        $axes = AxeRecherche::orderBy('ordre')->orderBy('id')->get();
        return view('dashboard.admin-recherche', compact('axes'));
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);
        $data['actif'] = true;
        $data['ordre'] ??= AxeRecherche::max('ordre') + 1;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('axes', 'public');
        }

        $axe = AxeRecherche::create($data);
        Logger::log("Axe de recherche créé — {$axe->titre}", 'AxeRecherche', $axe->id);
        return redirect()->route('admin.recherche')->with('success', 'Axe ajouté.');
    }

    public function update(Request $request, $id)
    {
        $axe = AxeRecherche::findOrFail($id);
        $data = $this->valider($request);
        $data['actif'] = $request->has('actif');
        $data['ordre'] ??= $axe->ordre;

        if ($request->hasFile('image')) {
            if ($axe->image && !str_starts_with($axe->image, 'http')) {
                Storage::disk('public')->delete($axe->image);
            }
            $data['image'] = $request->file('image')->store('axes', 'public');
        }

        $axe->update($data);
        Logger::log("Axe modifié — {$axe->titre}", 'AxeRecherche', $id);
        return redirect()->route('admin.recherche')->with('success', 'Axe mis à jour.');
    }

    /** Mêmes règles à la création et à la modification ; le fichier image est traité à part. */
    private function valider(Request $request): array
    {
        $data = $request->validate([
            'titre'       => 'required|string|max:255',
            'description' => 'required|string',
            'mots_cles'   => 'nullable|string',
            'ordre'       => 'nullable|integer|min:0|max:999',
            'image'       => 'nullable|image|max:4096',
        ], [
            'titre.required'       => 'Le titre de l\'axe est obligatoire.',
            'description.required' => 'La description de l\'axe est obligatoire.',
            'image.image'          => 'Le fichier envoyé doit être une image (JPG ou PNG).',
            'image.max'            => 'L\'image ne doit pas dépasser 4 Mo.',
            'image.uploaded'       => 'L\'image n\'a pas pu être envoyée : elle est probablement trop lourde.',
            'ordre.integer'        => 'L\'ordre d\'affichage doit être un nombre entier.',
        ]);

        unset($data['image']);

        return $data;
    }

    public function destroy($id)
    {
        $axe = AxeRecherche::findOrFail($id);
        if ($axe->image && !str_starts_with($axe->image, 'http')) {
            Storage::disk('public')->delete($axe->image);
        }
        Logger::log("Axe supprimé — {$axe->titre}", 'AxeRecherche', $id);
        $axe->delete();
        return redirect()->route('admin.recherche')->with('success', 'Axe supprimé.');
    }
}

