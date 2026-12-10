@extends('layouts.app')

@section('titre', 'Utilisateurs')
@section('fil', 'Administration / Utilisateurs')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>Utilisateurs</h1>
            <p>Vous seul créez et supprimez les comptes : responsables pédagogiques, enseignants, délégués et étudiants.</p>
        </div>
        <a href="{{ route('admin.utilisateurs.create') }}" class="btn btn-principal">Créer un compte</a>
    </div>

    <form method="GET" class="filtres">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Nom, email ou téléphone…" aria-label="Rechercher">
        <select name="role" aria-label="Filtrer par rôle">
            <option value="">Tous les rôles</option>
            @foreach (\App\Models\User::ROLES as $cle => $libelle)
                <option value="{{ $cle }}" @selected(request('role') === $cle)>{{ $libelle }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondaire">Filtrer</button>
        @if (request()->hasAny(['q', 'role']))
            <a href="{{ route('admin.utilisateurs.index') }}" class="petit">Effacer</a>
        @endif
    </form>

    <div class="carte">
        <div class="tableau-conteneur">
            <table class="tableau">
                <thead><tr><th>Nom et prénom(s)</th><th>Email</th><th>Rôle</th><th>Licence</th><th>Téléphone</th><th></th></tr></thead>
                <tbody>
                @forelse ($utilisateurs as $u)
                    <tr>
                        <td class="gras">{{ $u->name }}</td>
                        <td>{{ $u->email ?: '—' }}</td>
                        <td><span class="badge badge-role">{{ $u->role_libelle }}</span></td>
                        <td>{{ $u->classe?->libelle ?? '—' }}</td>
                        <td class="nowrap">{{ $u->telephone ?: '—' }}</td>
                        <td class="actions">
                            <a href="{{ route('admin.utilisateurs.edit', $u) }}" class="btn btn-secondaire btn-petit">Modifier</a>
                            @unless ($u->isAdmin())
                                <form method="POST" action="{{ route('admin.utilisateurs.destroy', $u) }}" onsubmit="return confirm('Supprimer le compte de ' + @js($u->name) + ' ?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-petit">Supprimer</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="vide">Aucun compte trouvé.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $utilisateurs->links() }}
    </div>
@endsection
