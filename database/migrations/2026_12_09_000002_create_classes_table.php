<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une classe = une filière + un niveau (L1, L2, L3) + un groupe éventuel
 * pour une année académique. Correspond à « FILIERE/GROUPE » et « NIVEAU »
 * sur la page de garde du cahier papier.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filiere_id')->constrained('filieres')->cascadeOnDelete();
            $table->string('niveau', 2);                    // L1, L2 ou L3
            $table->string('groupe', 20)->nullable();       // ex. A, B (facultatif)
            $table->string('annee_academique', 9);          // ex. 2026-2027
            $table->timestamps();

            $table->unique(['filiere_id', 'niveau', 'groupe', 'annee_academique']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
