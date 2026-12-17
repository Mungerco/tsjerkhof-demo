# Tsjerkhof-app – ontwerp demopagina voor het kerkbestuur

## Doel en waarom
Een klikbare demo waarmee het kerkbestuur van Tsjerke Easterein (en later andere kerkelijke
begraafplaatsen) in een paar minuten ziet hoe de Tsjerkhof-app de begraafplaatsadministratie
eenvoudiger maakt. Doel: een "ja" op een betaalde pilot (businessplan, conclusie: €50 p/m).

## Doelen
- Laten zien: digitaal grafregister, dossier per graf, plattegrond, dashboard met signaleringen,
  zoeken en de jaarlijkse nota-ronde.
- Werkt direct in de browser (laptop, beamer, tablet), zonder installatie of inloggen.
- Overtuigt door herkenbaarheid: Easterein-tarieven, Nederlandse/Friese termen, rustige uitstraling.

## Niet-doelen
- Geen echte persoonsgegevens, geen inloggen, geen server of database.
- Geen echte drone- of AI-analyse.
- Geen koppeling met een boekhoudpakket (alleen een CSV-export als voorbeeld).

## Anti-doelen (mislukt, ook als het technisch werkt)
- Het lijkt alsof er echte gegevens of een echte plattegrond van Easterein in staan.
- Het voelt als ingewikkelde software voor een vrijwilliger zonder IT-kennis.
- De AI-inspectie wordt gepresenteerd als iets wat al werkt.

## Bouwwijzen (gekozen: 1)
1. **Online demopagina** (gekozen): één HTML-pagina, gepubliceerd als privépagina op claude.ai.
   Snel, gratis, makkelijk te delen. Wijzigingen blijven alleen in de eigen browser.
2. Echte app met database: begin van het product, maar langer, hosting nodig, en investering
   vóór de ja van het kerkbestuur – strijdig met het advies in het businessplan.

## Ontwerp
- **Bovenbalk**: "Tsjerkhof-app · Begraafplaats Easterein (demo)" en een duidelijke strook
  "Demo met fictieve gegevens".
- **Dashboard**: aantal graven (actief / vrij / verlopen), rechten die binnen 12 maanden aflopen,
  dossiers met ontbrekende gegevens, te factureren bedrag dit jaar. Elke tegel klikt door naar
  de gefilterde lijst.
- **Plattegrond**: schematische, verzonnen indeling (vakken A–F rond de kerk). Graven gekleurd op
  status: actief, loopt binnen een jaar af, verlopen, vrij. Klik = dossier opent.
- **Grafdossier** (zijpaneel): grafnummer en vak, overledene(n) met data, rechthebbende met
  contact- en factuuradres, grafrechtovereenkomst (voorbeeld-PDF-knop) met begin- en einddatum,
  betalingshistorie, monument en onderhoud, notities. Velden zijn te bewerken.
- **Zoeken / register**: één zoekvak (naam, grafnummer, rechthebbende) en filters op status en
  einddatum; tabel met doorklik naar het dossier.
- **Jaarlijkse nota's**: kies een jaar → alle verschuldigde onderhoudsbijdragen (graf €18,
  zerk €18) worden in één keer geselecteerd → conceptnota's controleren, eventueel uitvinken →
  "verzenden" markeren → CSV-export voor de boekhouding. Plus een lijst verlengingsbrieven voor
  aflopende rechten, met een voorbeeldbrief.
- **Instellingen**: naam begraafplaats en tarieven (uitgifte €175, onderhoud graf €18, onderhoud
  zerk €18, delven €600, plaatsingsrecht €60) – laat zien dat het per kerk instelbaar is.
- **Inspectie (vooruitblik)**: een tabblad dat als "toekomstige module" is gemarkeerd, met
  voorbeeldmeldingen (scheefstand, mos, slecht leesbaar opschrift) die een beheerder beoordeelt.

## Gegevens
- ~300 graven, met vaste (steeds dezelfde) verzonnen namen, data en rechthebbenden.
- Een mix van situaties: actieve rechten, bijna aflopend, verlopen, vrije plekken, dossiers
  met ontbrekend adres of ontbrekende overeenkomst.
- Wijzigingen blijven in de browser bewaard; knop "Demo opnieuw beginnen" zet alles terug.

## Overgelaten aan de bouwer
Opmaak en kleuren (ingetogen groen zoals het businessplan), exacte indeling van de vakken,
de verzonnen namen en de teksten van de voorbeeldbrief.
