<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // Les cinq rôles de l'application
    public const ADMIN = 'admin';                       // Administration (gestion + visa)
    public const RESP_PEDAGOGIQUE = 'resp_pedagogique'; // Responsable pédagogique
    public const ENSEIGNANT = 'enseignant';
    public const DELEGUE = 'delegue';                   // Délégué de classe
    public const ETUDIANT = 'etudiant';

    public const ROLES = [
        self::ADMIN => 'Administration',
        self::RESP_PEDAGOGIQUE => 'Responsable pédagogique',
        self::ENSEIGNANT => 'Enseignant',
        self::DELEGUE => 'Délégué de classe',
        self::ETUDIANT => 'Étudiant',
    ];

    /**
     * Rôles que l'administration peut donner à un compte.
     * Le rôle « admin » n'en fait pas partie : il n'existe qu'un seul compte d'administration,
     * créé à la première ouverture de l'application (page /installation).
     */
    public static function rolesAttribuables(): array
    {
        return array_diff_key(self::ROLES, [self::ADMIN => true]);
    }

    /** « +226 70 12 34 56 » → « +22670123456 » (vide → null), pour comparer les numéros */
    public static function normaliserTelephone(?string $telephone): ?string
    {
        $telephone = preg_replace('/[^\d+]/', '', (string) $telephone);

        return $telephone === '' ? null : $telephone;
    }

    /** Le téléphone est toujours enregistré sans espaces ni tirets */
    public function setTelephoneAttribute(?string $valeur): void
    {
        $this->attributes['telephone'] = self::normaliserTelephone($valeur);
    }

    /** L'email vide est enregistré comme « pas d'email » */
    public function setEmailAttribute(?string $valeur): void
    {
        $valeur = trim((string) $valeur);
        $this->attributes['email'] = $valeur === '' ? null : mb_strtolower($valeur);
    }

    /** Identifiant affiché : email, sinon téléphone */
    public function getIdentifiantAttribute(): string
    {
        return $this->email ?: ($this->telephone ?: '—');
    }

    /** Y a-t-il déjà un compte d'administration ? (sinon la page d'installation s'ouvre) */
    public static function adminExiste(): bool
    {
        return self::where('role', self::ADMIN)->exists();
    }

    /** L'utilisateur a-t-il déjà signé une séance (délégué, resp. pédagogique, administration) ? */
    public function aSigneDesSeances(): bool
    {
        return Seance::where('confirmee_par', $this->id)
            ->orWhere('validee_par', $this->id)
            ->orWhere('visee_par', $this->id)
            ->exists();
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'telephone',
        'classe_id',
        'numero_autorisation',
        'dernier_diplome',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /* ---------- Relations ---------- */

    /** Classe du délégué ou de l'étudiant */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /** Cahiers tenus par l'enseignant */
    public function cahiersEnseignes(): HasMany
    {
        return $this->hasMany(Cahier::class, 'enseignant_id');
    }

    /* ---------- Rôles ---------- */

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }

    public function isRespPedagogique(): bool
    {
        return $this->role === self::RESP_PEDAGOGIQUE;
    }

    public function isEnseignant(): bool
    {
        return $this->role === self::ENSEIGNANT;
    }

    public function isDelegue(): bool
    {
        return $this->role === self::DELEGUE;
    }

    public function isEtudiant(): bool
    {
        return $this->role === self::ETUDIANT;
    }

    /** L'utilisateur fait-il partie du personnel (voit les observations, les PDF) ? */
    public function isPersonnel(): bool
    {
        return $this->hasRole(self::ADMIN, self::RESP_PEDAGOGIQUE, self::ENSEIGNANT, self::DELEGUE);
    }

    public function getRoleLibelleAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /** Initiales pour l'avatar (ex. « Awa Ouédraogo » → « AO ») */
    public function getInitialesAttribute(): string
    {
        $mots = preg_split('/\s+/', trim($this->name));
        $initiales = '';
        foreach (array_slice($mots, 0, 2) as $mot) {
            $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
        }

        return $initiales;
    }
}
