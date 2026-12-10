<?php

namespace App\Support;

/**
 * Petites fonctions d'affichage.
 */
class Format
{
    /** 3 → « 3 », 1.5 → « 1,5 », 0.25 → « 0,25 » */
    public static function nombre(float|int|string|null $valeur): string
    {
        $texte = number_format((float) $valeur, 2, ',', ' ');

        return rtrim(rtrim($texte, '0'), ',');
    }

    /** 3 → « 3 h », 1.5 → « 1,5 h » */
    public static function heures(float|int|string|null $valeur): string
    {
        return self::nombre($valeur).' h';
    }
}
