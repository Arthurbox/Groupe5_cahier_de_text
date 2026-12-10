<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'Tableau de bord') · Cahier de texte UTM</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@include('partials.zoom')
@php($u = auth()->user())
<div class="app">
    {{-- ========== Barre latérale ========== --}}
    <aside class="barre">
        <div class="marque">
            <div class="marque-logo">UTM</div>
            <div class="marque-texte">
                <strong>Cahier de texte</strong>
                <span>Université de Technologies et de Management</span>
            </div>
        </div>

        <nav class="nav">
            <div class="nav-titre">Suivi</div>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'actif' : '' }}">Tableau de bord</a>
            <a href="{{ route('cahiers.index') }}" class="{{ request()->routeIs('cahiers.*', 'seances.show', 'seances.create', 'seances.edit') ? 'actif' : '' }}">
                {{ $u->isEtudiant() || $u->isDelegue() ? 'Cahiers de ma classe' : ($u->isEnseignant() ? 'Mes cahiers' : 'Cahiers') }}
            </a>
            @unless ($u->isEtudiant())
                @php($aTraiter = \App\Http\Controllers\SeanceController::requeteATraiter($u)->count())
                <a href="{{ route('seances.a-traiter') }}" class="{{ request()->routeIs('seances.a-traiter') ? 'actif' : '' }}">
                    <span>{{ $u->hasRole('enseignant', 'delegue') ? 'Saisir et signer' : 'À signer' }}</span>
                    @if ($aTraiter > 0)<span class="compteur">{{ $aTraiter }}</span>@endif
                </a>
            @endunless
            <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? 'actif' : '' }}">
                <span>Notifications</span>
                @if ($nonLues > 0)<span class="compteur">{{ $nonLues }}</span>@endif
            </a>

            @if ($u->isAdmin())
                <div class="nav-titre">Administration</div>
                <a href="{{ route('admin.utilisateurs.index') }}" class="{{ request()->routeIs('admin.utilisateurs.*') ? 'actif' : '' }}">Utilisateurs</a>
                <a href="{{ route('admin.filieres.index') }}" class="{{ request()->routeIs('admin.filieres.*') ? 'actif' : '' }}">Filières</a>
                <a href="{{ route('admin.classes.index') }}" class="{{ request()->routeIs('admin.classes.*') ? 'actif' : '' }}">Licences</a>
                <a href="{{ route('admin.matieres.index') }}" class="{{ request()->routeIs('admin.matieres.*') ? 'actif' : '' }}">Modules</a>
                <a href="{{ route('admin.cahiers.create') }}" class="{{ request()->routeIs('admin.cahiers.*') ? 'actif' : '' }}">Nouveau cahier</a>
            @endif

            <div class="nav-titre">Compte</div>
            <a href="{{ route('profil.edit') }}" class="{{ request()->routeIs('profil.*') ? 'actif' : '' }}">Mon profil</a>
        </nav>

        <div class="utilisateur">
            <div class="avatar">{{ $u->initiales }}</div>
            <div class="utilisateur-info">
                <strong>{{ $u->name }}</strong>
                <span>{{ $u->role_libelle }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Se déconnecter">Sortir</button>
            </form>
        </div>
    </aside>

    {{-- ========== Zone principale ========== --}}
    <div class="principal">
        <header class="entete">
            <div class="fil">@yield('fil', 'Cahier de texte numérique')</div>
            <div class="entete-actions">
                <span class="badge badge-role">{{ $u->role_libelle }}@if($u->classe) · {{ $u->classe->libelle }}@endif</span>
                <a href="{{ route('notifications.index') }}" class="cloche" title="Notifications">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    @if ($nonLues > 0)<span class="pastille">{{ $nonLues }}</span>@endif
                </a>
            </div>
        </header>

        <main class="contenu">
            @include('partials.messages')
            @yield('contenu')
        </main>

        <footer class="pied">
            Projet TP PHP (Laravel) · RAMDE Arthur Fayçal, KOANDA Mohamed Sani, NIKIEMA Cédric Alande · UTM {{ now()->year }}
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
