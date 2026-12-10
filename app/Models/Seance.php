<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une séance de cours (= une page du cahier papier).
 */
class Seance extends Model
{
    protected $table = 'seances';

    // Les étapes du circuit de signatures
    public const BROUILLON = 'brouillon';  // en cours de saisie par l'enseignant
    public const SOUMISE = 'soumise';      // une première signature (enseignant ou délégué)
    public const CONFIRMEE = 'confirmee';  // signée par l'enseignant ET par le délégué
    public const VALIDEE = 'validee';      // signée par le responsable pédagogique
    public const VISEE = 'visee';          // visée par l'administration

    public const STATUTS = [
        self::BROUILLON => 'Brouillon',
        self::SOUMISE => 'Une signature sur deux',
        self::CONFIRMEE => 'Signée enseignant + délégué',
        self::VALIDEE => 'Validée (resp. pédagogique)',
        self::VISEE => 'Visée par l\'administration',
    ];

    /** Valeur par défaut : une nouvelle séance est un brouillon */
    protected $attributes = [
        'statut' => self::BROUILLON,
    ];

    protected $fillable = [
        'cahier_id', 'numero', 'date', 'heure_debut', 'heure_fin',
        'heures_ct', 'heures_td', 'heures_tp',
        'contenu', 'obs_assiduite', 'obs_discipline',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'heures_ct' => 'float',
            'heures_td' => 'float',
            'heures_tp' => 'float',
            'soumise_le' => 'datetime',
            'confirmee_le' => 'datetime',
            'validee_le' => 'datetime',
            'visee_le' => 'datetime',
        ];
    }

    /* ---------- Relations ---------- */

    public function cahier(): BelongsTo
    {
        return $this->belongsTo(Cahier::class);
    }

    public function confirmateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmee_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validee_par');
    }

    public function viseur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'visee_par');
    }

    public function rejeteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejetee_par');
    }

    /* ---------- Calculs ---------- */

    /** Durée en heures entre l'heure de début et l'heure de fin (« Total des heures ») */
    public static function dureeEntre(string $debut, string $fin): float
    {
        $d = Carbon::createFromFormat('H:i', substr($debut, 0, 5));
        $f = Carbon::createFromFormat('H:i', substr($fin, 0, 5));

        return round($d->diffInMinutes($f, false) / 60, 2);
    }

    public function totalHeures(): float
    {
        return self::dureeEntre($this->heure_debut, $this->heure_fin);
    }

    /** Somme CT + TD + TP de la séance */
    public function totalTypes(): float
    {
        return $this->heures_ct + $this->heures_td + $this->heures_tp;
    }

    /**
     * « Volume des heures cumulées » : total des séances précédentes (hors brouillons)
     * plus celle-ci.
     */
    public function heuresCumulees(): float
    {
        $precedentes = Seance::where('cahier_id', $this->cahier_id)
            ->where('numero', '<', $this->numero)
            ->where('statut', '!=', self::BROUILLON)
            ->get();

        return (float) $precedentes->sum(fn (Seance $s) => $s->totalTypes()) + $this->totalTypes();
    }

    /** « Volume des heures restantes » */
    public function heuresRestantes(): float
    {
        return max(0, $this->cahier->vhtPrevu() - $this->heuresCumulees());
    }

    /* ---------- Circuit de signatures ---------- */

    public function estBrouillon(): bool
    {
        return $this->statut === self::BROUILLON;
    }

    /** Signature de l'enseignant (colonne soumise_le) */
    public function signeeParEnseignant(): bool
    {
        return $this->soumise_le !== null;
    }

    /** Signature du délégué (colonnes confirmee_par / confirmee_le) */
    public function signeeParDelegue(): bool
    {
        return $this->confirmee_le !== null;
    }

    /**
     * Signature de l'enseignant ou du délégué, dans n'importe quel ordre.
     * Une signature : « soumise » ; les deux : « confirmee », la séance part au responsable pédagogique.
     */
    public function signer(User $signataire): void
    {
        if ($this->estBrouillon()) {
            $this->motif_rejet = null;
            $this->rejetee_par = null;
        }

        if ($signataire->isEnseignant()) {
            $this->soumise_le = now();
        } else {
            $this->confirmee_par = $signataire->id;
            $this->confirmee_le = now();
        }

        $this->statut = $this->signeeParEnseignant() && $this->signeeParDelegue() ? self::CONFIRMEE : self::SOUMISE;
        $this->save();
    }

    /** Qui doit encore signer ? « l'enseignant », « le délégué » ou null */
    public function signatureAttendue(): ?string
    {
        if ($this->statut !== self::SOUMISE) {
            return null;
        }

        return $this->signeeParEnseignant() ? 'le délégué' : 'l\'enseignant';
    }

    public function valider(User $responsable, ?string $observation): void
    {
        $this->statut = self::VALIDEE;
        $this->validee_par = $responsable->id;
        $this->validee_le = now();
        $this->observation_rp = $observation;
        $this->save();
    }

    public function viser(User $admin): void
    {
        $this->statut = self::VISEE;
        $this->visee_par = $admin->id;
        $this->visee_le = now();
        $this->save();
    }

    /** Renvoie la séance à l'enseignant pour correction : toutes les signatures sont effacées. */
    public function rejeter(User $auteur, string $motif): void
    {
        $this->statut = self::BROUILLON;
        $this->motif_rejet = $motif;
        $this->rejetee_par = $auteur->id;
        $this->soumise_le = null;
        $this->confirmee_par = null;
        $this->confirmee_le = null;
        $this->validee_par = null;
        $this->validee_le = null;
        $this->visee_par = null;
        $this->visee_le = null;
        $this->save();
    }

    public function getStatutLibelleAttribute(): string
    {
        if ($this->statut === self::SOUMISE) {
            return $this->signeeParEnseignant() ? 'Signée par l\'enseignant' : 'Signée par le délégué';
        }

        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    /** Étape du circuit (0 à 4), utile pour la frise d'avancement */
    public function getEtapeAttribute(): int
    {
        return array_search($this->statut, array_keys(self::STATUTS), true) ?: 0;
    }
}
