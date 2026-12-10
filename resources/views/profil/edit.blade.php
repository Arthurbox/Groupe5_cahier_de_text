@extends('layouts.app')

@section('titre', 'Mon profil')
@section('fil', 'Mon profil')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>Mon profil</h1>
            <p>Vos informations sont gérées par l'administration. Vous pouvez changer votre mot de passe.</p>
        </div>
    </div>

    <div class="grille grille-2">
        <div class="carte">
            <div class="carte-tete"><h2>Informations</h2></div>
            <div class="carte-corps">
                <table class="tableau">
                    <tr><td class="discret">Nom et prénom(s)</td><td class="gras">{{ $user->name }}</td></tr>
                    <tr><td class="discret">Email</td><td>{{ $user->email ?: '—' }}</td></tr>
                    <tr><td class="discret">Rôle</td><td>{{ $user->role_libelle }}</td></tr>
                    <tr><td class="discret">Téléphone</td><td>{{ $user->telephone ?: '—' }}</td></tr>
                    @if ($user->classe)
                        <tr><td class="discret">Licence</td><td>{{ $user->classe->libelle }} ({{ $user->classe->annee_academique }})</td></tr>
                    @endif
                    @if ($user->isEnseignant())
                        <tr><td class="discret">N° d'autorisation d'enseigner</td><td>{{ $user->numero_autorisation ?: '—' }}</td></tr>
                        <tr><td class="discret">Dernier diplôme</td><td>{{ $user->dernier_diplome ?: '—' }}</td></tr>
                    @endif
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('profil.mot-de-passe') }}" class="carte">
            @csrf @method('PUT')
            <div class="carte-tete"><h2>Changer le mot de passe</h2></div>
            <div class="carte-corps">
                <div class="champ @error('mot_de_passe_actuel') invalide @enderror">
                    <label for="mot_de_passe_actuel">Mot de passe actuel</label>
                    <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" required autocomplete="current-password">
                </div>
                <div class="champ @error('password') invalide @enderror">
                    <label for="password">Nouveau mot de passe</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password">
                    <div class="aide">8 caractères au minimum.</div>
                </div>
                <div class="champ">
                    <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                </div>
                <button class="btn btn-principal">Enregistrer</button>
            </div>
        </form>
    </div>
@endsection
