<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · Cahier de texte UTM</title>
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
            <h1>Le cahier de texte de la classe, sans papier.</h1>
            <p>L'enseignant saisit la séance. Le délégué, le responsable pédagogique et l'administration la signent en ligne. Les heures cumulées et restantes se calculent seules.</p>
        </div>

        <p class="petit">Projet TP PHP · Laravel</p>
    </section>

    <section class="connexion-form">
        <div class="boite">
            <h2>Connexion</h2>
            <p class="discret mb">Entrez votre email ou votre numéro de téléphone, puis votre mot de passe.</p>

            @include('partials.messages')

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="champ @error('identifiant') invalide @enderror">
                    <label for="identifiant">Email ou téléphone</label>
                    <input id="identifiant" type="text" name="identifiant" value="{{ old('identifiant') }}" required autofocus autocomplete="username" placeholder="ex. nom@exemple.com ou 70 12 34 56">
                </div>
                <div class="champ">
                    <label for="password">Mot de passe</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                </div>
                <div class="champ">
                    <label class="case"><input type="checkbox" name="remember" value="1"> Rester connecté</label>
                </div>
                <button type="submit" class="btn btn-principal btn-bloc">Se connecter</button>
            </form>

            <p class="petit discret mt">Pas de compte ? Demandez-le à l'administration de l'UTM.</p>
        </div>
    </section>
</div>
</body>
</html>
