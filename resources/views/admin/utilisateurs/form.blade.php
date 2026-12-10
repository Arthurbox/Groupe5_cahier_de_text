@extends('layouts.app')

@php($edition = $utilisateur->exists)
@section('titre', $edition ? 'Modifier le compte' : 'Nouveau compte')
@section('fil')
    Administration / <a href="{{ route('admin.utilisateurs.index') }}">Utilisateurs</a> / {{ $edition ? $utilisateur->name : 'Nouveau' }}
@endsection

@section('contenu')
    <div class="titre-page"><h1>{{ $edition ? 'Modifier le compte de '.$utilisateur->name : 'Nouveau compte' }}</h1></div>

    <form method="POST" action="{{ $edition ? route('admin.utilisateurs.update', $utilisateur) : route('admin.utilisateurs.store') }}" class="carte carte-corps formulaire">
        @csrf
        @if ($edition) @method('PUT') @endif

        <div class="champ @error('role') invalide @enderror">
            <label for="role">Rôle <span class="obligatoire">*</span></label>
            @if ($utilisateur->isAdmin())
                {{-- Le compte d'administration est unique : son rôle ne change pas --}}
                <input type="hidden" id="role" name="role" value="admin">
                <div class="encadre" style="padding:0.5625rem 0.75rem">Administration <span class="discret">(compte unique, rôle non modifiable)</span></div>
            @else
                <select id="role" name="role" required>
                    @foreach (\App\Models\User::rolesAttribuables() as $cle => $libelle)
                        <option value="{{ $cle }}" @selected(old('role', $utilisateur->role) === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            @endif
        </div>

        <div class="ligne-champs">
            <div class="champ @error('name') invalide @enderror">
                <label for="name">Nom et prénom(s) <span class="obligatoire">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $utilisateur->name) }}" required placeholder="Ex. SAWADOGO Issouf">
            </div>
            <div class="champ @error('telephone') invalide @enderror">
                <label for="telephone">Téléphone</label>
                <input type="text" id="telephone" name="telephone" value="{{ old('telephone', $utilisateur->telephone) }}" placeholder="+226 …">
            </div>
        </div>

        <div class="champ @error('email') invalide @enderror">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $utilisateur->email) }}">
            <div class="aide">Facultatif. Il faut au moins un email ou un téléphone : la personne se connecte avec l'un ou l'autre.</div>
        </div>

        <div class="champ @error('classe_id') invalide @enderror" data-pour="delegue etudiant">
            <label for="classe_id">Licence <span class="obligatoire">*</span></label>
            <select id="classe_id" name="classe_id">
                <option value="">Choisir…</option>
                @foreach ($classes as $c)
                    <option value="{{ $c->id }}" @selected(old('classe_id', $utilisateur->classe_id) == $c->id)>{{ $c->libelle }} · {{ $c->annee_academique }}</option>
                @endforeach
            </select>
            <div class="aide">Une licence (filière et niveau) n'a qu'un seul délégué.</div>
        </div>

        <div class="ligne-champs" data-pour="enseignant">
            <div class="champ @error('numero_autorisation') invalide @enderror">
                <label for="numero_autorisation">N° d'autorisation d'enseigner</label>
                <input type="text" id="numero_autorisation" name="numero_autorisation" value="{{ old('numero_autorisation', $utilisateur->numero_autorisation) }}">
            </div>
            <div class="champ @error('dernier_diplome') invalide @enderror">
                <label for="dernier_diplome">Dernier diplôme</label>
                <input type="text" id="dernier_diplome" name="dernier_diplome" value="{{ old('dernier_diplome', $utilisateur->dernier_diplome) }}">
            </div>
        </div>

        <div class="ligne-champs">
            <div class="champ @error('password') invalide @enderror">
                <label for="password">Mot de passe @unless($edition)<span class="obligatoire">*</span>@endunless</label>
                <input type="password" id="password" name="password" autocomplete="new-password" @unless($edition) required @endunless>
                <div class="aide">{{ $edition ? 'Laissez vide pour ne pas le changer.' : '8 caractères au minimum.' }}</div>
            </div>
            <div class="champ">
                <label for="password_confirmation">Confirmer le mot de passe</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
            </div>
        </div>

        <div class="groupe-btn">
            <button class="btn btn-principal">Enregistrer</button>
            <a href="{{ route('admin.utilisateurs.index') }}" class="btn btn-secondaire">Annuler</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Affiche seulement les champs utiles au rôle choisi
    (function () {
        const role = document.getElementById('role');
        function maj() {
            document.querySelectorAll('[data-pour]').forEach(function (bloc) {
                bloc.style.display = bloc.dataset.pour.split(' ').includes(role.value) ? '' : 'none';
            });
        }
        role.addEventListener('change', maj);
        maj();
    })();
</script>
@endpush
