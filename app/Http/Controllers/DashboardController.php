<?php

namespace App\Http\Controllers;

use App\Models\Cahier;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\Seance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tableau de bord : le contenu dépend du rôle de l'utilisateur connecté.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Cahiers visibles, avec leurs séances pour calculer l'avancement
        $cahiers = Cahier::visiblesPar($user)
            ->with(['classe.filiere', 'matiere', 'enseignant', 'seances'])
            ->get()
            ->sortBy(fn (Cahier $c) => $c->progression());

        $aTraiter = SeanceController::requeteATraiter($user)->count();

        $stats = [];
        if ($user->isAdmin()) {
            $stats = [
                'Filières' => Filiere::count(),
                'Licences' => Classe::count(),
                'Modules' => Matiere::count(),
                'Enseignants' => User::where('role', User::ENSEIGNANT)->count(),
                'Cahiers' => Cahier::count(),
                'Séances visées' => Seance::where('statut', Seance::VISEE)->count(),
            ];
        }

        // Premiers pas de l'administration tant qu'aucun cahier n'existe (application vide au départ)
        $premiersPas = [];
        if ($user->isAdmin() && $cahiers->isEmpty()) {
            $premiersPas = [
                ['Créer les licences', 'Filière, niveau (Licence 1 à 3) et année académique.', Classe::count(), route('admin.classes.create')],
                ['Créer les modules', 'Intitulé de chaque module enseigné.', Matiere::count(), route('admin.matieres.create')],
                ['Créer les comptes', 'Enseignants, responsable pédagogique, délégués et étudiants.', User::where('role', '!=', User::ADMIN)->count(), route('admin.utilisateurs.create')],
                ['Créer les cahiers', 'Une licence + un module + un enseignant + le volume horaire prévu.', 0, route('admin.cahiers.create')],
            ];
        }

        // Dernières séances non brouillon (pour l'enseignant : aussi ses brouillons)
        $dernieres = Seance::with(['cahier.matiere', 'cahier.classe.filiere'])
            ->whereIn('cahier_id', $cahiers->pluck('id'))
            ->when(! $user->hasRole(User::ENSEIGNANT, User::DELEGUE), fn ($q) => $q->where('statut', '!=', Seance::BROUILLON))
            ->latest('date')->latest('id')
            ->take(6)
            ->get();

        // Séances renvoyées à l'enseignant
        $rejetees = $user->hasRole(User::ENSEIGNANT, User::DELEGUE)
            ? Seance::with('cahier.matiere', 'rejeteur')
                ->whereIn('cahier_id', $cahiers->pluck('id'))
                ->where('statut', Seance::BROUILLON)
                ->whereNotNull('motif_rejet')
                ->get()
            : collect();

        return view('dashboard', compact('user', 'cahiers', 'aTraiter', 'stats', 'dernieres', 'rejetees', 'premiersPas'));
    }
}
