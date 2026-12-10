<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\InstallationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CahierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SeanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'application « Cahier de texte numérique »
|--------------------------------------------------------------------------
| Chaque route relie une adresse (URL) à une méthode de contrôleur (le C de MVC).
*/

Route::redirect('/', '/tableau-de-bord');

// Connexion (accessible seulement aux visiteurs non connectés)
Route::middleware('guest')->group(function () {
    // Première ouverture : création du compte d'administration (une seule fois)
    Route::get('/installation', [InstallationController::class, 'create'])->name('installation');
    Route::post('/installation', [InstallationController::class, 'store'])->name('installation.store')->middleware('throttle:10,1');

    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

// Tout le reste demande d'être connecté
Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

    // Cahiers (consultation selon le rôle)
    Route::get('/cahiers', [CahierController::class, 'index'])->name('cahiers.index');
    Route::get('/cahiers/{cahier}', [CahierController::class, 'show'])->name('cahiers.show');
    Route::get('/cahiers/{cahier}/pdf', [CahierController::class, 'pdf'])->name('cahiers.pdf');

    // Séances : saisie par l'enseignant
    Route::get('/cahiers/{cahier}/seances/nouvelle', [SeanceController::class, 'create'])->name('seances.create');
    Route::post('/cahiers/{cahier}/seances', [SeanceController::class, 'store'])->name('seances.store');
    Route::get('/seances/{seance}', [SeanceController::class, 'show'])->name('seances.show');
    Route::get('/seances/{seance}/modifier', [SeanceController::class, 'edit'])->name('seances.edit');
    Route::put('/seances/{seance}', [SeanceController::class, 'update'])->name('seances.update');
    Route::delete('/seances/{seance}', [SeanceController::class, 'destroy'])->name('seances.destroy');

    // Séances : circuit de signatures
    Route::post('/seances/{seance}/soumettre', [SeanceController::class, 'soumettre'])->name('seances.soumettre');
    Route::post('/seances/{seance}/confirmer', [SeanceController::class, 'confirmer'])->name('seances.confirmer');
    Route::post('/seances/{seance}/valider', [SeanceController::class, 'valider'])->name('seances.valider');
    Route::post('/seances/{seance}/viser', [SeanceController::class, 'viser'])->name('seances.viser');
    Route::post('/seances/{seance}/rejeter', [SeanceController::class, 'rejeter'])->name('seances.rejeter');
    Route::get('/a-traiter', [SeanceController::class, 'aTraiter'])->name('seances.a-traiter');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [NotificationController::class, 'ouvrir'])->name('notifications.ouvrir');
    Route::post('/notifications/tout-lire', [NotificationController::class, 'toutLire'])->name('notifications.tout-lire');

    // Profil
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil/mot-de-passe', [ProfilController::class, 'updateMotDePasse'])->name('profil.mot-de-passe');

    // Administration (rôle admin uniquement, voir app/Http/Middleware/RoleMiddleware.php)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('filieres', Admin\FiliereController::class)->except('show');
        Route::resource('classes', Admin\ClasseController::class)->except('show')
            ->parameters(['classes' => 'classe']);
        Route::resource('matieres', Admin\MatiereController::class)->except('show');
        Route::resource('utilisateurs', Admin\UserController::class)->except('show')
            ->parameters(['utilisateurs' => 'user']);
        Route::resource('cahiers', Admin\CahierController::class)->except(['index', 'show']);
    });
});
