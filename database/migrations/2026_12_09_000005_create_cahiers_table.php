<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un cahier = la page de garde du cahier papier :
 * une classe + une matière + un enseignant + le volume horaire prévu.
 * Le volume exécuté n'est pas stocké : il est calculé à partir des séances.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cahiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('vh_ct')->default(0);   // heures de cours théorique prévues
            $table->unsignedSmallInteger('vh_td')->default(0);   // heures de TD prévues
            $table->unsignedSmallInteger('vh_tp')->default(0);   // heures de TP prévues
            $table->timestamps();

            $table->unique(['classe_id', 'matiere_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cahiers');
    }
};
