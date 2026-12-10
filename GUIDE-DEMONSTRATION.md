# Guide pour la démonstration et les questions du jury

## 1. Scénario de démonstration (environ 10 minutes)

L'application ne contient pas de données de test : on la remplit devant le jury, ce qui montre tout le parcours. Ouvrir deux navigateurs (ou une fenêtre normale et une fenêtre de navigation privée) pour passer d'un rôle à l'autre sans se déconnecter.

Préparer avant la soutenance une liste des comptes à créer (noms, emails, mots de passe) pour ne pas perdre de temps.

1. **Installation** : à la première ouverture, créer le compte d'administration. Montrer que la page ne revient plus ensuite.
2. **Administration** : suivre les « Premiers pas » du tableau de bord.
   - Créer une classe (ex. GL, L2, 2026-2027) et un module.
   - Créer les comptes : un responsable pédagogique, un enseignant, le délégué et un étudiant de la classe. Montrer qu'on ne peut pas créer un second administrateur.
   - Créer le cahier : classe + module + enseignant + volume prévu (ex. CT 20, TD 15, TP 10).
3. **Enseignant**
   - « Nouvelle séance » : saisir 08:00 → 11:00, mettre 2 h de CT et 1 h de TD. Montrer le contrôle en direct (mettre d'abord 2 h seulement pour faire apparaître l'erreur) et le volume encore disponible.
   - « Enregistrer et signer ».
   - Montrer les règles : une seconde séance le même jour de 10:00 à 12:00 est refusée (chevauchement) ; 15 h de TP alors que 10 sont prévues sont refusées (dépassement).
4. **Délégué** : la cloche affiche une notification. « À signer » → ouvrir la séance → « Confirmer ». Montrer aussi le renvoi avec un motif sur une autre séance.
5. **Responsable pédagogique** : ajouter une observation, « Valider ».
6. **Administration** : « Apposer le visa ». Montrer la frise complète, puis « Télécharger en PDF » : le PDF reprend la page de garde et les pages de séance du cahier papier.
7. **Étudiant** : il voit le contenu des séances mais pas les observations, et ne peut pas télécharger le PDF.
8. Terminer par `php artisan test` dans le terminal : tous les tests passent (ils utilisent une base temporaire, les données saisies ne sont pas effacées).

## 2. Où montrer le MVC dans le code

Suivre une seule action de bout en bout, par exemple « le délégué confirme une séance » :

1. **Route** : `routes/web.php`
   `Route::post('/seances/{seance}/confirmer', [SeanceController::class, 'confirmer'])`
2. **Contrôleur** : `app/Http/Controllers/SeanceController.php`, méthode `confirmer()` :
   vérifie le droit (`Gate::authorize`), appelle le modèle, envoie la notification, redirige.
3. **Modèle** : `app/Models/Seance.php`, méthode `confirmer()` : change le statut, enregistre qui a signé et quand.
4. **Vue** : `resources/views/seances/show.blade.php` : le bouton n'apparaît que si `@can('confirmer', $seance)`.
5. **Autorisation** : `app/Policies/SeancePolicy.php` : seul le délégué de la classe, et seulement si la séance est signée par l'enseignant.

## 3. Gestion des dépendances (Composer)

- `composer.json` liste les paquets ; `composer.lock` fixe leurs versions exactes ; `vendor/` contient leur code (jamais modifié à la main, jamais mis sur GitHub).
- Exemple concret : `composer require barryvdh/laravel-dompdf` a ajouté la génération de PDF. Une ligne dans `CahierController::pdf()` suffit ensuite : `Pdf::loadView('cahiers.pdf', ...)`.
- Un nouveau membre de l'équipe récupère le projet puis tape `composer install` : il obtient exactement les mêmes versions.

## 4. Ce que Laravel nous a apporté (pour la partie avantages / inconvénients)

| Besoin | Outil Laravel utilisé | Sans framework il aurait fallu… |
|---|---|---|
| Créer les tables | Migrations | Écrire et maintenir des scripts SQL à la main |
| Lire et écrire en base | Eloquent (modèles et relations) | Écrire les requêtes SQL et PDO soi-même |
| Connexion | `Auth::attempt`, sessions, hachage des mots de passe | Gérer sessions, hachage et protection soi-même |
| Droits d'accès | Policies, middleware | Des `if` répétés dans chaque page |
| Formulaires | Validation, messages d'erreur, protection CSRF | Vérifier chaque champ à la main |
| Pages | Blade (gabarit, échappement automatique contre le XSS) | Mélanger PHP et HTML dans chaque fichier |
| Notifications | Notifications (base de données + email) | Écrire un système d'alertes complet |
| Tests | PHPUnit intégré, `RefreshDatabase` | Configurer un outil de test séparément |

Limites constatées (à dire honnêtement) : beaucoup de notions à apprendre au début (conventions, structure des dossiers), et une version récente de PHP est exigée, ce qui nous a obligés à vérifier XAMPP et à installer Composer.

## 5. Questions probables du jury

- **Pourquoi Laravel plutôt que Symfony ou CodeIgniter ?** Documentation très accessible pour des débutants, outils prêts à l'emploi (authentification, Eloquent, notifications, tests), grande communauté. Symfony est plus modulaire mais plus long à prendre en main ; CodeIgniter est plus léger mais fournit moins d'outils intégrés (moins adapté à un circuit de validation avec droits par rôle).
- **Comment empêchez-vous un étudiant de valider une séance ?** Côté serveur, par la `SeancePolicy` : même si quelqu'un envoie la requête à la main, Laravel répond 403. Les boutons cachés dans la vue ne sont qu'un confort.
- **Pourquoi ne pas stocker les heures cumulées ?** Elles se recalculent à partir des séances ; les stocker créerait des incohérences si une séance est corrigée ou renvoyée.
- **Que se passe-t-il si le délégué conteste une séance ?** Il la renvoie avec un motif : elle revient au brouillon, les signatures sont effacées, l'enseignant est notifié et corrige.
- **Qui crée les comptes ?** Uniquement l'administration, qui est un compte unique créé à l'installation. Il n'y a pas d'inscription libre, et personne d'autre ne peut devenir administrateur.
- **Et si un enseignant saisit plus d'heures que prévu, ou deux cours en même temps ?** La validation du formulaire (`SeanceRequest`) le refuse : volume prévu dépassé par type (CT, TD, TP), ou chevauchement le même jour dans la même classe ou pour le même enseignant.
- **Et la protection des données ?** Mots de passe hachés, accès par rôle, observations cachées aux étudiants, coordonnées sensibles des enseignants visibles seulement par l'administration.
