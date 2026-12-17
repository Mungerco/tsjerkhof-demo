<?php

namespace App\Providers;

use App\Models\Organisatie;
use App\Models\Plek;
use App\Support\HuidigeOrganisatie;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(HuidigeOrganisatie::class);
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Een plek in het adres wordt altijd gezocht binnen de organisatie uit hetzelfde adres (anders 404).
        Route::bind('plek', function (string $code, \Illuminate\Routing\Route $route) {
            $organisatie = $route->parameter('organisatie');
            $id = $organisatie instanceof Organisatie ? $organisatie->id : Organisatie::where('slug', $organisatie)->value('id');

            return Plek::withoutGlobalScopes()->where('organisatie_id', $id)->where('code', $code)->firstOrFail();
        });
        //
    }
}
