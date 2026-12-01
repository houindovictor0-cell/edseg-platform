<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\Logger;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $rubriqueTextes = $request->query('rubrique') === 'textes';
        $documents = $this->liste($rubriqueTextes);

        return view('dashboard.admin-documents', compact('documents', 'rubriqueTextes'));
    }

    /** Les textes et arrêtés ont leur propre rubrique ; les autres documents restent ensemble. */
    private function liste(bool $rubriqueTextes)
    {
        $query = Document::orderBy('created_at', 'desc');

        return $rubriqueTextes
            ? $query->whereIn('categorie', Document::CATEGORIES_TEXTES)->get()
            : $query->whereNotIn('categorie', Document::CATEGORIES_TEXTES)->get();
    }

    private function retour(bool $rubriqueTextes, string $message)
    {
        return redirect()->route('admin.documents', $rubriqueTextes ? ['rubrique' => 'textes'] : [])
            ->with('success', $message);
    }

    public function store(Request $request)
    {
        $request->validate([
            'titre'         => 'required|string|max:200',
            'description'   => 'nullable|string',
            'categorie'     => 'required|in:formulaire,guide,charte,rapport,resultat,autre,texte,arrete',
            'type_resultat' => 'required_if:categorie,resultat|nullable|in:preselection,test_prepa,annuel',
            'annee'         => 'nullable|string|max:9',
            'acces'         => 'required|in:public,membres',
            'fichier'       => 'required|file|mimes:pdf|max:10240',
        ]);

        $data = $request->except('fichier');
        $data['fichier'] = $request->file('fichier')->store('documents', 'public');
        $data['type_resultat'] = $request->categorie === 'resultat' ? $request->type_resultat : null;

        $document = Document::create($data);

        Logger::log(
            "Document publié — {$document->titre}",
            'Document',
            $document->id,
            "Catégorie : {$document->categorie}"
        );

        return $this->retour($document->estUnTexteOfficiel(), 'Document publié avec succès.');
    }

    public function edit($id)
    {
        $document  = Document::findOrFail($id);
        $rubriqueTextes = $document->estUnTexteOfficiel();
        $documents = $this->liste($rubriqueTextes);

        return view('dashboard.admin-documents', compact('documents', 'document', 'rubriqueTextes'));
    }

    public function update(Request $request, $id)
    {
        $document = Document::findOrFail($id);

        $request->validate([
            'titre'         => 'required|string|max:200',
            'description'   => 'nullable|string',
            'categorie'     => 'required|in:formulaire,guide,charte,rapport,resultat,autre,texte,arrete',
            'type_resultat' => 'required_if:categorie,resultat|nullable|in:preselection,test_prepa,annuel',
            'annee'         => 'nullable|string|max:9',
            'acces'         => 'required|in:public,membres',
            'fichier'       => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $data = $request->except('fichier');
        $data['type_resultat'] = $request->categorie === 'resultat' ? $request->type_resultat : null;

        if ($request->hasFile('fichier')) {
            Storage::disk('public')->delete($document->fichier);
            $data['fichier'] = $request->file('fichier')->store('documents', 'public');
        }

        $document->update($data);

        Logger::log(
            "Document modifié — {$document->titre}",
            'Document',
            $id
        );

        return $this->retour($document->estUnTexteOfficiel(), 'Document mis à jour.');
    }

    public function destroy($id)
    {
        $document = Document::findOrFail($id);
        Storage::disk('public')->delete($document->fichier);

        Logger::log("Document supprimé — {$document->titre}", 'Document', $id);

        $rubriqueTextes = $document->estUnTexteOfficiel();
        $document->delete();

        return $this->retour($rubriqueTextes, 'Document supprimé.');
    }

    public function telecharger($id)
    {
        $document = Document::findOrFail($id);
        $document->increment('telechargements');
        return redirect(asset('storage/' . $document->fichier));
    }
}

