<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Filiere extends Model
{
    protected $table = 'filieres';

    protected $fillable = ['code', 'libelle'];

    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }
}
