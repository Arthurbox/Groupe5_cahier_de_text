<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cahier;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Support\Format;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Création des cahiers par l'administration (= remplir la page de garde) :
 * licence, module, enseignant, délégué de classe et volume horaire prévu.
 */
class CahierController extends Controller
{
    public function create(Request $request): View
    {
        return view('admin.cahiers.form', $this->listes() + [
            'cahier' => new Cahier(['classe_id' => $request->integer('classe_id') ?: null]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $this->valider($request);

        $cahier = DB::transaction(function () use ($donnees, $request) {
            $cahier = Cahier::create(Arr::except($donnees, 'delegue_id'));
            if ($request->has('delegue_id')) {
                $this->designerDelegue($cahier->classe_id, $donnees['delegue_id'] ?? null);
            }

            return $cahier;
        });

        return redirect()->route('cahiers.show', $cahier)->with('succes', 'Cahier créé.');
    }

    public function edit(Cahier $cahier): View
    {
        return view('admin.cahiers.form', $this->listes() + compact('cahier'));
    }

    public function update(Request $request, Cahier $cahier): RedirectResponse
    {
        $donnees = $this->valider($request, $cahier);

        DB::transaction(function () use ($cahier, $donnees, $request) {
            $cahier->update(Arr::except($donnees, 'delegue_id'));
            // Champ absent de la requête : on ne touche pas au délégué
            if ($request->has('delegue_id')) {
                $this->designerDelegue($cahier->classe_id, $donnees['delegue_id'] ?? null);
            }
        });

        return redirect()->route('cahiers.show', $cahier)->with('succes', 'Cahier modifié.');
    }

    public function destroy(Cahier $cahier): RedirectResponse
    {
        if ($cahier->seances()->exists()) {
            return back()->with('erreur', 'Impossible : ce cahier contient déjà des séances.');
        }

        $cahier->delete();

        return redirect()->route('cahiers.index')->with('succes', 'Cahier supprimé.');
    }

    private function valider(Request $request, ?Cahier $cahier = null): array
    {
        $donnees = $this->regles($request, $cahier);

        // Le volume prévu ne peut pas descendre sous les heures déjà saisies dans le cahier
        if ($cahier) {
            $erreurs = [];
            foreach (['vh_ct' => ['heures_ct', 'CT'], 'vh_td' => ['heures_td', 'TD'], 'vh_tp' => ['heures_tp', 'TP']] as $champ => [$colonne, $libelle]) {
                $saisi = (float) $cahier->seances()->sum($colonne);
                if ($donnees[$champ] + 0.01 < $saisi) {
                    $erreurs[$champ] = "Des séances totalisent déjà ".Format::heures($saisi)." de {$libelle} : le volume prévu ne peut pas être inférieur.";
                }
            }
            if ($erreurs) {
                throw ValidationException::withMessages($erreurs);
            }
        }

        return $donnees;
    }

    private function regles(Request $request, ?Cahier $cahier): array
    {
        return $request->validate([
            'classe_id' => ['required', 'exists:classes,id'],
            'matiere_id' => [
                'required', 'exists:matieres,id',
                Rule::unique('cahiers')->where('classe_id', $request->input('classe_id'))->ignore($cahier),
            ],
            'enseignant_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', User::ENSEIGNANT),
            ],
            'vh_ct' => ['required', 'integer', 'min:0', 'max:500'],
            'vh_td' => ['required', 'integer', 'min:0', 'max:500'],
            'vh_tp' => ['required', 'integer', 'min:0', 'max:500'],
            // Le délégué est choisi parmi les comptes (étudiant ou délégué) de la licence du cahier
            'delegue_id' => [
                'nullable',
                Rule::exists('users', 'id')
                    ->where('classe_id', $request->input('classe_id'))
                    ->whereIn('role', [User::ETUDIANT, User::DELEGUE]),
            ],
        ], [
            'delegue_id.exists' => 'Le délégué doit être un étudiant de la licence choisie.',
            'matiere_id.unique' => 'Cette licence a déjà un cahier pour ce module.',
        ], [
            'classe_id' => 'licence',
            'matiere_id' => 'module',
            'enseignant_id' => 'enseignant',
            'delegue_id' => 'délégué de classe',
            'vh_ct' => 'volume CT prévu',
            'vh_td' => 'volume TD prévu',
            'vh_tp' => 'volume TP prévu',
        ]);
    }

    /**
     * Désigne le délégué d'une licence (un seul par licence, il vaut pour tous ses cahiers).
     * L'ancien délégué redevient étudiant ; null = la licence n'a plus de délégué.
     * Les séances déjà confirmées gardent le nom de celui qui les a signées.
     */
    private function designerDelegue(int $classeId, int|string|null $delegueId): void
    {
        $delegueId = $delegueId ? (int) $delegueId : null;

        User::where('classe_id', $classeId)->where('role', User::DELEGUE)
            ->when($delegueId, fn ($q) => $q->where('id', '!=', $delegueId))
            ->update(['role' => User::ETUDIANT]);

        if ($delegueId) {
            User::whereKey($delegueId)->update(['role' => User::DELEGUE]);
        }
    }

    private function listes(): array
    {
        return [
            // Étudiants et délégués, avec leur licence : le formulaire n'affiche que ceux de la licence choisie
            'etudiants' => User::whereIn('role', [User::ETUDIANT, User::DELEGUE])->whereNotNull('classe_id')
                ->orderBy('name')->get(['id', 'name', 'role', 'classe_id']),
            'classes' => Classe::with('filiere')->get()->sortBy('libelle'),
            'matieres' => Matiere::orderBy('libelle')->get(),
            'enseignants' => User::where('role', User::ENSEIGNANT)->orderBy('name')->get(),
        ];
    }
}
