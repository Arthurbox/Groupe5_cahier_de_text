<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Matiere extends Model
{
    protected $table = 'matieres';

    protected $fillable = ['libelle'];

    public function cahiers(): HasMany
    {
        return $this->hasMany(Cahier::class);
    }
}
