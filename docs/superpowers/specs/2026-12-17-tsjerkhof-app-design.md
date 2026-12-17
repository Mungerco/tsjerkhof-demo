# Tsjerkhof-app – ontwerp volledige webapplicatie

Status: ontwerp, december 2026. Opdrachtgever: Kerk Easterein (pilot). Bouwt voort op de demo in deze repository.

## Doel en waarom
Kerkelijke begraafplaatsen houden hun grafregister nu bij in Excel en op papier. De Tsjerkhof-app vervangt dat door één
webapplicatie waarin per begraafplaats de graven, rechthebbenden, grafrechten, betalingen en documenten staan, met een
plattegrond, signalering van aflopende rechten en een jaarlijkse nota-ronde. Easterein is de eerste kerk; het product moet
vanaf het begin meerdere kerken bedienen (businessplan: herhaalbaar product, abonnement per begraafplaats).

## Doelen
- Eén webapplicatie, in de browser, zonder installatie; werkt op computer, tablet en telefoon.
- Meerdere organisaties (kerken), elk op een eigen adres: `…/easterein`, `…/wommels`.
- Per organisatie meerdere gebruikers met inlog; gebruikers zien en wijzigen alleen gegevens van hun eigen organisatie(s).
- Alle functies van de demo, maar met echte, gedeelde opslag: overzicht met plattegrond, grafregister met zoeken,
  grafdossier (bewerken, uitgeven, verlengen, betaling registreren, PDF-akte toevoegen), jaarnota's, verlengingsbrieven,
  instellingen met tarieven per periode.
- Overzetten van het bestaande register vanuit Excel.
- Een wijzigingslog: wie heeft wat wanneer veranderd.

## Niet-doelen (versie 1)
- De drone/AI-inspectiemodule (blijft een vooruitblik; komt in een latere fase, businessplan fase 3).
- Koppeling met een boekhoudpakket: export als CSV blijft de route.
- Nota's en brieven automatisch per e-mail versturen: versie 1 maakt ze klaar om te printen of als PDF op te slaan
  (via de printfunctie van de browser) en te kopiëren.
- Betaling via iDEAL of incasso.
- Een vrij tekenprogramma voor de plattegrond (de indeling komt uit een lijst, met een eenvoudige bewerkfunctie, zie Indeling).
- Facturatie van het abonnement aan de kerken zelf.

## Anti-doelen (mislukt, ook als het technisch werkt)
- Een gebruiker van de ene kerk kan gegevens van een andere kerk zien of wijzigen.
- Persoonsgegevens staan buiten de EU of zijn zonder inlog bereikbaar.
- De vrijwillige administrateur heeft meer werk dan met Excel, of raakt bij de import gegevens kwijt zonder het te merken.
- Bedragen op nota's wijken af van de tarievenlijst van de kerk.

## Begrippen en regels (Easterein, als standaard voor nieuwe kerken)
- Plek: graf, kindergraf of urnvak. Code = `rij-nummer` (bijv. `12-07`, `17K-03`); urnvakken `U-01` t/m `U-16`.
- Grafrecht: uitsluitend recht op een plek voor een periode (begin, eind) op naam van een rechthebbende.
  Reglement Easterein: uitgifte 25 tot 30 jaar (art. 13), verlenging telkens 10 tot 30 jaar (art. 15).
  Deze grenzen zijn per organisatie instelbaar.
- Status van een plek: vrij / actief / loopt af (eind binnen 12 maanden) / verlopen.
- Tarieven per periode (vanaf-jaar → bedrag) voor uitgifte, onderhoud graf, onderhoud zerk, delven, plaatsingsrecht,
  urnvak per jaar; kindergraven betalen een instelbaar percentage (Easterein 50%). Startwaarden Easterein: zie
  `js/model.js` (`DEFAULT_TARIFFS`), overgenomen uit de tarievenlijst van juni 2024.
- Afkoop van onderhoud: tot en met een jaar geen onderhoudsnota.
- Verlengingsprocedure (art. 15): brief aan de rechthebbende; zonder reactie binnen drie maanden een bekendmaking bij het
  graf en de ingang. De app toont per aflopend recht in welke stap het staat (brief verstuurd op …, bekendmaking op …).

## Afkoop en vrijval (besluit opdrachtgever)
Afkoop ineens komt veel voor. Een afkoopsom wordt in één keer ontvangen maar hoort boekhoudkundig bij de hele periode:
hij moet over de looptijd (vaak 20 jaar) jaarlijks "vrijvallen".
- Afkoop van onderhoud: bedrag volgens de afkooptabel van de kerk (Easterein 2023: per eenheid 10 jaar €207, 20 jaar
  €540, 30 jaar €891; graf en zerk zijn elk één eenheid; kindergraven de helft). De tabel is per organisatie instelbaar
  en per periode, net als de andere tarieven. De app stelt het bedrag voor; de beheerder kan het aanpassen.
- Afkoop of verlenging van grafrecht: volgens de tarievenlijst "op gespecificeerde berekening van het CvK". De beheerder
  voert het bedrag in (de app stelt het uitgiftetarief van dat jaar voor) met de looptijd 10, 20 of 30 jaar.
- Elke afkoop wordt vastgelegd met: plek, soort (onderhoud of grafrecht), bedrag, ontvangstdatum, ingangsjaar en
  looptijd. Tijdens de looptijd komt er geen onderhoudsnota (vervangt het veld "afgekocht t/m").
- Vrijval: lineair, bedrag ÷ looptijd per kalenderjaar, vanaf het ingangsjaar. Het eerste en laatste jaar tellen als heel
  jaar (eenvoudig en uitlegbaar; afwijken kan later per kerk).
- Rapport "Afkoop en vrijval" per boekjaar: vrijval in dat jaar (totaal en per afkoop), nieuw ontvangen afkoopsommen,
  stand van de nog niet vrijgevallen afkoopsommen aan begin en eind van het jaar (de balanspost). Exporteerbaar als CSV
  voor de boekhouding.
- Bij import: kolommen "afkoopbedrag", "afkoopdatum/ingangsjaar" en "looptijd" zijn koppelbaar; ontbreekt het bedrag maar is
  "afgekocht t/m" bekend, dan wordt het als afkoop zonder bedrag vastgelegd en in de probleemlijst gemeld (telt niet mee
  in de vrijval tot het bedrag is ingevuld).
- Achterstanden van vóór ingebruikname (keuze Claude): apart bijgehouden in een lijst, niet automatisch op de eerste nota.

## Gebruikers en rechten
- **Platformbeheerder** (de opdrachtnemer): maakt organisaties aan, nodigt de eerste beheerder uit en mag de gegevens van
  alle organisaties inzien (besluit opdrachtgever). Wijzigen doet hij alleen als hij ook beheerder van die organisatie is.
  Inzage door de platformbeheerder wordt in het wijzigingslog vastgelegd en hoort in de verwerkersovereenkomst.
- **Beheerder** van een organisatie: alles binnen die organisatie, inclusief gebruikers uitnodigen/verwijderen, tarieven,
  import en indeling.
- **Meelezer**: zoeken, plattegrond en dossiers bekijken, documenten openen. Niets wijzigen, geen import, geen instellingen.
- Iemand kan lid zijn van meer organisaties; na inloggen kiest hij er een (of gaat direct naar het adres van zijn kerk).
- Inloggen met e-mail en wachtwoord; nieuwe gebruikers krijgen een uitnodigingsmail en kiezen zelf hun wachtwoord;
  wachtwoord vergeten werkt via e-mail.

## Indeling per organisatie
Elke kerk heeft een eigen indeling. De indeling is een lijst plekken met: zijde/vak (vrije tekst, bijv. "Noordzijde"),
rij, nummer, kolom (positie in de rij), eventueel deel van een gedeeld vak (twee kindergraven in één vak), soort
(graf/kindergraf/urnvak) en optioneel "niet uitgeven". De app tekent daaruit de plattegrond per zijde/vak, zoals de demo.
Extra vlakken (kerk, sacristie, pad) zijn rechthoeken met label over rijen en kolommen.
De indeling wordt aangeleverd als Excel/CSV en ingelezen via hetzelfde importscherm. Daarna kan een beheerder de indeling
in de app bijwerken: plek toevoegen in een rij, lege plek weghalen of verschuiven, nummer wijzigen, plek op "niet uitgeven"
zetten. Een plek met een (vroeger) grafrecht of overledene kan niet weg. Easterein krijgt de indeling die nu in
`js/indeling.js` staat.

## Import uit Excel
1. Beheerder kiest het bestand (.xlsx of .csv); het wordt in de browser gelezen, niet als bestand opgeslagen.
2. Kies het werkblad, wijs per kolom aan wat erin staat (rij, nummer, overledene, datum begraven, rechthebbende, adres,
   postcode, plaats, e-mail, telefoon, begindatum, einddatum, zerk ja/nee, afgekocht t/m, laatst betaald jaar, notitie).
   De koppeling wordt per organisatie onthouden.
3. Voorbeeld: aantallen nieuw/gewijzigd/ongewijzigd, en regels met problemen (onbekende plek, onleesbare datum, einddatum
   vóór begindatum, dubbele plek). Problemen worden niet stil overgeslagen: ze staan in een lijst die je kunt kopiëren.
4. Pas na akkoord wordt alles in één keer opgeslagen (alles of niets) en in het wijzigingslog vastgelegd als één import.
Elke kerk levert anders aan (besluit opdrachtgever: flexibel zijn). De import moet daarom zonder vast format werken:
- Bestanden: .xlsx, .xls, .ods en .csv (puntkomma of komma); werkblad kiezen; de rij met kolomkoppen kiezen (niet altijd rij 1).
- Kolomkoppeling met voorstellen op basis van kolomnamen ("grafnr", "nummer", "rechthebbende", "huurder", "einde recht" …),
  per organisatie onthouden en aanpasbaar.
- Gecombineerde kolommen splitsen: plekcode in één kolom ("12-7", "12.7", "rij 12 graf 7"), "jaar, naam" zoals in de
  indelingslijst van Easterein ("2002, Tine Joustra"), naam en adres in één cel, postcode + plaats in één cel.
- Datums in gangbare vormen (dd-mm-jjjj, d-m-jj, alleen een jaartal, Excel-datumgetal); onduidelijke datums worden gemeld.
- Meerdere overledenen per graf: als meerdere regels voor dezelfde plek of als meerdere kolommen.
- Kolommen die nergens aan gekoppeld zijn, gaan niet verloren: ze worden per dossier als notitie bewaard (keuze per kolom).
- Gedeeltelijk importeren mag: alleen indeling, alleen rechthebbenden en grafrechten, of alleen betalingen.
- Lukt het automatisch splitsen niet, dan blijft de regel in de probleemlijst en kan de beheerder hem in het voorbeeld
  met de hand verbeteren voordat hij opslaat.

## Gegevens (Supabase, Postgres)
Tabellen (alle met `organisatie_id`, behalve de eerste twee):
- `organisaties` (slug uniek, naam, instellingen: tarieven, kindpercentage, termijnen)
- `lidmaatschappen` (gebruiker, organisatie, rol: beheerder | meelezer)
- `platformbeheerders` (gebruiker)
- `plekken` (code uniek per organisatie, zijde, rij, nummer, kolom, deel/delen, soort, niet_uitgeven, monument: zerk,
  type, materiaal, staat)
- `rechthebbenden` (naam, adres, postcode, plaats, e-mail, telefoon)
- `grafrechten` (plek, rechthebbende, begin, eind, afkoop_tot, akte-document, status verlengingsprocedure); oude rechten
  blijven bewaard als geschiedenis, één lopend recht per plek
- `overledenen` (plek, naam, geboren, overleden, begraven/bijgezet)
- `nota's` (grafrecht, jaar, regels, totaal, status: concept | verzonden | betaald, data) – vervangt de losse betalingen
  uit de demo; "betaald over jaar X" volgt hieruit
- `documenten` (plek of grafrecht, bestandsnaam, pad in opslag)
- `notities` (plek, tekst, gebruiker, tijd)
- `wijzigingslog` (organisatie, gebruiker, tabel, rij, actie, oud, nieuw, tijd), gevuld door database-triggers
Beveiliging: Row Level Security op elke tabel; lezen alleen voor leden van de organisatie, schrijven alleen voor beheerders.
Documenten in een privé-opslagbucket met paden per organisatie en dezelfde regels.
Uitnodigen van gebruikers gaat via een Supabase Edge Function (vereist de geheime service-sleutel; die komt nooit in de
browser).

## Bouwwijzen (gekozen: 1)
1. **Eigen webapplicatie op Supabase** (gekozen): Supabase levert database, inloggen en opslag in een EU-regio met
   verwerkersovereenkomst; de schermen bouwen voort op de demo. Lage kosten, past bij het businessplan.
2. Bestaand pakket voor begraafplaatsbeheer: niets te bouwen, maar geen eigen product meer.

## Beslissingen over de bouw (genomen door Claude, te corrigeren)
- Frontend blijft gewone HTML/CSS/JavaScript-modules zonder bouwstap, zoals de demo; supabase-js en een Excel-lezer
  (SheetJS) worden van een CDN geladen met vaste versie.
- Rekenlogica (status, tarieven, nota-ronde, verlenging, importcontrole) blijft in pure functies met node-tests.
- Database-wijzigingen als SQL-migraties in de repository (`supabase/migrations`), Row Level Security met tests.
- Hosting van de schermen: voorlopig GitHub Pages, met een terugvalpagina zodat `…/easterein` direct werkt;
  later een eigen domeinnaam.
- De demo blijft bestaan op een eigen adres (`…/demo`) met fictieve gegevens, zonder inlog, voor gesprekken met andere kerken.

## Wat de opdrachtgever moet regelen
- Een Supabase-account met Pro-abonnement (besloten) en een project in regio EU (Frankfurt); de verwerkersovereenkomst
  van Supabase accepteren.
- Een naam en domeinnaam voor het product (nog te bedenken); tot die tijd draait de app op GitHub Pages en gaat e-mail
  via de ingebouwde mail van Supabase (alleen geschikt voor testen). Vóór ingebruikname: eigen afzenderadres via een
  e-maildienst (SMTP).
- Een verwerkersovereenkomst tussen de opdrachtnemer en de kerk (de kerk is verwerkingsverantwoordelijke).
- Het Excel-bestand van Easterein (of een kopie met alleen de kolomkoppen en een paar verzonnen regels) om de import op te testen.
- Wie de eerste beheerder(s) van Easterein worden.

## Aanvullende beslissingen (Claude, na de bouwerscheck; te corrigeren)
- **Betaalgeschiedenis uit Excel:** de import zet per grafrecht een veld "betaald t/m jaar". De nota-historie begint bij
  ingebruikname; jaren na "betaald t/m" en vóór het eerste nota-jaar tellen als achterstand en staan in een aparte lijst
  (niet automatisch op de eerste nota).
- **Import is herhaalbaar** zolang Excel nog naast de app gebruikt wordt. Sleutel is de plekcode (`rij-nummer`). Een
  gewijzigde rechthebbende of einddatum overschrijft het lopende recht (met wijzigingslog); een nieuw recht ontstaat alleen
  via uitgeven of verlengen in de app. Rechthebbenden worden samengevoegd op exact gelijke naam + adres + postcode; twijfel
  staat in de voorbeeldlijst.
- **Einde verlengingsprocedure:** het recht vervalt niet automatisch. Na de einddatum en de bekendmaking krijgt de beheerder
  de actie "recht laten vervallen"; de plek krijgt dan status "vervallen" (niet uitgeven) tot de beheerder hem vrijgeeft na
  eventuele ruiming.
- **Eenmalige posten** (uitgifte, verlenging, delven, plaatsingsrecht, afkoop) komen op een nota van het type "eenmalig",
  naast de jaarlijkse onderhoudsnota's. Afkoopposten op zo'n nota maken automatisch een afkoop met vrijvalschema aan.

## Overgelaten aan de bouwer
Opbouw van de bestanden, naamgeving van tabellen en functies, de exacte schermindeling binnen de stijl van de demo,
foutmeldingen en lege toestanden, en de volgorde van de bouwstappen.
