<?php

namespace App\Policies;

use App\Models\Cahier;
use App\Models\User;

class CahierPolicy
{
    public function view(User $user, Cahier $cahier): bool
    {
        return $cahier->estVisiblePar($user);
    }

    /** Le PDF contient les observations : réservé au personnel et au délégué */
    public function exporter(User $user, Cahier $cahier): bool
    {
        return $user->isPersonnel() && $cahier->estVisiblePar($user);
    }
}
