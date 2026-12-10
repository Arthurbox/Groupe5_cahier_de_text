@extends('layouts.app')

@section('titre', 'Cahiers')
@section('fil', 'Cahiers de texte')

@section('contenu')
    @php($u = auth()->user())
    <div class="titre-page">
        <div>
            <h1>{{ $u->isEnseignant() ? 'Mes cahiers' : ($u->classe ? 'Cahiers de '.$u->classe->libelle : 'Cahiers de texte') }}</h1>
            <p>Un cahier par module et par classe, avec le volume horaire prévu et exécuté.</p>
        </div>
        @if ($u->isAdmin())
            <a href="{{ route('admin.cahiers.create', ['classe_id' => request('classe_id')]) }}" class="btn btn-principal">Créer un cahier</a>
        @endif
    </div>

    @if ($classes->isNotEmpty())
        <form method="GET" class="filtres">
            <select name="classe_id" onchange="this.form.submit()" aria-label="Filtrer par classe">
                <option value="">Toutes les classes</option>
                @foreach ($classes as $c)
                    <option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->libelle }}</option>
                @endforeach
            </select>
            @if (request('classe_id'))
                <a href="{{ route('cahiers.index') }}" class="petit">Effacer le filtre</a>
            @endif
        </form>
    @endif

    @if ($cahiers->isEmpty())
        <div class="carte vide">
            <strong>Aucun cahier</strong>
            @if ($u->isAdmin())
                Commencez par créer un cahier (classe, module, enseignant, volume prévu).
            @elseif ($u->hasRole('delegue', 'etudiant') && ! $u->classe_id)
                Votre compte n'est rattaché à aucune classe. Contactez l'administration.
            @else
                Aucun cahier ne vous est encore attribué.
            @endif
        </div>
    @else
        <div class="carte">
            <div class="tableau-conteneur">
                <table class="tableau">
                    <thead>
                    <tr>
                        <th>Classe</th>
                        <th>Module</th>
                        <th>Enseignant</th>
                        <th class="num">Prévu</th>
                        <th class="num">Exécuté</th>
                        <th class="num">Restant</th>
                        <th style="width:10rem">Avancement</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($cahiers as $cahier)
                        @php($exec = $cahier->volumeExecute())
                        @php($pct = $cahier->progression())
                        <tr class="ligne-lien" onclick="window.location='{{ route('cahiers.show', $cahier) }}'">
                            <td><span class="cahier-classe" style="margin:0">{{ $cahier->classe->libelle }}</span></td>
                            <td>
                                <a href="{{ route('cahiers.show', $cahier) }}" class="gras">{{ $cahier->matiere->libelle }}</a>
                            </td>
                            <td>{{ $cahier->enseignant->name }}</td>
                            <td class="num">@heures($cahier->vhtPrevu())</td>
                            <td class="num">@heures($exec['total'])</td>
                            <td class="num">@heures($cahier->heuresRestantes())</td>
                            <td>
                                <div class="progression {{ $pct >= 100 ? 'termine' : '' }}" style="margin-top:0"><div style="width: {{ $pct }}%"></div></div>
                                <div class="petit discret">{{ $pct }} %</div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
