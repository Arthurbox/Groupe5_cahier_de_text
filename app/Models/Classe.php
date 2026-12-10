<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * « Classe » et non « Class » : class est un mot réservé en PHP.
 */
class Classe extends Model
{
    protected $table = 'classes';

    // Code enregistré en base => libellé affiché
    public const LIBELLES_NIVEAUX = [
        'L1' => 'Licence 1',
        'L2' => 'Licence 2',
        'L3' => 'Licence 3',
    ];

    public const NIVEAUX = ['L1', 'L2', 'L3'];

    protected $fillable = ['filiere_id', 'niveau', 'annee_academique'];

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function cahiers(): HasMany
    {
        return $this->hasMany(Cahier::class);
    }

    /** Tous les comptes rattachés à la classe (délégué + étudiants) */
    public function membres(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function delegue(): HasOne
    {
        return $this->hasOne(User::class)->where('role', User::DELEGUE);
    }

    /** « L1 » → « Licence 1 » */
    public function getNiveauLibelleAttribute(): string
    {
        return self::LIBELLES_NIVEAUX[$this->niveau] ?? (string) $this->niveau;
    }

    /** Ex. « GL - Licence 2 » */
    public function getLibelleAttribute(): string
    {
        return ($this->filiere?->code ?? '?').' - '.$this->niveau_libelle;
    }
}
