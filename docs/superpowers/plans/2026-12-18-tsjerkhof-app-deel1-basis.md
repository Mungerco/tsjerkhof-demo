# Tsjerkhof-app deel 1 – basis: database, inloggen, organisaties en grafdossiers

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Een werkende webapplicatie waarin gebruikers van een kerk inloggen op `…/<slug>`, de plattegrond en het register
van hun eigen begraafplaats zien, dossiers bewerken, graven uitgeven en verlengen, betalingen registreren, tarieven beheren
en collega's uitnodigen – met gegevens in Supabase, afgeschermd per organisatie.

**Architecture:** Statische frontend (HTML + ES-modules, geen bouwstap) op GitHub Pages, met supabase-js voor inloggen en
data. Alle toegangsregels zitten in Postgres (Row Level Security + SQL-functies), zodat de frontend niets kan omzeilen.
Pure rekenregels (status, tarieven, verlenging) worden gedeeld door demo en app en met `node --test` getest; de database
wordt getest tegen een lokale Postgres 16 met een nagebootst `auth`-schema.

**Tech Stack:** Postgres 16 / Supabase (Auth, Storage, Edge Functions), supabase-js 2 (UMD van cdn.jsdelivr.net, vaste
versie), vanilla JS-modules, Node 22 (`node:test`, npm-pakket `pg` alleen voor tests), Deno voor de Edge Function.

**Spec:** `docs/superpowers/specs/2026-12-17-tsjerkhof-app-design.md`

**Vervolgplannen (elk eigen plan, na dit deel):**
- Deel 2 – Nota's en afkoop: jaarlijkse en eenmalige nota's, verlengingsbrieven met procedurestatus (art. 15), afkoop met
  vrijvalschema en jaarrapport, achterstandenlijst, CSV-export.
- Deel 3 – Import: flexibele Excel/CSV-import (indeling, rechthebbenden/grafrechten, betalingen) met kolomkoppeling,
  splitsen, voorbeeld en probleemlijst; eerste import van Easterein.
- Deel 4 – Indeling bewerken, PDF-akten in opslag, platformscherm uitbreiden, eigen domein en SMTP.

## Global Constraints
- Persoonsgegevens alleen in Supabase-regio EU (Frankfurt); niets zonder inlog bereikbaar.
- Een gebruiker ziet en wijzigt alleen organisaties waarvan hij lid is; platformbeheerder mag alle organisaties lezen,
  inzage wordt gelogd; wijzigen alleen als beheerder-lid.
- Rollen: `beheerder` (alles binnen organisatie), `meelezer` (alleen lezen).
- Plekcode `rij-nummer` met nummer op 2 cijfers (`12-07`, `17K-03`), urnvakken `U-01`…`U-16`; uniek per organisatie.
- Statussen: `vrij`, `actief`, `loopt-af` (eind ≤ vandaag + 365 dagen), `verlopen`, plus `vervallen` (beheerder heeft
  het recht laten vervallen; niet uitgeefbaar).
- Termijnen per organisatie in `organisaties.instellingen`: Easterein `uitgifte_min 25`, `uitgifte_max 30`,
  `verleng_min 10`, `verleng_max 30`, `kind_factor 0.5`; tarieven = `DEFAULT_TARIFFS` uit `lib/regels.js`.
- De geheime Supabase service-sleutel komt nooit in de frontend of in de repository.
- Frontend zonder bouwstap; bibliotheken als UMD met vaste versie; teksten in het Nederlands.
- De demo blijft werken op `…/demo/` met fictieve gegevens.

## Review Focus
1. Meelezer roept een schrijffunctie rechtstreeks aan (via de console) → database weigert met een foutmelding. (Task 2)
2. Gebruiker opent `…/wommels` zonder lid te zijn → melding "Geen toegang tot deze begraafplaats", geen gegevens geladen. (Task 2, 6)
3. Verlengen of uitgeven buiten de termijnen van de organisatie (bijv. 5 of 40 jaar) → geweigerd door de database, niet alleen door het scherm. (Task 3)
4. Twee beheerders geven tegelijk dezelfde vrije plek uit → één slaagt, de ander krijgt "Deze plek is net uitgegeven". (Task 3)
5. Sessie verlopen tijdens het bewerken → melding en terug naar inloggen, zonder stille dataverlies van het formulier (formulier blijft staan). (Task 7)

---

### Task 1: Gedeelde rekenregels en herindeling repository

**Files:**
- Create: `lib/regels.js` (uit `js/model.js`: `DEFAULT_TARIFFS`, `TARIEF_NAMEN`, `tariffAt`, `graveStatus`, `missing`, `stats`, `search`, `norm`, `yearLines`, `invoiceRun`, `verleng`, `locatie`, `toCsv`, `euro`, `iso`, `parse`, `addYears`)
- Create: `demo/index.html`, `demo/js/app.js`, `demo/js/voorbeelddata.js` (`makeData`, `plekken`), `demo/js/indeling.js` (verplaatst)
- Delete: `index.html`, `js/` (na verplaatsen)
- Modify: `test/model.test.mjs` → `test/regels.test.mjs` (imports aanpassen)

**Interfaces:**
- Produces: `lib/regels.js` met bovenstaande exports, signaturen ongewijzigd t.o.v. `js/model.js`, plus
  `verleng(g, jaren, termijnen = { verleng_min: 10, verleng_max: 30 })` en
  `graveStatus(g, today)` die `'vervallen'` teruggeeft als `g.vervallen === true`.

- [ ] **Step 1:** Voeg tests toe aan `test/regels.test.mjs`:
  `verleng(grave(), 5, { verleng_min: 5, verleng_max: 15 }).eind === '2036-05-10'`; `assert.throws(() => verleng(grave(), 20, { verleng_min: 5, verleng_max: 15 }))`;
  `graveStatus(grave({ vervallen: true }), today) === 'vervallen'`.
- [ ] **Step 2:** Run `node --test test/` → FAIL (module `lib/regels.js` bestaat niet).
- [ ] **Step 3:** Verplaats de functies naar `lib/regels.js`; `demo/js/voorbeelddata.js` importeert uit `../../lib/regels.js`; demo-pagina naar `demo/`; `stats` telt `vervallen`.
- [ ] **Step 4:** Run `node --test test/` → PASS (alle bestaande + nieuwe tests). Open `http://localhost:8123/demo/` met Playwright: 830 plekken getekend over N/Z/U, geen consolefouten.
- [ ] **Step 5:** Commit `Gedeelde rekenregels in lib/, demo naar /demo`.

### Task 2: Database-schema en toegangsregels

**Files:**
- Create: `supabase/migrations/20261218000100_schema.sql`, `supabase/migrations/20261218000200_rls.sql`
- Create: `test/db/stub-auth.sql` (alleen lokaal: schema `auth` met tabel `users(id uuid, email text)` en `auth.uid()` = `current_setting('request.jwt.claim.sub', true)::uuid`; rollen `authenticated`, `anon`)
- Create: `test/db/helpers.mjs` (start tijdelijke Postgres 16 met `initdb`/`pg_ctl` op poort 54329 in een tmp-map, laadt stub + migraties, `asUser(uuid)` zet rol `authenticated` + claim), `test/db/rls.test.mjs`
- Modify: `package.json` (devDependency `pg`), `.gitignore` (`node_modules/`)

**Interfaces:**
- Produces tabellen: `organisaties(id uuid pk, slug text unique check (slug ~ '^[a-z0-9-]{2,40}$'), naam text, instellingen jsonb)`,
  `lidmaatschappen(organisatie_id, gebruiker_id, rol text check in ('beheerder','meelezer'), pk(org,gebruiker))`,
  `platformbeheerders(gebruiker_id pk)`,
  `plekken(id, organisatie_id, code, zijde, rij, nummer int, kolom int, deel int, delen int, soort text check in ('graf','kindergraf','urnvak'), niet_uitgeven bool, zerk bool, monument_type, monument_materiaal, monument_staat, unique(organisatie_id, code))`,
  `rechthebbenden(id, organisatie_id, naam, adres, postcode, plaats, email, telefoon)`,
  `grafrechten(id, organisatie_id, plek_id, rechthebbende_id null, begin date, eind date, lopend bool, vervallen bool default false, overeenkomst bool, betaald_tot int null)` met partiële unique index `(plek_id) where lopend`,
  `overledenen(id, organisatie_id, plek_id, naam, geboren date, overleden date, begraven date)`,
  `nota_s(id, organisatie_id, grafrecht_id, soort text check in ('jaarlijks','eenmalig'), jaar int, regels jsonb, totaal numeric(10,2), status text check in ('concept','verzonden','betaald'), betaald_op date)`,
  `notities(id, organisatie_id, plek_id, tekst, gebruiker_id, gemaakt timestamptz)`,
  `wijzigingslog(id bigserial, organisatie_id, gebruiker_id, tabel, rij_id, actie, oud jsonb, nieuw jsonb, tijd timestamptz)`.
- Produces SQL-functies (security definer, `search_path = public`): `is_lid(org uuid) → bool`, `is_beheerder(org uuid) → bool`, `is_platform() → bool`.
- RLS: select op alle organisatietabellen als `is_lid(organisatie_id) or is_platform()`; insert/update/delete alleen `is_beheerder(organisatie_id)`; `wijzigingslog` alleen select; `lidmaatschappen` select voor leden van die org, wijzigen alleen beheerder; `organisaties` select voor leden/platform, insert alleen platform.
- Trigger `log_wijziging()` op alle organisatietabellen vult `wijzigingslog` (oud/nieuw als jsonb, `auth.uid()`).

- [ ] **Step 1:** Schrijf `test/db/rls.test.mjs` met twee organisaties (`easterein`, `wommels`) en gebruikers A (beheerder easterein), B (meelezer easterein), C (beheerder wommels), P (platform):
  - `A ziet plekken van easterein, niet van wommels`: count(easterein) = 3, count(wommels) = 0
  - `B kan niet schrijven`: `update plekken set zerk = true` als B → 0 rijen; `insert into notities` als B → fout `new row violates row-level security`
  - `C ziet niets van easterein` (Review Focus 2)
  - `P leest beide, kan niet schrijven`: select count = 5; update als P → 0 rijen
  - `wijziging door A staat in wijzigingslog met gebruiker A en oud/nieuw`
  - `slug-check`: insert slug `'Easterein!'` → fout
- [ ] **Step 2:** Run `node --test test/db/` → FAIL (migraties ontbreken).
- [ ] **Step 3:** Schrijf beide migraties volgens de Interfaces.
- [ ] **Step 4:** Run `node --test test/db/` → PASS.
- [ ] **Step 5:** Commit `Databaseschema met toegangsregels per organisatie`.

### Task 3: Databasefuncties voor dossierhandelingen

**Files:**
- Create: `supabase/migrations/20261218000300_functies.sql`
- Test: `test/db/functies.test.mjs`

**Interfaces:**
- Consumes: schema en `is_beheerder` uit Task 2.
- Produces (alle `security invoker`, controleren `is_beheerder`, geven bij weigering `raise exception` met Nederlandse tekst):
  - `graf_uitgeven(p_plek uuid, p_begin date, p_eind date, p_rechthebbende jsonb, p_overledene jsonb) → uuid` (grafrecht-id); weigert als plek een lopend recht heeft (`'Deze plek is net uitgegeven'`), `niet_uitgeven` is, of termijn buiten `uitgifte_min..max` (urnvak: geen termijncheck); maakt eenmalige nota met uitgiftetarief van `extract(year from p_begin)` × kind_factor bij kindergraf, status `concept`.
  - `grafrecht_verlengen(p_recht uuid, p_jaren int) → date` (nieuwe eind); weigert buiten `verleng_min..max`.
  - `dossier_opslaan(p_plek uuid, p_data jsonb) → void` (rechthebbende, overledenen, monument, eind, overeenkomst).
  - `betaling_registreren(p_recht uuid, p_jaar int, p_bedrag numeric) → uuid` (nota jaarlijks, status betaald).
  - `recht_laten_vervallen(p_recht uuid) → void` (alleen als eind < vandaag; zet `vervallen`, `lopend=false`).
  - `organisatie_aanmaken(p_slug text, p_naam text, p_instellingen jsonb) → uuid` (alleen `is_platform()`).
  - `log_inzage(p_org uuid) → void` (schrijft `actie='inzage'` als `is_platform() and not is_lid(p_org)`).
  - Tarief opzoeken in SQL: `tarief(p_org uuid, p_soort text, p_jaar int) → numeric` met dezelfde periodelogica als `tariffAt`.

- [ ] **Step 1:** Tests in `test/db/functies.test.mjs`:
  - `uitgeven 30 jaar slaagt en maakt nota 175` (begin 2027-01-01, eind 2057-01-01): nota totaal = 175.00
  - `uitgeven kindergraf in 2028 → nota 95` (190 × 0.5)
  - `uitgeven 40 jaar → fout 'Uitgiftetermijn moet tussen 25 en 30 jaar liggen'` (Review Focus 3)
  - `twee keer uitgeven zelfde plek → tweede fout 'Deze plek is net uitgegeven'` (Review Focus 4; twee verbindingen, beide in transactie, tweede blokkeert op unique index en faalt)
  - `verlengen 5 jaar → fout`, `verlengen 20 jaar → eind + 20 jaar`
  - `meelezer roept graf_uitgeven aan → fout 'Alleen beheerders mogen dit doen'` (Review Focus 1)
  - `tarief(org,'onderhoudGraf',2033) = 27.5`
  - `recht_laten_vervallen voor lopend recht met eind in de toekomst → fout`
- [ ] **Step 2:** Run `node --test test/db/functies.test.mjs` → FAIL.
- [ ] **Step 3:** Implementeer de functies.
- [ ] **Step 4:** Run `node --test test/` → PASS.
- [ ] **Step 5:** Commit `Databasefuncties voor uitgeven, verlengen, betalen en vervallen`.

### Task 4: Startgegevens Easterein en uitnodigen van gebruikers

**Files:**
- Create: `supabase/seed/easterein-indeling.sql` (gegenereerd door `scripts/indeling-naar-sql.mjs` uit `demo/js/indeling.js`: 814 graven + 16 urnvakken als `plekken`, geen persoonsgegevens)
- Create: `scripts/indeling-naar-sql.mjs`
- Create: `supabase/functions/uitnodigen/index.ts` (Deno; body `{ organisatie_id, email, rol }`; controleert met de JWT van de aanroeper via `rpc('is_beheerder')` of `is_platform`; dan `auth.admin.inviteUserByEmail(email, { redirectTo: <app-url>/<slug>/ })` met service-sleutel uit omgevingsvariabele; voegt lidmaatschap toe; bestaande gebruiker → alleen lidmaatschap)
- Test: `test/db/seed.test.mjs`

**Interfaces:**
- Consumes: `organisatie_aanmaken` (Task 3).
- Produces: `scripts/indeling-naar-sql.mjs <slug>` → SQL op stdout; Edge Function-endpoint `POST /functions/v1/uitnodigen`.

- [ ] **Step 1:** Test `seed geeft 830 plekken, 814 graven, 16 urnvakken, 17K-02 is kindergraf met deel 1/2`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Schrijf script en seed; schrijf de Edge Function (handmatig getest in Task 8 tegen het echte project).
- [ ] **Step 4:** Run `node --test test/` → PASS; `deno check supabase/functions/uitnodigen/index.ts` → geen fouten (Deno via npm `deno` als dat lukt, anders overslaan en melden).
- [ ] **Step 5:** Commit `Indeling Easterein als startgegevens en uitnodigfunctie`.

### Task 5: Data-laag frontend

**Files:**
- Create: `app/js/config.js` (`SUPABASE_URL`, `SUPABASE_ANON_KEY` – publieke waarden, ingevuld in Task 8), `app/js/db.js`
- Test: `test/db.test.mjs` (met een nep-client die dezelfde vorm heeft als supabase-js `from().select()` / `rpc()`)

**Interfaces:**
- Consumes: tabellen/functies uit Task 2–3; `lib/regels.js`.
- Produces in `app/js/db.js` (alle async, gooien `Error` met Nederlandse melding):
  `maakClient(config) → client`, `huidigeGebruiker(client) → {id,email}|null`, `inloggen(client, email, wachtwoord)`, `uitloggen(client)`, `wachtwoordVergeten(client, email)`,
  `laadOrganisatie(client, slug) → {id, slug, naam, instellingen, rol: 'beheerder'|'meelezer'|'platform'}` (null → "Geen toegang tot deze begraafplaats"),
  `laadPlekken(client, orgId) → Grave[]` in **dezelfde vorm als de demo** (`id`=code, `zijde`, `rij`, `nr`, `col`, `slot`, `slots`, `kind`, `type`, `recht{begin,eind,id}`, `vervallen`, `rechthebbende`, `overledenen[]`, `zerk`, `monument`, `betalingen[{jaar,bedrag,omschrijving}]` uit betaalde nota's, `notities`, `overeenkomst`, `afkoopTot: null`),
  `graafUitgeven(client, plekUuid, gegevens)`, `verlengen(client, rechtId, jaren)`, `dossierOpslaan(client, plekUuid, data)`, `betalingRegistreren(client, rechtId, jaar, bedrag)`, `rechtLatenVervallen(client, rechtId)`,
  `tarievenOpslaan(client, orgId, instellingen)`, `leden(client, orgId) → [{gebruiker_id, email, rol}]`, `lidRolWijzigen`, `lidVerwijderen`, `uitnodigen(client, orgId, email, rol)`.
- Grave-objecten krijgen extra veld `uuid` (plek-id in database) naast `id` (code).

- [ ] **Step 1:** Tests: `laadPlekken zet databaserijen om naar demo-vorm` (één plek met recht, rechthebbende, twee overledenen, betaalde nota 2025 → `betalingen[0].jaar === 2025`, `graveStatus` werkt erop); `laadOrganisatie zonder rij → fout 'Geen toegang tot deze begraafplaats'`; `rpc-fout wordt doorgegeven met de Nederlandse tekst uit de database`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implementeer `db.js` (omzetting in pure functie `naarGraves(rijen)` die apart getest wordt).
- [ ] **Step 4:** Run `node --test test/` → PASS.
- [ ] **Step 5:** Commit `Data-laag voor de app`.

### Task 6: App-schil: inloggen, organisatie-adres, navigatie

**Files:**
- Create: `app/index.html` (stijl van de demo; schermen: inloggen, wachtwoord vergeten/nieuw wachtwoord, "kies begraafplaats", "geen toegang", plus de demo-schermen), `app/js/app.js`, `app/js/router.js`
- Create: `index.html` (root: doorsturen naar `app/`), `404.html` (bewaart pad in `sessionStorage` en stuurt naar `app/`; `router.js` zet het pad terug met `history.replaceState`)

**Interfaces:**
- Consumes: `db.js` (Task 5).
- Produces: `router.js` → `leesRoute(location, basis) → { slug, scherm }` en `naar(slug, scherm)`; adressen `<basis>/<slug>/` (overzicht), `<basis>/<slug>/register`, `/instellingen`, `/gebruikers`; `<basis>/` = kies begraafplaats (één lidmaatschap → direct door); `<basis>/platform` = platformscherm.
  `basis` = `/tsjerkhof-demo` op GitHub Pages, `''` lokaal (afgeleid uit `config.js`).

- [ ] **Step 1:** Tests voor `leesRoute`: `('/tsjerkhof-demo/easterein/register', '/tsjerkhof-demo') → {slug:'easterein', scherm:'register'}`; `('/tsjerkhof-demo/', …) → {slug:null, scherm:'kies'}`; `('/tsjerkhof-demo/platform', …) → {slug:null, scherm:'platform'}`; onbekend scherm → `'overzicht'`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implementeer router en schil; niet-ingelogd → inlogscherm, daarna terug naar het gevraagde adres; `laadOrganisatie` fout → scherm "Geen toegang tot deze begraafplaats" met uitlogknop (Review Focus 2); platform zonder lidmaatschap → `log_inzage` en balk "Inzage als platformbeheerder".
- [ ] **Step 4:** `node --test test/` → PASS; Playwright tegen lokale server met nep-config: inlogscherm zichtbaar op `/easterein/`, geen consolefouten.
- [ ] **Step 5:** Commit `App-schil met inloggen en adres per kerk`.

### Task 7: Schermen op echte data

**Files:**
- Modify: `app/js/app.js` (overzicht, plattegrond N/Z/U, register, dossierpaneel met bewerken/uitgeven/verlengen/betaling/vervallen, instellingen met tarieven, gebruikersbeheer); hergebruik de tekenfuncties van `demo/js/app.js` door ze te verplaatsen naar `lib/plattegrond.js` (`tekenPlattegrond(svg, graves, rijen, kolommen, zijde, opties)`)
- Create: `lib/plattegrond.js`; Modify: `demo/js/app.js` (gebruikt `lib/plattegrond.js`)

**Interfaces:**
- Consumes: alles uit Task 5–6; `RIJEN`/`KOLOMMEN` worden in de app afgeleid uit de plekken van de organisatie: `rijenUitPlekken(graves) → { RIJEN, KOLOMMEN }` in `lib/plattegrond.js` (vlakken kerk/sacristie/pad: voorlopig uit `organisaties.instellingen.vlakken`, Easterein gevuld uit de demo).
- Meelezer: alle bewerkknoppen weg; beheerder: zoals de demo, maar elke handeling roept `db.js` aan en herlaadt daarna de plek.

- [ ] **Step 1:** Test `rijenUitPlekken` op de seed van Easterein geeft 48 rijen, `KOLOMMEN = {N:20, Z:25}`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implementeer; databasefout → melding bovenaan het paneel met de tekst uit de database; sessie verlopen (401) → melding "Je sessie is verlopen, log opnieuw in", formulier blijft staan, inlogvenster als overlay (Review Focus 5).
- [ ] **Step 4:** `node --test test/` → PASS; Playwright met nep-client (Task 5): als beheerder graf uitgeven → status actief; als meelezer geen knop "Dossier bewerken"; demo `/demo/` werkt nog.
- [ ] **Step 5:** Commit `Schermen van de app op echte data`.

### Task 8: Koppelen aan het Supabase-project en eerste gebruikers

Vereist van de opdrachtgever: Supabase Pro-project in regio Frankfurt, en via het beveiligde formulier een persoonlijke toegangssleutel voor `api.supabase.com`.

**Files:**
- Modify: `app/js/config.js` (project-URL en publieke anon-sleutel)
- Create: `docs/beheer.md` (hoe migraties draaien, gebruikers uitnodigen, back-ups, wat in de verwerkersovereenkomst moet)

- [ ] **Step 1:** Migraties en seed uitvoeren via de Supabase Management API (`POST /v1/projects/{ref}/database/query`); Edge Function `uitnodigen` uitrollen; geheim `SERVICE_ROLE_KEY` alleen als functiegeheim.
- [ ] **Step 2:** Auth-instellingen: site-URL en redirect-URL's op `https://wynserdyk43.github.io/tsjerkhof-demo/**`; registreren uitzetten (alleen uitnodigen).
- [ ] **Step 3:** Organisatie `easterein` aanmaken met de instellingen uit Global Constraints; opdrachtgever als platformbeheerder en beheerder van Easterein uitnodigen.
- [ ] **Step 4:** Controle op de live site: inloggen, plattegrond met 830 plekken, één testgraf uitgeven en weer verwijderen; een meelezer-testaccount ziet geen bewerkknoppen; een account zonder lidmaatschap krijgt "Geen toegang".
- [ ] **Step 5:** Commit en push; `docs/beheer.md` aan de opdrachtgever laten zien.
