@extends('layouts.app')

@php($edition = $matiere->exists)
@section('titre', $edition ? 'Modifier le module' : 'Nouveau module')
@section('fil')
    Administration / <a href="{{ route('admin.matieres.index') }}">Modules</a> / {{ $edition ? $matiere->libelle : 'Nouveau' }}
@endsection

@section('contenu')
    <div class="titre-page"><h1>{{ $edition ? 'Modifier le module '.$matiere->libelle : 'Nouveau module' }}</h1></div>

    <form method="POST" action="{{ $edition ? route('admin.matieres.update', $matiere) : route('admin.matieres.store') }}" class="carte carte-corps formulaire">
        @csrf
        @if ($edition) @method('PUT') @endif

        <div class="champ @error('libelle') invalide @enderror">
            <label for="libelle">Intitulé du module <span class="obligatoire">*</span></label>
            <input type="text" id="libelle" name="libelle" value="{{ old('libelle', $matiere->libelle) }}" required autofocus placeholder="Ex. Programmation web (PHP / Laravel)">
        </div>

        <div class="groupe-btn">
            <button class="btn btn-principal">Enregistrer</button>
            <a href="{{ route('admin.matieres.index') }}" class="btn btn-secondaire">Annuler</a>
        </div>
    </form>
@endsection
