@if (session('succes'))
    <div class="message message-succes" role="status">{{ session('succes') }}</div>
@endif

@if (session('erreur'))
    <div class="message message-erreur" role="alert">{{ session('erreur') }}</div>
@endif

@if ($errors->any())
    <div class="message message-erreur" role="alert">
        <strong>Le formulaire contient des erreurs :</strong>
        <ul>
            @foreach ($errors->all() as $erreur)
                <li>{{ $erreur }}</li>
            @endforeach
        </ul>
    </div>
@endif
