# Tsjerkhof-app – technisch overzicht (Laravel-standaard)

Besluit 18 december 2026: de app wordt gebouwd volgens de **standaard stack van Christian** (19 november 2026), zodat
hij aansluit op de andere acht projecten. Dit document noemt alleen de keuzes die Christian graag nog toetst.

Achtergrond: functioneel ontwerp in `docs/superpowers/specs/2026-12-17-tsjerkhof-app-design.md`, bouwplan deel 1 in
`docs/superpowers/plans/2026-12-18-tsjerkhof-laravel-deel1-basis.md`, demo live op
https://wynserdyk43.github.io/tsjerkhof-demo/.

## Volgens de standaard
PHP 8.3+, Laravel 13, Livewire 4 met Flux, Tailwind CSS 4, Vite 8, Pint, PHPUnit 12, Larastan, Fortify (inloggen,
wachtwoord herstellen, passkeys), Filament 5, Laravel Boost, Sentry.

## Keuzes binnen de standaard, graag getoetst
| Onderwerp | Voorstel | Waarom | Vraag aan Christian |
|---|---|---|---|
| Database | MySQL 8 (zoals Aerius), tests op SQLite + één CI-run op MySQL | Meerdere kerken, geld, gelijktijdige gebruikers | Akkoord, of Postgres/SQLite? |
| Meerdere kerken | Eén database, `organisatie_id` + global scope, slug in het adres `/{slug}`, Policies per rol | Eenvoudig, past bij ≤250 kleine kerken | Liever een tenancy-pakket (bijv. stancl/tenancy) of Filament-tenancy? |
| Schermen kerk | Livewire + Flux in de stijl van de demo | Kerkgebruikers willen een eigen, eenvoudige interface | Filament ook voor de kerk-schermen, of alleen voor platformbeheer? |
| Platformbeheer | Filament-paneel `/platform` | Kant-en-klaar | Akkoord? |
| Rekenregels | PHP-klassen in `app/Domein`, acties in `app/Acties` | Geld en termijnen op één plek, goed te testen | Past dit bij jullie projectindeling? |
| Bedragen | Centen als integer | Geen afrondingsfouten | Eventueel `brick/money`? |
| Wijzigingslog | Eigen observer + tabel | Wie/wat/wanneer per kerk, inzage platformbeheerder gelogd | Of `spatie/laravel-activitylog`? |
| Excel-import | PhpSpreadsheet (`maatwebsite/excel` of `openspout`), bestand alleen tijdelijk op de server | Flexibele import met kolomkoppeling | Voorkeur voor pakket? |
| Uitnodigen | Eigen actie + notificatie met wachtwoordlink (registreren uit) | Alleen uitgenodigde gebruikers | Akkoord? |
| Hosting | Laravel Cloud (EU) of Forge + EU-server (Hetzner) | PHP-server in de EU nodig | Wat gebruiken jullie bij de andere projecten? |
| Plaats van de code | Map `tsjerkhof/` in deze repository, later eventueel eigen repo | Demo en ontwerp bij elkaar | Liever direct een eigen repo? |
| E-mail | SMTP-dienst met eigen afzender | Uitnodigingen, wachtwoord herstellen | Welke dienst gebruiken jullie? |

## Beveiliging en AVG
- Alles in de EU; verwerkersovereenkomst met de kerk en met de hostingpartij.
- Registreren uit; tweestapsverificatie of passkeys verplicht voor beheerders en platformbeheerder (Fortify).
- Toegang afgedwongen in middleware, global scope en Policies, met tests per rol en per organisatie.
