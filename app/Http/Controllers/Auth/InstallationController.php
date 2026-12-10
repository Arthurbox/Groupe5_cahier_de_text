<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Première ouverture de l'application : création du compte d'administration.
 * Cette page n'est accessible que tant qu'aucun compte d'administration n'existe.
 * Ensuite, c'est l'administration qui crée tous les autres comptes.
 */
class InstallationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (User::adminExiste()) {
            return redirect()->route('login');
        }

        return view('auth.installation');
    }

    public function store(Request $request): RedirectResponse
    {
        if (User::adminExiste()) {
            return redirect()->route('login');
        }

        $donnees = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:telephone', 'email', 'max:255', 'unique:users,email'],
            'telephone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^[\d\s+().-]{8,}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.required_without' => 'Indiquez un email ou un téléphone : l\'un des deux sert à se connecter.',
            'telephone.required_without' => 'Indiquez un téléphone ou un email : l\'un des deux sert à se connecter.',
            'telephone.regex' => 'Le téléphone doit contenir au moins 8 chiffres.',
        ], [
            'name' => 'nom et prénom(s)',
            'telephone' => 'téléphone',
            'password' => 'mot de passe',
        ]);

        $admin = DB::transaction(function () use ($donnees) {
            // Vérification répétée dans la transaction : un seul compte d'administration
            abort_if(User::adminExiste(), 403, 'Le compte d\'administration existe déjà.');

            return User::create($donnees + ['role' => User::ADMIN]);
        });

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with(
            'succes',
            'Compte d\'administration créé. Commencez par créer les classes, les modules et les comptes, puis les cahiers.'
        );
    }
}
