@extends('layouts.app')

@section('titre', 'Modules')
@section('fil', 'Administration / Modules')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>Modules</h1>
            <p>Un module peut avoir un cahier dans plusieurs classes.</p>
        </div>
        <a href="{{ route('admin.matieres.create') }}" class="btn btn-principal">Ajouter un module</a>
    </div>

    <div class="carte">
        <div class="tableau-conteneur">
            <table class="tableau">
                <thead><tr><th>Module</th><th class="num">Cahiers</th><th></th></tr></thead>
                <tbody>
                @forelse ($matieres as $m)
                    <tr>
                        <td class="gras">{{ $m->libelle }}</td>
                        <td class="num">{{ $m->cahiers_count }}</td>
                        <td class="actions">
                            <a href="{{ route('admin.matieres.edit', $m) }}" class="btn btn-secondaire btn-petit">Modifier</a>
                            <form method="POST" action="{{ route('admin.matieres.destroy', $m) }}" onsubmit="return confirm('Supprimer le module ' + @js($m->libelle) + ' ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-petit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="vide">Aucun module.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $matieres->links() }}
    </div>
@endsection
