<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Matiere;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MatiereController extends Controller
{
    public function index(): View
    {
        $matieres = Matiere::withCount('cahiers')->orderBy('libelle')->paginate(20);

        return view('admin.matieres.index', compact('matieres'));
    }

    public function create(): View
    {
        return view('admin.matieres.form', ['matiere' => new Matiere]);
    }

    public function store(Request $request): RedirectResponse
    {
        Matiere::create($this->valider($request));

        return redirect()->route('admin.matieres.index')->with('succes', 'Module ajouté.');
    }

    public function edit(Matiere $matiere): View
    {
        return view('admin.matieres.form', compact('matiere'));
    }

    public function update(Request $request, Matiere $matiere): RedirectResponse
    {
        $matiere->update($this->valider($request, $matiere));

        return redirect()->route('admin.matieres.index')->with('succes', 'Module modifié.');
    }

    public function destroy(Matiere $matiere): RedirectResponse
    {
        if ($matiere->cahiers()->exists()) {
            return back()->with('erreur', 'Impossible : ce module a déjà des cahiers.');
        }

        $matiere->delete();

        return back()->with('succes', 'Module supprimé.');
    }

    private function valider(Request $request, ?Matiere $matiere = null): array
    {
        return $request->validate([
            'libelle' => ['required', 'string', 'max:255', Rule::unique('matieres', 'libelle')->ignore($matiere)],
        ], [
            'libelle.unique' => 'Ce module existe déjà.',
        ], [
            'libelle' => 'intitulé du module',
        ]);
    }
}
