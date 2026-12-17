// Rekenlogica van de Tsjerkhof-app demo: geen DOM, zodat het met node getest kan worden.

export const DEFAULT_TARIFFS = {
  uitgifte: 175, onderhoudGraf: 18, onderhoudZerk: 18, delven: 600, plaatsingsrecht: 60,
};

export const VAKKEN = ['A', 'B', 'C', 'D', 'E', 'F'];
export const PER_VAK = 50; // 5 rijen van 10

const pad = n => String(n).padStart(2, '0');
export const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
export const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
const addYears = (s, n) => { const d = parse(s); d.setFullYear(d.getFullYear() + n); return iso(d); };
const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };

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

export function invoiceRun(graves, year, tariffs) {
  const lines = [];
  for (const g of graves) {
    if (!g.recht || g.recht.begin > `${year}-12-31` || g.recht.eind < `${year}-01-01`) continue;
    if (g.betalingen.some(b => b.jaar === year)) continue;
    const rh = g.rechthebbende;
    const probleem = !rh ? 'Geen rechthebbende' : !rh.adres ? 'Adres ontbreekt' : '';
    const base = {
      graf: g.id, rechthebbende: rh?.naam ?? '', adres: rh?.adres ?? '', postcode: rh?.postcode ?? '',
      plaats: rh?.plaats ?? '', jaar: year, selected: !probleem, probleem,
    };
    lines.push({ ...base, key: `${g.id}-graf`, omschrijving: `Onderhoud graf ${year}`, bedrag: tariffs.onderhoudGraf });
    if (g.zerk) lines.push({ ...base, key: `${g.id}-zerk`, omschrijving: `Onderhoud zerk ${year}`, bedrag: tariffs.onderhoudZerk });
  }
  return lines;
}

export const euro = n => n.toFixed(2).replace('.', ',');

export function toCsv(lines) {
  const cell = v => /[;"\n]/.test(String(v)) ? `"${String(v).replace(/"/g, '""')}"` : String(v);
  const head = ['Grafnummer', 'Rechthebbende', 'Adres', 'Postcode', 'Plaats', 'Omschrijving', 'Bedrag'];
  const rows = lines.map(l => [l.graf, l.rechthebbende, l.adres, l.postcode, l.plaats, l.omschrijving, euro(l.bedrag)]);
  return [head, ...rows].map(r => r.map(cell).join(';')).join('\n') + '\n';
}

// ---------- Fictieve voorbeeldgegevens ----------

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

export function makeData(seed, today) {
  const r = rng(seed);
  const pick = a => a[Math.floor(r() * a.length)];
  const int = (lo, hi) => lo + Math.floor(r() * (hi - lo + 1));
  const graves = [];
  let tel = 100;
  for (const vak of VAKKEN) {
    for (let n = 1; n <= PER_VAK; n++) {
      const g = {
        id: `${vak}-${pad(n)}`, vak, rij: Math.ceil(n / 10), plek: ((n - 1) % 10) + 1,
        overledenen: [], rechthebbende: null, recht: null, overeenkomst: false, zerk: false,
        monument: { type: 'Geen', materiaal: '', staat: '' }, betalingen: [], notities: '',
      };
      graves.push(g);
      if (r() < 0.14) continue; // vrij graf

      const k = r();
      const eindD = k < 0.08 ? addDays(today, -int(1, 900)) : k < 0.2 ? addDays(today, int(0, 360)) : addDays(today, int(400, 9000));
      const eind = iso(eindD);
      const begin = addYears(eind, -pick([20, 30, 30, 40]));
      g.recht = { begin, eind };

      const achter = pick(ACHTER);
      const man = r() < 0.5;
      const begraven = parse(begin);
      const overl = addDays(begraven, -int(3, 7));
      const geb = new Date(overl.getFullYear() - int(58, 96), int(0, 11), int(1, 28));
      g.overledenen.push({ naam: `${pick(man ? MANNEN : VROUWEN)} ${achter}`, geboren: iso(geb), overleden: iso(overl), begraven: iso(begraven) });
      if (r() < 0.45 && begraven.getFullYear() < today.getFullYear() - 2) {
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
      g.zerk = r() < 0.8;
      g.monument = g.zerk
        ? { type: pick(['Staande steen', 'Staande steen', 'Liggende zerk']), materiaal: pick(['Graniet', 'Hardsteen', 'Marmer', 'Zandsteen']), staat: pick(['Goed', 'Goed', 'Goed', 'Matig', 'Slecht']) }
        : { type: 'Geen', materiaal: '', staat: '' };
      if (r() < 0.12) g.notities = pick(NOTITIES);

      const y0 = Math.max(parse(begin).getFullYear(), today.getFullYear() - 4);
      const y1 = Math.min(eindD.getFullYear(), today.getFullYear());
      for (let y = y0; y <= y1; y++) {
        if (y === today.getFullYear() && r() < 0.1) continue; // openstaand dit jaar
        const bedrag = DEFAULT_TARIFFS.onderhoudGraf + (g.zerk ? DEFAULT_TARIFFS.onderhoudZerk : 0);
        g.betalingen.push({ jaar: y, bedrag, omschrijving: `Onderhoud ${y}`, datum: `${y}-03-${pad(int(1, 28))}` });
      }
    }
  }
  return graves;
}
