<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeanceRequest;
use App\Models\Cahier;
use App\Models\Seance;
use App\Models\User;
use App\Notifications\SeanceNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/**
 * Saisie des séances par l'enseignant ou le délégué, et circuit de signatures :
 * enseignant + délégué (dans n'importe quel ordre) → resp. pédagogique (valider) → administration (viser).
 */
class SeanceController extends Controller
{
    /* ================= Saisie par l'enseignant ================= */

    public function create(Cahier $cahier): View
    {
        Gate::authorize('create', [Seance::class, $cahier]);

        $seance = new Seance(['date' => now()]);
        $seance->numero = $cahier->prochainNumero();

        return view('seances.form', compact('cahier', 'seance'));
    }

    public function store(SeanceRequest $request, Cahier $cahier): RedirectResponse
    {
        Gate::authorize('create', [Seance::class, $cahier]);

        // Numéro attribué dans une transaction, en verrouillant le cahier :
        // deux enregistrements simultanés ne peuvent pas recevoir le même numéro.
        $seance = DB::transaction(function () use ($request, $cahier) {
            Cahier::whereKey($cahier->id)->lockForUpdate()->first();

            $seance = new Seance($request->donnees());
            $seance->cahier_id = $cahier->id;
            $seance->numero = $cahier->prochainNumero();
            $seance->save();

            return $seance;
        });

        if ($request->input('action') === 'soumettre') {
            return $this->soumettre($request, $seance);
        }

        return redirect()->route('seances.show', $seance)
            ->with('succes', "Séance n° {$seance->numero} enregistrée en brouillon.");
    }

    public function show(Request $request, Seance $seance): View
    {
        Gate::authorize('view', $seance);

        $seance->load(['cahier.classe.filiere', 'cahier.matiere', 'cahier.enseignant', 'confirmateur', 'validateur', 'viseur', 'rejeteur']);

        return view('seances.show', [
            'seance' => $seance,
            'cahier' => $seance->cahier,
            'voirObservations' => $request->user()->isPersonnel(),
        ]);
    }

    public function edit(Seance $seance): View
    {
        Gate::authorize('update', $seance);

        return view('seances.form', ['seance' => $seance, 'cahier' => $seance->cahier]);
    }

    public function update(SeanceRequest $request, Seance $seance): RedirectResponse
    {
        Gate::authorize('update', $seance);

        $seance->update($request->donnees());

        if ($request->input('action') === 'soumettre') {
            return $this->soumettre($request, $seance);
        }

        return redirect()->route('seances.show', $seance)->with('succes', 'Séance modifiée.');
    }

    public function destroy(Seance $seance): RedirectResponse
    {
        Gate::authorize('delete', $seance);

        $cahier = $seance->cahier;
        $numero = $seance->numero;

        // Les séances suivantes reculent d'un numéro : la numérotation reste sans trou.
        DB::transaction(function () use ($seance, $cahier, $numero) {
            Cahier::whereKey($cahier->id)->lockForUpdate()->first();
            $seance->delete();

            // Une par une et dans l'ordre, pour respecter l'unicité (cahier, numéro)
            Seance::where('cahier_id', $cahier->id)->where('numero', '>', $numero)
                ->orderBy('numero')->get()
                ->each(fn (Seance $s) => $s->update(['numero' => $s->numero - 1]));
        });

        return redirect()->route('cahiers.show', $cahier)
            ->with('succes', "Brouillon n° {$numero} supprimé. Les séances suivantes ont été renumérotées.");
    }

    /* ================= Circuit de signatures ================= */

    /**
     * Première signature, par celui qui a saisi la séance (enseignant ou délégué) :
     * l'autre est prévenu qu'il doit relire et signer à son tour.
     */
    public function soumettre(Request $request, Seance $seance): RedirectResponse
    {
        Gate::authorize('soumettre', $seance);

        $user = $request->user();
        $seance->signer($user);
        $module = $seance->cahier->matiere->libelle;

        if ($user->isEnseignant()) {
            Notification::send($this->delegues($seance), new SeanceNotification(
                $seance, "{$user->name} (enseignant) a signé la séance n° {$seance->numero} de {$module}. Relisez-la et ajoutez votre signature."
            ));
            $suite = 'Séance signée et envoyée au délégué de classe pour sa signature.';
        } else {
            $seance->cahier->enseignant->notify(new SeanceNotification(
                $seance, "{$user->name} (délégué) a saisi et signé la séance n° {$seance->numero} de {$module}. Relisez-la et ajoutez votre signature."
            ));
            $suite = 'Séance signée et envoyée à l\'enseignant pour sa signature.';
        }

        return redirect()->route('seances.show', $seance)->with('succes', $suite);
    }

    /** Deuxième signature (l'autre rédacteur) : la séance part chez le responsable pédagogique */
    public function confirmer(Request $request, Seance $seance): RedirectResponse
    {
        Gate::authorize('confirmer', $seance);

        $seance->signer($request->user());

        Notification::send(User::where('role', User::RESP_PEDAGOGIQUE)->get(), new SeanceNotification(
            $seance,
            "La séance n° {$seance->numero} de {$seance->cahier->matiere->libelle} ({$seance->cahier->classe->libelle}) est signée par l'enseignant et le délégué. Elle attend votre validation."
        ));

        return redirect()->route('seances.show', $seance)->with('succes', 'Séance signée. Elle part chez le responsable pédagogique.');
    }

    /** Délégué(s) de la licence du cahier */
    private function delegues(Seance $seance)
    {
        return User::where('role', User::DELEGUE)->where('classe_id', $seance->cahier->classe_id)->get();
    }

    /** L'enseignant et le délégué du cahier (rédacteurs), sauf l'auteur de l'action */
    private function redacteurs(Seance $seance, ?User $sauf = null)
    {
        return $this->delegues($seance)->push($seance->cahier->enseignant)
            ->reject(fn (User $u) => $sauf && $u->is($sauf));
    }

    /** Signature et observations du responsable pédagogique : la séance part à l'administration */
    public function valider(Request $request, Seance $seance): RedirectResponse
    {
        Gate::authorize('valider', $seance);

        $donnees = $request->validate(['observation_rp' => ['nullable', 'string', 'max:2000']]);
        $seance->valider($request->user(), $donnees['observation_rp'] ?? null);

        Notification::send(User::where('role', User::ADMIN)->get(), new SeanceNotification(
            $seance,
            "La séance n° {$seance->numero} de {$seance->cahier->matiere->libelle} ({$seance->cahier->classe->libelle}) est validée et attend le visa de l'administration."
        ));

        return redirect()->route('seances.show', $seance)->with('succes', 'Séance validée.');
    }

    /** Visa de l'administration : fin du circuit, on prévient l'enseignant */
    public function viser(Request $request, Seance $seance): RedirectResponse
    {
        Gate::authorize('viser', $seance);

        $seance->viser($request->user());

        Notification::send($this->redacteurs($seance), new SeanceNotification(
            $seance,
            "La séance n° {$seance->numero} de {$seance->cahier->matiere->libelle} a reçu le visa de l'administration."
        ));

        return redirect()->route('seances.show', $seance)->with('succes', 'Visa apposé. La séance est close.');
    }

    /** Renvoi à l'enseignant avec un motif */
    public function rejeter(Request $request, Seance $seance): RedirectResponse
    {
        Gate::authorize('rejeter', $seance);

        $donnees = $request->validate(
            ['motif_rejet' => ['required', 'string', 'min:5', 'max:1000']],
            [],
            ['motif_rejet' => 'motif du renvoi']
        );

        $seance->rejeter($request->user(), $donnees['motif_rejet']);

        // L'enseignant et le délégué sont prévenus (sauf celui qui renvoie)
        Notification::send($this->redacteurs($seance, $request->user()), new SeanceNotification(
            $seance,
            "{$request->user()->name} ({$request->user()->role_libelle}) a renvoyé la séance n° {$seance->numero} au brouillon : {$donnees['motif_rejet']}"
        ));

        return redirect()->route('seances.a-traiter')->with('succes', 'Séance renvoyée au brouillon, avec le motif.');
    }

    /* ================= Liste « À traiter » ================= */

    public function aTraiter(Request $request): View
    {
        $seances = self::requeteATraiter($request->user())
            ->with(['cahier.matiere', 'cahier.classe.filiere', 'cahier.enseignant'])
            ->orderBy('date')
            ->get();

        return view('seances.a-traiter', compact('seances'));
    }

    /** Les séances qui attendent une action de cet utilisateur */
    public static function requeteATraiter(User $user): Builder
    {
        $requete = Seance::query();

        return match ($user->role) {
            // Délégué : brouillons de sa licence + séances qui attendent sa signature
            User::DELEGUE => $requete->whereHas('cahier', fn ($q) => $q->where('classe_id', $user->classe_id ?? 0))
                ->where(fn ($q) => $q->where('statut', Seance::BROUILLON)
                    ->orWhere(fn ($q) => $q->where('statut', Seance::SOUMISE)->whereNull('confirmee_le'))),
            User::RESP_PEDAGOGIQUE => $requete->where('statut', Seance::CONFIRMEE),
            User::ADMIN => $requete->where('statut', Seance::VALIDEE),
            // Enseignant : ses brouillons + séances qui attendent sa signature
            User::ENSEIGNANT => $requete->whereHas('cahier', fn ($q) => $q->where('enseignant_id', $user->id))
                ->where(fn ($q) => $q->where('statut', Seance::BROUILLON)
                    ->orWhere(fn ($q) => $q->where('statut', Seance::SOUMISE)->whereNull('soumise_le'))),
            default => $requete->whereRaw('1 = 0'),
        };
    }
}
