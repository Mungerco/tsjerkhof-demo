<?php

use App\Http\Middleware\ZetOrganisatie;
use App\Models\Organisatie;
use App\Models\Plek;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        /** @var User $user */
        $user = auth()->user();
        $organisaties = $user->is_platformbeheerder ? Organisatie::orderBy('naam')->get() : $user->organisaties()->orderBy('naam')->get();
        if ($organisaties->count() === 1) {
            return redirect('/'.$organisaties->first()->slug);
        }

        return view('kies-organisatie', ['organisaties' => $organisaties]);
    })->name('home');

    Route::prefix('{organisatie:slug}')->middleware(ZetOrganisatie::class)->group(function () {
        Route::get('/', fn (Organisatie $organisatie) => view('tijdelijk', ['organisatie' => $organisatie]))->name('overzicht');
        Route::get('/plekken/{plek}', function (Organisatie $organisatie, Plek $plek) {
            return view('tijdelijk', ['organisatie' => $organisatie, 'plek' => $plek]);
        })->name('plek')->can('view', 'plek');
    });
});
