// Rekenlogica van de Tsjerkhof-app demo: geen DOM, zodat het met node getest kan worden.
import { RIJEN, URNWAND } from './indeling.js';

// Officiële tarieven per periode (Tarieven begraafplaats kerk Easterein, juni 2024).
// Elke regel: [vanaf jaar, bedrag]; een bedrag geldt tot de volgende regel.
export const DEFAULT_TARIFFS = {
  uitgifte: [[2023, 175], [2028, 190], [2033, 210], [2038, 225], [2043, 250], [2048, 275], [2053, 300]],
  onderhoudGraf: [[2023, 18], [2028, 22.5], [2033, 27.5], [2038, 30]],
  onderhoudZerk: [[2023, 18], [2028, 22.5], [2033, 27.5], [2038, 30]],
  delven: [[2023, 600], [2028, 650], [2033, 750], [2038, 850]],
  plaatsingsrecht: [[2023, 60], [2028, 67.5], [2033, 75], [2038, 82.5]],
  urnPerJaar: [[2023, 32]],
};
export const TARIEF_NAMEN = {
  uitgifte: 'Uitgifte van een graf', onderhoudGraf: 'Jaarlijks onderhoud graf', onderhoudZerk: 'Jaarlijks onderhoud zerk',
  delven: 'Het delven van een graf', plaatsingsrecht: 'Plaatsingsrecht grafsteen', urnPerJaar: 'Urnvak in de urnwand, per jaar',
};
export const KIND_FACTOR = 0.5; // kindergraven: 50% van de tarieven
// Reglement: uitgifte particulier graf 25 tot 30 jaar (art. 13), verlenging telkens 10 tot 30 jaar (art. 15).
export const UITGIFTE_JAREN = [25, 30];
export const VERLENG_JAREN = [10, 20, 30];

export function tariffAt(tariffs, key, year) {
  let v = 0;
  for (const [from, amount] of tariffs[key] ?? []) if (from <= year) v = amount;
  return v;
}

const pad = n => String(n).padStart(2, '0');
export const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
export const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
export const addYears = (s, n) => { const d = parse(s); d.setFullYear(d.getFullYear() + n); return iso(d); };
const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };

export function locatie(g) {
  if (g.type === 'urn') return `Urnwand ${g.kant}, vak ${g.nr}`;
  return `${g.zijde === 'N' ? 'Noordzijde' : 'Zuidzijde'}, rij ${g.rij}, graf ${g.nr}${g.kind ? ' (kindergraf)' : ''}`;
}

export function graveStatus(g, today) {
  if (!g.recht) return 'vrij';
  const t = iso(today);
  if (g.recht.eind < t) return 'verlopen';
  if (g.recht.eind <= iso(addDays(today, 365))) return 'loopt-af';
  return 'actief';
}

export function missing(g) {
  if (!g.recht) return [];
  const out = [];
  if (!g.rechthebbende) out.push('rechthebbende');
  else if (!g.rechthebbende.adres) out.push('adres');
  if (!g.overeenkomst) out.push('overeenkomst');
  return out;
}

export function stats(graves, today) {
  const s = { total: graves.length, vrij: 0, actief: 0, 'loopt-af': 0, verlopen: 0, missing: 0 };
  for (const g of graves) {
    s[graveStatus(g, today)]++;
    if (missing(g).length) s.missing++;
  }
  return s;
}

export const norm = s => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();

export function search(graves, q, filter, today) {
  const n = norm(q);
  return graves.filter(g => {
    if (filter === 'ontbrekend' ? !missing(g).length : filter !== 'alle' && graveStatus(g, today) !== filter) return false;
    if (!n) return true;
    const hay = [g.id, g.rechthebbende?.naam, ...g.overledenen.map(o => o.naam)].map(norm).join(' | ');
    return hay.includes(n);
  });
}

// Wat een graf in een jaar aan onderhoud (of urnhuur) verschuldigd is, per regel.
export function yearLines(g, year, tariffs) {
  if (!g.recht || g.recht.begin > `${year}-12-31` || g.recht.eind < `${year}-01-01`) return [];
  if (g.afkoopTot && g.afkoopTot >= year) return [];
  if (g.type === 'urn') return [{ omschrijving: `Huur urnvak ${year}`, bedrag: tariffAt(tariffs, 'urnPerJaar', year) }];
  const f = g.kind ? KIND_FACTOR : 1;
  const out = [{ omschrijving: `Onderhoud graf ${year}`, bedrag: tariffAt(tariffs, 'onderhoudGraf', year) * f }];
  if (g.zerk) out.push({ omschrijving: `Onderhoud zerk ${year}`, bedrag: tariffAt(tariffs, 'onderhoudZerk', year) * f });
  return out;
}

export function invoiceRun(graves, year, tariffs) {
  const lines = [];
  for (const g of graves) {
    if (g.betalingen.some(b => b.jaar === year)) continue;
    const rh = g.rechthebbende;
    const probleem = !rh ? 'Geen rechthebbende' : !rh.adres ? 'Adres ontbreekt' : '';
    for (const [i, l] of yearLines(g, year, tariffs).entries()) {
      lines.push({
        key: `${g.id}-${i}`, graf: g.id, rechthebbende: rh?.naam ?? '', adres: rh?.adres ?? '', postcode: rh?.postcode ?? '',
        plaats: rh?.plaats ?? '', jaar: year, selected: !probleem, probleem, ...l,
      });
    }
  }
  return lines;
}

// Verlenging volgens art. 15: telkens 10 tot 30 jaar, gerekend vanaf de huidige einddatum.
export function verleng(g, jaren) {
  if (!g.recht) throw new Error('Geen grafrecht om te verlengen');
  if (!(jaren >= 10 && jaren <= 30)) throw new Error('Verlenging is minimaal 10 en maximaal 30 jaar');
  return { ...g.recht, eind: addYears(g.recht.eind, jaren) };
}

export const euro = n => n.toFixed(2).replace('.', ',');

export function toCsv(lines) {
  const cell = v => /[;"\n]/.test(String(v)) ? `"${String(v).replace(/"/g, '""')}"` : String(v);
  const head = ['Grafnummer', 'Rechthebbende', 'Adres', 'Postcode', 'Plaats', 'Omschrijving', 'Bedrag'];
  const rows = lines.map(l => [l.graf, l.rechthebbende, l.adres, l.postcode, l.plaats, l.omschrijving, euro(l.bedrag)]);
  return [head, ...rows].map(r => r.map(cell).join(';')).join('\n') + '\n';
}

// ---------- plekken volgens de officiële indeling ----------

export function plekken() {
  const out = [];
  for (const r of RIJEN) {
    const base = { zijde: r.zijde, rij: r.rij, kind: !!r.kind, type: 'graf' };
    if (r.pairs) for (const [col, nrs] of r.pairs) nrs.forEach((nr, i) => out.push({ ...base, id: `${r.rij}-${pad(nr)}`, nr, col, slot: i, slots: nrs.length }));
    else for (const [col, nr] of r.cells) out.push({ ...base, id: `${r.rij}-${pad(nr)}`, nr, col, slot: 0, slots: 1 });
  }
  for (const [kant, nrs] of Object.entries(URNWAND)) for (const nr of nrs) out.push({ zijde: 'U', rij: 'U', kant, nr, id: `U-${pad(nr)}`, kind: false, type: 'urn', col: 0, slot: 0, slots: 1 });
  return out;
}

// ---------- fictieve dossiers ----------

function rng(seed) {
  let a = seed >>> 0;
  return () => {
    a = (a + 0x6d2b79f5) >>> 0;
    let t = a;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

const MANNEN = ['Sjoerd', 'Jan', 'Pieter', 'Hendrik', 'Auke', 'Wiebe', 'Jelle', 'Tjeerd', 'Douwe', 'Klaas', 'Sietse', 'Hidde', 'Gerrit', 'Rinse', 'Jouke', 'Folkert', 'Harmen', 'Bauke'];
const VROUWEN = ['Anke', 'Janke', 'Tjitske', 'Grietje', 'Sjoukje', 'Akke', 'Baukje', 'Hiltje', 'Trijntje', 'Aaltje', 'Geertje', 'Wytske', 'Antje', 'Jeltje', 'Fokje', 'Romkje'];
const ACHTER = ['de Vries', 'Hoekstra', 'Bosma', 'Dijkstra', 'Visser', 'Bouma', 'de Jong', 'Wiersma', 'Postma', 'Hofstra', 'Sikkema', 'Terpstra', 'Kingma', 'Bergsma', 'Zijlstra', 'Haitsma', 'Tolsma', 'Feenstra', 'Yntema', 'Brouwer', 'van der Meer', 'Holtrop'];
const STRATEN = ['Tsjerkestrjitte', 'Mûnewei', 'Skilwei', 'Buorren', 'Wâldwei', 'Sânwei', 'Hegedyk', 'Stasjonsstrjitte'];
const PLAATSEN = [['Easterein', '8735'], ['Easterein', '8735'], ['Easterein', '8735'], ['Wommels', '8731'], ['Itens', '8736'], ['Sneek', '8601'], ['Leeuwarden', '8911'], ['Bolsward', '8701']];
const NOTITIES = ['Steen staat licht scheef.', 'Familie heeft gevraagd naar verlenging.', 'Opschrift slecht leesbaar, familie geïnformeerd.', 'Rechthebbende verhuisd, nieuw adres opvragen.', 'Mos op de zerk, schoonmaak afgesproken.'];

export function makeData(seed, today, tariffs = DEFAULT_TARIFFS) {
  const r = rng(seed);
  const pick = a => a[Math.floor(r() * a.length)];
  const int = (lo, hi) => lo + Math.floor(r() * (hi - lo + 1));
  let tel = 100;
  return plekken().map(p => {
    const g = {
      ...p, overledenen: [], rechthebbende: null, recht: null, overeenkomst: false, zerk: false, afkoopTot: null,
      monument: { type: 'Geen', materiaal: '', staat: '' }, betalingen: [], notities: '',
    };
    if (r() < (p.type === 'urn' ? 0.6 : 0.2)) return g; // vrije plek

    const k = r();
    const eindD = k < 0.07 ? addDays(today, -int(1, 900)) : k < 0.17 ? addDays(today, int(0, 360)) : addDays(today, int(400, 10000));
    const eind = iso(eindD);
    const begin = addYears(eind, -(p.type === 'urn' ? pick([10, 20]) : pick(UITGIFTE_JAREN) + (r() < 0.3 ? pick(VERLENG_JAREN) : 0)));
    g.recht = { begin, eind };

    const achter = pick(ACHTER);
    const man = r() < 0.5;
    const begraven = parse(begin);
    const overl = addDays(begraven, -int(3, 7));
    const leeftijd = p.kind ? int(0, 11) : int(58, 96);
    const geb = new Date(overl.getFullYear() - leeftijd, int(0, 11), int(1, 28));
    g.overledenen.push({ naam: `${pick(man ? MANNEN : VROUWEN)} ${achter}`, geboren: iso(geb < overl ? geb : addDays(overl, -200)), overleden: iso(overl), begraven: iso(begraven) });
    if (!p.kind && p.type === 'graf' && r() < 0.45 && begraven.getFullYear() < today.getFullYear() - 2) {
      const b2 = addDays(begraven, int(400, Math.max(500, Math.floor((today - begraven) / 864e5) - 30)));
      if (b2 < today) {
        const o2 = addDays(b2, -int(3, 7));
        g.overledenen.push({ naam: `${pick(man ? VROUWEN : MANNEN)} ${achter}`, geboren: iso(new Date(o2.getFullYear() - int(60, 98), int(0, 11), int(1, 28))), overleden: iso(o2), begraven: iso(b2) });
      }
    }

    if (r() > 0.05) {
      const [plaats, pc] = pick(PLAATSEN);
      const naam = `${pick(r() < 0.5 ? MANNEN : VROUWEN)} ${r() < 0.75 ? achter : pick(ACHTER)}`;
      g.rechthebbende = {
        naam, adres: r() < 0.06 ? '' : `${pick(STRATEN)} ${int(1, 60)}`, postcode: `${pc} ${String.fromCharCode(65 + int(0, 9))}${String.fromCharCode(65 + int(0, 22))}`,
        plaats, email: `${naam.split(' ')[0].toLowerCase()}.${achter.replace(/ /g, '').toLowerCase()}@voorbeeld.nl`, tel: `0515-555 ${tel++}`,
      };
    }
    g.overeenkomst = r() < 0.92;
    if (p.type === 'urn') g.monument = { type: 'Afsluitplaat', materiaal: pick(['Graniet', 'Hardsteen']), staat: 'Goed' };
    else {
      g.zerk = r() < 0.8;
      g.monument = g.zerk
        ? { type: pick(['Staande steen', 'Staande steen', 'Liggende zerk']), materiaal: pick(['Graniet', 'Hardsteen', 'Marmer', 'Zandsteen']), staat: pick(['Goed', 'Goed', 'Goed', 'Matig', 'Slecht']) }
        : { type: 'Geen', materiaal: '', staat: '' };
      if (r() < 0.1) g.afkoopTot = today.getFullYear() + int(1, 25); // onderhoud afgekocht
    }
    if (r() < 0.1) g.notities = pick(NOTITIES);

    const y0 = Math.max(parse(begin).getFullYear(), today.getFullYear() - 4);
    const y1 = Math.min(eindD.getFullYear(), today.getFullYear());
    for (let y = y0; y <= y1; y++) {
      if (y === today.getFullYear() && r() < 0.1) continue; // openstaand dit jaar
      const ls = yearLines(g, y, tariffs);
      if (ls.length) g.betalingen.push({ jaar: y, bedrag: ls.reduce((a, l) => a + l.bedrag, 0), omschrijving: g.type === 'urn' ? `Huur urnvak ${y}` : `Onderhoud ${y}`, datum: `${y}-03-${pad(int(1, 28))}` });
    }
    return g;
  });
}
