<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Le cahier de texte d'un module dans une classe (= page de garde du cahier papier).
 */
class Cahier extends Model
{
    protected $table = 'cahiers';

    protected $fillable = ['classe_id', 'matiere_id', 'enseignant_id', 'vh_ct', 'vh_td', 'vh_tp'];

    protected function casts(): array
    {
        return [
            'vh_ct' => 'integer',
            'vh_td' => 'integer',
            'vh_tp' => 'integer',
        ];
    }

    /* ---------- Relations ---------- */

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }

    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class)->orderBy('numero');
    }

    /* ---------- Qui peut voir quoi ---------- */

    /**
     * Limite une requête aux cahiers qu'un utilisateur a le droit de voir :
     * administration et responsable pédagogique : tous ;
     * enseignant : les siens ; délégué et étudiant : ceux de leur classe.
     */
    public function scopeVisiblesPar(Builder $query, User $user): Builder
    {
        if ($user->hasRole(User::ADMIN, User::RESP_PEDAGOGIQUE)) {
            return $query;
        }

        if ($user->isEnseignant()) {
            return $query->where('enseignant_id', $user->id);
        }

        return $query->where('classe_id', $user->classe_id ?? 0);
    }

    public function estVisiblePar(User $user): bool
    {
        if ($user->hasRole(User::ADMIN, User::RESP_PEDAGOGIQUE)) {
            return true;
        }

        if ($user->isEnseignant()) {
            return (int) $this->enseignant_id === (int) $user->id;
        }

        return $user->classe_id !== null && (int) $this->classe_id === (int) $user->classe_id;
    }

    /**
     * Rédacteurs du cahier : l'enseignant du cahier et le délégué de sa licence.
     * Ils ont les mêmes droits : saisir, modifier et supprimer les brouillons, signer.
     */
    public function estRedacteur(User $user): bool
    {
        return ($user->isEnseignant() && (int) $this->enseignant_id === (int) $user->id)
            || ($user->isDelegue() && $user->classe_id !== null && (int) $this->classe_id === (int) $user->classe_id);
    }

    /* ---------- Calculs du volume horaire ---------- */

    /** Volume horaire total prévu (VHT) */
    public function vhtPrevu(): int
    {
        return $this->vh_ct + $this->vh_td + $this->vh_tp;
    }

    /**
     * Volume horaire exécuté par type, calculé à partir des séances
     * qui ne sont plus au brouillon. Retourne ['ct' => .., 'td' => .., 'tp' => .., 'total' => ..].
     */
    public function volumeExecute(): array
    {
        $seances = $this->seances->where('statut', '!=', Seance::BROUILLON);

        $ct = (float) $seances->sum('heures_ct');
        $td = (float) $seances->sum('heures_td');
        $tp = (float) $seances->sum('heures_tp');

        return ['ct' => $ct, 'td' => $td, 'tp' => $tp, 'total' => $ct + $td + $tp];
    }

    /**
     * Heures encore disponibles par type (prévu moins toutes les séances saisies, brouillons compris).
     * $exclure : id d'une séance à ne pas compter (celle qu'on modifie).
     * Retourne ['ct' => .., 'td' => .., 'tp' => ..].
     */
    public function disponibleParType(?int $exclure = null): array
    {
        $seances = $this->seances()->when($exclure, fn ($q) => $q->where('id', '!=', $exclure))->get();

        return [
            'ct' => max(0, $this->vh_ct - (float) $seances->sum('heures_ct')),
            'td' => max(0, $this->vh_td - (float) $seances->sum('heures_td')),
            'tp' => max(0, $this->vh_tp - (float) $seances->sum('heures_tp')),
        ];
    }

    public function heuresRestantes(): float
    {
        return max(0, $this->vhtPrevu() - $this->volumeExecute()['total']);
    }

    /** Avancement en pourcentage (0 à 100) */
    public function progression(): int
    {
        if ($this->vhtPrevu() === 0) {
            return 0;
        }

        return (int) min(100, round($this->volumeExecute()['total'] * 100 / $this->vhtPrevu()));
    }

    /** Numéro de la prochaine séance (1, 2, 3...) */
    public function prochainNumero(): int
    {
        return (int) $this->seances()->max('numero') + 1;
    }

    /** Le délégué de la classe de ce cahier */
    public function delegue(): ?User
    {
        return User::where('role', User::DELEGUE)->where('classe_id', $this->classe_id)->first();
    }

    public function getTitreAttribute(): string
    {
        return ($this->matiere?->libelle ?? 'Module').' · '.($this->classe?->libelle ?? '');
    }
}
