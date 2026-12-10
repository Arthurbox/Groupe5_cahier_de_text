<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'email devient facultatif : beaucoup d'étudiants n'en ont pas.
 * Chaque compte doit avoir un email OU un téléphone, qui sert à se connecter :
 * le téléphone devient donc unique (plusieurs comptes peuvent ne pas en avoir).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->unique('telephone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telephone']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
