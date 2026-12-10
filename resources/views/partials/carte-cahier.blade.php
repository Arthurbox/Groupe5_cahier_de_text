@php($exec = $cahier->volumeExecute())
@php($pct = $cahier->progression())
<a href="{{ route('cahiers.show', $cahier) }}" class="carte cahier">
    <span class="cahier-classe">{{ $cahier->classe->libelle }}</span>
    <h3>{{ $cahier->matiere->libelle }}</h3>
    <div class="discret">{{ $cahier->enseignant->name }}</div>
    <div class="progression {{ $pct >= 100 ? 'termine' : '' }}"><div style="width: {{ $pct }}%"></div></div>
    <div class="cahier-chiffres">
        <span>@heures($exec['total']) sur @heures($cahier->vhtPrevu())</span>
        <span>{{ $pct }} %</span>
    </div>
</a>
