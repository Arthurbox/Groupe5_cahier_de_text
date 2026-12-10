@extends('layouts.app')

@section('titre', 'Filières')
@section('fil', 'Administration / Filières')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>Filières</h1>
            <p>Les filières de l'UTM. Chaque filière compte des classes de L1 à L3.</p>
        </div>
        <a href="{{ route('admin.filieres.create') }}" class="btn btn-principal">Ajouter une filière</a>
    </div>

    <div class="carte">
        <div class="tableau-conteneur">
            <table class="tableau">
                <thead><tr><th>Code</th><th>Libellé</th><th class="num">Classes</th><th></th></tr></thead>
                <tbody>
                @forelse ($filieres as $f)
                    <tr>
                        <td><span class="cahier-classe" style="margin:0">{{ $f->code }}</span></td>
                        <td class="gras">{{ $f->libelle }}</td>
                        <td class="num"><a href="{{ route('admin.classes.index', ['filiere_id' => $f->id]) }}">{{ $f->classes_count }}</a></td>
                        <td class="actions">
                            <a href="{{ route('admin.filieres.edit', $f) }}" class="btn btn-secondaire btn-petit">Modifier</a>
                            <form method="POST" action="{{ route('admin.filieres.destroy', $f) }}" onsubmit="return confirm('Supprimer la filière ' + @js($f->code) + ' ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-petit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="vide">Aucune filière.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
