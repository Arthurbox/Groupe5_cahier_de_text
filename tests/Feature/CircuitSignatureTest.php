<?php

namespace Tests\Feature;

use App\Models\Cahier;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\Seance;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vérifie le fonctionnement complet du cahier : saisie, calculs,
 * circuit de signatures, règles de saisie et droits d'accès.
 * Les données sont créées ici : l'application elle-même démarre vide (filières seulement).
 * Lancer : php artisan test
 */
class CircuitSignatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $rp;
    private User $enseignant;
    private User $enseignant2;
    private User $delegue;
    private User $etudiant;
    private Classe $classe;
    private Cahier $cahier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->classe = Classe::create([
            'filiere_id' => Filiere::where('code', 'GL')->value('id'),
            'niveau' => 'L2',
            'annee_academique' => '2026-2027',
        ]);

        $this->admin = User::factory()->create(['role' => User::ADMIN]);
        $this->rp = User::factory()->create(['role' => User::RESP_PEDAGOGIQUE]);
        $this->enseignant = User::factory()->create(['role' => User::ENSEIGNANT]);
        $this->enseignant2 = User::factory()->create(['role' => User::ENSEIGNANT]);
        $this->delegue = User::factory()->create(['role' => User::DELEGUE, 'classe_id' => $this->classe->id]);
        $this->etudiant = User::factory()->create(['role' => User::ETUDIANT, 'classe_id' => $this->classe->id]);

        $matiere = Matiere::create(['libelle' => 'Programmation web']);
        $this->cahier = Cahier::create([
            'classe_id' => $this->classe->id,
            'matiere_id' => $matiere->id,
            'enseignant_id' => $this->enseignant->id,
            'vh_ct' => 20, 'vh_td' => 15, 'vh_tp' => 10,   // VHT = 45 h
        ]);
    }

    /** Crée directement une séance (sans passer par le formulaire) */
    private function seance(int $numero, string $statut, array $champs = []): Seance
    {
        $seance = (new Seance)->forceFill($champs + [
            'date' => now()->subDays(30 - $numero)->format('Y-m-d'),
            'heure_debut' => '08:00',
            'heure_fin' => '11:00',
            'heures_ct' => 3,
            'contenu' => "Contenu de la séance {$numero}.",
        ]);
        $seance->cahier_id = $this->cahier->id;
        $seance->numero = $numero;
        $seance->statut = $statut;
        $seance->save();

        return $seance;
    }

    /** Données d'un formulaire de séance valide */
    private function formulaire(array $champs = []): array
    {
        return $champs + [
            'date' => now()->subDay()->format('Y-m-d'),
            'heure_debut' => '08:00',
            'heure_fin' => '11:00',
            'heures_ct' => 2,
            'heures_td' => 1,
            'contenu' => 'Séance de test : CT puis TD.',
        ];
    }

    /* ---------------- Données de départ ---------------- */

    public function test_chaque_role_voit_son_tableau_de_bord(): void
    {
        foreach ([$this->admin, $this->rp, $this->enseignant, $this->delegue, $this->etudiant] as $compte) {
            $this->actingAs($compte)->get(route('dashboard'))->assertOk();
        }
    }

    /* ---------------- Calculs ---------------- */

    public function test_les_heures_sont_calculees_automatiquement(): void
    {
        $this->seance(1, Seance::VISEE, ['heures_ct' => 3]);
        $this->seance(2, Seance::VALIDEE, ['heure_fin' => '12:00', 'heures_ct' => 2, 'heures_td' => 2]);
        $this->seance(3, Seance::SOUMISE, ['heures_ct' => 0, 'heures_tp' => 3]);
        $this->seance(4, Seance::BROUILLON, ['heures_ct' => 3]);  // brouillon : pas compté

        $cahier = $this->cahier->fresh()->load('seances');
        $this->assertEquals(10, $cahier->volumeExecute()['total']);
        $this->assertEquals(45, $cahier->vhtPrevu());
        $this->assertEquals(35, $cahier->heuresRestantes());

        $seance3 = $cahier->seances->firstWhere('numero', 3);
        $this->assertEquals(3, $seance3->totalHeures());
        $this->assertEquals(10, $seance3->heuresCumulees());   // 3 + 4 + 3
        $this->assertEquals(35, $seance3->heuresRestantes());  // 45 - 10
    }

    /* ---------------- Règles de saisie ---------------- */

    public function test_ct_td_tp_doit_egaler_la_duree(): void
    {
        $this->actingAs($this->enseignant)
            ->post(route('seances.store', $this->cahier), $this->formulaire(['heures_ct' => 2, 'heures_td' => 0]))
            ->assertSessionHasErrors('heures_ct');
    }

    public function test_le_volume_prevu_ne_peut_pas_etre_depasse(): void
    {
        // TP prévu : 10 h ; 9 h déjà saisies (dont un brouillon, compté aussi)
        $this->seance(1, Seance::VISEE, ['heure_fin' => '14:00', 'heures_ct' => 0, 'heures_tp' => 6]);
        $this->seance(2, Seance::BROUILLON, ['heures_ct' => 0, 'heures_tp' => 3]);

        // 3 h de TP alors qu'il en reste 1 : refusé
        $this->actingAs($this->enseignant)
            ->post(route('seances.store', $this->cahier), $this->formulaire([
                'date' => now()->subDays(2)->format('Y-m-d'),
                'heures_ct' => 0, 'heures_td' => 0, 'heures_tp' => 3,
            ]))
            ->assertSessionHasErrors('heures_tp');

        // 1 h de TP : accepté
        $this->actingAs($this->enseignant)
            ->post(route('seances.store', $this->cahier), $this->formulaire([
                'date' => now()->subDays(2)->format('Y-m-d'),
                'heure_fin' => '09:00', 'heures_ct' => 0, 'heures_td' => 0, 'heures_tp' => 1,
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_deux_seances_de_la_meme_classe_ne_se_chevauchent_pas(): void
    {
        $date = now()->subDay()->format('Y-m-d');
        $this->seance(1, Seance::SOUMISE, ['date' => $date, 'heure_debut' => '08:00', 'heure_fin' => '11:00']);

        // Autre module, autre enseignant, même classe, 10:00 à 12:00 : chevauche 08:00-11:00
        $autreCahier = Cahier::create([
            'classe_id' => $this->classe->id,
            'matiere_id' => Matiere::create(['libelle' => 'Anglais'])->id,
            'enseignant_id' => $this->enseignant2->id,
            'vh_ct' => 20, 'vh_td' => 0, 'vh_tp' => 0,
        ]);

        $this->actingAs($this->enseignant2)
            ->post(route('seances.store', $autreCahier), $this->formulaire([
                'date' => $date, 'heure_debut' => '10:00', 'heure_fin' => '12:00', 'heures_ct' => 2, 'heures_td' => 0,
            ]))
            ->assertSessionHasErrors('heure_debut');

        // Juste après (11:00 à 13:00) : accepté
        $this->actingAs($this->enseignant2)
            ->post(route('seances.store', $autreCahier), $this->formulaire([
                'date' => $date, 'heure_debut' => '11:00', 'heure_fin' => '13:00', 'heures_ct' => 2, 'heures_td' => 0,
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_supprimer_un_brouillon_renumerote_les_seances_suivantes(): void
    {
        $this->seance(1, Seance::VISEE);
        $brouillon = $this->seance(2, Seance::BROUILLON);
        $this->seance(3, Seance::SOUMISE);
        $this->seance(4, Seance::BROUILLON);

        $this->actingAs($this->enseignant)->delete(route('seances.destroy', $brouillon))->assertRedirect();

        $this->assertSame([1, 2, 3], $this->cahier->seances()->pluck('numero')->all());
        $this->assertSame(4, $this->cahier->prochainNumero());
    }

    /* ---------------- Circuit de signatures ---------------- */

    public function test_circuit_complet_de_signatures(): void
    {
        $this->seance(1, Seance::VISEE);

        // 1. L'enseignant saisit et signe (une séance qui mélange CT et TD)
        $this->actingAs($this->enseignant)
            ->post(route('seances.store', $this->cahier), $this->formulaire(['action' => 'soumettre']))
            ->assertRedirect();

        $seance = Seance::latest('id')->first();
        $this->assertSame(Seance::SOUMISE, $seance->statut);
        $this->assertSame(2, $seance->numero);

        // Le délégué est prévenu
        $this->assertCount(1, $this->delegue->unreadNotifications);

        // 2. Le délégué confirme
        $this->actingAs($this->delegue)->post(route('seances.confirmer', $seance))->assertRedirect();
        $this->assertSame(Seance::CONFIRMEE, $seance->fresh()->statut);

        // 3. Le responsable pédagogique valide avec une observation
        $this->actingAs($this->rp)->post(route('seances.valider', $seance), ['observation_rp' => 'RAS'])->assertRedirect();
        $this->assertSame(Seance::VALIDEE, $seance->fresh()->statut);
        $this->assertSame('RAS', $seance->fresh()->observation_rp);

        // 4. L'administration appose le visa
        $this->actingAs($this->admin)->post(route('seances.viser', $seance))->assertRedirect();
        $this->assertSame(Seance::VISEE, $seance->fresh()->statut);

        // Une séance visée ne peut plus être modifiée
        $this->actingAs($this->enseignant)->get(route('seances.edit', $seance))->assertForbidden();
    }

    public function test_le_delegue_peut_renvoyer_une_seance(): void
    {
        $seance = $this->seance(1, Seance::SOUMISE, ['soumise_le' => now()]);

        $this->actingAs($this->delegue)
            ->post(route('seances.rejeter', $seance), ['motif_rejet' => 'Le cours a fini à 11 h, pas à 12 h.'])
            ->assertRedirect();

        $seance->refresh();
        $this->assertSame(Seance::BROUILLON, $seance->statut);
        $this->assertNull($seance->soumise_le);
        $this->assertNotNull($seance->motif_rejet);
    }

    /* ---------------- Droits d'accès ---------------- */

    public function test_un_delegue_d_une_autre_classe_ne_peut_pas_confirmer(): void
    {
        $seance = $this->seance(1, Seance::SOUMISE);
        $autreClasse = Classe::create([
            'filiere_id' => Filiere::where('code', 'RT')->value('id'), 'niveau' => 'L1', 'annee_academique' => '2026-2027',
        ]);
        $intrus = User::factory()->create(['role' => User::DELEGUE, 'classe_id' => $autreClasse->id]);

        $this->actingAs($intrus)->post(route('seances.confirmer', $seance))->assertForbidden();
        $this->actingAs($intrus)->get(route('cahiers.show', $this->cahier))->assertForbidden();
    }

    public function test_un_enseignant_ne_peut_pas_saisir_dans_le_cahier_d_un_autre(): void
    {
        $this->actingAs($this->enseignant2)->get(route('seances.create', $this->cahier))->assertForbidden();
    }

    public function test_l_etudiant_ne_voit_ni_les_observations_ni_le_pdf(): void
    {
        $seance = $this->seance(1, Seance::VISEE, ['obs_assiduite' => 'Deux absents.']);

        $this->actingAs($this->etudiant)->get(route('seances.show', $seance))
            ->assertOk()
            ->assertDontSee('Sur l\'assiduité des étudiants')
            ->assertDontSee('Deux absents.');

        $this->actingAs($this->etudiant)->get(route('cahiers.pdf', $this->cahier))->assertForbidden();
    }

    public function test_seul_l_admin_accede_a_l_administration(): void
    {
        $this->actingAs($this->enseignant)->get(route('admin.utilisateurs.index'))->assertForbidden();
        $this->actingAs($this->enseignant)->post(route('admin.utilisateurs.store'), [])->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.utilisateurs.index'))->assertOk();
    }

    public function test_export_pdf(): void
    {
        $this->seance(1, Seance::VISEE);

        $this->actingAs($this->admin)
            ->get(route('cahiers.pdf', $this->cahier))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    /* ---------------- Gestion des comptes ---------------- */

    public function test_il_n_y_a_qu_un_seul_compte_d_administration(): void
    {
        // Impossible de créer un second admin
        $this->actingAs($this->admin)->post(route('admin.utilisateurs.store'), [
            'name' => 'Second admin', 'email' => 'second@utm.bf', 'role' => User::ADMIN,
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
        ])->assertSessionHasErrors('role');

        // Impossible de transformer un compte en admin
        $this->actingAs($this->admin)->put(route('admin.utilisateurs.update', $this->rp), [
            'name' => $this->rp->name, 'email' => $this->rp->email, 'role' => User::ADMIN,
        ])->assertSessionHasErrors('role');

        // L'admin ne peut ni perdre son rôle ni être supprimé
        $this->actingAs($this->admin)->put(route('admin.utilisateurs.update', $this->admin), [
            'name' => $this->admin->name, 'email' => $this->admin->email, 'role' => User::ENSEIGNANT,
        ])->assertSessionHasErrors('role');
        $this->actingAs($this->admin)->delete(route('admin.utilisateurs.destroy', $this->admin));

        $this->assertSame(1, User::where('role', User::ADMIN)->count());
    }

    public function test_l_admin_cree_et_supprime_les_comptes(): void
    {
        $this->actingAs($this->admin)->post(route('admin.utilisateurs.store'), [
            'name' => 'OUEDRAOGO Awa', 'email' => 'awa@utm.bf', 'role' => User::ENSEIGNANT,
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
        ])->assertSessionHasNoErrors();

        $compte = User::where('email', 'awa@utm.bf')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('admin.utilisateurs.destroy', $compte));
        $this->assertModelMissing($compte);
    }

    public function test_un_signataire_ne_peut_pas_etre_supprime(): void
    {
        $this->seance(1, Seance::CONFIRMEE, ['confirmee_par' => $this->delegue->id, 'confirmee_le' => now()]);

        $this->actingAs($this->admin)->delete(route('admin.utilisateurs.destroy', $this->delegue));
        $this->assertModelExists($this->delegue);
    }

    public function test_le_volume_prevu_ne_descend_pas_sous_les_heures_saisies(): void
    {
        $this->seance(1, Seance::VISEE, ['heure_fin' => '14:00', 'heures_ct' => 6]);

        $this->actingAs($this->admin)->put(route('admin.cahiers.update', $this->cahier), [
            'classe_id' => $this->cahier->classe_id, 'matiere_id' => $this->cahier->matiere_id,
            'enseignant_id' => $this->cahier->enseignant_id, 'vh_ct' => 4, 'vh_td' => 15, 'vh_tp' => 10,
        ])->assertSessionHasErrors('vh_ct');
    }

    /* ---------------- Email facultatif, connexion par téléphone ---------------- */

    public function test_l_email_est_facultatif_si_un_telephone_est_donne(): void
    {
        $licenceMi = Classe::create([
            'filiere_id' => Filiere::where('code', 'MI')->value('id'), 'niveau' => 'L1', 'annee_academique' => '2026-2027',
        ]);
        $compte = fn (array $champs) => $champs + [
            'name' => 'KINDA Lionel', 'role' => User::DELEGUE, 'classe_id' => $licenceMi->id,
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
        ];

        // Ni email ni téléphone : refusé
        $this->actingAs($this->admin)->post(route('admin.utilisateurs.store'), $compte([]))
            ->assertSessionHasErrors(['email', 'telephone']);

        // Téléphone seul : accepté, enregistré sans espaces
        $this->actingAs($this->admin)->post(route('admin.utilisateurs.store'), $compte(['telephone' => '+226 70 12 34 56']))
            ->assertSessionHasNoErrors();
        $lionel = User::where('name', 'KINDA Lionel')->firstOrFail();
        $this->assertNull($lionel->email);
        $this->assertSame('+22670123456', $lionel->telephone);

        // Le même numéro (écrit autrement) ne peut pas servir à un second compte
        $this->actingAs($this->admin)->post(route('admin.utilisateurs.store'), [
            'name' => 'Autre', 'role' => User::ENSEIGNANT, 'telephone' => '+22670-12-34-56',
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
        ])->assertSessionHasErrors('telephone');
    }

    public function test_connexion_par_email_ou_par_telephone(): void
    {
        auth()->logout();
        $compte = User::factory()->create(['role' => User::ETUDIANT, 'email' => null, 'telephone' => '70 11 22 33', 'classe_id' => $this->classe->id]);

        $this->post(route('login'), ['identifiant' => '70112233', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($compte);

        auth()->logout();
        $this->post(route('login'), ['identifiant' => $this->rp->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->rp);
    }

    public function test_un_identifiant_sans_chiffre_ni_arobase_est_refuse(): void
    {
        auth()->logout();
        // Compte sans téléphone : « abc » ne doit pas le trouver (telephone = null)
        $this->post(route('login'), ['identifiant' => 'abc', 'password' => 'password'])
            ->assertSessionHasErrors('identifiant');
        $this->assertGuest();
    }

    /* ---------------- Délégué choisi depuis le formulaire de cahier ---------------- */

    private function formulaireCahier(array $champs = []): array
    {
        return $champs + [
            'classe_id' => $this->cahier->classe_id, 'matiere_id' => $this->cahier->matiere_id,
            'enseignant_id' => $this->cahier->enseignant_id, 'vh_ct' => 20, 'vh_td' => 15, 'vh_tp' => 10,
        ];
    }

    public function test_l_admin_designe_le_delegue_depuis_le_cahier(): void
    {
        // L'étudiant devient délégué, l'ancien délégué redevient étudiant
        $this->actingAs($this->admin)
            ->put(route('admin.cahiers.update', $this->cahier), $this->formulaireCahier(['delegue_id' => $this->etudiant->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame(User::DELEGUE, $this->etudiant->fresh()->role);
        $this->assertSame(User::ETUDIANT, $this->delegue->fresh()->role);
        $this->assertSame($this->etudiant->id, $this->cahier->fresh()->delegue()->id);

        // « Aucun délégué »
        $this->actingAs($this->admin)
            ->put(route('admin.cahiers.update', $this->cahier), $this->formulaireCahier(['delegue_id' => '']))
            ->assertSessionHasNoErrors();
        $this->assertNull($this->cahier->fresh()->delegue());
    }

    public function test_le_delegue_doit_etre_un_etudiant_de_la_licence(): void
    {
        $autreLicence = Classe::create([
            'filiere_id' => Filiere::where('code', 'BTP')->value('id'), 'niveau' => 'L3', 'annee_academique' => '2026-2027',
        ]);
        $etranger = User::factory()->create(['role' => User::ETUDIANT, 'classe_id' => $autreLicence->id]);

        foreach ([$etranger, $this->enseignant2] as $intrus) {
            $this->actingAs($this->admin)
                ->put(route('admin.cahiers.update', $this->cahier), $this->formulaireCahier(['delegue_id' => $intrus->id]))
                ->assertSessionHasErrors('delegue_id');
        }
        $this->assertSame(User::DELEGUE, $this->delegue->fresh()->role);
    }

    public function test_le_formulaire_de_cahier_propose_le_delegue(): void
    {
        $this->actingAs($this->admin)->get(route('admin.cahiers.edit', $this->cahier))
            ->assertOk()
            ->assertSee('Délégué de classe')
            ->assertSee($this->delegue->name.' (délégué actuel)', false);
    }

    public function test_les_pages_de_seance_s_affichent_au_format_du_cahier_papier(): void
    {
        $seance = $this->seance(1, Seance::VISEE, ['obs_assiduite' => 'Deux absents.']);

        $this->actingAs($this->enseignant)->get(route('seances.create', $this->cahier))
            ->assertOk()
            ->assertSee('N° de séance de cours')
            ->assertSee('Heure de début du cours')
            ->assertSee('Volume des heures cumulées');

        $brouillon = $this->seance(2, Seance::BROUILLON);
        $this->actingAs($this->enseignant)->get(route('seances.edit', $brouillon))->assertOk();

        $this->actingAs($this->admin)->get(route('seances.show', $seance))
            ->assertOk()
            ->assertSee('Visa de l\'Administration', false)
            ->assertSee('Deux absents.');
    }

    /* ---------------- Le délégué a les mêmes droits que l'enseignant ---------------- */

    public function test_le_delegue_saisit_et_signe_puis_l_enseignant_signe(): void
    {
        // 1. Le délégué saisit et signe
        $this->actingAs($this->delegue)->get(route('seances.create', $this->cahier))->assertOk();
        $this->actingAs($this->delegue)
            ->post(route('seances.store', $this->cahier), $this->formulaire(['action' => 'soumettre']))
            ->assertRedirect();

        $seance = Seance::latest('id')->first();
        $this->assertSame(Seance::SOUMISE, $seance->statut);
        $this->assertTrue($seance->signeeParDelegue());
        $this->assertFalse($seance->signeeParEnseignant());
        $this->assertCount(1, $this->enseignant->unreadNotifications);   // l'enseignant est prévenu

        // Le délégué ne peut pas signer une deuxième fois
        $this->actingAs($this->delegue)->post(route('seances.confirmer', $seance))->assertForbidden();

        // 2. L'enseignant ajoute sa signature : la séance part au responsable pédagogique
        $this->actingAs($this->enseignant)->post(route('seances.confirmer', $seance))->assertRedirect();
        $seance->refresh();
        $this->assertSame(Seance::CONFIRMEE, $seance->statut);
        $this->assertTrue($seance->signeeParEnseignant());
        $this->assertCount(1, $this->rp->unreadNotifications);

        // 3. Suite du circuit inchangée
        $this->actingAs($this->rp)->post(route('seances.valider', $seance))->assertRedirect();
        $this->actingAs($this->admin)->post(route('seances.viser', $seance))->assertRedirect();
        $this->assertSame(Seance::VISEE, $seance->fresh()->statut);
    }

    public function test_le_delegue_modifie_et_supprime_les_brouillons(): void
    {
        $brouillon = $this->seance(1, Seance::BROUILLON);

        $this->actingAs($this->delegue)->get(route('cahiers.show', $this->cahier))->assertSee('Contenu de la séance 1');
        $this->actingAs($this->delegue)->get(route('seances.edit', $brouillon))->assertOk();
        $this->actingAs($this->delegue)
            ->put(route('seances.update', $brouillon), $this->formulaire(['contenu' => 'Contenu corrigé par le délégué.']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Contenu corrigé par le délégué.', $brouillon->fresh()->contenu);

        $this->actingAs($this->delegue)->delete(route('seances.destroy', $brouillon))->assertRedirect();
        $this->assertModelMissing($brouillon);
    }

    public function test_ni_l_etudiant_ni_le_delegue_d_une_autre_licence_ne_saisissent(): void
    {
        $autreLicence = Classe::create([
            'filiere_id' => Filiere::where('code', 'ELT')->value('id'), 'niveau' => 'L2', 'annee_academique' => '2026-2027',
        ]);
        $autreDelegue = User::factory()->create(['role' => User::DELEGUE, 'classe_id' => $autreLicence->id]);

        foreach ([$this->etudiant, $autreDelegue, $this->rp, $this->admin] as $compte) {
            $this->actingAs($compte)->get(route('seances.create', $this->cahier))->assertForbidden();
        }

        // L'étudiant ne voit pas les brouillons
        $this->seance(1, Seance::BROUILLON);
        $this->actingAs($this->etudiant)->get(route('cahiers.show', $this->cahier))->assertDontSee('Contenu de la séance 1');
    }
}
