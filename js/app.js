import {
  makeData, graveStatus, missing, stats, search, invoiceRun, toCsv, euro, iso, parse, addYears, DEFAULT_TARIFFS,
  tariffAt, TARIEF_NAMEN, KIND_FACTOR, UITGIFTE_JAREN, VERLENG_JAREN, verleng, locatie, yearLines,
} from './model.js';
import { RIJEN, KOLOMMEN, URNWAND } from './indeling.js';

{
  const KEY = 'tsjerkhof-demo-v2';
  const today = new Date(); today.setHours(0, 0, 0, 0);
  const YEAR = today.getFullYear();
  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const money = n => `€ ${euro(n)}`;
  const moneyR = n => `€ ${Math.round(n).toLocaleString('nl-NL')}`;
  const dShort = s => s ? parse(s).toLocaleDateString('nl-NL') : '';
  const dLong = s => s ? parse(s).toLocaleDateString('nl-NL', { day: 'numeric', month: 'long', year: 'numeric' }) : '';
  const STATUS = {
    actief: { label: 'Actief', c: 'var(--green2)' },
    'loopt-af': { label: 'Loopt af', c: 'var(--amber)' },
    verlopen: { label: 'Verlopen', c: 'var(--brick)' },
    vrij: { label: 'Vrij', c: 'var(--soft)' },
  };
  const tag = st => `<span class="tag" style="--c:${STATUS[st].c}">${STATUS[st].label}</span>`;

  // ---------- state ----------
  const fresh = () => ({ graves: makeData(20261217, today), tariffs: structuredClone(DEFAULT_TARIFFS), naam: 'Begraafplaats Easterein', sent: {}, inspecties: {} });
  let S;
  try { S = JSON.parse(localStorage.getItem(KEY)); } catch { S = null; }
  if (!S || !Array.isArray(S.graves) || S.graves.length === 0) S = fresh();
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch { /* demo werkt ook zonder opslag */ } };
  const byId = id => S.graves.find(g => g.id === id);

  const ui = { view: 'overzicht', side: 'N', sel: null, mapFilter: null, q: '', flt: 'alle', jaar: today.getMonth() >= 8 ? YEAR + 1 : YEAR, notaSel: {} };
  const snap = () => window.claude?.hot?.snapshot?.(() => ({ side: ui.side, sel: ui.sel, mapFilter: ui.mapFilter, q: ui.q, flt: ui.flt, jaar: ui.jaar }));

  // ---------- routing ----------
  const VIEWS = ['overzicht', 'register', 'nota', 'inspectie', 'instellingen'];
  function route() {
    const h = location.hash.slice(1);
    ui.view = VIEWS.includes(h) ? h : 'overzicht';
    for (const v of VIEWS) $(`v-${v}`).hidden = v !== ui.view;
    for (const a of $('nav').children) a.toggleAttribute('aria-current', a.getAttribute('href') === `#${ui.view}`);
    render();
  }
  const go = v => { if (location.hash !== `#${v}`) location.hash = v; else route(); };

  function render() {
    $('naam').textContent = S.naam;
    ({ overzicht: renderOverzicht, register: renderRegister, nota: renderNota, inspectie: renderInspectie, instellingen: renderSettings })[ui.view]();
    snap();
  }

  // ---------- overzicht ----------
  const due = (g, y) => yearLines(g, y, S.tariffs).reduce((a, l) => a + l.bedrag, 0);
  const openstaand = () => S.graves.filter(g => due(g, YEAR) > 0 && !g.betalingen.some(b => b.jaar === YEAR));

  function renderOverzicht() {
    const s = stats(S.graves, today);
    const nextLines = invoiceRun(S.graves, ui.jaar, S.tariffs);
    const figs = [
      ['actief', s.actief, 'Actieve grafrechten', STATUS.actief.c],
      ['loopt-af', s['loopt-af'], 'Lopen binnen een jaar af', STATUS['loopt-af'].c],
      ['verlopen', s.verlopen, 'Verlopen grafrechten', STATUS.verlopen.c],
      ['vrij', s.vrij, 'Vrije plekken', 'var(--line)'],
      ['ontbrekend', s.missing, 'Dossiers met ontbrekende gegevens', 'var(--brick)'],
      ['nota', moneyR(nextLines.reduce((a, l) => a + l.bedrag, 0)), `Te factureren voor ${ui.jaar}`, 'var(--green)'],
    ];
    $('figs').innerHTML = figs.map(([k, n, t, c]) => `<button class="fig" data-k="${k}" style="--c:${c}"><b>${esc(n)}</b><span>${esc(t)}</span></button>`).join('');

    $('sides').innerHTML = [['N', 'Noordzijde'], ['Z', 'Zuidzijde'], ['U', 'Urnwand']]
      .map(([k, t]) => `<button class="chip" data-side="${k}" aria-pressed="${ui.side === k}">${t}</button>`).join('');
    $('chips').innerHTML = [['', 'Alle graven', 'var(--ink)'], ...Object.entries(STATUS).map(([k, v]) => [k, `${v.label} (${s[k]})`, v.c])]
      .map(([k, t, c]) => `<button class="chip" data-f="${k}" aria-pressed="${(ui.mapFilter || '') === k}" style="--c:${c}">${k ? '<i></i>' : ''}${esc(t)}</button>`).join('');
    drawMap();

    const soon = S.graves.filter(g => g.recht && g.recht.eind >= iso(today) && (parse(g.recht.eind) - today) / 864e5 <= 120).sort((a, b) => a.recht.eind.localeCompare(b.recht.eind));
    const miss = S.graves.filter(g => missing(g).length);
    const open = openstaand();
    const item = (g, sub) => `<li><button data-g="${g.id}"><span class="id">${g.id}</span><span>${esc(g.rechthebbende?.naam || g.overledenen[0]?.naam || 'Vrij graf')}</span><small>${esc(sub)}</small></button></li>`;
    const MISS = { rechthebbende: 'geen rechthebbende', adres: 'adres ontbreekt', overeenkomst: 'geen overeenkomst' };
    $('aandacht').innerHTML = `
      <h2>Aandacht nodig</h2>
      <h3>Loopt binnen 4 maanden af (${soon.length})</h3>
      <ul class="list">${soon.slice(0, 3).map(g => item(g, `Grafrecht tot ${dLong(g.recht.eind)}`)).join('') || '<li class="muted">Niets</li>'}</ul>
      <h3 style="margin-top:20px">Gegevens ontbreken (${miss.length})</h3>
      <ul class="list">${miss.slice(0, 3).map(g => item(g, missing(g).map(m => MISS[m]).join(', '))).join('')}</ul>
      <p><a href="#register" data-flt="ontbrekend">Alle ${miss.length} tonen</a></p>
      <h3 style="margin-top:20px">Nog niet betaald over ${YEAR} (${open.length})</h3>
      <ul class="list">${open.slice(0, 3).map(g => item(g, `${money(due(g, YEAR))} ${g.type === 'urn' ? 'urnhuur' : 'onderhoud'}`)).join('')}</ul>
      <p><a href="#register" data-flt="loopt-af">Alle aflopende grafrechten</a></p>`;
  }

  const W = 30, H = 26, LBL = 40;
  function graveShape(g, x, y, w, h) {
    const st = graveStatus(g, today);
    const dim = ui.mapFilter && ui.mapFilter !== st ? ' dim' : '';
    const sel = ui.sel === g.id ? ' sel' : '';
    const name = g.overledenen[0]?.naam || 'Vrije plek';
    const shape = st === 'vrij'
      ? `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="3" fill="var(--panel)" stroke-dasharray="3 3" style="stroke:var(--soft)"/>`
      : `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="3" fill="${STATUS[st].c}"/>`;
    const num = w >= 18 ? `<text x="${x + w / 2}" y="${y + h / 2 + 4}" text-anchor="middle" font-size="${g.type === 'urn' ? 16 : 11}" font-weight="600" fill="${st === 'vrij' ? 'var(--soft)' : '#fff'}" pointer-events="none">${g.nr}</text>` : '';
    return `<g class="grave${dim}${sel}" data-g="${g.id}" tabindex="0" role="button" aria-label="${esc(locatie(g))}, ${esc(name)}, ${STATUS[st].label}"><title>${esc(locatie(g))} · ${esc(name)} · ${STATUS[st].label}</title>${shape}${num}</g>`;
  }
  function drawMap() {
    const svg = $('map');
    if (ui.side === 'U') {
      const urns = S.graves.filter(g => g.type === 'urn');
      const sh = [];
      Object.entries(URNWAND).forEach(([kant, nrs], k) => {
        const ox = 20 + k * 330;
        sh.push(`<rect x="${ox}" y="40" width="290" height="160" rx="6" fill="var(--path)" style="stroke:var(--line)"/><text x="${ox}" y="28" font-size="14" font-weight="600" fill="var(--soft)">${kant[0].toUpperCase() + kant.slice(1)}</text>`);
        nrs.forEach((nr, i) => sh.push(graveShape(urns.find(g => g.nr === nr), ox + 12 + (i % 4) * 69, 52 + Math.floor(i / 4) * 72, 60, 62)));
      });
      svg.setAttribute('viewBox', '0 0 680 220'); svg.innerHTML = sh.join(''); return;
    }
    const rows = RIJEN.filter(r => r.zijde === ui.side);
    const nc = KOLOMMEN[ui.side], N = ui.side === 'N';
    const gx = LBL + (N ? W + 6 : 0);               // eerste grafkolom
    const width = gx + nc * W + LBL, height = rows.length * H + 8;
    const idx = Object.fromEntries(rows.map((r, i) => [r.rij, i]));
    const band = (r0, r1, x, w, fill, label, vertical) => {
      const y = idx[r0] * H + 4, h = (idx[r1] - idx[r0] + 1) * H - 2;
      const t = vertical ? `<text transform="translate(${x + w / 2 + 5} ${y + h / 2}) rotate(-90)" text-anchor="middle" font-size="13" font-weight="600" fill="${fill === 'var(--path)' ? 'var(--soft)' : '#fff'}">${label}</text>`
        : `<text x="${x + w / 2}" y="${y + h / 2 + 5}" text-anchor="middle" font-size="13" font-weight="600" fill="${fill === 'var(--path)' ? 'var(--soft)' : '#fff'}">${label}</text>`;
      return `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="3" fill="${fill}"/>${label ? t : ''}`;
    };
    const sh = [];
    rows.forEach((r, i) => {
      const y = i * H + 4 + H / 2 + 4;
      const lab = `<text font-size="12" font-weight="600" fill="var(--soft)" y="${y}"`;
      sh.push(`${lab} x="${LBL - 8}" text-anchor="end">${r.rij}</text>${lab} x="${width - LBL + 8}">${r.rij}</text>`);
      if (i % 2) sh.push(`<rect x="${LBL - 4}" y="${i * H + 3}" width="${width - 2 * LBL + 8}" height="${H}" fill="var(--path)" opacity=".5"/>`);
    });
    if (N) {
      sh.push(band('1', '16', LBL, W, '#7d8884', 'Kerk', true), band('17K', '21B', LBL, W, 'var(--path)', 'Pad', true));
      sh.push(band('13', '15', gx, 7 * W - 4, '#9aa3a0', 'Sacristie'), band('5', '5', gx + 4 * W, 16 * W - 4, 'var(--path)', 'Pad'), band('4', '4', gx, 4 * W - 4, 'var(--path)', ''));
    } else sh.push(band('42', '25', gx + 22 * W, 3 * W - 4, '#7d8884', 'Kerk', true));
    const graves = S.graves.filter(g => g.zijde === ui.side);
    for (const g of graves) {
      const w = (W - 4) / g.slots;
      sh.push(graveShape(g, gx + g.col * W + g.slot * w, idx[g.rij] * H + 5, w - (g.slots > 1 ? 1 : 0), H - 4));
    }
    svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
    svg.innerHTML = sh.join('');
  }

  // ---------- register ----------
  let regRows = [];
  function renderRegister() {
    $('q').value = ui.q; $('flt').value = ui.flt;
    const list = search(S.graves, ui.q, ui.flt, today);
    $('count').textContent = `${list.length} van ${S.graves.length} graven`;
    regRows = list.map(g => ({ Graf: g.id, 'Overledene(n)': g.overledenen.map(o => o.naam).join(', '), Rechthebbende: g.rechthebbende?.naam ?? '', 'Grafrecht tot': dShort(g.recht?.eind), Status: STATUS[graveStatus(g, today)].label }));
    $('reg').tBodies[0].innerHTML = list.map(g => {
      const st = graveStatus(g, today), m = missing(g);
      return `<tr class="click" data-g="${g.id}"><td><b>${g.id}</b></td><td>${esc(g.overledenen.map(o => o.naam).join(', ')) || '<span class="muted">—</span>'}</td>
        <td>${g.rechthebbende ? esc(g.rechthebbende.naam) : g.recht ? '<span class="warn">Ontbreekt</span>' : ''}</td><td>${dShort(g.recht?.eind)}</td>
        <td>${tag(st)}${m.length ? ` <span class="warn" title="Gegevens ontbreken">!</span>` : ''}</td></tr>`;
    }).join('') || '<tr><td colspan="5" class="muted">Geen graven gevonden.</td></tr>';
  }
  addEventListener('claude:export', e => { if (ui.view === 'register') e.detail.setRows('#reg', regRows); });

  // ---------- dossier ----------
  let editing = false;
  function openGrave(id, edit = false) {
    ui.sel = id; editing = edit;
    renderPanel();
    if (ui.view === 'overzicht') drawMap();
    snap();
  }
  function closePanel() { ui.sel = null; $('panel').hidden = true; if (ui.view === 'overzicht') drawMap(); snap(); }

  function renderPanel() {
    const g = byId(ui.sel);
    const p = $('panel');
    if (!g) { p.hidden = true; return; }
    p.hidden = false;
    const st = graveStatus(g, today), m = missing(g);
    const rh = g.rechthebbende;
    const insp = Object.entries(S.inspecties).filter(([k, v]) => v === 'bevestigd' && k.startsWith(`${g.id}:`)).map(([k]) => k.split(':')[1]);
    const top = `<div class="top"><div><h2>${g.type === 'urn' ? 'Urnvak' : 'Graf'} ${g.id}</h2><div style="margin-top:6px">${tag(st)} <span class="muted">${esc(locatie(g))}</span></div></div><button id="pclose" aria-label="Dossier sluiten">Sluiten</button></div>`;
    if (editing) { p.innerHTML = top + `<div class="body">${editForm(g)}</div>`; return; }
    const body = !g.recht ? `
      <section><h3>Vrije plek</h3><p>Op deze plek is nog niets uitgegeven.</p>
      <button class="primary" id="uitgeven">${g.type === 'urn' ? 'Urnvak uitgeven' : 'Graf uitgeven'}</button> <span class="muted">${g.type === 'urn' ? `huur ${money(tariffAt(S.tariffs, 'urnPerJaar', YEAR))} per jaar` : `uitgifte ${money(uitgifteBedrag(g))}${g.kind ? ' (kindergraf, 50%)' : ''}`}</span></section>` : `
      ${m.length ? `<section><p class="warn" style="margin:0">Ontbreekt: ${m.map(x => ({ rechthebbende: 'rechthebbende', adres: 'adres van de rechthebbende', overeenkomst: 'grafrechtovereenkomst' })[x]).join(', ')}.</p></section>` : ''}
      <section><h3>Overledene${g.overledenen.length > 1 ? 'n' : ''}</h3>
        ${g.overledenen.map(o => `<dl><dt>Naam</dt><dd><b>${esc(o.naam)}</b></dd><dt>Leefde</dt><dd>${dShort(o.geboren)} – ${dShort(o.overleden)}</dd><dt>${g.type === 'urn' ? 'Bijgezet' : 'Begraven'}</dt><dd>${dLong(o.begraven)}</dd></dl>`).join('<hr style="border:0;border-top:1px dashed var(--line)">')}</section>
      <section><h3>Grafrecht</h3><dl><dt>Ingang</dt><dd>${dLong(g.recht.begin)}</dd><dt>Einddatum</dt><dd>${dLong(g.recht.eind)}
          <div class="row" style="margin-top:6px"><select id="vjaren" aria-label="Verlengen met" style="width:auto">${VERLENG_JAREN.map(j => `<option value="${j}">${j} jaar</option>`).join('')}</select><button id="verleng">Verlengen</button></div></dd>
        ${g.afkoopTot ? `<dt>Onderhoud</dt><dd>Afgekocht t/m ${g.afkoopTot}</dd>` : ''}
        <dt>Overeenkomst</dt><dd>${g.overeenkomst ? `<button id="ovk">Overeenkomst bekijken</button>` : `<span class="warn">Niet in het dossier</span><br><label for="upl" style="margin-top:6px">PDF toevoegen</label><input id="upl" type="file" accept="application/pdf">`}</dd></dl></section>
      <section><h3>Rechthebbende</h3>${rh ? `<dl><dt>Naam</dt><dd>${esc(rh.naam)}</dd><dt>Adres</dt><dd>${rh.adres ? `${esc(rh.adres)}<br>${esc(rh.postcode)} ${esc(rh.plaats)}` : '<span class="warn">Ontbreekt</span>'}</dd>
        <dt>E-mail</dt><dd>${esc(rh.email)}</dd><dt>Telefoon</dt><dd>${esc(rh.tel)}</dd></dl>` : '<p class="warn">Geen rechthebbende bekend.</p>'}</section>
      <section><h3>Monument</h3><dl><dt>Type</dt><dd>${esc(g.monument.type)}</dd>${g.zerk ? `<dt>Materiaal</dt><dd>${esc(g.monument.materiaal)}</dd><dt>Staat</dt><dd>${esc(g.monument.staat)}</dd>` : ''}
        ${insp.length ? `<dt>Inspectie</dt><dd>${insp.map(esc).join(', ')} (bevestigd)</dd>` : ''}</dl></section>
      <section><h3>Betalingen</h3>${g.betalingen.length ? `<table><thead><tr><th>Jaar</th><th>Omschrijving</th><th>Bedrag</th></tr></thead><tbody>${[...g.betalingen].reverse().map(b => `<tr><td>${b.jaar}</td><td>${esc(b.omschrijving)}</td><td>${money(b.bedrag)}</td></tr>`).join('')}</tbody></table>` : '<p class="muted">Nog geen betalingen.</p>'}
        ${openstaand().includes(g) ? `<p class="warn">${g.type === 'urn' ? 'Urnhuur' : 'Onderhoud'} ${YEAR} (${money(due(g, YEAR))}) nog niet betaald.</p><button id="betaald">Betaling ${YEAR} registreren</button>` : ''}</section>
      <section><h3>Notities</h3><p>${esc(g.notities) || '<span class="muted">Geen notities.</span>'}</p></section>`;
    p.innerHTML = top + `<div class="body">${body}${g.recht ? '<div class="row"><button class="primary" id="bewerk">Dossier bewerken</button></div>' : ''}</div>`;
  }

  const uitgifteBedrag = g => tariffAt(S.tariffs, 'uitgifte', YEAR) * (g.kind ? KIND_FACTOR : 1);
  function editForm(g) {
    const rh = g.rechthebbende || { naam: '', adres: '', postcode: '', plaats: '', email: '', tel: '' };
    const f = (id, l, v, t = 'text') => `<div><label for="e-${id}">${l}</label><input id="e-${id}" type="${t}" value="${esc(v)}"></div>`;
    const ov = g.overledenen[0] || { naam: '', begraven: iso(today) };
    return `<form id="eform"><section><h3>Overledene</h3><div class="form">${f('onaam', 'Naam', ov.naam)}${f('obegr', 'Datum begraven', ov.begraven, 'date')}</div></section>
      <section><h3>Grafrecht</h3><div class="form">${f('begin', 'Ingangsdatum', g.recht?.begin || iso(today), 'date')}${f('eind', 'Einddatum', g.recht?.eind || addYears(iso(today), g.type === 'urn' ? 10 : UITGIFTE_JAREN[0]), 'date')}</div>
        ${g.recht || g.type === 'urn' ? '' : `<p class="muted" style="margin:8px 0 0">Reglement art. 13: een particulier graf wordt uitgegeven voor 25 tot 30 jaar.</p>`}</section>
      <section><h3>Rechthebbende</h3><div class="form">${f('naam', 'Naam', rh.naam)}${f('adres', 'Adres', rh.adres)}${f('postcode', 'Postcode', rh.postcode)}${f('plaats', 'Plaats', rh.plaats)}${f('email', 'E-mail', rh.email, 'email')}${f('tel', 'Telefoon', rh.tel, 'tel')}</div></section>
      <section><h3>Monument</h3><div class="form"><div><label for="e-zerk">Zerk / steen</label><select id="e-zerk"><option value="1"${g.zerk ? ' selected' : ''}>Ja</option><option value="0"${g.zerk ? '' : ' selected'}>Nee</option></select></div>
        <div><label for="e-staat">Staat</label><select id="e-staat">${['Goed', 'Matig', 'Slecht'].map(s => `<option${g.monument.staat === s ? ' selected' : ''}>${s}</option>`).join('')}</select></div></div></section>
      <section><label for="e-not">Notities</label><textarea id="e-not" style="font-family:inherit;font-size:16px;min-height:90px">${esc(g.notities)}</textarea></section>
      <div class="row"><button class="primary" type="submit">Opslaan</button><button type="button" id="ecancel">Annuleren</button></div></form>`;
  }

  function saveEdit() {
    const g = byId(ui.sel), v = id => $(`e-${id}`).value.trim();
    const isNew = !g.recht;
    if (!v('begin') || !v('eind') || v('eind') < v('begin')) { $('e-eind').setCustomValidity('Einddatum moet na de ingangsdatum liggen'); $('e-eind').reportValidity(); return; }
    if (isNew && g.type === 'graf' && (v('eind') < addYears(v('begin'), 25) || v('eind') > addYears(v('begin'), 30))) { $('e-eind').setCustomValidity('Volgens het reglement (art. 13) is de uitgiftetermijn 25 tot 30 jaar'); $('e-eind').reportValidity(); return; }
    g.recht = { begin: v('begin'), eind: v('eind') };
    if (v('onaam')) {
      const o = g.overledenen[0] || {};
      Object.assign(o, { naam: v('onaam'), begraven: v('obegr') || o.begraven || g.recht.begin });
      if (!g.overledenen.length) g.overledenen.push(o);
    }
    g.rechthebbende = v('naam') ? { naam: v('naam'), adres: v('adres'), postcode: v('postcode'), plaats: v('plaats'), email: v('email'), tel: v('tel') } : null;
    g.zerk = g.type === 'graf' && v('zerk') === '1';
    g.monument = g.type === 'urn' ? { type: 'Afsluitplaat', materiaal: g.monument.materiaal || 'Graniet', staat: v('staat') } : g.zerk ? { type: g.monument.type === 'Geen' ? 'Staande steen' : g.monument.type, materiaal: g.monument.materiaal || 'Graniet', staat: v('staat') } : { type: 'Geen', materiaal: '', staat: '' };
    g.notities = v('not');
    if (isNew && g.type === 'graf') g.betalingen.push({ jaar: YEAR, bedrag: uitgifteBedrag(g), omschrijving: 'Uitgifte graf', datum: iso(today) });
    save(); editing = false; renderPanel(); render();
  }

  // ---------- documenten ----------
  let docEditable = false;
  function showDoc(text, editable = false) {
    $('doc').textContent = text;
    docEditable = editable;
    $('doc').contentEditable = editable ? 'true' : 'false';
    $('dlg').showModal();
  }
  const adresblok = rh => rh ? `${rh.naam}\n${rh.adres || '[adres ontbreekt]'}\n${rh.postcode} ${rh.plaats}` : '[rechthebbende onbekend]';
  const ovkText = g => `GRAFRECHTOVEREENKOMST\n${S.naam}\n\n${locatie(g)}\n\nRechthebbende:\n${adresblok(g.rechthebbende)}\n\nHet recht op dit graf gaat in op ${dLong(g.recht.begin)} en loopt tot ${dLong(g.recht.eind)}.\nDe rechthebbende betaalt jaarlijks ${g.type === 'urn' ? 'de huur van het urnvak' : `een bijdrage in het onderhoud van het graf${g.zerk ? ' en de zerk' : ''}`}, volgens de geldende tarievenlijst van het college van kerkrentmeesters.\nOp deze akte is het Reglement Begraafplaats Kerk Easterein van toepassing.\n\n(Voorbeelddocument in de demo. In de echte app staat hier de gescande PDF.)`;
  const notaText = n => `NOTA ONDERHOUDSBIJDRAGE ${n.jaar}\n${S.naam}\n\n${adresblok(byId(n.graf).rechthebbende)}\n\nBetreft: ${locatie(byId(n.graf))}\n\n${n.lines.map(l => `${l.omschrijving.padEnd(28)} ${money(l.bedrag)}`).join('\n')}\n${''.padEnd(28)} ─────────\n${'Totaal'.padEnd(28)} ${money(n.total)}\n\nGraag binnen 30 dagen overmaken onder vermelding van graf ${n.graf}.`;
  const briefText = g => `${adresblok(g.rechthebbende)}\n\n${dLong(iso(today))}\n\nBetreft: verlenging grafrecht graf ${g.id}\n\nGeachte ${g.rechthebbende?.naam || 'heer/mevrouw'},\n\nU bent rechthebbende van graf ${g.id} op ${S.naam}, waar ${g.overledenen.map(o => o.naam).join(' en ')} ${g.overledenen.length > 1 ? 'liggen' : 'ligt'} begraven. Het grafrecht (${locatie(g)}) loopt af op ${dLong(g.recht.eind)}.\n\nU kunt het grafrecht verlengen voor een periode van ten minste 10 en ten hoogste 30 jaar (artikel 15 van het reglement). Wilt u dat binnen drie maanden na deze brief aan ons laten weten? Wij sturen u daarna een nieuwe akte en een nota.\n\nHoren wij binnen drie maanden niets, dan maken wij het aflopen van het grafrecht bekend bij het graf en bij de ingang van de begraafplaats.\n\nWilt u niet verlengen of heeft u vragen, neem dan gerust contact met ons op.\n\nMet vriendelijke groet,\n\nnamens het kerkbestuur,\nhet college van kerkrentmeesters`;

  async function copyText(t, btn) {
    try { await navigator.clipboard.writeText(t); btn.textContent = 'Gekopieerd'; }
    catch { btn.textContent = 'Kopiëren lukt hier niet: selecteer de tekst'; }
    setTimeout(() => { btn.textContent = btn.dataset.label || 'Kopieer tekst'; }, 2200);
  }

  // ---------- jaarnota's ----------
  function notas() {
    const by = new Map();
    for (const l of invoiceRun(S.graves, ui.jaar, S.tariffs)) {
      const n = by.get(l.graf) || { graf: l.graf, jaar: l.jaar, rechthebbende: l.rechthebbende, probleem: l.probleem, lines: [], total: 0, def: l.selected };
      n.lines.push(l); n.total += l.bedrag; by.set(l.graf, n);
    }
    const sent = new Set(S.sent[ui.jaar] || []);
    return [...by.values()].map(n => ({ ...n, sent: sent.has(n.graf), sel: !sent.has(n.graf) && (ui.notaSel[`${ui.jaar}:${n.graf}`] ?? n.def) }));
  }

  function renderNota() {
    $('jaar').innerHTML = [YEAR, YEAR + 1].map(y => `<option${y === ui.jaar ? ' selected' : ''}>${y}</option>`).join('');
    const ns = notas();
    const sel = ns.filter(n => n.sel);
    $('nfigs').innerHTML = [
      [ns.length, `Nota's voor ${ui.jaar}`, 'var(--green)'],
      [moneyR(sel.reduce((a, n) => a + n.total, 0)), `Geselecteerd (${sel.length})`, 'var(--green2)'],
      [ns.filter(n => n.probleem).length, 'Met ontbrekende gegevens', 'var(--brick)'],
      [ns.filter(n => n.sent).length, 'Verzonden', 'var(--amber)'],
    ].map(([b, t, c]) => `<div class="fig" style="--c:${c};cursor:default"><b>${esc(b)}</b><span>${esc(t)}</span></div>`).join('');
    $('send').disabled = !sel.length;
    $('nota').tBodies[0].innerHTML = ns.map(n => `<tr>
      <td><input type="checkbox" aria-label="Nota graf ${n.graf} meenemen" data-n="${n.graf}" style="width:24px;min-height:24px"${n.sel ? ' checked' : ''}${n.sent ? ' disabled' : ''}></td>
      <td><button data-g="${n.graf}" style="min-height:36px">${n.graf}</button></td>
      <td>${n.rechthebbende ? esc(n.rechthebbende) : ''}${n.probleem ? `<div class="warn">${esc(n.probleem)}</div>` : ''}</td>
      <td>${n.lines.map(l => esc(l.omschrijving)).join('<br>')}</td><td>${money(n.total)}</td>
      <td>${n.sent ? '<span class="tag" style="--c:var(--amber)">Verzonden</span>' : '<span class="muted">Concept</span>'} <button data-nota="${n.graf}" style="min-height:36px">Bekijk</button></td></tr>`).join('')
      || `<tr><td colspan="6" class="muted">Geen openstaande onderhoudsbijdragen voor ${ui.jaar}.</td></tr>`;

    const af = S.graves.filter(g => graveStatus(g, today) === 'loopt-af').sort((a, b) => a.recht.eind.localeCompare(b.recht.eind));
    $('brieven').tBodies[0].innerHTML = af.map(g => `<tr><td><button data-g="${g.id}" style="min-height:36px">${g.id}</button></td><td>${esc(g.rechthebbende?.naam) || '<span class="warn">Onbekend</span>'}</td><td>${dLong(g.recht.eind)}</td><td><button data-brief="${g.id}" style="min-height:36px">Conceptbrief</button></td></tr>`).join('');
  }

  // ---------- inspectie ----------
  const MELD = [
    ['N', 'Scheefstand', 'Hoog', 'Steen helt ongeveer 7° naar voren; bij de vorige ronde was dat 3°.'],
    ['Z', 'Steenbreuk', 'Hoog', 'Mogelijke scheur over de rechterbovenhoek van de steen.'],
    ['N', 'Opschrift', 'Middel', 'Onderste regels van het opschrift zijn slecht leesbaar.'],
    ['Z', 'Vervuiling', 'Laag', 'Mos en groene aanslag op het grootste deel van de zerk.'],
    ['N', 'Verzakking', 'Middel', 'Zerk ligt lager dan bij de vorige inspectie, aan de voetzijde.'],
    ['Z', 'Vegetatie', 'Laag', 'Klimop groeit tegen de achterkant van de steen.'],
  ];
  const sketch = t => {
    const stone = { Scheefstand: '<g transform="rotate(9 100 100)">S</g>', Verzakking: '<g transform="translate(0 14)">S</g>' }[t] || 'S';
    const S0 = '<path d="M72 100 V40 Q100 16 128 40 V100 Z" fill="#9aa3a0"/><path d="M72 100 V40 Q86 28 100 24 V100 Z" fill="#7d8784"/>';
    const extra = {
      Steenbreuk: '<polyline points="122,34 112,50 118,58 106,74" fill="none" stroke="#2c2f2e" stroke-width="3"/>',
      Opschrift: '<g stroke="#4b5250" stroke-width="3"><line x1="84" y1="50" x2="116" y2="50"/><line x1="84" y1="62" x2="110" y2="62"/><line x1="84" y1="76" x2="94" y2="76" opacity=".4"/><line x1="100" y1="76" x2="108" y2="76" opacity=".25"/></g>',
      Vervuiling: '<g fill="#5d8b4a"><circle cx="86" cy="80" r="10"/><circle cx="104" cy="88" r="9"/><circle cx="118" cy="70" r="7"/><circle cx="92" cy="58" r="6"/></g>',
      Vegetatie: '<g fill="#3f7a3f"><ellipse cx="128" cy="78" rx="10" ry="16"/><ellipse cx="136" cy="94" rx="10" ry="8"/><ellipse cx="120" cy="96" rx="8" ry="6"/></g>',
      Verzakking: '<path d="M60 112 Q100 124 140 112" fill="none" stroke="#6b5a43" stroke-width="3"/>',
    }[t] || '';
    return `<svg viewBox="0 0 200 120" aria-hidden="true"><rect y="100" width="200" height="20" fill="#7a9a6a"/><ellipse cx="108" cy="102" rx="40" ry="5" fill="#0002"/>${stone.replace('S', S0)}${extra}</svg>`;
  };
  function renderInspectie() {
    const kand = S.graves.filter(x => x.zerk && x.recht);
    $('cards').innerHTML = MELD.map(([zijde, type, prio, txt], i) => {
      const g = kand.filter(x => x.zijde === zijde)[i * 17 % 60];
      const key = `${g.id}:${type}`, st = S.inspecties[key];
      return `<div class="card">${sketch(type)}<div><h3>${type} · graf ${g.id}</h3><p style="margin:4px 0" class="muted">Prioriteit ${prio.toLowerCase()} · voorbeeldmelding</p><p style="margin:4px 0">${txt}</p></div>
        ${st ? `<p style="margin:0"><span class="tag" style="--c:${st === 'bevestigd' ? 'var(--brick)' : 'var(--soft)'}">${st === 'bevestigd' ? 'Bevestigd, in dossier' : 'Afgewezen'}</span> <button data-undo="${key}" style="min-height:36px">Ongedaan maken</button></p>`
          : `<div class="row" style="margin:0"><button class="primary" data-ins="${key}" data-v="bevestigd">Bevestigen</button><button data-ins="${key}" data-v="afgewezen">Afwijzen</button></div>`}
        <button data-g="${g.id}">Dossier openen</button></div>`;
    }).join('');
  }

  // ---------- instellingen ----------
  function renderSettings() {
    $('s-naam').value = S.naam;
    $('tarieven').innerHTML = Object.entries(S.tariffs).map(([k, list]) => `<tr><th scope="row">${esc(TARIEF_NAMEN[k])}</th><td>${list.map(([from], i) => {
      const tot = list[i + 1] ? list[i + 1][0] - 1 : null;
      return `<label for="t-${k}-${i}" style="display:inline-block;margin:0 10px 6px 0">${from}${tot ? `–${tot}` : ' e.v.'}<input id="t-${k}-${i}" type="number" min="0" step="0.01" value="${list[i][1]}" style="width:7.5em;display:block"></label>`;
    }).join('')}</td></tr>`).join('');
  }

  // ---------- events ----------
  document.addEventListener('click', e => {
    const t = e.target.closest('button,a,[data-g],tr[data-g]');
    if (!t) return;
    const d = t.dataset;
    if (d.k) { if (d.k === 'nota') go('nota'); else { ui.flt = d.k === 'ontbrekend' ? 'ontbrekend' : d.k; ui.q = ''; go('register'); } return; }
    if (d.side) { ui.side = d.side; renderOverzicht(); snap(); return; }
    if (d.f !== undefined) { ui.mapFilter = d.f || null; renderOverzicht(); snap(); return; }
    if (d.flt) { ui.flt = d.flt; ui.q = ''; }
    if (d.g) { openGrave(d.g); return; }
    if (d.nota) { const n = notas().find(x => x.graf === d.nota); if (n) showDoc(notaText(n)); return; }
    if (d.brief) { showDoc(briefText(byId(d.brief)), true); return; }
    if (d.ins) { S.inspecties[d.ins] = d.v; save(); renderInspectie(); return; }
    if (d.undo) { delete S.inspecties[d.undo]; save(); renderInspectie(); return; }
    switch (t.id) {
      case 'pclose': closePanel(); break;
      case 'bewerk': editing = true; renderPanel(); break;
      case 'uitgeven': editing = true; renderPanel(); break;
      case 'ecancel': editing = false; renderPanel(); break;
      case 'ovk': showDoc(ovkText(byId(ui.sel))); break;
      case 'betaald': { const g = byId(ui.sel); g.betalingen.push({ jaar: YEAR, bedrag: due(g, YEAR), omschrijving: `${g.type === 'urn' ? 'Huur urnvak' : 'Onderhoud'} ${YEAR}`, datum: iso(today) }); save(); renderPanel(); render(); break; }
      case 'verleng': { const g = byId(ui.sel), j = Number($('vjaren').value), oud = g.recht.eind; g.recht = verleng(g, j); g.notities = `${g.notities ? g.notities + ' ' : ''}Grafrecht verlengd met ${j} jaar (${dShort(oud)} → ${dShort(g.recht.eind)}).`; save(); renderPanel(); render(); break; }
      case 'close': $('dlg').close(); break;
      case 'copy': copyText($('doc').innerText, t); break;
      case 'send': { const ids = notas().filter(n => n.sel).map(n => n.graf); S.sent[ui.jaar] = [...new Set([...(S.sent[ui.jaar] || []), ...ids])]; save(); renderNota(); break; }
      case 'csv': { const keep = new Set(notas().filter(n => n.sel).map(n => n.graf)); const csv = toCsv(invoiceRun(S.graves, ui.jaar, S.tariffs).filter(l => keep.has(l.graf))); $('csvtext').value = csv; $('csvbox').open = true; t.dataset.label = 'Kopieer CSV voor de boekhouding'; copyText(csv, t); break; }
      case 'reset': S = fresh(); ui.notaSel = {}; save(); closePanel(); $('saved').textContent = 'Demo staat weer op de beginstand.'; render(); break;
    }
  });
  $('map').addEventListener('keydown', e => { const g = e.target.closest('[data-g]'); if (g && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); openGrave(g.dataset.g); } });
  document.addEventListener('change', e => {
    const t = e.target;
    if (t.dataset.n) { ui.notaSel[`${ui.jaar}:${t.dataset.n}`] = t.checked; renderNota(); }
    if (t.id === 'jaar') { ui.jaar = Number(t.value); renderNota(); snap(); }
    if (t.id === 'flt') { ui.flt = t.value; renderRegister(); snap(); }
    if (t.id === 'upl' && t.files[0]) { const g = byId(ui.sel); g.overeenkomst = true; g.notities = `${g.notities ? g.notities + ' ' : ''}Overeenkomst toegevoegd: ${t.files[0].name}.`.trim(); save(); renderPanel(); render(); }
    if (t.id === 'e-eind') t.setCustomValidity('');
  });
  $('q').addEventListener('input', e => { ui.q = e.target.value; renderRegister(); snap(); });
  document.addEventListener('submit', e => {
    e.preventDefault();
    if (e.target.id === 'eform') saveEdit();
    if (e.target.id === 'set') {
      S.naam = $('s-naam').value.trim() || S.naam;
      for (const [k, list] of Object.entries(S.tariffs)) list.forEach((row, i) => { const n = Number($(`t-${k}-${i}`).value); if (Number.isFinite(n) && n >= 0) row[1] = n; });
      save(); $('saved').textContent = 'Opgeslagen. De jaarnota\'s rekenen nu met deze tarieven.'; render();
    }
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('panel').hidden && !$('dlg').open) closePanel(); });
  addEventListener('hashchange', route);

  function start(d = {}) {
    Object.assign(ui, { side: d.side ?? 'N', sel: d.sel ?? null, mapFilter: d.mapFilter ?? null, q: d.q ?? '', flt: d.flt ?? 'alle', jaar: d.jaar ?? ui.jaar });
    route();
    if (ui.sel) renderPanel();
  }
  const hot = window.claude?.hot;
  if (hot?.ready) hot.ready(start); else start(hot?.data ?? {});
}
