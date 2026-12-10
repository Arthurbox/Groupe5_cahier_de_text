@extends('layouts.app')

@section('titre', 'Notifications')
@section('fil', 'Notifications')

@section('contenu')
    <div class="titre-page">
        <div>
            <h1>Notifications</h1>
            <p>Vous êtes prévenu à chaque étape du circuit de signatures qui vous concerne.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.tout-lire') }}">
                @csrf
                <button class="btn btn-secondaire">Tout marquer comme lu</button>
            </form>
        @endif
    </div>

    <div class="carte">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.ouvrir', $n->id) }}" class="notif {{ $n->read_at ? 'lue' : 'non-lue' }}" style="color:inherit;text-decoration:none">
                <span class="point"></span>
                <div>
                    <p>{{ $n->data['message'] ?? '' }}</p>
                    <span class="petit discret">{{ $n->created_at->diffForHumans() }}</span>
                </div>
            </a>
        @empty
            <div class="vide"><strong>Aucune notification</strong>Vous n'avez reçu aucune notification pour le moment.</div>
        @endforelse

        {{ $notifications->links() }}
    </div>
@endsection
