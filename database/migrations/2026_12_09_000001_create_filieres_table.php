<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Filières de l'UTM (GL, MI, GMP, BTP, ELT, EII, ESA, TL, FC, RT).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filieres', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();   // ex. GL
            $table->string('libelle');              // ex. Génie logiciel
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filieres');
    }
};
