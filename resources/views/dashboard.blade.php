@extends('layouts.app')

@section('titre', 'Tableau de bord')
@section('fil', 'Tableau de bord')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>Bonjour, {{ $user->name }}</h1>
            <p>{{ ucfirst(now()->translatedFormat('l j F Y')) }} · {{ $user->role_libelle }}@if($user->classe) de {{ $user->classe->libelle }}@endif</p>
        </div>
        @if ($user->isAdmin())
            <a href="{{ route('admin.cahiers.create') }}" class="btn btn-principal">Créer un cahier</a>
        @endif
    </div>

    {{-- Ce qui attend l'utilisateur --}}
    @if ($aTraiter > 0 && ! $user->isEtudiant())
        <div class="alerte-action mb">
            <div>
                <strong>
                    @if ($user->hasRole('enseignant', 'delegue'))
                        {{ $aTraiter }} séance(s) à terminer ou à signer
                    @else
                        {{ $aTraiter }} séance(s) attendent votre signature
                    @endif
                </strong>
                <p>
                    @switch($user->role)
                        @case('delegue') Terminez vos brouillons et signez les séances saisies par l'enseignant. @break
                        @case('resp_pedagogique') Ajoutez vos observations et validez. @break
                        @case('admin') Apposez le visa de l'administration. @break
                        @default Terminez vos brouillons et signez les séances saisies par le délégué.
                    @endswitch
                </p>
            </div>
            <a href="{{ route('seances.a-traiter') }}" class="btn btn-accent">Ouvrir la liste</a>
        </div>
    @endif

    {{-- Séances renvoyées à l'enseignant --}}
    @foreach ($rejetees as $s)
        <div class="message message-erreur">
            <strong>Séance n° {{ $s->numero }} de {{ $s->cahier->matiere->libelle }} renvoyée</strong>
            par {{ $s->rejeteur?->name ?? '—' }} : « {{ $s->motif_rejet }} »
            · <a href="{{ route('seances.edit', $s) }}">Corriger la séance</a>
        </div>
    @endforeach

    {{-- Premiers pas : l'application démarre vide, l'administration saisit tout --}}
    @if ($premiersPas)
        <div class="carte mb">
            <div class="carte-tete">
                <div>
                    <h2>Premiers pas</h2>
                    <p>Les filières de l'UTM sont déjà créées. Suivez ces étapes dans l'ordre.</p>
                </div>
            </div>
            <div class="carte-corps">
                <ol class="premiers-pas">
                    @foreach ($premiersPas as [$titre, $aide, $nombre, $lien])
                        <li class="{{ $nombre > 0 ? 'fait' : '' }}">
                            <div>
                                <strong>{{ $titre }}</strong>
                                <span class="petit discret">{{ $aide }}@if ($nombre > 0) · {{ $nombre }} déjà créé(e)s @endif</span>
                            </div>
                            <a href="{{ $lien }}" class="btn {{ $nombre > 0 ? 'btn-secondaire' : 'btn-principal' }} btn-petit">{{ $nombre > 0 ? 'Ajouter' : 'Commencer' }}</a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    @endif

    {{-- Chiffres de l'administration --}}
    @if ($stats)
        <div class="grille grille-stats mb">
            @foreach ($stats as $libelle => $valeur)
                <div class="carte stat"><strong>{{ $valeur }}</strong><span>{{ $libelle }}</span></div>
            @endforeach
        </div>
    @endif

    <div class="grille grille-principale mt">
        <section>
            <div class="titre-page" style="margin-bottom:0.875rem">
                <h2>{{ $user->isEnseignant() ? 'Mes cahiers' : ($user->hasRole('admin', 'resp_pedagogique') ? 'Cahiers les moins avancés' : 'Cahiers de la classe') }}</h2>
                <a href="{{ route('cahiers.index') }}" class="petit">Tout voir</a>
            </div>

            @if ($cahiers->isEmpty())
                <div class="carte vide">
                    <strong>Aucun cahier pour le moment</strong>
                    @if ($user->isAdmin())
                        Créez un cahier pour une licence et un module.
                    @else
                        L'administration n'a pas encore créé de cahier pour vous.
                    @endif
                </div>
            @else
                <div class="grille grille-2">
                    @foreach ($cahiers->take(6) as $cahier)
                        @include('partials.carte-cahier', ['cahier' => $cahier])
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="carte">
            <div class="carte-tete">
                <div>
                    <h2>Dernières séances</h2>
                    <p>Les plus récentes de vos cahiers</p>
                </div>
            </div>
            @forelse ($dernieres as $s)
                <a href="{{ route('seances.show', $s) }}" class="notif" style="color:inherit;text-decoration:none">
                    <div style="flex:1;min-width:0">
                        <div class="gras">{{ $s->cahier->matiere->libelle }}</div>
                        <div class="petit discret">N° {{ $s->numero }} · {{ $s->date->translatedFormat('j M Y') }} · {{ $s->cahier->classe->libelle }}</div>
                        <div class="mt-0" style="margin-top:0.375rem">@include('partials.statut', ['seance' => $s])</div>
                    </div>
                </a>
            @empty
                <div class="vide">Aucune séance enregistrée.</div>
            @endforelse
        </aside>
    </div>
@endsection
