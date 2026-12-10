<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Cahier de texte · {{ $cahier->matiere->libelle }}</title>
    <style>
        @page { margin: 22mm 16mm 18mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #111; }
        h1 { font-size: 24px; text-align: center; letter-spacing: 2px; border: 2px solid #111; padding: 10px; margin: 30px 60px 26px; }
        .entete { text-align: center; font-size: 11px; color: #333; }
        .entete strong { font-size: 14px; color: #1c2754; }
        .garde td { padding: 7px 4px; font-size: 12px; }
        .garde td.lib { font-weight: bold; width: 46%; text-transform: uppercase; }
        .garde td.val { border-bottom: 1px dotted #555; }
        table { width: 100%; border-collapse: collapse; }
        .vol th, .vol td { border: 1px solid #111; padding: 7px; text-align: center; font-size: 12px; }
        .vol td:first-child { text-align: left; font-weight: bold; }
        .page { page-break-before: always; }
        .cadre { border: 1px solid #111; padding: 8px 10px; margin-bottom: 10px; }
        .titre-section { text-align: center; font-weight: bold; text-decoration: underline; margin: 6px 0; }
        .contenu { min-height: 230px; line-height: 1.6; white-space: pre-line; border-bottom: 1px dotted #777; padding-bottom: 8px; }
        .sig td { width: 33%; vertical-align: top; padding: 6px 4px; font-size: 10px; }
        .sig .t { font-weight: bold; text-decoration: underline; }
        .bas td { border: 1px solid #111; padding: 7px; vertical-align: top; }
        .petit { font-size: 9px; color: #444; }
        .pied { position: fixed; bottom: -10mm; left: 0; right: 0; text-align: center; font-size: 8.5px; color: #666; }
    </style>
</head>
<body>
<div class="pied">Cahier de texte numérique · UTM · généré le {{ now()->format('d/m/Y à H:i') }}</div>

{{-- ================= Page de garde ================= --}}
<div class="entete">
    <strong>UNIVERSITÉ DE TECHNOLOGIES ET DE MANAGEMENT</strong><br>
    Année académique {{ $cahier->classe->annee_academique }}
</div>

<h1>CAHIER DE TEXTE</h1>

<table class="garde">
    <tr><td class="lib">Filière :</td><td class="val">{{ $cahier->classe->filiere->libelle }} ({{ $cahier->classe->filiere->code }})</td></tr>
    <tr><td class="lib">Niveau :</td><td class="val">{{ $cahier->classe->niveau_libelle }}</td></tr>
    <tr><td class="lib">Module :</td><td class="val">{{ $cahier->matiere->libelle }}</td></tr>
    <tr><td class="lib">Nom et prénom(s) de l'enseignant :</td><td class="val">{{ $cahier->enseignant->name }}</td></tr>
    <tr><td class="lib">N° de tél :</td><td class="val">{{ $cahier->enseignant->telephone }}</td></tr>
    <tr><td class="lib">Email :</td><td class="val">{{ $cahier->enseignant->email }}</td></tr>
    <tr><td class="lib">Numéro d'autorisation d'enseigner :</td><td class="val">{{ $cahier->enseignant->numero_autorisation }}</td></tr>
    <tr><td class="lib">Dernier diplôme :</td><td class="val">{{ $cahier->enseignant->dernier_diplome }}</td></tr>
    <tr><td class="lib">Nom et prénom(s) du délégué de classe :</td><td class="val">{{ $delegue?->name }}</td></tr>
    <tr><td class="lib">Contact :</td><td class="val">{{ $delegue?->telephone ?: $delegue?->email }}</td></tr>
</table>

<br><br>
<table class="vol">
    <tr><th></th><th>CT</th><th>TD</th><th>TP</th><th>VHT</th></tr>
    <tr>
        <td>Volume horaire prévu</td>
        <td>{{ $cahier->vh_ct }}</td><td>{{ $cahier->vh_td }}</td><td>{{ $cahier->vh_tp }}</td><td>{{ $cahier->vhtPrevu() }}</td>
    </tr>
    <tr>
        <td>Volume horaire exécuté</td>
        <td>{{ \App\Support\Format::nombre($execute['ct']) }}</td>
        <td>{{ \App\Support\Format::nombre($execute['td']) }}</td>
        <td>{{ \App\Support\Format::nombre($execute['tp']) }}</td>
        <td>{{ \App\Support\Format::nombre($execute['total']) }}</td>
    </tr>
</table>
<p class="petit">Volume exécuté calculé à partir des {{ $seances->count() }} séance(s) signée(s) par l'enseignant.</p>

{{-- ================= Une page par séance ================= --}}
@php($cumul = 0)
@foreach ($seances as $s)
    @php($cumul += $s->totalTypes())
    <div class="page">
        <div class="cadre">
            <table>
                <tr>
                    <td><strong>N° de séance de cours :</strong> {{ $s->numero }}</td>
                    <td style="text-align:right"><strong>Date :</strong> {{ $s->date->format('d/m/Y') }}</td>
                </tr>
            </table>
            <div class="titre-section">Observations de l'Enseignant</div>
            <div><em>Sur l'assiduité des étudiants :</em> {{ $s->obs_assiduite }}</div>
            <div style="margin-top:4px"><em>Sur la discipline et la participation des étudiants au cours :</em> {{ $s->obs_discipline }}</div>
        </div>

        <div class="titre-section">Contenu de la séance</div>
        <div class="contenu">{{ $s->contenu }}</div>

        <table style="margin-top:8px">
            <tr>
                <td><strong>Heure de début du cours :</strong> {{ substr($s->heure_debut, 0, 5) }}</td>
                <td><strong>Heure de fin du cours :</strong> {{ substr($s->heure_fin, 0, 5) }}</td>
                <td style="text-align:right"><strong>Total des heures :</strong> {{ \App\Support\Format::heures($s->totalHeures()) }}</td>
            </tr>
        </table>

        <table class="sig" style="margin-top:10px">
            <tr>
                <td>
                    <div class="t">Signature de l'Enseignant</div>
                    {{ $cahier->enseignant->name }}<br>
                    <span class="petit">{{ $s->soumise_le?->format('d/m/Y H:i') }}</span>
                </td>
                <td>
                    <div class="t">Signature et observations du Responsable Pédagogique</div>
                    @if ($s->validee_le)
                        {{ $s->validateur?->name }}<br>
                        <span class="petit">{{ $s->validee_le->format('d/m/Y H:i') }}</span>
                        @if ($s->observation_rp)<br><em>{{ $s->observation_rp }}</em>@endif
                    @else
                        <span class="petit">En attente</span>
                    @endif
                </td>
                <td>
                    <div class="t">Signature du Délégué de Classe</div>
                    @if ($s->confirmee_le)
                        {{ $s->confirmateur?->name }}<br>
                        <span class="petit">{{ $s->confirmee_le->format('d/m/Y H:i') }}</span>
                    @else
                        <span class="petit">En attente</span>
                    @endif
                </td>
            </tr>
        </table>

        <table class="bas" style="margin-top:12px">
            <tr>
                <td style="width:50%">
                    <strong>Volume horaire effectué :</strong><br>
                    CT : {{ \App\Support\Format::nombre($s->heures_ct) }} &nbsp; TD : {{ \App\Support\Format::nombre($s->heures_td) }} &nbsp; TP : {{ \App\Support\Format::nombre($s->heures_tp) }} Heures
                </td>
                <td rowspan="3">
                    <strong style="text-decoration:underline">Visa de l'Administration</strong><br><br>
                    @if ($s->visee_le)
                        {{ $s->viseur?->name }}<br>
                        <span class="petit">{{ $s->visee_le->format('d/m/Y H:i') }}</span>
                    @else
                        <span class="petit">En attente</span>
                    @endif
                </td>
            </tr>
            <tr><td><strong>Volume des heures cumulées :</strong> {{ \App\Support\Format::heures($cumul) }}</td></tr>
            <tr><td><strong>Volume des heures restantes :</strong> {{ \App\Support\Format::heures(max(0, $cahier->vhtPrevu() - $cumul)) }}</td></tr>
        </table>
    </div>
@endforeach
</body>
</html>
