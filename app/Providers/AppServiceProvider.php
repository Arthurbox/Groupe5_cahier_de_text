<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Dates en français (ex. « mercredi 9 décembre 2026 »)
        Carbon::setLocale(config('app.locale', 'fr'));

        // Pagination avec notre propre vue (resources/views/pagination/simple.blade.php)
        Paginator::defaultView('pagination.simple');

        // @heures($valeur) affiche « 1,5 h »
        Blade::directive('heures', fn (string $expression) => "<?php echo e(\\App\\Support\\Format::heures($expression)); ?>");

        // Nombre de notifications non lues, disponible dans toutes les vues
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('nonLues', $user ? $user->unreadNotifications()->count() : 0);
        });
    }
}
