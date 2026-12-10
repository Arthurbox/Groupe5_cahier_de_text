<?php

namespace App\Http\Requests;

use App\Models\Cahier;
use App\Models\Seance;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validation du formulaire de séance (création et modification).
 * Règle métier : CT + TD + TP doit être égal à la durée entre l'heure de début et l'heure de fin.
 */
class SeanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // les droits sont vérifiés par SeancePolicy dans le contrôleur
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'before_or_equal:today'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
            'heures_ct' => ['nullable', 'numeric', 'min:0', 'max:12'],
            'heures_td' => ['nullable', 'numeric', 'min:0', 'max:12'],
            'heures_tp' => ['nullable', 'numeric', 'min:0', 'max:12'],
            'contenu' => ['required', 'string', 'min:10'],
            'obs_assiduite' => ['nullable', 'string', 'max:2000'],
            'obs_discipline' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'heure_debut' => 'heure de début',
            'heure_fin' => 'heure de fin',
            'heures_ct' => 'heures de CT',
            'heures_td' => 'heures de TD',
            'heures_tp' => 'heures de TP',
            'contenu' => 'contenu de la séance',
            'obs_assiduite' => 'observation sur l\'assiduité',
            'obs_discipline' => 'observation sur la discipline',
        ];
    }

    /** Vérification supplémentaire après les règles de base */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $duree = Seance::dureeEntre($this->input('heure_debut'), $this->input('heure_fin'));
                $somme = (float) $this->input('heures_ct', 0)
                    + (float) $this->input('heures_td', 0)
                    + (float) $this->input('heures_tp', 0);

                if ($somme <= 0) {
                    $validator->errors()->add('heures_ct', 'Indiquez au moins un volume (CT, TD ou TP).');

                    return;
                }

                if (abs($somme - $duree) > 0.01) {
                    $validator->errors()->add(
                        'heures_ct',
                        "CT + TD + TP = {$somme} h, mais la séance dure {$duree} h (de {$this->input('heure_debut')} à {$this->input('heure_fin')}). Les deux doivent être égaux."
                    );

                    return;
                }

                $this->verifierVolumePrevu($validator);
                $this->verifierChevauchement($validator);
            },
        ];
    }

    /** Le cahier concerné : celui de l'adresse (création) ou celui de la séance (modification) */
    private function cahier(): Cahier
    {
        return $this->route('seance')?->cahier ?? $this->route('cahier');
    }

    /** La séance modifiée (null en création), pour l'exclure des vérifications */
    private function seanceId(): ?int
    {
        return $this->route('seance')?->id;
    }

    /**
     * Les heures saisies ne doivent pas dépasser le volume prévu de chaque type (CT, TD, TP).
     * Toutes les autres séances du cahier sont comptées, brouillons compris :
     * un brouillon finira lui aussi par être signé.
     */
    private function verifierVolumePrevu(Validator $validator): void
    {
        $cahier = $this->cahier();
        $disponible = $cahier->disponibleParType($this->seanceId());

        foreach (['ct' => 'CT', 'td' => 'TD', 'tp' => 'TP'] as $type => $libelle) {
            $saisi = (float) $this->input('heures_'.$type, 0);

            if ($saisi > 0 && $saisi - $disponible[$type] > 0.01) {
                $validator->errors()->add(
                    'heures_'.$type,
                    "Volume {$libelle} dépassé : {$libelle} prévu ".Format::heures($cahier->{'vh_'.$type})
                    .', il reste '.Format::heures($disponible[$type]).' à faire. Demandez à l\'administration d\'ajuster le volume prévu si besoin.'
                );
            }
        }
    }

    /**
     * Deux séances ne peuvent pas se chevaucher le même jour :
     * ni dans la même classe, ni pour le même enseignant.
     */
    private function verifierChevauchement(Validator $validator): void
    {
        $cahier = $this->cahier();
        $debut = $this->input('heure_debut');
        $fin = $this->input('heure_fin');

        $conflit = Seance::with(['cahier.matiere', 'cahier.classe.filiere'])
            ->whereDate('date', $this->input('date'))
            ->when($this->seanceId(), fn ($q, $id) => $q->where('id', '!=', $id))
            ->whereHas('cahier', fn ($q) => $q->where(fn ($q) => $q
                ->where('classe_id', $cahier->classe_id)
                ->orWhere('enseignant_id', $cahier->enseignant_id)))
            ->get()
            // Comparaison sur « HH:MM » : MySQL renvoie « 08:00:00 », SQLite « 08:00 »
            ->first(fn (Seance $s) => substr($s->heure_debut, 0, 5) < $fin && substr($s->heure_fin, 0, 5) > $debut);

        if ($conflit) {
            $validator->errors()->add(
                'heure_debut',
                'Cet horaire chevauche la séance n° '.$conflit->numero.' de '.$conflit->cahier->matiere->libelle
                .' ('.$conflit->cahier->classe->libelle.') de '.substr($conflit->heure_debut, 0, 5)
                .' à '.substr($conflit->heure_fin, 0, 5).' le même jour.'
            );
        }
    }

    /** Données prêtes à enregistrer (les volumes vides deviennent 0) */
    public function donnees(): array
    {
        $donnees = $this->validated();
        foreach (['heures_ct', 'heures_td', 'heures_tp'] as $champ) {
            $donnees[$champ] = (float) ($donnees[$champ] ?? 0);
        }

        return $donnees;
    }
}
