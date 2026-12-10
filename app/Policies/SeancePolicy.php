<?php

namespace App\Policies;

use App\Models\Cahier;
use App\Models\Seance;
use App\Models\User;

/**
 * Règles d'autorisation des séances. Laravel trouve cette classe tout seul
 * (convention de nommage : modèle Seance → SeancePolicy).
 * Utilisation : Gate::authorize('confirmer', $seance) ou @can('confirmer', $seance).
 */
class SeancePolicy
{
    public function view(User $user, Seance $seance): bool
    {
        if (! $seance->cahier->estVisiblePar($user)) {
            return false;
        }

        // Un brouillon n'est visible que par les rédacteurs du cahier (enseignant et délégué)
        if ($seance->estBrouillon()) {
            return $seance->cahier->estRedacteur($user);
        }

        return true;
    }

    /** L'enseignant du cahier et le délégué de la licence saisissent les séances */
    public function create(User $user, Cahier $cahier): bool
    {
        return $cahier->estRedacteur($user);
    }

    /** Modification et suppression : seulement au brouillon, par l'enseignant ou le délégué */
    public function update(User $user, Seance $seance): bool
    {
        return $seance->estBrouillon() && $seance->cahier->estRedacteur($user);
    }

    public function delete(User $user, Seance $seance): bool
    {
        return $this->update($user, $seance);
    }

    /** Première signature : par celui qui a saisi (enseignant ou délégué) */
    public function soumettre(User $user, Seance $seance): bool
    {
        return $this->update($user, $seance);
    }

    /** Deuxième signature : par l'autre rédacteur, celui qui n'a pas encore signé */
    public function confirmer(User $user, Seance $seance): bool
    {
        if ($seance->statut !== Seance::SOUMISE || ! $seance->cahier->estRedacteur($user)) {
            return false;
        }

        return $user->isEnseignant() ? ! $seance->signeeParEnseignant() : ! $seance->signeeParDelegue();
    }

    /** Signature et observations du responsable pédagogique */
    public function valider(User $user, Seance $seance): bool
    {
        return $user->isRespPedagogique() && $seance->statut === Seance::CONFIRMEE;
    }

    /** Visa de l'administration */
    public function viser(User $user, Seance $seance): bool
    {
        return $user->isAdmin() && $seance->statut === Seance::VALIDEE;
    }

    /** Renvoyer à l'enseignant : chacun à son étape */
    public function rejeter(User $user, Seance $seance): bool
    {
        return $this->confirmer($user, $seance)
            || $this->valider($user, $seance)
            || $this->viser($user, $seance);
    }
}
