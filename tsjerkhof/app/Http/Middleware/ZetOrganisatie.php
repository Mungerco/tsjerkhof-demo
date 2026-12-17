<?php

namespace App\Http\Middleware;

use App\Models\Organisatie;
use App\Models\User;
use App\Models\Wijziging;
use App\Support\HuidigeOrganisatie;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Zet de organisatie uit het adres als huidige organisatie, mits de gebruiker er lid van is (of platformbeheerder). */
class ZetOrganisatie
{
    public function handle(Request $request, Closure $next): Response
    {
        $organisatie = $request->route('organisatie');
        if (! $organisatie instanceof Organisatie) {
            $organisatie = Organisatie::where('slug', $organisatie)->firstOrFail();
        }
        /** @var User $user */
        $user = $request->user();

        $rol = $user->rolIn($organisatie);
        if ($rol === null && $user->is_platformbeheerder) {
            $rol = 'platform';
            $sleutel = 'inzage.'.$organisatie->id;
            if (! $request->session()->has($sleutel)) {
                Wijziging::create(['organisatie_id' => $organisatie->id, 'user_id' => $user->id, 'model' => 'organisatie',
                    'model_id' => $organisatie->id, 'actie' => 'inzage', 'nieuw' => ['pad' => $request->path()]]);
                $request->session()->put($sleutel, true);
            }
        }
        abort_if($rol === null, 403, 'Geen toegang tot deze begraafplaats');

        app(HuidigeOrganisatie::class)->zet($organisatie, $rol);

        return $next($request);
    }
}
