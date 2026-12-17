# Tsjerkhof-app deel 1 – basis in Laravel: organisaties, inloggen, rechten en grafdossiers

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Een Laravel-applicatie waarin gebruikers van een kerk inloggen op `/{slug}`, de plattegrond en het register
van hun eigen begraafplaats zien, dossiers bewerken, graven uitgeven en verlengen, betalingen registreren, tarieven
beheren en collega's uitnodigen; de platformbeheerder beheert organisaties in Filament.

**Architecture:** Laravel 13 volgens de standaard stack. Rekenregels als pure PHP-klassen in `app/Domein`; schrijfacties
als actieklassen in `app/Acties` (transactie + autorisatie); organisatie-scheiding via route-model-binding op de slug,
middleware en een global scope; schermen als Livewire 4-componenten met Flux; platformbeheer als Filament 5-paneel.

**Tech Stack:** PHP 8.3+, Laravel 13, Livewire 4 + Flux, Tailwind 4, Vite 8, Fortify, Filament 5, MySQL 8 (tests op
SQLite in geheugen + één CI-run op MySQL), PHPUnit 12, Pint, Larastan.

**Spec:** `docs/superpowers/specs/2026-12-17-tsjerkhof-app-design.md` (techniek: secties "Gegevens" en "Beslissingen over de bouw")

**Vervolgplannen:** deel 2 nota's, verlengingsprocedure, afkoop en vrijval; deel 3 flexibele import; deel 4 indeling
bewerken, PDF-akten, hosting, domein en SMTP.

## Global Constraints
- Project in map `tsjerkhof/` van deze repository (de demo blijft in de hoofdmap op GitHub Pages); later eventueel eigen repo.
- Alle teksten in het Nederlands; codenamen voor domeinbegrippen ook (Organisatie, Plek, Grafrecht, Rechthebbende, Overledene, Nota).
- Bedragen in centen (`int`); weergave `€ 1.234,50`.
- Rollen: `beheerder`, `meelezer`; `users.is_platformbeheerder` leest alles (inzage gelogd), wijzigt alleen als beheerder-lid.
- Plekcode `rij-nummer`, nummer 2 cijfers (`12-07`, `17K-03`, `U-01`); uniek per organisatie.
- Statussen: `vrij`, `actief`, `loopt-af` (eind ≤ vandaag + 365 dagen), `verlopen`, `vervallen`.
- Instellingen Easterein: uitgifte 25–30 jaar, verlenging 10–30 jaar, kindpercentage 50; tarieven per periode (centen):
  uitgifte 2023 17500, 2028 19000, 2033 21000, 2038 22500, 2043 25000, 2048 27500, 2053 30000; onderhoud graf en zerk
  2023 1800, 2028 2250, 2033 2750, 2038 3000; delven 2023 60000, 2028 65000, 2033 75000, 2038 85000; plaatsingsrecht
  2023 6000, 2028 6750, 2033 7500, 2038 8250; urnvak per jaar 2023 3200.
- Registreren via Fortify uit; nieuwe gebruikers alleen via uitnodiging.
- Pint en Larastan (niveau 6) schoon; elke taak eindigt met `php artisan test` groen.

## Review Focus
1. Meelezer stuurt een Livewire-actie handmatig (bijv. `uitgeven`) → 403, niets opgeslagen. (Task 5, 7)
2. Gebruiker opent `/wommels` zonder lidmaatschap → 403-pagina "Geen toegang tot deze begraafplaats". (Task 4)
3. Plek-id van een andere organisatie in een request (`/easterein/plekken/{id-van-wommels}`) → 404, niet de gegevens. (Task 4)
4. Twee beheerders geven dezelfde vrije plek tegelijk uit → één slaagt, de tweede krijgt "Deze plek is net uitgegeven". (Task 3, 5)
5. Uitgeven/verlengen buiten de termijnen van de organisatie → validatiefout met de grenzen in de tekst. (Task 2, 5)

---

### Task 1: Project volgens de standaard en CI

**Files:** Create `tsjerkhof/` via `composer create-project laravel/livewire-starter-kit tsjerkhof` (Livewire, Flux, Fortify,
Tailwind, Vite); add `larastan/larastan`, `laravel/boost`, `filament/filament`; `.github/workflows/tsjerkhof.yml`
(PHP 8.3, `composer install`, `npm ci && npm run build`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`,
`php artisan test`; tweede job met MySQL 8-service).

- [ ] Step 1: Project aanmaken; Fortify-features zonder `registration()`; `APP_LOCALE=nl`.
- [ ] Step 2: Test `RegistrerenIsUitgeschakeldTest`: `GET /register` → 404.
- [ ] Step 3: `php artisan test`, `pint --test`, `phpstan` → groen. Commit `Laravel-project volgens de standaard stack`.

### Task 2: Rekenregels (`app/Domein`)

**Files:** Create `app/Domein/Tarieven.php`, `Termijnen.php`, `GrafStatus.php` (enum), `Statusbepaling.php`,
`Jaarregels.php`, `Locatie.php`, `Geld.php`; tests `tests/Unit/Domein/*Test.php`.

**Interfaces (Produces):**
- `Tarieven::fromArray(array $tarieven)`, `->op(string $soort, int $jaar): int` (centen; laatste periode met vanaf ≤ jaar; 0 als er geen is).
- `Termijnen::fromArray(array)` met `uitgifteMin/Max`, `verlengMin/Max`, `kindPercentage`;
  `->controleerUitgifte(CarbonImmutable $begin, CarbonImmutable $eind): void` en `->controleerVerlenging(int $jaren): void`
  gooien `ValidationException` met "Uitgiftetermijn moet tussen 25 en 30 jaar liggen" /
  "Verlenging moet tussen 10 en 30 jaar liggen" (getallen uit de instellingen).
- `GrafStatus` enum: `Vrij, Actief, LooptAf, Verlopen, Vervallen` met `label()` en `kleur()`.
- `Statusbepaling::voor(?Grafrecht $recht, CarbonImmutable $vandaag): GrafStatus`.
- `Jaarregels::voor(Plek $plek, ?Grafrecht $recht, int $jaar, Tarieven $t, Termijnen $m): array<array{omschrijving:string,bedrag:int}>`
  (zelfde regels als `yearLines` in `js/model.js`: kindergraf × percentage, urnvak huur, geen regels bij afkoop die het
  jaar dekt of recht buiten het jaar).
- `Locatie::tekst(Plek $plek): string` ("Noordzijde, rij 12, graf 7", "Urnwand achterkant, vak 9", "(kindergraf)").
- `Geld::euro(int $centen): string` → "€ 1.234,50".

- [ ] Step 1: Tests overnemen uit `test/model.test.mjs`: statusgrenzen (eind = vandaag → LooptAf); tarief uitgifte
  2027 = 17500, 2028 = 19000, onderhoud 2033 = 2750; kindergraf 2027 → regels 900 + 900; urnvak 2027 → 3200; recht
  eindigend 2027-03-01 telt mee voor 2027, niet voor 2028; verlenging 5 → fout, 20 → ok; `Geld::euro(123450) === '€ 1.234,50'`.
- [ ] Step 2: `php artisan test --filter=Domein` → FAIL.
- [ ] Step 3: Implementeren.
- [ ] Step 4: PASS. Commit `Rekenregels als domeinklassen`.

### Task 3: Datamodel, organisatie-scope en wijzigingslog

**Files:** migrations voor alle tabellen uit spec-sectie "Gegevens" (`afkopen` wordt aangemaakt, gebruikt in deel 2);
models met relaties en casts (`instellingen` → array, data → `immutable_date`);
`app/Models/Concerns/HoortBijOrganisatie.php` (trait: `organisatie()`-relatie, global scope `OrganisatieScope` die filtert
op `app(HuidigeOrganisatie::class)->id()` wanneer gezet, vult `organisatie_id` bij aanmaken);
`app/Support/HuidigeOrganisatie.php` (singleton: `zet(Organisatie)`, `id()`, `get()`, `rol()`);
`app/Observers/WijzigingObserver.php` (created/updated/deleted → `wijzigingslog` met user, oud/nieuw); factories.
Unieke index `plekken(organisatie_id, code)`; `grafrechten.lopend_plek_id` nullable unique (= plek_id zolang het recht
lopend is, anders null) zodat de database één lopend recht per plek afdwingt.

- [ ] Step 1: Tests `OrganisatieScopeTest` (huidige organisatie easterein → `Plek::count()` geeft alleen haar 3 van 5
  plekken); `WijzigingslogTest` (update `zerk` → logregel met user-id, oud `false`, nieuw `true`); `EenLopendRechtTest`
  (tweede lopend recht op dezelfde plek → `UniqueConstraintViolationException`).
- [ ] Step 2: FAIL. Step 3: implementeren. Step 4: PASS. Commit `Datamodel met organisatie-scope en wijzigingslog`.

### Task 4: Toegang per organisatie en rol

**Files:** `routes/web.php` (groep `/{organisatie:slug}` met middleware `auth`, `organisatie`);
`app/Http/Middleware/ZetOrganisatie.php` (lid → zet `HuidigeOrganisatie` + rol; platformbeheerder zonder lidmaatschap →
rol `platform` en één `inzage`-regel per sessie in `wijzigingslog`; anders `abort(403, 'Geen toegang tot deze begraafplaats')`);
Policies `PlekPolicy`, `GrafrechtPolicy`, `OrganisatiePolicy` (`view`: lid of platform; `update`/`uitgeven`/`beheren`:
alleen rol beheerder); `GET /` → enige organisatie of keuzelijst.

- [ ] Step 1: Feature-tests: niet ingelogd `/easterein` → redirect `/login`; lid van wommels op `/easterein` → 403 met
  tekst (Review Focus 2); `/easterein/plekken/{wommels-plek}` → 404 (Review Focus 3); meelezer
  `Gate::allows('uitgeven', $plek)` false, beheerder true; platformbeheerder op `/easterein` → 200 en precies één
  `inzage`-regel; gebruiker met één lidmaatschap op `/` → redirect `/easterein`.
- [ ] Step 2: FAIL. Step 3: implementeren. Step 4: PASS. Commit `Toegang per organisatie en rol`.

### Task 5: Acties (`app/Acties`)

**Files:** `GrafUitgeven.php`, `GrafrechtVerlengen.php`, `DossierOpslaan.php`, `BetalingRegistreren.php`,
`RechtLatenVervallen.php`; tests `tests/Feature/Acties/*`.

**Interfaces (Produces):** elk `__invoke(...)` binnen `DB::transaction`, eerst `Gate::authorize(...)`:
- `GrafUitgeven(Plek $plek, CarbonImmutable $begin, CarbonImmutable $eind, array $rechthebbende, ?array $overledene): Grafrecht`
  – `lockForUpdate` op de plek; lopend recht of `niet_uitgeven` → `ValidationException` "Deze plek is net uitgegeven" /
  "Deze plek wordt niet uitgegeven"; termijn via `Termijnen` (niet voor urnvak); maakt eenmalige nota (concept) met
  uitgiftetarief van het beginjaar, bij kindergraf × kindpercentage.
- `GrafrechtVerlengen(Grafrecht $recht, int $jaren): Grafrecht` – eind + jaren; notitie "Grafrecht verlengd met N jaar (oud → nieuw)".
- `DossierOpslaan(Plek $plek, array $data): void` – gevalideerde velden rechthebbende, overledenen, monument, eind, overeenkomst, notitie.
- `BetalingRegistreren(Grafrecht $recht, int $jaar): Nota` – jaarnota status betaald uit `Jaarregels`; al betaald → "Dit jaar is al betaald".
- `RechtLatenVervallen(Grafrecht $recht): void` – alleen als eind < vandaag, anders "Het grafrecht is nog niet verlopen".

- [ ] Step 1: Tests: uitgeven 2027-01-01 → 2057-01-01 maakt nota 17500; kindergraf in 2028 → 9500; 40 jaar → fout
  "Uitgiftetermijn moet tussen 25 en 30 jaar liggen" (Review Focus 5); tweede uitgifte zelfde plek → "Deze plek is net
  uitgegeven" (Review Focus 4); meelezer → `AuthorizationException` en niets opgeslagen (Review Focus 1); verlengen 5 →
  fout, 20 → eind + 20; betaling 2026 tweemaal → fout; vervallen bij toekomstig eind → fout.
- [ ] Step 2: FAIL. Step 3: implementeren. Step 4: PASS. Commit `Acties voor uitgeven, verlengen, betalen en vervallen`.

### Task 6: Startgegevens Easterein

**Files:** `scripts/indeling-naar-json.mjs` (leest `js/indeling.js`, schrijft per plek code, zijde, rij, nummer, kolom,
deel, delen, soort) → `tsjerkhof/database/data/easterein-indeling.json`; `database/seeders/EastereinSeeder.php`
(organisatie `easterein`, instellingen uit Global Constraints, 830 plekken, vlakken kerk/sacristie/pad);
`database/seeders/DemoDossiersSeeder.php` (alleen lokaal/staging: fictieve dossiers zoals de demo).

- [ ] Step 1: Test `EastereinSeederTest`: 830 plekken, waarvan 814 graven/kindergraven en 16 urnvakken; `17K-02` is
  kindergraf deel 2 van 2; rij `24` heeft 23 plekken.
- [ ] Step 2: FAIL. Step 3: implementeren. Step 4: PASS. Commit `Indeling Easterein als startgegevens`.

### Task 7: Schermen voor de kerk (Livewire + Flux)

**Files:** `app/Livewire/Overzicht.php` (tellingen per status, aandachtlijsten); `Plattegrond.php` +
`resources/views/components/plattegrond.blade.php` (SVG zoals `drawMap` in `js/app.js`: rijen/kolommen/vlakken per zijde,
kleur per `GrafStatus`, kindergraven gedeeld vak, urnwand); `Register.php` (zoeken op naam/code/rechthebbende, accent- en
hoofdletterongevoelig; filter per status en "gegevens ontbreken"); `Dossier.php` (tonen, bewerken, uitgeven, verlengen,
betaling, vervallen via de acties uit Task 5; knoppen alleen bij `@can`); `Instellingen.php` (tarieven per periode,
termijnen; alleen beheerder); `Gebruikers.php` (leden, rol wijzigen, verwijderen, uitnodigen).

- [ ] Step 1: Livewire-tests: `Overzicht` toont de tellingen van de factory-data; `Register` met zoekterm `janke` vindt
  `Jânke Hoekstra`; `Dossier` als meelezer: `assertDontSee('Dossier bewerken')` en `call('uitgeven', …)` → 403;
  als beheerder uitgeven → status "Actief" zichtbaar; `Instellingen` opslaan onderhoud graf 2028 = 2300 →
  `Tarieven::op('onderhoudGraf', 2028) === 2300`.
- [ ] Step 2: FAIL. Step 3: implementeren. Step 4: PASS.
- [ ] Step 5: `php artisan serve` + Playwright-screenshots van overzicht en dossier op 1280 en 400 px; geen consolefouten,
  geen horizontale overloop buiten de plattegrond. Commit `Schermen voor de kerk`.

### Task 8: Uitnodigen en platformbeheer (Filament)

**Files:** `app/Acties/GebruikerUitnodigen.php` (`(Organisatie $o, string $email, string $rol): User` – bestaande user →
alleen lidmaatschap; nieuwe → user zonder wachtwoord + `UitnodigingNotification` met link naar Fortify's wachtwoord
instellen via `Password::createToken`); Filament-paneel `/platform` (alleen `is_platformbeheerder`):
`OrganisatieResource` (slug-regel `^[a-z0-9-]{2,40}$`, naam, instellingen met standaardwaarden van Easterein), actie
"Beheerder uitnodigen".

- [ ] Step 1: Tests: beheerder nodigt `nieuw@voorbeeld.nl` uit als meelezer → user + lidmaatschap + notificatie
  (`Notification::fake`); meelezer nodigt uit → 403; gewone gebruiker op `/platform` → 403; slug `Easterein!` → validatiefout.
- [ ] Step 2: FAIL. Step 3: implementeren. Step 4: PASS. Commit `Uitnodigen en platformbeheer`.

### Task 9: Overdracht

**Files:** `tsjerkhof/README.md` (lokaal starten met Herd, seeders, tests); `docs/beheer.md` (hosting Laravel Cloud EU of
Forge + Hetzner, back-ups, Sentry, punten voor de verwerkersovereenkomst).

- [ ] Step 1: Volledige suite + Pint + Larastan groen, ook de MySQL-job in CI.
- [ ] Step 2: Commit en push; overzicht van wat werkt en wat in deel 2–4 komt voor de opdrachtgever en Christian.
