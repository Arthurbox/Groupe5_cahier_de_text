<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute à la table users (créée par Laravel) les informations du cahier :
 * rôle, téléphone, classe (délégué / étudiant), et pour l'enseignant
 * le numéro d'autorisation d'enseigner et le dernier diplôme.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // admin | resp_pedagogique | enseignant | delegue | etudiant
            $table->string('role', 30)->default('etudiant')->after('email');
            $table->string('telephone', 30)->nullable()->after('role');
            $table->foreignId('classe_id')->nullable()->after('telephone')
                ->constrained('classes')->nullOnDelete();
            $table->string('numero_autorisation', 50)->nullable()->after('classe_id');
            $table->string('dernier_diplome')->nullable()->after('numero_autorisation');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('classe_id');
            $table->dropColumn(['role', 'telephone', 'numero_autorisation', 'dernier_diplome']);
        });
    }
};
