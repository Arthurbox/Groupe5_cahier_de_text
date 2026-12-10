<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une séance = une page du cahier papier.
 * Les signatures sont remplacées par un circuit de validation :
 * brouillon → soumise (enseignant) → confirmee (délégué)
 *           → validee (responsable pédagogique) → visee (administration).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cahier_id')->constrained('cahiers')->cascadeOnDelete();
            $table->unsignedInteger('numero');                 // N° de séance de cours
            $table->date('date');
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->decimal('heures_ct', 4, 2)->default(0);    // volume effectué CT
            $table->decimal('heures_td', 4, 2)->default(0);    // volume effectué TD
            $table->decimal('heures_tp', 4, 2)->default(0);    // volume effectué TP
            $table->text('contenu');                           // Contenu de la séance
            $table->text('obs_assiduite')->nullable();         // Observations : assiduité
            $table->text('obs_discipline')->nullable();        // Observations : discipline et participation

            $table->string('statut', 20)->default('brouillon');
            $table->timestamp('soumise_le')->nullable();       // = signature de l'enseignant
            $table->foreignId('confirmee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmee_le')->nullable();     // = signature du délégué
            $table->foreignId('validee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validee_le')->nullable();       // = signature du responsable pédagogique
            $table->text('observation_rp')->nullable();        // observations du responsable pédagogique
            $table->foreignId('visee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('visee_le')->nullable();         // = visa de l'administration
            $table->text('motif_rejet')->nullable();
            $table->foreignId('rejetee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['cahier_id', 'numero']);
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seances');
    }
};
