<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le code des modules (ex. INF201) n'est pas utilisé à l'UTM : il est retiré.
 * Le libellé identifie le module et devient unique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matieres', function (Blueprint $table) {
            $table->dropUnique(['code']);
        });

        Schema::table('matieres', function (Blueprint $table) {
            $table->dropColumn('code');
            $table->unique('libelle');
        });
    }

    public function down(): void
    {
        Schema::table('matieres', function (Blueprint $table) {
            $table->dropUnique(['libelle']);
            $table->string('code', 20)->nullable()->unique()->after('id');
        });
    }
};
