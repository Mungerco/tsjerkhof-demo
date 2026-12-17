import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
  makeData, graveStatus, missing, stats, search, invoiceRun, toCsv, DEFAULT_TARIFFS, tariffAt, verleng, plekken, locatie,
} from '../js/model.js';

const today = new Date(2026, 11, 17);
const grave = (o = {}) => ({
  id: 'A-01', zijde: 'N', rij: '12', nr: 7, type: 'graf', kind: false, afkoopTot: null, overledenen: [{ naam: 'Sjoerd de Vries', geboren: '1931-02-03', overleden: '2001-05-06', begraven: '2001-05-10' }],
  rechthebbende: { naam: 'Anne de Vries', adres: 'Tsjerkestrjitte 1', postcode: '8735 AA', plaats: 'Easterein', email: 'a@voorbeeld.nl', tel: '0515-555 101' },
  recht: { begin: '2001-05-10', eind: '2031-05-10' }, overeenkomst: true, zerk: true,
  monument: { type: 'Staande steen', materiaal: 'Graniet', staat: 'Goed' }, betalingen: [], notities: '', ...o,
});

test('graveStatus covers vrij, actief, loopt-af and verlopen', () => {
  assert.equal(graveStatus(grave({ recht: null, overledenen: [] }), today), 'vrij');
  assert.equal(graveStatus(grave(), today), 'actief');
  assert.equal(graveStatus(grave({ recht: { begin: '1996-01-01', eind: '2027-06-01' } }), today), 'loopt-af');
  assert.equal(graveStatus(grave({ recht: { begin: '1990-01-01', eind: '2026-12-16' } }), today), 'verlopen');
  assert.equal(graveStatus(grave({ recht: { begin: '1990-01-01', eind: '2026-12-17' } }), today), 'loopt-af');
});

test('missing lists absent rechthebbende, adres and overeenkomst', () => {
  assert.deepEqual(missing(grave()), []);
  assert.deepEqual(missing(grave({ rechthebbende: null })), ['rechthebbende']);
  assert.deepEqual(missing(grave({ rechthebbende: { ...grave().rechthebbende, adres: '' }, overeenkomst: false })), ['adres', 'overeenkomst']);
  assert.deepEqual(missing(grave({ recht: null, overledenen: [], rechthebbende: null, overeenkomst: false })), []);
});

test('plekken follow the official layout: 814 graves and 16 urn niches', () => {
  const p = plekken();
  assert.equal(p.filter(x => x.type === 'graf').length, 814);
  assert.equal(p.filter(x => x.type === 'urn').length, 16);
  assert.equal(new Set(p.map(x => x.id)).size, p.length);
  assert.equal(p.filter(x => x.rij === '24').length, 23);
  assert.ok(p.find(x => x.id === '17K-02').kind);
  assert.equal(locatie(p.find(x => x.id === '12-07')), 'Noordzijde, rij 12, graf 7');
  assert.equal(locatie(p.find(x => x.id === 'U-09')), 'Urnwand achterkant, vak 9');
});

test('makeData is deterministic and covers every status', () => {
  const a = makeData(7, today), b = makeData(7, today);
  assert.deepEqual(a, b);
  assert.equal(a.length, 830);
  const s = new Set(a.map(g => graveStatus(g, today)));
  for (const k of ['vrij', 'actief', 'loopt-af', 'verlopen']) assert.ok(s.has(k), k);
  assert.ok(a.some(g => missing(g).length));
});

test('stats counts statuses and missing data', () => {
  const s = stats([grave(), grave({ id: 'A-02', recht: null, overledenen: [], rechthebbende: null }), grave({ id: 'A-03', overeenkomst: false })], today);
  assert.equal(s.total, 3); assert.equal(s.vrij, 1); assert.equal(s.actief, 2); assert.equal(s.missing, 1);
});

test('search ignores case and accents and matches id, overledene and rechthebbende', () => {
  const gs = [grave(), grave({ id: 'B-12', overledenen: [{ naam: 'Jânke Hoekstra' }], rechthebbende: { naam: 'Pieter Hoekstra' } })];
  assert.deepEqual(search(gs, 'sjoerd', 'alle', today).map(g => g.id), ['A-01']);
  assert.deepEqual(search(gs, 'a-01', 'alle', today).map(g => g.id), ['A-01']);
  assert.deepEqual(search(gs, 'janke', 'alle', today).map(g => g.id), ['B-12']);
  assert.deepEqual(search(gs, 'pieter', 'alle', today).map(g => g.id), ['B-12']);
  assert.deepEqual(search(gs, '', 'ontbrekend', today).map(g => g.id), ['B-12']); // B-12 heeft geen adres
});

test('invoiceRun bills graf and zerk for rights running in the year', () => {
  const lines = invoiceRun([grave()], 2027, DEFAULT_TARIFFS);
  assert.deepEqual(lines.map(l => [l.omschrijving, l.bedrag]), [['Onderhoud graf 2027', 18], ['Onderhoud zerk 2027', 18]]);
  assert.equal(lines[0].selected, true);
});

test('invoiceRun includes a right ending mid-year, skips paid years and vrije graven', () => {
  const ending = grave({ zerk: false, recht: { begin: '1997-01-01', eind: '2027-03-01' } });
  assert.equal(invoiceRun([ending], 2027, DEFAULT_TARIFFS).length, 1);
  assert.equal(invoiceRun([ending], 2028, DEFAULT_TARIFFS).length, 0);
  const paid = grave({ betalingen: [{ jaar: 2027, bedrag: 36, omschrijving: 'Onderhoud 2027', datum: '2027-02-01' }] });
  assert.equal(invoiceRun([paid], 2027, DEFAULT_TARIFFS).length, 0);
  assert.equal(invoiceRun([grave({ recht: null })], 2027, DEFAULT_TARIFFS).length, 0);
});

test('invoiceRun flags graves without rechthebbende and leaves them unselected', () => {
  const [l] = invoiceRun([grave({ zerk: false, rechthebbende: null })], 2027, DEFAULT_TARIFFS);
  assert.equal(l.selected, false);
  assert.equal(l.probleem, 'Geen rechthebbende');
});

test('toCsv writes a header and decimal-comma amounts', () => {
  const csv = toCsv(invoiceRun([grave()], 2027, { ...DEFAULT_TARIFFS, onderhoudZerk: [[2023, 18.5]] }));
  const rows = csv.trim().split('\n');
  assert.equal(rows[0], 'Grafnummer;Rechthebbende;Adres;Postcode;Plaats;Omschrijving;Bedrag');
  assert.equal(rows[2].split(';').at(-1), '18,50');
});

test('tariffAt follows the official periods', () => {
  assert.equal(tariffAt(DEFAULT_TARIFFS, 'uitgifte', 2027), 175);
  assert.equal(tariffAt(DEFAULT_TARIFFS, 'uitgifte', 2028), 190);
  assert.equal(tariffAt(DEFAULT_TARIFFS, 'onderhoudGraf', 2033), 27.5);
  assert.equal(tariffAt(DEFAULT_TARIFFS, 'onderhoudGraf', 2050), 30);
});

test('invoiceRun uses the year tariff, halves kindergraven, bills urns and skips afkoop', () => {
  assert.deepEqual(invoiceRun([grave()], 2028, DEFAULT_TARIFFS).map(l => l.bedrag), [22.5, 22.5]);
  assert.deepEqual(invoiceRun([grave({ kind: true })], 2027, DEFAULT_TARIFFS).map(l => l.bedrag), [9, 9]);
  const urn = grave({ id: 'U-03', type: 'urn', zerk: false });
  assert.deepEqual(invoiceRun([urn], 2027, DEFAULT_TARIFFS).map(l => [l.omschrijving, l.bedrag]), [['Huur urnvak 2027', 32]]);
  assert.equal(invoiceRun([grave({ afkoopTot: 2030 })], 2027, DEFAULT_TARIFFS).length, 0);
  assert.equal(invoiceRun([grave({ afkoopTot: 2026 })], 2027, DEFAULT_TARIFFS).length, 2);
});

test('verleng adds 10 to 30 years and refuses other terms', () => {
  assert.equal(verleng(grave(), 10).eind, '2041-05-10');
  assert.throws(() => verleng(grave(), 5));
  assert.throws(() => verleng(grave(), 40));
  assert.throws(() => verleng(grave({ recht: null }), 10));
});
