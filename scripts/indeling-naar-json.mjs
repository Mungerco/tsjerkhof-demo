// Zet de indeling van de demo (js/indeling.js) om naar startgegevens voor de Laravel-app.
// Gebruik: node scripts/indeling-naar-json.mjs > tsjerkhof/database/data/easterein-indeling.json
import { RIJEN, KOLOMMEN, URNWAND } from '../js/indeling.js';

const pad = n => String(n).padStart(2, '0');
const plekken = [];
for (const r of RIJEN) {
  const soort = r.kind ? 'kindergraf' : 'graf';
  if (r.pairs) {
    for (const [kolom, nrs] of r.pairs) nrs.forEach((nr, i) => plekken.push({ code: `${r.rij}-${pad(nr)}`, zijde: r.zijde, rij: r.rij, nummer: nr, kolom, deel: i + 1, delen: nrs.length, soort }));
  } else {
    for (const [kolom, nr] of r.cells) plekken.push({ code: `${r.rij}-${pad(nr)}`, zijde: r.zijde, rij: r.rij, nummer: nr, kolom, deel: 1, delen: 1, soort });
  }
}
for (const [kant, nrs] of Object.entries(URNWAND)) {
  nrs.forEach((nr, i) => plekken.push({ code: `U-${pad(nr)}`, zijde: 'U', rij: kant, nummer: nr, kolom: i, deel: 1, delen: 1, soort: 'urnvak' }));
}

// Vlakken zoals op de plattegrond van de kerk; kolom -1 is de smalle strook links van de graven (noordzijde).
const vlakken = [
  { zijde: 'N', van: '1', tot: '16', kolom: -1, breedte: 1, label: 'Kerk', soort: 'kerk', verticaal: true },
  { zijde: 'N', van: '17K', tot: '21B', kolom: -1, breedte: 1, label: 'Pad', soort: 'pad', verticaal: true },
  { zijde: 'N', van: '13', tot: '15', kolom: 0, breedte: 7, label: 'Sacristie', soort: 'sacristie', verticaal: false },
  { zijde: 'N', van: '5', tot: '5', kolom: 4, breedte: 16, label: 'Pad', soort: 'pad', verticaal: false },
  { zijde: 'N', van: '4', tot: '4', kolom: 0, breedte: 4, label: '', soort: 'pad', verticaal: false },
  { zijde: 'Z', van: '42', tot: '25', kolom: 22, breedte: 3, label: 'Kerk', soort: 'kerk', verticaal: true },
];

const rijen = RIJEN.map(r => ({ rij: r.rij, zijde: r.zijde }));
console.log(JSON.stringify({ indeling: { rijen, kolommen: KOLOMMEN, vlakken }, plekken }, null, 1));
