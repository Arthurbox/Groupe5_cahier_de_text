@extends('layouts.app')

@section('titre', $cahier->matiere->libelle)
@section('fil')
    <a href="{{ route('cahiers.index') }}">Cahiers</a> / {{ $cahier->classe->libelle }} / {{ $cahier->matiere->libelle }}
@endsection

@section('contenu')
    @php($u = auth()->user())
    <div class="titre-page">
        <div>
            <span class="cahier-classe">{{ $cahier->classe->libelle }} · {{ $cahier->classe->annee_academique }}</span>
            <h1>{{ $cahier->matiere->libelle }}</h1>
            <p>{{ $cahier->classe->filiere->libelle }}</p>
        </div>
        <div class="groupe-btn">
            @can('create', [\App\Models\Seance::class, $cahier])
                <a href="{{ route('seances.create', $cahier) }}" class="btn btn-principal">Nouvelle séance</a>
            @endcan
            @can('exporter', $cahier)
                <a href="{{ route('cahiers.pdf', $cahier) }}" class="btn btn-secondaire">Télécharger en PDF</a>
            @endcan
            @if ($u->isAdmin())
                <a href="{{ route('admin.cahiers.edit', $cahier) }}" class="btn btn-secondaire">Modifier</a>
            @endif
        </div>
    </div>

    <div class="grille grille-principale">
        {{-- ===== Liste des séances ===== --}}
        <section class="carte">
            <div class="carte-tete">
                <div>
                    <h2>Séances</h2>
                    <p>{{ $seances->count() }} séance(s) · cliquez sur une ligne pour l'ouvrir</p>
                </div>
            </div>

            @if ($seances->isEmpty())
                <div class="vide">
                    <strong>Aucune séance</strong>
                    @if ($cahier->estRedacteur($u)) Saisissez la première séance avec le bouton « Nouvelle séance ». @else Les séances sont saisies par l'enseignant du cahier ({{ $cahier->enseignant->name }}) ou par le délégué de la licence, chacun avec son propre compte. @endif
                </div>
            @else
                @php($cumul = 0)
                <div class="tableau-conteneur">
                    <table class="tableau">
                        <thead>
                        <tr>
                            <th>N°</th>
                            <th>Date et horaire</th>
                            <th style="min-width:15rem">Contenu</th>
                            <th class="num">Heures</th>
                            <th class="num">Cumul</th>
                            <th>Statut</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($seances as $s)
                            @php($cumul += $s->estBrouillon() ? 0 : $s->totalTypes())
                            <tr class="ligne-lien" onclick="window.location='{{ route('seances.show', $s) }}'">
                                <td class="gras">{{ $s->numero }}</td>
                                <td class="nowrap">
                                    {{ $s->date->translatedFormat('j M Y') }}
                                    <div class="petit discret">{{ substr($s->heure_debut, 0, 5) }} – {{ substr($s->heure_fin, 0, 5) }}</div>
                                </td>
                                <td><a href="{{ route('seances.show', $s) }}" style="color:inherit">{{ \Illuminate\Support\Str::limit($s->contenu, 70) }}</a></td>
                                <td class="num">@heures($s->totalTypes())</td>
                                <td class="num">{{ $s->estBrouillon() ? '—' : \App\Support\Format::heures($cumul) }}</td>
                                <td>@include('partials.statut', ['seance' => $s])</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- ===== Page de garde ===== --}}
        <aside class="grille" style="gap:1.125rem">
            <div class="carte">
                <div class="carte-tete"><h2>Volume horaire</h2></div>
                <div class="carte-corps">
                    <table class="volumes">
                        <tr><th></th><th>CT</th><th>TD</th><th>TP</th><th>VHT</th></tr>
                        <tr>
                            <td>Prévu</td>
                            <td>{{ $cahier->vh_ct }}</td><td>{{ $cahier->vh_td }}</td><td>{{ $cahier->vh_tp }}</td>
                            <td><strong>{{ $cahier->vhtPrevu() }}</strong></td>
                        </tr>
                        <tr>
                            <td>Exécuté</td>
                            <td>{{ \App\Support\Format::nombre($execute['ct']) }}</td>
                            <td>{{ \App\Support\Format::nombre($execute['td']) }}</td>
                            <td>{{ \App\Support\Format::nombre($execute['tp']) }}</td>
                            <td><strong>{{ \App\Support\Format::nombre($execute['total']) }}</strong></td>
                        </tr>
                    </table>
                    @php($pct = $cahier->progression())
                    <div class="progression {{ $pct >= 100 ? 'termine' : '' }}"><div style="width: {{ $pct }}%"></div></div>
                    <div class="cahier-chiffres">
                        <span>{{ $pct }} % exécuté</span>
                        <span>Restant : <strong>@heures($cahier->heuresRestantes())</strong></span>
                    </div>
                    <p class="petit discret" style="margin-bottom:0">Les brouillons ne sont pas comptés.</p>
                </div>
            </div>

            <div class="carte">
                <div class="carte-tete"><h2>Enseignant</h2></div>
                <div class="carte-corps">
                    <div class="gras">{{ $cahier->enseignant->name }}</div>
                    @if ($u->isPersonnel())
                        <div class="petit mt" style="margin-top:0.5rem;line-height:1.8">
                            <div>Tél : {{ $cahier->enseignant->telephone ?: '—' }}</div>
                            <div>Email : {{ $cahier->enseignant->email ?: '—' }}</div>
                            @if ($u->isAdmin() || (int) $u->id === (int) $cahier->enseignant_id)
                                <div>N° d'autorisation : {{ $cahier->enseignant->numero_autorisation ?: '—' }}</div>
                                <div>Dernier diplôme : {{ $cahier->enseignant->dernier_diplome ?: '—' }}</div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="carte">
                <div class="carte-tete"><h2>Délégué de classe</h2></div>
                <div class="carte-corps">
                    @if ($delegue)
                        <div class="gras">{{ $delegue->name }}</div>
                        @if ($u->isPersonnel())
                            <div class="petit discret">Contact : {{ $delegue->identifiant }}</div>
                        @endif
                    @else
                        <span class="discret">Aucun délégué enregistré pour cette classe.</span>
                    @endif
                </div>
            </div>
        </aside>
    </div>
@endsection
