@extends('layouts.app')

@section('titre', 'Licences')
@section('fil', 'Administration / Licences')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>Licences</h1>
            <p>Une licence = une filière, un niveau (Licence 1, Licence 2 ou Licence 3) et une année académique.</p>
        </div>
        <a href="{{ route('admin.classes.create') }}" class="btn btn-principal">Ajouter une licence</a>
    </div>

    <form method="GET" class="filtres">
        <select name="filiere_id" onchange="this.form.submit()" aria-label="Filtrer par filière">
            <option value="">Toutes les filières</option>
            @foreach ($filieres as $f)
                <option value="{{ $f->id }}" @selected(request('filiere_id') == $f->id)>{{ $f->code }} · {{ $f->libelle }}</option>
            @endforeach
        </select>
    </form>

    <div class="carte">
        <div class="tableau-conteneur">
            <table class="tableau">
                <thead>
                <tr><th>Licence</th><th>Filière</th><th>Année</th><th>Délégué</th><th class="num">Comptes</th><th class="num">Cahiers</th><th></th></tr>
                </thead>
                <tbody>
                @forelse ($classes as $c)
                    <tr>
                        <td><span class="cahier-classe" style="margin:0">{{ $c->libelle }}</span></td>
                        <td>{{ $c->filiere->libelle }}</td>
                        <td>{{ $c->annee_academique }}</td>
                        <td>{{ $c->delegue?->name ?? '—' }}</td>
                        <td class="num">{{ $c->membres_count }}</td>
                        <td class="num"><a href="{{ route('cahiers.index', ['classe_id' => $c->id]) }}">{{ $c->cahiers_count }}</a></td>
                        <td class="actions">
                            <a href="{{ route('admin.cahiers.create', ['classe_id' => $c->id]) }}" class="btn btn-secondaire btn-petit">+ Cahier</a>
                            <a href="{{ route('admin.classes.edit', $c) }}" class="btn btn-secondaire btn-petit">Modifier</a>
                            <form method="POST" action="{{ route('admin.classes.destroy', $c) }}" onsubmit="return confirm('Supprimer la classe ' + @js($c->libelle) + ' ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-petit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="vide">Aucune licence.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $classes->links() }}
    </div>
@endsection
