@extends('layouts.app')

@php($u = auth()->user())
@section('titre', $u->hasRole('enseignant', 'delegue') ? 'Saisir et signer' : 'À signer')
@section('fil', $u->hasRole('enseignant', 'delegue') ? 'Saisir et signer' : 'Séances à signer')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>{{ $u->hasRole('enseignant', 'delegue') ? 'Saisir et signer' : 'Séances à signer' }}</h1>
            <p>
                @switch($u->role)
                    @case('enseignant') Brouillons à terminer (y compris ceux qui ont été renvoyés) et séances saisies par le délégué qui attendent votre signature. @break
                    @case('delegue') Brouillons à terminer (y compris ceux qui ont été renvoyés) et séances saisies par l'enseignant qui attendent votre signature. @break
                    @case('resp_pedagogique') Séances signées par l'enseignant et le délégué : ajoutez vos observations et validez. @break
                    @case('admin') Séances validées par le responsable pédagogique : apposez le visa. @break
                @endswitch
            </p>
        </div>
    </div>

    <div class="carte">
        @if ($seances->isEmpty())
            <div class="vide">
                <strong>Rien à traiter</strong>
                Aucune séance n'attend votre action.
            </div>
        @else
            <div class="tableau-conteneur">
                <table class="tableau">
                    <thead>
                    <tr>
                        <th>Classe</th>
                        <th>Module</th>
                        <th>N°</th>
                        <th>Date</th>
                        <th>Enseignant</th>
                        <th class="num">Heures</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($seances as $s)
                        <tr>
                            <td><span class="cahier-classe" style="margin:0">{{ $s->cahier->classe->libelle }}</span></td>
                            <td class="gras">{{ $s->cahier->matiere->libelle }}</td>
                            <td>{{ $s->numero }}</td>
                            <td class="nowrap">{{ $s->date->format('d/m/Y') }}</td>
                            <td>{{ $s->cahier->enseignant->name }}</td>
                            <td class="num">@heures($s->totalTypes())</td>
                            <td>
                                @include('partials.statut', ['seance' => $s])
                                @if ($s->motif_rejet && $s->estBrouillon())
                                    <div class="petit" style="color:var(--danger);margin-top:0.25rem">Renvoyée</div>
                                @endif
                            </td>
                            <td class="actions"><a href="{{ route('seances.show', $s) }}" class="btn btn-principal btn-petit">Ouvrir</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
