@extends('layouts.app')

@section('titre', 'Séance n° '.$seance->numero)
@section('fil')
    <a href="{{ route('cahiers.index') }}">Cahiers</a> /
    <a href="{{ route('cahiers.show', $cahier) }}">{{ $cahier->matiere->libelle }}</a> /
    Séance n° {{ $seance->numero }}
@endsection

@section('contenu')
    @php
        $etapes = [
            ['Saisie', 'Enseignant ou délégué'],
            ['1re signature', 'Enseignant ou délégué'],
            ['2e signature', 'L\'autre des deux'],
            ['Validée', 'Resp. pédagogique'],
            ['Visée', 'Administration'],
        ];
    @endphp

    <div class="titre-page">
        <div>
            <span class="cahier-classe">{{ $cahier->classe->libelle }}</span>
            <h1>{{ $cahier->matiere->libelle }}</h1>
            <p>Séance n° {{ $seance->numero }} · {{ ucfirst($seance->date->translatedFormat('l j F Y')) }} · {{ $cahier->enseignant->name }}</p>
        </div>
        <a href="{{ route('cahiers.show', $cahier) }}" class="btn btn-secondaire">Retour au cahier</a>
    </div>

    {{-- Frise du circuit de signatures --}}
    <div class="carte carte-corps mb">
        <ol class="circuit">
            @foreach ($etapes as $i => [$libelle, $qui])
                <li data-n="{{ $i + 1 }}" class="{{ $i <= $seance->etape ? 'fait' : ($i === $seance->etape + 1 ? 'encours' : '') }}">
                    {{ $libelle }}<small>{{ $qui }}</small>
                </li>
            @endforeach
        </ol>
    </div>

    @if ($seance->estBrouillon() && $seance->motif_rejet)
        <div class="message message-erreur">
            <strong>Renvoyée par {{ $seance->rejeteur?->name }} ({{ $seance->rejeteur?->role_libelle }}) :</strong> {{ $seance->motif_rejet }}
        </div>
    @endif

    <div class="grille grille-principale">
        {{-- ===== La page du cahier ===== --}}
        <article class="carte page-cahier">
            {{-- 1. Cadre du haut : n°, date, observations de l'enseignant --}}
            <div class="cadre">
                <div class="cadre-ligne">
                    <div class="champ-ligne">
                        <span class="etiquette">N° de séance de cours</span>
                        <strong class="numero-seance">{{ $seance->numero }}</strong>
                    </div>
                    <div class="champ-ligne">
                        <span class="etiquette">Date</span>
                        <strong class="numero-seance">{{ $seance->date->format('d/m/Y') }}</strong>
                    </div>
                    <div>@include('partials.statut', ['seance' => $seance])</div>
                </div>
                <div class="cadre-titre">Observations de l'Enseignant</div>
                @if ($voirObservations)
                    <div class="petit gras">Sur l'assiduité des étudiants</div>
                    <div class="texte-seance mb">{{ $seance->obs_assiduite ?: '—' }}</div>
                    <div class="petit gras">Sur la discipline et la participation des étudiants au cours</div>
                    <div class="texte-seance">{{ $seance->obs_discipline ?: '—' }}</div>
                @else
                    <p class="petit discret" style="margin:0;text-align:center">Réservées à l'équipe pédagogique.</p>
                @endif
            </div>

            {{-- 2. Contenu --}}
            <div class="page-bloc">
                <div class="cadre-titre">Contenu de la séance</div>
                <div class="texte-seance">{{ $seance->contenu }}</div>
            </div>

            {{-- 3. Horaires --}}
            <div class="page-bloc chiffres">
                <div class="chiffre"><span>Heure de début du cours</span><strong>{{ substr($seance->heure_debut, 0, 5) }}</strong></div>
                <div class="chiffre"><span>Heure de fin du cours</span><strong>{{ substr($seance->heure_fin, 0, 5) }}</strong></div>
                <div class="chiffre"><span>Total des heures</span><strong>@heures($seance->totalHeures())</strong></div>
            </div>

            {{-- 4. Signatures (même ordre que le papier) --}}
            <div class="page-bloc signatures-papier">
                <div class="{{ $seance->soumise_le ? 'signee' : '' }}">
                    <strong>Signature de l'Enseignant</strong>
                    <span>{{ $seance->soumise_le ? $cahier->enseignant->name.' · '.$seance->soumise_le->format('d/m/Y à H:i') : 'En attente' }}</span>
                </div>
                <div class="{{ $seance->validee_le ? 'signee' : '' }}">
                    <strong>Signature et observations du Responsable Pédagogique</strong>
                    <span>{{ $seance->validee_le ? $seance->validateur?->name.' · '.$seance->validee_le->format('d/m/Y à H:i') : 'En attente' }}</span>
                    @if ($seance->observation_rp && $voirObservations)
                        <span style="color:var(--texte)">« {{ $seance->observation_rp }} »</span>
                    @endif
                </div>
                <div class="{{ $seance->confirmee_le ? 'signee' : '' }}">
                    <strong>Signature du Délégué de Classe</strong>
                    <span>{{ $seance->confirmee_le ? $seance->confirmateur?->name.' · '.$seance->confirmee_le->format('d/m/Y à H:i') : 'En attente' }}</span>
                </div>
            </div>

            {{-- 5. Cadre du bas : volumes et visa --}}
            <div class="cadre cadre-bas" style="margin-bottom:0">
                <div class="cadre-volumes">
                    <div class="cadre-case">
                        <span class="etiquette">Volume horaire effectué</span>
                        CT : <strong>@heures($seance->heures_ct)</strong> ·
                        TD : <strong>@heures($seance->heures_td)</strong> ·
                        TP : <strong>@heures($seance->heures_tp)</strong>
                    </div>
                    <div class="cadre-case cadre-case-ligne"><span>Volume des heures cumulées</span><strong>@heures($seance->heuresCumulees())</strong></div>
                    <div class="cadre-case cadre-case-ligne"><span>Volume des heures restantes</span><strong>@heures($seance->heuresRestantes())</strong></div>
                </div>
                <div class="cadre-visa {{ $seance->visee_le ? 'signee' : '' }}">
                    <strong>Visa de l'Administration</strong>
                    <span>{{ $seance->visee_le ? $seance->viseur?->name.' · '.$seance->visee_le->format('d/m/Y à H:i') : 'En attente' }}</span>
                </div>
            </div>
            @if ($seance->estBrouillon())
                <p class="petit discret" style="margin:0.5rem 0 0">Cumul calculé comme si la séance était signée.</p>
            @endif
        </article>

        {{-- ===== Ce que l'utilisateur peut faire ===== --}}
        <aside>
            @canany(['update', 'confirmer', 'valider', 'viser'], $seance)
                <div class="carte panneau-action">
                    <div class="carte-tete">
                        <div>
                            <h2>Votre action</h2>
                            <p>
                                @can('update', $seance) Relisez puis signez la séance. @endcan
                                @can('confirmer', $seance) Relisez la séance : si elle correspond au cours, ajoutez votre signature. @endcan
                                @can('valider', $seance) Ajoutez vos observations puis validez. @endcan
                                @can('viser', $seance) Apposez le visa de l'administration. @endcan
                            </p>
                        </div>
                    </div>
                    <div class="carte-corps">
                        @can('update', $seance)
                            <form method="POST" action="{{ route('seances.soumettre', $seance) }}" class="mb"
                                  onsubmit="return confirm('Signer la séance ? Elle sera envoyée pour la deuxième signature.')">
                                @csrf
                                <button class="btn btn-principal btn-bloc">Signer la séance</button>
                            </form>
                            <div class="groupe-btn">
                                <a href="{{ route('seances.edit', $seance) }}" class="btn btn-secondaire">Modifier</a>
                                <form method="POST" action="{{ route('seances.destroy', $seance) }}"
                                      onsubmit="return confirm('Supprimer ce brouillon ?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger">Supprimer</button>
                                </form>
                            </div>
                        @endcan

                        @can('confirmer', $seance)
                            <form method="POST" action="{{ route('seances.confirmer', $seance) }}">
                                @csrf
                                <button class="btn btn-succes btn-bloc">Ajouter ma signature</button>
                            </form>
                        @endcan

                        @can('valider', $seance)
                            <form method="POST" action="{{ route('seances.valider', $seance) }}">
                                @csrf
                                <div class="champ">
                                    <label for="observation_rp">Observations du responsable pédagogique</label>
                                    <textarea name="observation_rp" id="observation_rp" rows="3" placeholder="Facultatif">{{ old('observation_rp') }}</textarea>
                                </div>
                                <button class="btn btn-succes btn-bloc">Valider (signature)</button>
                            </form>
                        @endcan

                        @can('viser', $seance)
                            <form method="POST" action="{{ route('seances.viser', $seance) }}">
                                @csrf
                                <button class="btn btn-succes btn-bloc">Apposer le visa</button>
                            </form>
                        @endcan

                        @can('rejeter', $seance)
                            <details class="rejet" @if($errors->has('motif_rejet')) open @endif>
                                <summary>Renvoyer au brouillon</summary>
                                <form method="POST" action="{{ route('seances.rejeter', $seance) }}">
                                    @csrf
                                    <div class="champ @error('motif_rejet') invalide @enderror">
                                        <label for="motif_rejet">Motif du renvoi <span class="obligatoire">*</span></label>
                                        <textarea name="motif_rejet" id="motif_rejet" rows="3" required placeholder="Ex. l'heure de fin ne correspond pas, le cours a fini à 11 h">{{ old('motif_rejet') }}</textarea>
                                    </div>
                                    <button class="btn btn-danger btn-bloc">Renvoyer</button>
                                </form>
                            </details>
                        @endcan
                    </div>
                </div>
            @else
                <div class="carte carte-corps">
                    <h2>Où en est la séance ?</h2>
                    <p class="discret petit" style="margin-bottom:0">
                        @switch($seance->statut)
                            @case('brouillon') Brouillon : pas encore signé par l'enseignant ni par le délégué. @break
                            @case('soumise') En attente de la signature de {{ $seance->signatureAttendue() }}. @break
                            @case('confirmee') Signée par l'enseignant et le délégué. En attente de la validation du responsable pédagogique. @break
                            @case('validee') En attente du visa de l'administration. @break
                            @default Circuit terminé : la séance a reçu toutes les signatures.
                        @endswitch
                    </p>
                </div>
            @endcanany
        </aside>
    </div>
@endsection
