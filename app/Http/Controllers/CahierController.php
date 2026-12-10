<?php

namespace App\Http\Controllers;

use App\Models\Cahier;
use App\Models\Classe;
use App\Models\Seance;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Consultation des cahiers (tous les rôles, chacun voit ce qui le concerne).
 * La création et la modification des cahiers sont dans Admin\CahierController.
 */
class CahierController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $cahiers = Cahier::visiblesPar($user)
            ->with(['classe.filiere', 'matiere', 'enseignant', 'seances'])
            ->when($request->filled('classe_id'), fn ($q) => $q->where('classe_id', $request->integer('classe_id')))
            ->get()
            ->sortBy(fn (Cahier $c) => $c->classe->libelle.' '.$c->matiere->libelle);

        // Filtre par classe : utile pour l'administration et le responsable pédagogique
        $classes = $user->hasRole('admin', 'resp_pedagogique')
            ? Classe::with('filiere')->whereHas('cahiers')->get()->sortBy('libelle')
            : collect();

        return view('cahiers.index', compact('cahiers', 'classes'));
    }

    public function show(Request $request, Cahier $cahier): View
    {
        Gate::authorize('view', $cahier);

        $user = $request->user();
        $cahier->load(['classe.filiere', 'matiere', 'enseignant', 'seances']);

        // Les brouillons ne sont visibles que par l'enseignant et le délégué du cahier
        $seances = $cahier->seances->filter(
            fn (Seance $s) => ! $s->estBrouillon() || $cahier->estRedacteur($user)
        );

        return view('cahiers.show', [
            'cahier' => $cahier,
            'seances' => $seances,
            'execute' => $cahier->volumeExecute(),
            'delegue' => $cahier->delegue(),
        ]);
    }

    /** Export PDF au format du cahier papier (paquet Composer barryvdh/laravel-dompdf) */
    public function pdf(Cahier $cahier)
    {
        Gate::authorize('exporter', $cahier);

        $cahier->load(['classe.filiere', 'matiere', 'enseignant', 'seances.confirmateur', 'seances.validateur', 'seances.viseur']);

        $seances = $cahier->seances->where('statut', '!=', Seance::BROUILLON);

        $pdf = Pdf::loadView('cahiers.pdf', [
            'cahier' => $cahier,
            'seances' => $seances,
            'execute' => $cahier->volumeExecute(),
            'delegue' => $cahier->delegue(),
        ])->setPaper('a4');

        $nom = 'cahier-'.$cahier->classe->filiere->code.'-'.$cahier->classe->niveau.'-'.Str::slug($cahier->matiere->libelle).'.pdf';

        return $pdf->download($nom);
    }
}
