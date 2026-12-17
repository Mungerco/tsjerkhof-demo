# Tsjerkhof-app – technisch overzicht voor review

Doel van dit document: een developer laten toetsen of de gekozen stack de beste is voor de lange termijn, vóórdat
deel 1 gebouwd wordt. Per keuze: wat er nu voorgesteld is, de alternatieven, de afwegingen en wat we graag van je horen.

Achtergrond: functioneel ontwerp in `docs/superpowers/specs/2026-12-17-tsjerkhof-app-design.md`, bouwplan deel 1 in
`docs/superpowers/plans/2026-12-18-tsjerkhof-app-deel1-basis.md`, werkende demo nu in de hoofdmap
(`index.html`, `js/`; verhuist in deel 1 naar `demo/`), live: https://wynserdyk43.github.io/tsjerkhof-demo/.

## Uitgangspunten die de keuzes sturen

- **Gebruikers:** vrijwillige administrateurs en kerkrentmeesters; weinig gelijktijdige gebruikers (2–5 per kerk).
- **Schaal:** per begraafplaats ±500–1.500 plekken; doel uit het businessplan 10 → 250 begraafplaatsen. Datavolume is
  klein; het gaat om betrouwbaarheid, niet om performance.
- **Budget:** abonnement ±€29–79 per maand per kerk. Vaste kosten van het platform moeten laag blijven.
- **AVG:** persoonsgegevens van rechthebbenden (naam, adres, contact, betalingen). Hosting in de EU,
  verwerkersovereenkomsten, toegang strikt per kerk. De kerk is verwerkingsverantwoordelijke.
- **Onderhoud:** voorlopig één ontwikkelaar (deels met AI-ondersteuning). Eenvoud en leesbaarheid wegen zwaar.
- **Functies met risico:** geld (tarieven per periode, nota's, afkoop met jaarlijkse vrijval), en een flexibele
  Excel-import van rommelige bestanden.

## Overzicht van de voorgestelde stack

| Laag | Voorstel | Belangrijkste alternatief |
|---|---|---|
| Database | Postgres (Supabase) | Postgres bij een andere EU-host |
| Backend / API | Supabase: auto-API + Row Level Security + SQL-functies + 1 Edge Function | Eigen API (Node/TypeScript, Laravel of Django) |
| Inloggen | Supabase Auth (e-mail + wachtwoord, uitnodigen) | Auth in eigen backend, of Clerk/Auth0 |
| Bestanden | Supabase Storage (privé-bucket per kerk) | S3-compatibel bij EU-host |
| Frontend | HTML + JavaScript-modules, geen bouwstap | TypeScript + framework (SvelteKit, React/Next, Vue) |
| Hosting frontend | GitHub Pages | Cloudflare Pages / Netlify / Vercel met eigen domein |
| Tests | `node:test` + lokale Postgres 16 met nagebootst auth-schema | Supabase CLI lokaal (Docker) + pgTAP + Playwright |
| E-mail | Supabase-testmail, later SMTP | Postmark / Brevo / Mailgun EU |

## Keuzes in detail

### 1. Supabase als backend
**Voorstel:** Supabase Pro in regio Frankfurt. Postgres met Row Level Security (RLS) per kerk; schrijfacties via
SQL-functies (`graf_uitgeven`, `grafrecht_verlengen`, …) die zelf rechten en regels uit het reglement controleren.
Eén Edge Function voor uitnodigen (heeft de service-sleutel nodig).

**Waarom:** geen eigen server om te onderhouden; inloggen, back-ups en opslag inbegrepen; ±$25 per maand.
Het datamodel is gewone Postgres: de lock-in zit vooral in Auth en de auto-API, niet in de data.

**Alternatieven:**
- *Eigen backend* (bijv. Node/TypeScript met Fastify of NestJS, of Laravel/Django) op een EU-host met managed Postgres.
  Meer controle en bedrijfslogica in één taal, makkelijker te unit-testen; maar je onderhoudt zelf server, auth,
  sessies, back-ups en beveiligingsupdates.
- *Firebase:* afgeraden (NoSQL past slecht bij geld en relaties; EU-dataregio's beperkter).
- *PocketBase / Appwrite self-hosted:* goedkoop, maar zelf beheren en back-uppen.

**Risico's:** bedrijfslogica verdeeld over SQL-functies en JavaScript; RLS-fouten zijn stil (je ziet "niets" in plaats
van een fout). Afgevangen met RLS-tests per rol in CI.

**Vraag aan jou:** ben je comfortabel met logica in PL/pgSQL, of wil je die liever in TypeScript (Edge Functions of een
eigen API) en de database "dom" houden?

### 2. Meerdere kerken in één database
**Voorstel:** gedeelde tabellen met `organisatie_id` en RLS-policies (`is_lid`, `is_beheerder`, `is_platform`).
Adres per kerk: `…/easterein`.

**Alternatieven:** schema per kerk, of database/project per kerk. Sterkere scheiding, maar migraties en rapportage over
kerken heen worden veel zwaarder. Bij ≤250 kleine kerken is gedeeld schema gangbaar.

**Vraag:** akkoord met gedeeld schema? Willen we ooit kerken als losse "export" kunnen meegeven bij opzegging
(dan nu al een export per organisatie ontwerpen)?

### 3. Frontend zonder bouwstap
**Voorstel:** HTML + ES-modules, supabase-js en SheetJS als UMD van een CDN met vaste versie. Zo is de demo gebouwd.

**Waarom:** nul tooling, direct te lezen en te wijzigen, geen afhankelijkheden om bij te werken.

**Alternatief:** TypeScript + framework (SvelteKit of React/Next.js) met componenten, typecontrole en een bouwstap.

**Eerlijke afweging:** voor deel 1 (schermen van de demo op echte data) volstaat de huidige aanpak. Deel 2 en 3
(nota's, afkoop, een importwizard met kolomkoppeling en voorbeeld) worden aanzienlijk complexer; daar gaan types en
componenten tellen, en de Supabase-types (`supabase gen types`) helpen fouten in geldberekeningen te voorkomen.
Overstappen wordt duurder naarmate er meer schermen zijn.

**Vraag:** blijven we zonder bouwstap, of stappen we nú over op TypeScript (+ framework)? Als je overstap adviseert:
welk framework, en zou je het platform dan ook op Vercel/Netlify/Cloudflare zetten?

### 4. Hosting van de frontend
**Voorstel nu:** GitHub Pages met een `404.html`-terugval zodat `…/easterein` direct werkt. Later een eigen domein.

**Alternatieven:** Cloudflare Pages, Netlify of Vercel: echte rewrites, beveiligingsheaders (CSP, HSTS), preview per
pull request, eigen domein met HTTPS. Allemaal gratis of goedkoop bij deze schaal.

**Vraag:** zodra er een naam/domein is, overstappen naar een van deze? Welke heeft je voorkeur (ook i.v.m. EU)?

### 5. Waar de rekenregels leven
Tarieven per periode, kindergraf-percentage, termijnen (uitgifte 25–30 jaar, verlenging 10–30 jaar), nota-ronde en
straks afkoop met lineaire vrijval. Nu staan ze in `lib/regels.js` (voor schermen en demo) én worden ze in SQL-functies
afgedwongen (voor juistheid en veiligheid).

**Risico:** twee implementaties die uit elkaar kunnen lopen.

**Opties:** (a) SQL is de bron van waarheid, JavaScript toont alleen wat de database teruggeeft; (b) logica in
TypeScript in Edge Functions, database alleen opslag + RLS; (c) beide houden, met dezelfde testgevallen tegen beide.

**Vraag:** welke optie heeft je voorkeur?

### 6. Testen en omgevingen
**Voorstel:** pure functies met `node:test`; database-tests tegen een tijdelijke lokale Postgres 16 met een nagebootst
`auth`-schema (`auth.uid()` uit een sessie-instelling); Playwright voor schermen.

**Alternatief:** Supabase CLI lokaal (Docker) met de echte Auth/Storage + pgTAP; GitHub Actions in CI.

**Ook nodig:** een aparte staging-omgeving (tweede Supabase-project) naast productie, zodat migraties eerst getest worden.

**Vraag:** wil je de Supabase CLI-route en staging vanaf het begin?

### 7. Excel-import
**Voorstel:** het bestand wordt in de browser gelezen (SheetJS), de beheerder koppelt kolommen, ziet een voorbeeld en
probleemlijst, en daarna gaat alles in één transactie naar de database (`import_register(org, rows jsonb)`).
Persoonsgegevens gaan zo niet als bestand naar een server.

**Alternatief:** upload naar opslag en verwerking in een Edge Function (beter voor grote bestanden en herhaalbaarheid,
maar het ruwe bestand staat dan ergens opgeslagen).

### 8. Wijzigingslog en inzage
Triggers schrijven elke wijziging (oud/nieuw als JSON) naar `wijzigingslog`. Inzage door de platformbeheerder wordt
apart gelogd. **Vraag:** voldoende, of willen we bewaartermijnen en een export per kerk?

### 9. Beveiliging
- RLS op elke tabel; service-sleutel alleen in de Edge Function.
- Registreren uit, alleen uitnodigen.
- Advies: tweestapsverificatie (Supabase MFA, TOTP) verplicht voor beheerders en platformbeheerder.
- Beveiligingsheaders vergen een host met headers (punt 4).

### 10. E-mail en documenten
- Uitnodigingen en wachtwoord-herstel via SMTP met eigen domein (Postmark, Brevo of Mailgun EU).
- Nota's en brieven in versie 1 als printbare pagina (browser → PDF). Later eventueel server-side PDF en verzending per
  e-mail.

### 11. Kosten (indicatie per maand)
Supabase Pro ±$25 (plus eventueel point-in-time-herstel), e-maildienst €0–15, hosting €0, domein ±€1. Totaal ±€30–45
per maand voor het hele platform, onafhankelijk van het aantal kerken tot ruim boven de 100.

## Samengevat: waar we je oordeel over vragen
1. Supabase (logica deels in SQL) of eigen backend?
2. Nu al TypeScript + framework, of eerst zonder bouwstap?
3. Hosting: wanneer en waarheen van GitHub Pages af?
4. Bron van waarheid voor de rekenregels (SQL, TypeScript of beide met gedeelde tests)?
5. Supabase CLI + staging vanaf dag één?
6. Iets wat je mist voor de lange termijn (monitoring, foutmeldingen, back-up-tests, exportrecht van kerken)?
