<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'UTM ne divise pas ses licences en groupes : la colonne « groupe » est retirée.
 * Une licence = une filière + un niveau + une année académique (unique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropUnique(['filiere_id', 'niveau', 'groupe', 'annee_academique']);
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn('groupe');
            $table->unique(['filiere_id', 'niveau', 'annee_academique']);
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropUnique(['filiere_id', 'niveau', 'annee_academique']);
            $table->string('groupe', 20)->nullable()->after('niveau');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->unique(['filiere_id', 'niveau', 'groupe', 'annee_academique']);
        });
    }
};
