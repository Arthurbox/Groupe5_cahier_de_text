# Cahier de texte numérique · UTM

Application web Laravel qui remplace le cahier de texte papier de l'Université de Technologies et de Management (UTM, Ouagadougou).

Projet TP PHP (TP 1 : recherche sur les frameworks PHP), réalisé par :
- RAMDE Arthur Fayçal
- KOANDA Mohamed Sani
- NIKIEMA Cédric Alande

---

## 1. Le problème

Chaque classe tient un cahier de texte papier : une page de garde par module (enseignant, délégué, volume horaire prévu), puis une page par séance (contenu, horaires, observations, trois signatures et le visa de l'administration). Les heures cumulées et restantes sont calculées à la main, le cahier peut se perdre, et l'administration doit feuilleter chaque cahier pour savoir où en est un module.

## 2. Ce que fait l'application

| Sur le papier | Dans l'application |
|---|---|
| Page de garde (filière, niveau, module, enseignant, délégué, volume prévu CT/TD/TP) | Un **cahier** créé par l'administration |
| Page de séance (n°, date, observations, contenu, horaires) | Une **séance** saisie par l'enseignant ou le délégué, au même format que le papier ; le numéro est attribué automatiquement |
| Total des heures, heures cumulées, heures restantes, volume exécuté | **Calculés automatiquement** |
| Signatures de l'enseignant, du délégué, du responsable pédagogique, visa de l'administration | **Circuit de validation en ligne**, avec le nom de la personne et la date |

Autres fonctions : notifications à chaque étape, renvoi d'une séance à l'enseignant avec un motif, tableau de bord par rôle, export PDF au format du cahier papier, consultation par les étudiants (sans les observations).

### Les rôles

| Rôle | Ce qu'il fait |
|---|---|
| Administration | Gère les filières, classes, modules, comptes et cahiers ; appose le visa |
| Responsable pédagogique | Ajoute ses observations et valide les séances |
| Enseignant | Saisit les séances de ses cahiers, les modifie au brouillon et les signe |
| Délégué de classe | Mêmes droits que l'enseignant sur les cahiers de sa licence : saisit, modifie au brouillon et signe |
| Étudiant | Consulte le cahier de sa classe |

### Le circuit de signatures

```
Brouillon ──► 1re signature ──► 2e signature ──► Validée par le resp. pédagogique ──► Visée par l'administration
(enseignant    (celui qui a      (l'autre :
 ou délégué)    saisi)            enseignant ou délégué)
   ▲                 │                                │                              │
   └──── renvoi au brouillon avec motif (2e signataire, responsable pédagogique ou administration)
```

L'enseignant et le délégué signent tous les deux chaque séance, dans n'importe quel ordre : celui qui saisit signe en premier, l'autre relit et signe ensuite.

Une séance ne peut être modifiée qu'au brouillon. Un renvoi efface les signatures et la remet au brouillon.

Règles de saisie d'une séance :
- elle peut mélanger CT, TD et TP, mais **CT + TD + TP doit être égal à la durée** entre l'heure de début et l'heure de fin ;
- les heures de chaque type ne peuvent pas **dépasser le volume prévu** du cahier (brouillons compris) ; le formulaire affiche ce qui reste ;
- elle ne peut pas **chevaucher** une autre séance le même jour, ni dans la même classe, ni pour le même enseignant ;
- les numéros se suivent sans trou : supprimer un brouillon renumérote les séances suivantes.

L'administration ne peut pas réduire le volume prévu d'un cahier sous les heures déjà saisies.

---

## 3. Installation (Windows avec XAMPP)

### Prérequis
- **PHP 8.2 ou plus** (celui de XAMPP : `C:\xampp\php\php.exe`), avec les extensions `zip`, `pdo_sqlite` ou `pdo_mysql`, `mbstring`, `dom` activées dans `C:\xampp\php\php.ini`
- **Composer** (https://getcomposer.org/download/)

Vérifier :
```
php -v
composer -V
```

### Étapes
```
cd cahier-texte
composer install
copy .env.example .env
php artisan key:generate
```

**Base de données, au choix :**

*Option A, SQLite (le plus simple, aucun serveur à lancer)* : laisser `DB_CONNECTION=sqlite` dans `.env`, puis créer le fichier vide :
```
type nul > database\database.sqlite
```

*Option B, MySQL de XAMPP* : démarrer MySQL dans le panneau XAMPP, créer une base `cahier_texte` dans phpMyAdmin (interclassement `utf8mb4_unicode_ci`), puis dans `.env` :
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cahier_texte
DB_USERNAME=root
DB_PASSWORD=
```

**Créer les tables et les filières, puis lancer le serveur :**
```
php artisan migrate --seed
php artisan serve
```
Ouvrir http://127.0.0.1:8000

`--seed` crée seulement les 10 filières de l'UTM (GL, MI, GMP, BTP, ELT, EII, ESA, TL, FC, RT). Il n'y a aucune donnée de test : tout le reste est saisi dans l'application.

Pour repartir de zéro (efface tout) : `php artisan migrate:fresh --seed`

### Première ouverture

1. À la première ouverture, l'application affiche la page **Installation** : on y crée le compte d'administration (nom, email, mot de passe). Cette page ne s'affiche qu'une fois.
2. Connecté en administrateur, le tableau de bord propose les **premiers pas**, dans l'ordre :
   1. créer les classes (filière, niveau Licence 1 à 3, année académique) ;
   2. créer les modules ;
   3. créer les comptes : responsable pédagogique, enseignants, délégués et étudiants ;
   4. créer les cahiers (classe + module + enseignant + volume horaire prévu).
3. Chacun se connecte ensuite avec son email ou son téléphone et le mot de passe que l'administration lui a donnés, et peut changer son mot de passe dans « Mon profil ».

### Les comptes

- Il n'existe **qu'un seul compte d'administration**. Son rôle ne peut pas être changé, il ne peut pas être supprimé, et aucun autre compte ne peut devenir administrateur.
- **Seule l'administration crée et supprime des comptes** : il n'y a pas d'inscription libre.
- **L'email est facultatif** : chaque compte a un email ou un téléphone (au moins l'un des deux). On se connecte avec l'un ou l'autre. Le téléphone est unique et enregistré sans espaces, donc « 70 12 34 56 » et « 70123456 » désignent le même compte. Un compte sans email reçoit ses notifications seulement dans l'application.
- Un compte qui a déjà signé des séances (délégué, responsable pédagogique) ne peut pas être supprimé : son nom doit rester dans le cahier.

### Tests automatisés
```
php artisan test
```
Les tests créent leurs propres données dans une base temporaire (la vraie base n'est pas touchée). Ils vérifient les calculs d'heures, le circuit complet de signatures, les renvois, les règles de saisie (volume prévu, chevauchements, numérotation), l'installation, le compte d'administration unique et les droits d'accès.

---

## 4. Organisation du code (MVC)

| Dossier / fichier | Rôle |
|---|---|
| `routes/web.php` | Toutes les adresses de l'application et le contrôleur appelé |
| `app/Models/` | **Modèles** : `Filiere`, `Classe`, `Matiere`, `Cahier`, `Seance`, `User`. Relations et calculs d'heures |
| `app/Http/Controllers/` | **Contrôleurs** : `SeanceController` (saisie + circuit), `CahierController` (consultation + PDF), `DashboardController`, dossier `Admin/` pour la gestion |
| `resources/views/` | **Vues** Blade : `layouts/app.blade.php` (gabarit), `seances/`, `cahiers/`, `admin/` |
| `app/Policies/SeancePolicy.php` | Qui a le droit de faire quoi sur une séance |
| `app/Http/Middleware/RoleMiddleware.php` | Réserve l'administration au rôle admin |
| `app/Http/Controllers/Auth/InstallationController.php` | Création du compte d'administration à la première ouverture |
| `app/Http/Requests/SeanceRequest.php` | Validation du formulaire de séance (CT + TD + TP = durée, volume prévu, chevauchements) |
| `app/Notifications/SeanceNotification.php` | Notifications (cloche + email) |
| `database/migrations/` | Création des tables |
| `database/seeders/` | Les 10 filières de l'UTM |
| `tests/Feature/` | Tests automatisés |
| `public/css/app.css` | Feuille de style (aucune compilation nécessaire) |

### Modèle de données

```mermaid
erDiagram
    FILIERE ||--o{ CLASSE : "contient"
    CLASSE ||--o{ CAHIER : "a"
    MATIERE ||--o{ CAHIER : "est enseignée dans"
    USER ||--o{ CAHIER : "enseigne"
    CLASSE ||--o{ USER : "délégué / étudiants"
    CAHIER ||--o{ SEANCE : "contient"
    USER ||--o{ SEANCE : "signe (délégué, resp. péda, admin)"

    FILIERE { string code string libelle }
    CLASSE { string niveau string annee_academique }
    MATIERE { string libelle }
    CAHIER { int vh_ct int vh_td int vh_tp }
    SEANCE { int numero date date time heure_debut time heure_fin decimal heures_ct decimal heures_td decimal heures_tp text contenu string statut }
    USER { string name string email string role string telephone }
```

Les totaux (volume exécuté, heures cumulées, heures restantes) ne sont pas enregistrés : ils sont recalculés à partir des séances, ce qui évite les incohérences.

### Paquets Composer utilisés
- `laravel/framework` : le framework
- `barryvdh/laravel-dompdf` : génération du PDF du cahier (ajouté avec `composer require barryvdh/laravel-dompdf`)

---

## 5. Notes

- Les emails de notification sont écrits dans `storage/logs/laravel.log` (`MAIL_MAILER=log`). Pour un vrai envoi, configurer un serveur SMTP dans `.env`.
- Les numéros d'autorisation et diplômes des enseignants ne sont visibles que par l'administration et l'enseignant concerné. Les observations sur les étudiants ne sont pas visibles par les étudiants.
