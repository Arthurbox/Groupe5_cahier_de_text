<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestion des comptes par l'administration (seule à pouvoir créer et supprimer des comptes) :
 * responsables pédagogiques, enseignants, délégués et étudiants.
 * Il n'y a qu'un compte d'administration, créé à l'installation.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $utilisateurs = User::with('classe.filiere')
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $terme = '%'.$request->input('q').'%';
                $telephone = User::normaliserTelephone($request->input('q'));
                $q->where(fn ($q) => $q->where('name', 'like', $terme)->orWhere('email', 'like', $terme)
                    ->when($telephone, fn ($q) => $q->orWhere('telephone', 'like', '%'.$telephone.'%')));
            })
            ->orderBy('role')->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.utilisateurs.index', compact('utilisateurs'));
    }

    public function create(Request $request): View
    {
        // Rôle et licence pré-remplis depuis un lien (ex. « Créer le compte du délégué » du formulaire de cahier)
        $role = array_key_exists((string) $request->input('role'), User::rolesAttribuables()) ? $request->input('role') : User::ENSEIGNANT;

        return view('admin.utilisateurs.form', [
            'utilisateur' => new User(['role' => $role, 'classe_id' => $request->integer('classe_id') ?: null]),
            'classes' => $this->classes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create($this->valider($request));

        return redirect()->route('admin.utilisateurs.index')->with('succes', 'Compte créé.');
    }

    public function edit(User $user): View
    {
        return view('admin.utilisateurs.form', [
            'utilisateur' => $user,
            'classes' => $this->classes(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $donnees = $this->valider($request, $user);

        if (empty($donnees['password'])) {
            unset($donnees['password']); // mot de passe inchangé
        }

        $user->update($donnees);

        return redirect()->route('admin.utilisateurs.index')->with('succes', 'Compte modifié.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('erreur', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($user->isAdmin()) {
            return back()->with('erreur', 'Le compte d\'administration ne peut pas être supprimé.');
        }

        if ($user->aSigneDesSeances()) {
            return back()->with('erreur', "Impossible : {$user->name} a signé des séances. Son nom doit rester dans le cahier.");
        }

        if ($user->cahiersEnseignes()->exists()) {
            return back()->with('erreur', 'Impossible : cet enseignant tient des cahiers. Changez d\'abord l\'enseignant de ces cahiers.');
        }

        $user->delete();

        return back()->with('succes', 'Compte supprimé.');
    }

    private function valider(Request $request, ?User $user = null): array
    {
        $donnees = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Email OU téléphone : l'un des deux sert d'identifiant de connexion
            'email' => ['nullable', 'required_without:telephone', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            // Le compte d'administration garde son rôle ; les autres comptes ne peuvent pas devenir admin
            'role' => $user?->isAdmin()
                ? ['required', Rule::in([User::ADMIN])]
                : ['required', Rule::in(array_keys(User::rolesAttribuables()))],
            'telephone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^[\d\s+().-]{8,}$/'],
            'classe_id' => ['nullable', 'required_if:role,delegue,etudiant', 'exists:classes,id'],
            'numero_autorisation' => ['nullable', 'string', 'max:50'],
            'dernier_diplome' => ['nullable', 'string', 'max:255'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [
            'email.required_without' => 'Indiquez un email ou un téléphone : l\'un des deux sert à se connecter.',
            'telephone.required_without' => 'Indiquez un téléphone ou un email : l\'un des deux sert à se connecter.',
            'telephone.regex' => 'Le téléphone doit contenir au moins 8 chiffres.',
            'role.in' => 'Ce rôle ne peut pas être attribué : il n\'y a qu\'un seul compte d\'administration.',
            'classe_id.required_if' => 'Choisissez la licence du délégué ou de l\'étudiant.',
        ], [
            'name' => 'nom et prénom(s)',
            'telephone' => 'téléphone',
            'classe_id' => 'licence',
            'numero_autorisation' => 'numéro d\'autorisation d\'enseigner',
            'dernier_diplome' => 'dernier diplôme',
            'password' => 'mot de passe',
        ]);

        // Le téléphone est unique (il sert à se connecter) : comparaison sans espaces
        $telephone = User::normaliserTelephone($donnees['telephone'] ?? null);
        if ($telephone && User::where('telephone', $telephone)->when($user, fn ($q) => $q->where('id', '!=', $user->id))->exists()) {
            throw ValidationException::withMessages(['telephone' => 'Ce numéro de téléphone est déjà utilisé par un autre compte.']);
        }

        // Seuls les délégués et les étudiants sont rattachés à une classe
        if (! in_array($donnees['role'], [User::DELEGUE, User::ETUDIANT], true)) {
            $donnees['classe_id'] = null;
        }

        // Les informations d'enseignant ne concernent que les enseignants
        if ($donnees['role'] !== User::ENSEIGNANT) {
            $donnees['numero_autorisation'] = null;
            $donnees['dernier_diplome'] = null;
        }

        // Un seul délégué par classe
        if ($donnees['role'] === User::DELEGUE) {
            $autre = User::where('role', User::DELEGUE)
                ->where('classe_id', $donnees['classe_id'])
                ->when($user, fn ($q) => $q->where('id', '!=', $user->id))
                ->first();

            if ($autre) {
                throw ValidationException::withMessages([
                    'classe_id' => "Cette licence a déjà un délégué : {$autre->name}. Modifiez d'abord son compte.",
                ]);
            }
        }

        // Un enseignant qui tient des cahiers ne peut pas changer de rôle
        if ($user && $user->isEnseignant() && $donnees['role'] !== User::ENSEIGNANT && $user->cahiersEnseignes()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Cet enseignant tient des cahiers : changez d\'abord l\'enseignant de ces cahiers.',
            ]);
        }

        return $donnees;
    }

    private function classes()
    {
        return Classe::with('filiere')->get()->sortBy('libelle');
    }
}
