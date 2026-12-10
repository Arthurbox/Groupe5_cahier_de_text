<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Filiere;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FiliereController extends Controller
{
    public function index(): View
    {
        $filieres = Filiere::withCount('classes')->orderBy('code')->get();

        return view('admin.filieres.index', compact('filieres'));
    }

    public function create(): View
    {
        return view('admin.filieres.form', ['filiere' => new Filiere]);
    }

    public function store(Request $request): RedirectResponse
    {
        Filiere::create($this->valider($request));

        return redirect()->route('admin.filieres.index')->with('succes', 'Filière ajoutée.');
    }

    public function edit(Filiere $filiere): View
    {
        return view('admin.filieres.form', compact('filiere'));
    }

    public function update(Request $request, Filiere $filiere): RedirectResponse
    {
        $filiere->update($this->valider($request, $filiere));

        return redirect()->route('admin.filieres.index')->with('succes', 'Filière modifiée.');
    }

    public function destroy(Filiere $filiere): RedirectResponse
    {
        if ($filiere->classes()->exists()) {
            return back()->with('erreur', 'Impossible : cette filière contient des classes.');
        }

        $filiere->delete();

        return back()->with('succes', 'Filière supprimée.');
    }

    private function valider(Request $request, ?Filiere $filiere = null): array
    {
        $donnees = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('filieres', 'code')->ignore($filiere)],
            'libelle' => ['required', 'string', 'max:255'],
        ]);
        $donnees['code'] = mb_strtoupper($donnees['code']);

        return $donnees;
    }
}
