@extends('layouts.app')

@php($edition = $cahier->exists)
@section('titre', $edition ? 'Modifier le cahier' : 'Nouveau cahier')
@section('fil')
    <a href="{{ route('cahiers.index') }}">Cahiers</a> / {{ $edition ? $cahier->titre : 'Nouveau cahier' }}
@endsection

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>{{ $edition ? 'Modifier le cahier' : 'Nouveau cahier' }}</h1>
            <p>Remplit la page de garde : licence, module, enseignant, délégué de classe et volume horaire prévu.</p>
        </div>
    </div>

    <form method="POST" action="{{ $edition ? route('admin.cahiers.update', $cahier) : route('admin.cahiers.store') }}" class="carte carte-corps formulaire">
        @csrf
        @if ($edition) @method('PUT') @endif

        <div class="ligne-champs">
            <div class="champ @error('classe_id') invalide @enderror">
                <label for="classe_id">Filière / niveau <span class="obligatoire">*</span></label>
                <select id="classe_id" name="classe_id" required>
                    <option value="">Choisir…</option>
                    @foreach ($classes as $c)
                        <option value="{{ $c->id }}" @selected(old('classe_id', $cahier->classe_id) == $c->id)>{{ $c->libelle }} · {{ $c->annee_academique }}</option>
                    @endforeach
                </select>
                @if ($classes->isEmpty())
                    <div class="aide">Aucune licence : <a href="{{ route('admin.classes.create') }}">créez d'abord une licence</a>.</div>
                @endif
            </div>
            <div class="champ @error('matiere_id') invalide @enderror">
                <label for="matiere_id">Module <span class="obligatoire">*</span></label>
                <select id="matiere_id" name="matiere_id" required>
                    <option value="">Choisir…</option>
                    @foreach ($matieres as $m)
                        <option value="{{ $m->id }}" @selected(old('matiere_id', $cahier->matiere_id) == $m->id)>{{ $m->libelle }}</option>
                    @endforeach
                </select>
                <div class="aide"><a href="{{ route('admin.matieres.create') }}">Ajouter un module</a></div>
            </div>
        </div>

        <div class="ligne-champs">
            <div class="champ @error('enseignant_id') invalide @enderror">
                <label for="enseignant_id">Enseignant <span class="obligatoire">*</span></label>
                <select id="enseignant_id" name="enseignant_id" required>
                    <option value="">Choisir…</option>
                    @foreach ($enseignants as $e)
                        <option value="{{ $e->id }}" @selected(old('enseignant_id', $cahier->enseignant_id) == $e->id)>{{ $e->name }}</option>
                    @endforeach
                </select>
                @if ($enseignants->isEmpty())
                    <div class="aide">Aucun enseignant : <a href="{{ route('admin.utilisateurs.create') }}">créez d'abord un compte enseignant</a>.</div>
                @endif
            </div>

            {{-- Délégué : un étudiant de la licence choisie (la liste se met à jour avec la licence) --}}
            @php($delegueActuel = old('delegue_id', $etudiants->first(fn ($u) => $u->role === 'delegue' && $u->classe_id == $cahier->classe_id)?->id))
            <div class="champ @error('delegue_id') invalide @enderror">
                <label for="delegue_id">Délégué de classe</label>
                <select id="delegue_id" name="delegue_id">
                    <option value="">Aucun délégué</option>
                    @foreach ($etudiants as $et)
                        <option value="{{ $et->id }}" data-classe="{{ $et->classe_id }}" data-delegue="{{ $et->role === 'delegue' ? 1 : 0 }}"
                                @selected($delegueActuel == $et->id)>{{ $et->name }}{{ $et->role === 'delegue' ? ' (délégué actuel)' : '' }}</option>
                    @endforeach
                </select>
                <div class="aide">
                    Choisi parmi les étudiants de la licence ; il vaut pour tous les cahiers de cette licence.
                    <a id="lien-nouveau-delegue" href="{{ route('admin.utilisateurs.create', ['role' => 'delegue']) }}">Créer le compte du délégué</a>
                </div>
            </div>
        </div>

        <span class="etiquette">Volume horaire prévu (en heures)</span>
        <div class="ligne-champs">
            @foreach (['vh_ct' => 'CT', 'vh_td' => 'TD', 'vh_tp' => 'TP'] as $champ => $libelle)
                <div class="champ @error($champ) invalide @enderror">
                    <label for="{{ $champ }}">{{ $libelle }}</label>
                    <input type="number" id="{{ $champ }}" name="{{ $champ }}" min="0" max="500" value="{{ old($champ, $cahier->{$champ} ?? 0) }}" required>
                </div>
            @endforeach
            <div class="champ">
                <span class="etiquette">VHT</span>
                <div class="encadre" style="padding:0.5625rem 0.75rem"><strong id="vht">0 h</strong></div>
            </div>
        </div>

        <div class="groupe-btn" style="justify-content:space-between">
            <div class="groupe-btn">
                <button class="btn btn-principal">Enregistrer</button>
                <a href="{{ $edition ? route('cahiers.show', $cahier) : route('cahiers.index') }}" class="btn btn-secondaire">Annuler</a>
            </div>
        </div>
    </form>

    @if ($edition)
        <form method="POST" action="{{ route('admin.cahiers.destroy', $cahier) }}" class="mt" onsubmit="return confirm('Supprimer ce cahier ?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-petit">Supprimer ce cahier</button>
            <span class="petit discret">Possible seulement s'il ne contient aucune séance.</span>
        </form>
    @endif
@endsection

@push('scripts')
<script>
    // Délégué : n'afficher que les étudiants de la licence choisie
    (function () {
        const licence = document.getElementById('classe_id');
        const delegue = document.getElementById('delegue_id');
        const lien = document.getElementById('lien-nouveau-delegue');
        const lienBase = lien.href;
        const options = Array.from(delegue.options).slice(1);

        function filtrer(changement) {
            const id = licence.value;
            options.forEach((o) => { o.hidden = o.disabled = (o.dataset.classe !== id); });

            // Nouvelle licence choisie : proposer son délégué actuel, sinon « Aucun délégué »
            if (changement) {
                const actuel = options.find((o) => o.dataset.classe === id && o.dataset.delegue === '1');
                delegue.value = actuel ? actuel.value : '';
            }
            lien.href = lienBase + (id ? '&classe_id=' + encodeURIComponent(id) : '');
        }
        licence.addEventListener('change', () => filtrer(true));
        filtrer(false);
    })();

    (function () {
        const ids = ['vh_ct', 'vh_td', 'vh_tp'];
        function maj() {
            const total = ids.reduce((s, id) => s + (parseInt(document.getElementById(id).value) || 0), 0);
            document.getElementById('vht').textContent = total + ' h';
        }
        ids.forEach((id) => document.getElementById(id).addEventListener('input', maj));
        maj();
    })();
</script>
@endpush
