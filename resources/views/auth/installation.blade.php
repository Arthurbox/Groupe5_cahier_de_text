<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Installation · Cahier de texte UTM</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@include('partials.zoom')
<div class="connexion">
    <section class="connexion-visuel">
        <div class="marque">
            <div class="marque-logo">UTM</div>
            <div class="marque-texte">
                <strong>Université de Technologies et de Management</strong>
                <span>Ouagadougou</span>
            </div>
        </div>

        <div>
            <h1>Première ouverture de l'application.</h1>
            <p>Créez le compte de l'administration. C'est le seul compte d'administration : il crée ensuite les classes, les modules, les cahiers et les comptes des enseignants, du responsable pédagogique, des délégués et des étudiants.</p>
        </div>

        <p class="petit">Projet TP PHP · Laravel</p>
    </section>

    <section class="connexion-form">
        <div class="boite">
            <h2>Compte d'administration</h2>
            <p class="discret mb">Cette page ne s'affiche qu'une fois.</p>

            @include('partials.messages')

            <form method="POST" action="{{ route('installation.store') }}">
                @csrf
                <div class="champ @error('name') invalide @enderror">
                    <label for="name">Nom et prénom(s) <span class="obligatoire">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                </div>
                <div class="champ @error('email') invalide @enderror">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email">
                    <div class="aide">Email ou téléphone : au moins l'un des deux, il servira à vous connecter.</div>
                </div>
                <div class="champ @error('telephone') invalide @enderror">
                    <label for="telephone">Téléphone</label>
                    <input id="telephone" type="text" name="telephone" value="{{ old('telephone') }}" placeholder="+226 …" autocomplete="tel">
                </div>
                <div class="champ @error('password') invalide @enderror">
                    <label for="password">Mot de passe <span class="obligatoire">*</span></label>
                    <input id="password" type="password" name="password" required autocomplete="new-password">
                    <div class="aide">8 caractères au minimum.</div>
                </div>
                <div class="champ">
                    <label for="password_confirmation">Confirmer le mot de passe <span class="obligatoire">*</span></label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-principal btn-bloc">Créer le compte</button>
            </form>
        </div>
    </section>
</div>
</body>
</html>
