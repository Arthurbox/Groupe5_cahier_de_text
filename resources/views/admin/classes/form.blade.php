@extends('layouts.app')

@php($edition = $classe->exists)
@section('titre', $edition ? 'Modifier la licence' : 'Nouvelle licence')
@section('fil')
    Administration / <a href="{{ route('admin.classes.index') }}">Licences</a> / {{ $edition ? $classe->libelle : 'Nouvelle' }}
@endsection

@section('contenu')
    <div class="titre-page"><h1>{{ $edition ? 'Modifier '.$classe->libelle : 'Nouvelle licence' }}</h1></div>

    <form method="POST" action="{{ $edition ? route('admin.classes.update', $classe) : route('admin.classes.store') }}" class="carte carte-corps formulaire">
        @csrf
        @if ($edition) @method('PUT') @endif

        <div class="champ @error('filiere_id') invalide @enderror">
            <label for="filiere_id">Filière <span class="obligatoire">*</span></label>
            <select id="filiere_id" name="filiere_id" required>
                <option value="">Choisir…</option>
                @foreach ($filieres as $f)
                    <option value="{{ $f->id }}" @selected(old('filiere_id', $classe->filiere_id) == $f->id)>{{ $f->code }} · {{ $f->libelle }}</option>
                @endforeach
            </select>
        </div>

        <div class="ligne-champs">
            <div class="champ @error('niveau') invalide @enderror">
                <label for="niveau">Niveau <span class="obligatoire">*</span></label>
                <select id="niveau" name="niveau" required>
                    @foreach (\App\Models\Classe::NIVEAUX as $n)
                        <option value="{{ $n }}" @selected(old('niveau', $classe->niveau) === $n)>{{ \App\Models\Classe::LIBELLES_NIVEAUX[$n] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="champ @error('annee_academique') invalide @enderror">
                <label for="annee_academique">Année académique <span class="obligatoire">*</span></label>
                <input type="text" id="annee_academique" name="annee_academique" value="{{ old('annee_academique', $classe->annee_academique) }}" required placeholder="2026-2027">
            </div>
        </div>

        <div class="groupe-btn">
            <button class="btn btn-principal">Enregistrer</button>
            <a href="{{ route('admin.classes.index') }}" class="btn btn-secondaire">Annuler</a>
        </div>
    </form>
@endsection
