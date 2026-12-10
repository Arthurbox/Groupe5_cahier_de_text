@extends('layouts.app')

@php($edition = $filiere->exists)
@section('titre', $edition ? 'Modifier la filière' : 'Nouvelle filière')
@section('fil')
    Administration / <a href="{{ route('admin.filieres.index') }}">Filières</a> / {{ $edition ? $filiere->code : 'Nouvelle' }}
@endsection

@section('contenu')
    <div class="titre-page"><h1>{{ $edition ? 'Modifier la filière '.$filiere->code : 'Nouvelle filière' }}</h1></div>

    <form method="POST" action="{{ $edition ? route('admin.filieres.update', $filiere) : route('admin.filieres.store') }}" class="carte carte-corps formulaire">
        @csrf
        @if ($edition) @method('PUT') @endif

        <div class="champ @error('code') invalide @enderror">
            <label for="code">Code <span class="obligatoire">*</span></label>
            <input type="text" id="code" name="code" value="{{ old('code', $filiere->code) }}" maxlength="10" required placeholder="Ex. GL">
        </div>
        <div class="champ @error('libelle') invalide @enderror">
            <label for="libelle">Libellé <span class="obligatoire">*</span></label>
            <input type="text" id="libelle" name="libelle" value="{{ old('libelle', $filiere->libelle) }}" required placeholder="Ex. Génie logiciel">
        </div>

        <div class="groupe-btn">
            <button class="btn btn-principal">Enregistrer</button>
            <a href="{{ route('admin.filieres.index') }}" class="btn btn-secondaire">Annuler</a>
        </div>
    </form>
@endsection
