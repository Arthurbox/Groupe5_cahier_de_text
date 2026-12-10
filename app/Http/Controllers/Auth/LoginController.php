<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Affiche le formulaire de connexion */
    public function create(): View|RedirectResponse
    {
        // Aucun compte d'administration : on commence par l'installation
        if (! User::adminExiste()) {
            return redirect()->route('installation');
        }

        return view('auth.login');
    }

    /** Vérifie l'identifiant (email ou téléphone) et le mot de passe */
    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'identifiant' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], ['identifiant' => 'email ou téléphone']);

        // Un « @ » : c'est un email ; sinon c'est un numéro de téléphone
        $identifiant = trim($donnees['identifiant']);
        $champ = str_contains($identifiant, '@')
            ? ['email' => mb_strtolower($identifiant)]
            : ['telephone' => User::normaliserTelephone($identifiant)];

        // Identifiant vide après nettoyage (ni email ni chiffres) : refusé tout de suite,
        // sinon la recherche « telephone = null » trouverait un compte sans téléphone.
        if (in_array(null, $champ, true) || ! Auth::attempt($champ + ['password' => $donnees['password']], $request->boolean('remember'))) {
            return back()
                ->withErrors(['identifiant' => 'Identifiant ou mot de passe incorrect.'])
                ->onlyInput('identifiant');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Déconnexion */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
