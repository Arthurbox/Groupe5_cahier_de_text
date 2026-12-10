<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Filiere;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClasseController extends Controller
{
    public function index(Request $request): View
    {
        $classes = Classe::with(['filiere', 'delegue'])
            ->withCount(['cahiers', 'membres'])
            ->when($request->filled('filiere_id'), fn ($q) => $q->where('classes.filiere_id', $request->integer('filiere_id')))
            ->join('filieres', 'filieres.id', '=', 'classes.filiere_id')
            ->orderBy('filieres.code')->orderBy('classes.niveau')
            ->select('classes.*')
            ->paginate(30)
            ->withQueryString();

        $filieres = Filiere::orderBy('code')->get();

        return view('admin.classes.index', compact('classes', 'filieres'));
    }

    public function create(): View
    {
        return view('admin.classes.form', [
            'classe' => new Classe(['annee_academique' => self::anneeCourante()]),
            'filieres' => Filiere::orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Classe::create($this->valider($request));

        return redirect()->route('admin.classes.index')->with('succes', 'Licence ajoutée.');
    }

    public function edit(Classe $classe): View
    {
        return view('admin.classes.form', [
            'classe' => $classe,
            'filieres' => Filiere::orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, Classe $classe): RedirectResponse
    {
        $classe->update($this->valider($request, $classe));

        return redirect()->route('admin.classes.index')->with('succes', 'Licence modifiée.');
    }

    public function destroy(Classe $classe): RedirectResponse
    {
        if ($classe->cahiers()->exists()) {
            return back()->with('erreur', 'Impossible : cette licence a déjà des cahiers.');
        }

        $classe->delete();

        return back()->with('succes', 'Licence supprimée.');
    }

    private function valider(Request $request, ?Classe $classe = null): array
    {
        $donnees = $request->validate([
            'filiere_id' => ['required', 'exists:filieres,id'],
            'niveau' => ['required', Rule::in(Classe::NIVEAUX)],
            'annee_academique' => ['required', 'regex:/^\d{4}-\d{4}$/'],
        ], [
            'annee_academique.regex' => 'L\'année académique doit avoir la forme 2026-2027.',
        ]);

        $existe = Classe::where('filiere_id', $donnees['filiere_id'])
            ->where('niveau', $donnees['niveau'])
            ->where('annee_academique', $donnees['annee_academique'])
            ->when($classe, fn ($q) => $q->where('id', '!=', $classe->id))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages(['niveau' => 'Cette licence existe déjà pour cette année.']);
        }

        return $donnees;
    }

    /** Ex. en décembre 2026 → « 2026-2027 » ; en mars 2027 → « 2026-2027 » */
    public static function anneeCourante(): string
    {
        $annee = now()->month >= 9 ? now()->year : now()->year - 1;

        return $annee.'-'.($annee + 1);
    }
}
