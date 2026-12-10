@extends('layouts.app')

@php
    $edition = $seance->exists;
@endphp
@section('titre', $edition ? 'Modifier la séance' : 'Nouvelle séance')
@section('fil')
    <a href="{{ route('cahiers.index') }}">Cahiers</a> /
    <a href="{{ route('cahiers.show', $cahier) }}">{{ $cahier->matiere->libelle }}</a> /
    {{ $edition ? 'Séance n° '.$seance->numero : 'Nouvelle séance' }}
@endsection

@section('contenu')
    <div class="titre-page">
        <div>
            <span class="cahier-classe">{{ $cahier->classe->libelle }}</span>
            <h1>{{ $edition ? 'Modifier la séance n° '.$seance->numero : 'Séance n° '.$seance->numero }}</h1>
            <p>{{ $cahier->matiere->libelle }} · restant avant cette séance : @heures($cahier->heuresRestantes())</p>
        </div>
    </div>

    @if ($edition && $seance->motif_rejet)
        <div class="message message-erreur">
            <strong>Séance renvoyée par {{ $seance->rejeteur?->name }} :</strong> {{ $seance->motif_rejet }}
        </div>
    @endif

    @php
        // Heures déjà faites avant cette séance (séances signées de numéro inférieur) : pour le cumul en direct
        $cumulAvant = (float) $cahier->seances()
            ->where('numero', '<', $seance->numero)
            ->where('statut', '!=', \App\Models\Seance::BROUILLON)
            ->get()->sum(fn ($s) => $s->totalTypes());
        $dispo = $cahier->disponibleParType($seance->id);
    @endphp

    {{-- Même présentation que la page du cahier papier de l'UTM --}}
    <form method="POST" action="{{ $edition ? route('seances.update', $seance) : route('seances.store', $cahier) }}"
          class="carte page-cahier formulaire" style="max-width:none" id="form-seance"
          data-cumul-avant="{{ $cumulAvant }}" data-vht="{{ $cahier->vhtPrevu() }}">
        @csrf
        @if ($edition) @method('PUT') @endif

        {{-- 1. Cadre du haut : n°, date, observations de l'enseignant --}}
        <div class="cadre">
            <div class="cadre-ligne">
                <div class="champ champ-ligne">
                    <span class="etiquette">N° de séance de cours</span>
                    <strong class="numero-seance">{{ $seance->numero }}</strong>
                </div>
                <div class="champ champ-ligne @error('date') invalide @enderror">
                    <label for="date">Date <span class="obligatoire">*</span></label>
                    <input type="date" id="date" name="date" value="{{ old('date', $seance->date?->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                </div>
            </div>
            <div class="cadre-titre">Observations de l'Enseignant</div>
            <div class="champ">
                <label for="obs_assiduite">Sur l'assiduité des étudiants</label>
                <textarea name="obs_assiduite" id="obs_assiduite" rows="2" class="lignes">{{ old('obs_assiduite', $seance->obs_assiduite) }}</textarea>
            </div>
            <div class="champ" style="margin-bottom:0">
                <label for="obs_discipline">Sur la discipline et la participation des étudiants au cours</label>
                <textarea name="obs_discipline" id="obs_discipline" rows="2" class="lignes">{{ old('obs_discipline', $seance->obs_discipline) }}</textarea>
            </div>
            <p class="petit discret" style="margin:0.5rem 0 0">Les observations ne sont pas visibles par les étudiants.</p>
        </div>

        {{-- 2. Contenu de la séance --}}
        <div class="page-bloc">
            <div class="cadre-titre">Contenu de la séance <span class="obligatoire">*</span></div>
            <div class="champ @error('contenu') invalide @enderror" style="margin-bottom:0">
                <textarea name="contenu" id="contenu" rows="12" class="lignes" required placeholder="Titre de la leçon, notions vues, exercices faits…">{{ old('contenu', $seance->contenu) }}</textarea>
            </div>
        </div>

        {{-- 3. Horaires --}}
        <div class="page-bloc">
            <div class="ligne-champs">
                <div class="champ @error('heure_debut') invalide @enderror">
                    <label for="heure_debut">Heure de début du cours <span class="obligatoire">*</span></label>
                    <input type="time" id="heure_debut" name="heure_debut" value="{{ old('heure_debut', $seance->heure_debut ? substr($seance->heure_debut, 0, 5) : '08:00') }}" required>
                </div>
                <div class="champ @error('heure_fin') invalide @enderror">
                    <label for="heure_fin">Heure de fin du cours <span class="obligatoire">*</span></label>
                    <input type="time" id="heure_fin" name="heure_fin" value="{{ old('heure_fin', $seance->heure_fin ? substr($seance->heure_fin, 0, 5) : '10:00') }}" required>
                </div>
                <div class="champ">
                    <span class="etiquette">Total des heures</span>
                    <div class="encadre valeur-calculee"><strong id="total-duree">—</strong></div>
                </div>
            </div>
        </div>

        {{-- 4. Signatures (apposées en ligne après l'enregistrement) --}}
        <div class="page-bloc signatures-papier">
            @php($moiEnseignant = auth()->user()->isEnseignant())
            <div><strong>Signature de l'Enseignant</strong><span>{{ $moiEnseignant ? 'Bouton « Enregistrer et signer » ci-dessous' : 'Après votre signature' }}</span></div>
            <div><strong>Signature et observations du Responsable Pédagogique</strong><span>Après les signatures de l'enseignant et du délégué</span></div>
            <div><strong>Signature du Délégué de Classe</strong><span>{{ $moiEnseignant ? 'Après votre signature' : 'Bouton « Enregistrer et signer » ci-dessous' }}</span></div>
        </div>

        {{-- 5. Cadre du bas : volumes et visa --}}
        <div class="cadre cadre-bas">
            <div class="cadre-volumes">
                <div class="cadre-case">
                    <span class="etiquette">Volume horaire effectué</span>
                    <div class="ligne-champs">
                        @foreach (['heures_ct' => 'CT', 'heures_td' => 'TD', 'heures_tp' => 'TP'] as $champ => $libelle)
                            <div class="champ @error($champ) invalide @enderror" style="margin-bottom:0">
                                <label for="{{ $champ }}">{{ $libelle }} (heures)</label>
                                <input type="number" id="{{ $champ }}" name="{{ $champ }}" step="0.25" min="0" max="12"
                                       value="{{ old($champ, $seance->{$champ} ? (float) $seance->{$champ} : '') }}" placeholder="0">
                            </div>
                        @endforeach
                    </div>
                    <p class="petit discret" style="margin:0.5rem 0 0">
                        Encore disponible : CT @heures($dispo['ct']) · TD @heures($dispo['td']) · TP @heures($dispo['tp'])
                    </p>
                    <div id="controle" class="encadre" style="margin-top:0.5rem">CT + TD + TP doit être égal au total des heures.</div>
                </div>
                <div class="cadre-case cadre-case-ligne">
                    <span>Volume des heures cumulées</span><strong id="cumulees">—</strong>
                </div>
                <div class="cadre-case cadre-case-ligne">
                    <span>Volume des heures restantes</span><strong id="restantes">—</strong>
                </div>
            </div>
            <div class="cadre-visa">
                <strong>Visa de l'Administration</strong>
                <span>Apposé en ligne à la fin du circuit</span>
            </div>
        </div>

        <div class="page-bloc groupe-btn" style="justify-content:space-between">
            <a href="{{ $edition ? route('seances.show', $seance) : route('cahiers.show', $cahier) }}" class="btn btn-secondaire">Annuler</a>
            <div class="groupe-btn">
                <button type="submit" name="action" value="brouillon" class="btn btn-secondaire">Enregistrer le brouillon</button>
                <button type="submit" name="action" value="soumettre" class="btn btn-principal"
                        onclick="return confirm('Signer la séance ? Elle sera envoyée pour la deuxième signature et ne pourra plus être modifiée, sauf si elle est renvoyée.')">
                    Enregistrer et signer
                </button>
            </div>
        </div>
    </form>
@endsection

@section('contenu')
    <div class="titre-page">
        <div>
            <span class="cahier-classe">{{ $cahier->classe->libelle }}</span>
            <h1>{{ $edition ? 'Modifier la séance n° '.$seance->numero : 'Séance n° '.$seance->numero }}</h1>
            <p>{{ $cahier->matiere->libelle }} · restant avant cette séance : @heures($cahier->heuresRestantes())</p>
        </div>
    </div>

    @if ($edition && $seance->motif_rejet)
        <div class="message message-erreur">
            <strong>Séance renvoyée par {{ $seance->rejeteur?->name }} :</strong> {{ $seance->motif_rejet }}
        </div>
    @endif

    <form method="POST" action="{{ $edition ? route('seances.update', $seance) : route('seances.store', $cahier) }}" class="carte feuille formulaire" style="max-width:none" id="form-seance">
        @csrf
        @if ($edition) @method('PUT') @endif

        <div class="feuille-section">
            <h3>Date et horaire</h3>
            <div class="ligne-champs">
                <div class="champ @error('date') invalide @enderror">
                    <label for="date">Date <span class="obligatoire">*</span></label>
                    <input type="date" id="date" name="date" value="{{ old('date', $seance->date?->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div class="champ @error('heure_debut') invalide @enderror">
                    <label for="heure_debut">Heure de début <span class="obligatoire">*</span></label>
                    <input type="time" id="heure_debut" name="heure_debut" value="{{ old('heure_debut', $seance->heure_debut ? substr($seance->heure_debut, 0, 5) : '08:00') }}" required>
                </div>
                <div class="champ @error('heure_fin') invalide @enderror">
                    <label for="heure_fin">Heure de fin <span class="obligatoire">*</span></label>
                    <input type="time" id="heure_fin" name="heure_fin" value="{{ old('heure_fin', $seance->heure_fin ? substr($seance->heure_fin, 0, 5) : '10:00') }}" required>
                </div>
                <div class="champ">
                    <span class="etiquette">Total des heures</span>
                    <div class="encadre" style="padding:0.5625rem 0.75rem"><strong id="total-duree">—</strong></div>
                </div>
            </div>
        </div>

        <div class="feuille-section">
            <h3>Volume horaire effectué</h3>
            <div class="ligne-champs">
                @foreach (['heures_ct' => 'CT (cours)', 'heures_td' => 'TD', 'heures_tp' => 'TP'] as $champ => $libelle)
                    <div class="champ @error($champ) invalide @enderror">
                        <label for="{{ $champ }}">{{ $libelle }}</label>
                        <input type="number" id="{{ $champ }}" name="{{ $champ }}" step="0.25" min="0" max="12"
                               value="{{ old($champ, $seance->{$champ} ? (float) $seance->{$champ} : '') }}" placeholder="0">
                    </div>
                @endforeach
            </div>
            @php($dispo = $cahier->disponibleParType($seance->id))
            <p class="petit discret">
                Encore disponible dans le volume prévu :
                CT @heures($dispo['ct']) · TD @heures($dispo['td']) · TP @heures($dispo['tp'])
            </p>
            <div id="controle" class="encadre">Une séance peut mélanger plusieurs types. CT + TD + TP doit être égal au total des heures.</div>
        </div>

        <div class="feuille-section">
            <h3>Contenu de la séance <span class="obligatoire">*</span></h3>
            <div class="champ @error('contenu') invalide @enderror" style="margin-bottom:0">
                <textarea name="contenu" id="contenu" rows="8" required placeholder="Titre de la leçon, notions vues, exercices faits…">{{ old('contenu', $seance->contenu) }}</textarea>
            </div>
        </div>

        <div class="feuille-section">
            <h3>Observations de l'enseignant</h3>
            <div class="grille grille-2">
                <div class="champ">
                    <label for="obs_assiduite">Sur l'assiduité des étudiants</label>
                    <textarea name="obs_assiduite" id="obs_assiduite" rows="3">{{ old('obs_assiduite', $seance->obs_assiduite) }}</textarea>
                </div>
                <div class="champ">
                    <label for="obs_discipline">Sur la discipline et la participation</label>
                    <textarea name="obs_discipline" id="obs_discipline" rows="3">{{ old('obs_discipline', $seance->obs_discipline) }}</textarea>
                </div>
            </div>
            <p class="petit discret" style="margin:0">Les observations ne sont pas visibles par les étudiants.</p>
        </div>

        <div class="feuille-section groupe-btn" style="justify-content:space-between">
            <a href="{{ $edition ? route('seances.show', $seance) : route('cahiers.show', $cahier) }}" class="btn btn-secondaire">Annuler</a>
            <div class="groupe-btn">
                <button type="submit" name="action" value="brouillon" class="btn btn-secondaire">Enregistrer le brouillon</button>
                <button type="submit" name="action" value="soumettre" class="btn btn-principal"
                        onclick="return confirm('Signer la séance ? Elle sera envoyée pour la deuxième signature et ne pourra plus être modifiée, sauf si elle est renvoyée.')">
                    Enregistrer et signer
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Calcul en direct : total des heures et contrôle CT + TD + TP
    (function () {
        const $ = (id) => document.getElementById(id);
        const enHeures = (t) => { if (!t) return null; const [h, m] = t.split(':').map(Number); return h + m / 60; };
        const format = (n) => (Math.round(n * 100) / 100).toString().replace('.', ',') + ' h';

        function maj() {
            const debut = enHeures($('heure_debut').value), fin = enHeures($('heure_fin').value);
            const duree = (debut !== null && fin !== null) ? fin - debut : null;
            $('total-duree').textContent = duree !== null && duree > 0 ? format(duree) : '—';

            const somme = ['heures_ct', 'heures_td', 'heures_tp']
                .reduce((s, id) => s + (parseFloat($(id).value) || 0), 0);

            // Heures cumulées = séances précédentes + celle-ci ; restantes = VHT prévu − cumulées
            const form = $('form-seance');
            const cumul = parseFloat(form.dataset.cumulAvant) + somme;
            $('cumulees').textContent = format(cumul);
            $('restantes').textContent = format(Math.max(0, parseFloat(form.dataset.vht) - cumul));
            const ctrl = $('controle');
            if (duree === null || duree <= 0) {
                ctrl.className = 'encadre ko';
                ctrl.textContent = 'L\'heure de fin doit être après l\'heure de début.';
            } else if (somme === 0) {
                ctrl.className = 'encadre';
                ctrl.textContent = 'Répartissez les ' + format(duree) + ' entre CT, TD et TP.';
            } else if (Math.abs(somme - duree) < 0.01) {
                ctrl.className = 'encadre ok';
                ctrl.textContent = 'CT + TD + TP = ' + format(somme) + ' : correspond au total des heures.';
            } else {
                ctrl.className = 'encadre ko';
                ctrl.textContent = 'CT + TD + TP = ' + format(somme) + ', mais la séance dure ' + format(duree) + '.';
            }
        }

        ['heure_debut', 'heure_fin', 'heures_ct', 'heures_td', 'heures_tp']
            .forEach((id) => $(id).addEventListener('input', maj));
        maj();
    })();
</script>
@endpush
