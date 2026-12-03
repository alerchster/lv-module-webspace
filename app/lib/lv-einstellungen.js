/* lv-einstellungen.js – gemeinsamer Programmteil der LV-Module (LV-Viewer, LV-digBtb, LV-Abrechner, LV-Gutschrift).
   Erzeugt beim Bau der Module – nicht von Hand ändern. Prüfwert c9749c6637 */
(window.LV_LIB = window.LV_LIB || {})['lv-einstellungen'] = 'c9749c6637';
/* ═══ LV-Einstellungen: Optionsaufschlag und Abrechnungsverfahren ═══════════
   daten/lv-einstellungen.js:  window.LV_EINSTELLUNGEN = { version: 1, regeln: [
     { auftraggeber, auftragnehmer, lvcode, optionsaufschlag, abrechnungsverfahren, bestellnr, standort, gueltigAb, notiz } ] }
   standort: zweistelliges Kürzel der Betriebsstelle des Auftraggebers (Gutschriftnummer)
   Leere Merkmale passen auf alles. Je Wert gilt die passende Regel mit den meisten Merkmalen,
   bei Gleichstand die mit dem spätesten „gültig ab“ (≤ Stichtag), dann die spätere. Ohne passende Regel gilt der Wert aus der ONLV.
   Stichtag: LV-Abrechner und LV-Gutschrift – Beginn (von) der ersten Leistung; sonst heute. */
const _len = s => String(s == null ? '' : s).trim().toLowerCase().replace(/\s+/g, ' ');
function leRegeln(e) { const x = e || window.LV_EINSTELLUNGEN; return x && Array.isArray(x.regeln) ? x.regeln : []; }
const _leHeute = () => { const d = new Date(), p = n => String(n).padStart(2, '0'); return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`; };
const _leDatum = v => /^\d{4}-\d{2}-\d{2}$/.test(String(v || '').trim()) ? String(v).trim() : '';
// Stichtag für „gültig ab“: Beginn der ersten Leistung (Abrechner, Gutschrift) – die Preisbasis bleibt von der ersten
// Teilabrechnung bis zur Schlussabrechnung gleich; ohne Leistung (und im Viewer) gilt der heutige Tag.
function leStichtag() {
  const d = [];
  try { if (typeof abrAlle === 'function') abrAlle().forEach(l => { if (l && _leDatum(l.von)) d.push(l.von); }); } catch (e) { /* ohne Leistungen */ }
  try { if (typeof BELEGE !== 'undefined' && Array.isArray(BELEGE)) BELEGE.forEach(b => { const v = b.von_ || (b.daten && b.daten.leistung && b.daten.leistung.von); if (_leDatum(v)) d.push(v); }); } catch (e) { /* ohne Belege */ }
  d.sort();
  return { datum: d[0] || _leHeute(), quelle: d.length ? 'leistung' : 'heute' };
}
function leFinden(feld, regeln, h, stichtag) {
  h = h || HEADER || {};
  const tag = stichtag || _leHeute();
  let best = null;
  regeln.forEach((r, i) => {
    const v = r[feld];
    if (v === undefined || v === null || String(v).trim() === '') return;
    const ab = _leDatum(r.gueltigAb);
    if (ab && ab > tag) return;                       // noch nicht gültig
    let n = 0;
    for (const [k, hv] of [['lvcode', h.lvcode], ['auftraggeber', h.ag], ['auftragnehmer', h.bieter]]) {
      if (String(r[k] || '').trim()) { if (_len(r[k]) !== _len(hv)) return; n++; }
    }
    if (!best || n > best.n || (n === best.n && ab >= best.ab)) best = { wert: v, regel: i, n, ab };
  });
  return best;
}
function leWerte(regeln, h, stichtag) {
  h = h || HEADER || {};
  const onlv = h._onlv || { optionsaufschlag: h.optionsaufschlag, abrechnungsverfahren: h.abrechnungsverfahren };
  const o = leFinden('optionsaufschlag', regeln, h, stichtag), a = leFinden('abrechnungsverfahren', regeln, h, stichtag), b = leFinden('bestellnr', regeln, h, stichtag), s = leFinden('standort', regeln, h, stichtag);
  return {
    optionsaufschlag: o ? (parseFloat(String(o.wert).replace(',', '.')) || 0) : onlv.optionsaufschlag,
    abrechnungsverfahren: a ? String(a.wert).toUpperCase() : onlv.abrechnungsverfahren,
    gueltigAb: o ? o.ab : '',
    bestellnr: b ? String(b.wert).trim() : '', bestellnrAb: b ? b.ab : '',
    standort: s ? String(s.wert).trim().toUpperCase() : '',
    quelle: { optionsaufschlag: o ? o.regel : -1, abrechnungsverfahren: a ? a.regel : -1, bestellnr: b ? b.regel : -1, standort: s ? s.regel : -1 },
  };
}
// Nach dem Einlesen der ONLV: Werte aus der Datei übernehmen (ONLV-Werte bleiben in HEADER._onlv)
function lvEinstellungenAnwenden() {
  if (typeof HEADER !== 'object' || !HEADER) return;
  if (!HEADER._onlv) HEADER._onlv = { optionsaufschlag: HEADER.optionsaufschlag, abrechnungsverfahren: HEADER.abrechnungsverfahren };
  const st = leStichtag();
  const w = leWerte(leRegeln(), HEADER, st.datum);
  HEADER.optionsaufschlag = w.optionsaufschlag;
  HEADER.abrechnungsverfahren = w.abrechnungsverfahren;
  HEADER._le = w.quelle;
  HEADER._leAb = w.gueltigAb;                     // „gültig ab“ der angewandten Regel (leer = ohne Datum)
  HEADER.bestellnr = w.bestellnr;                 // Bestellnummer des Auftraggebers (Pflicht auf Rechnung und Gutschrift)
  HEADER._leBestAb = w.bestellnrAb;
  HEADER.standort = w.standort;                   // Kürzel der Betriebsstelle (LV-Gutschrift: Gutschriftnummer)
  HEADER._leStichtag = st;
  setTimeout(() => { try { leHinweis(); } catch (e) { /* ohne Kopf */ } }, 0);
}
// Ändert sich der Beginn der ersten Leistung (Bautagebuch importiert, Leistung erfasst), den Optionsaufschlag neu bestimmen
function leStichtagPruefen() {
  if (typeof HEADER !== 'object' || !HEADER || !HEADER._onlv) return;
  const st = leStichtag();
  if (HEADER._leStichtag && HEADER._leStichtag.datum === st.datum) return;
  const w = leWerte(leRegeln(), HEADER, st.datum);
  HEADER.optionsaufschlag = w.optionsaufschlag;
  HEADER._le = Object.assign({}, HEADER._le || {}, { optionsaufschlag: w.quelle.optionsaufschlag, bestellnr: w.quelle.bestellnr, standort: w.quelle.standort });
  HEADER._leAb = w.gueltigAb;
  HEADER.bestellnr = w.bestellnr;
  HEADER._leBestAb = w.bestellnrAb;
  HEADER.standort = w.standort;                   // Kürzel der Betriebsstelle (LV-Gutschrift: Gutschriftnummer)
  HEADER._leStichtag = st;
}
function lvEinstellungenNeuAnwenden() {
  if (typeof LV === 'undefined' || !LV.length) return;
  lvEinstellungenAnwenden();
  try { leHinweis(); } catch (e) { /* vor dem Laden */ }
  try { updateTotal(); } catch (e) { /* Modul ohne Summe */ }
  try { updateDeckblattFromLV(); } catch (e) { /* Modul ohne Deckblatt */ }
  try { if (typeof renderSollIst === 'function' && document.getElementById('si-panel').classList.contains('active')) renderSollIst(); } catch (e) { /* ohne Abrechnung */ }
  try { if (typeof renderInfo === 'function') renderInfo(); } catch (e) { /* ohne Info */ }
  try { if (typeof renderBautagebuch === 'function') renderBautagebuch(); } catch (e) { /* ohne Bautagebuch */ }
}
function leStatusText() {
  const n = leRegeln().length;
  if (!window.LV_EINSTELLUNGEN) return 'nicht geladen – Werte aus der ONLV';
  let t = n + ' Regel' + (n === 1 ? '' : 'n');
  if (typeof HEADER === 'object' && HEADER && HEADER._le && HEADER.lvcode) {
    t += ` · geladenes LV: Optionsaufschlag ${String(HEADER.optionsaufschlag).replace('.', ',')} % (${HEADER._le.optionsaufschlag >= 0 ? 'Datei' : 'ONLV'}), Verfahren ${HEADER.abrechnungsverfahren || 'RE'} (${HEADER._le.abrechnungsverfahren >= 0 ? 'Datei' : 'ONLV'})`;
  }
  return t;
}
// ─── LV-Einstellungen zuverlässig laden ───────────────────────────────
// Quelle ist immer daten\lv-einstellungen.js im Programmordner (lokal oder im Netzwerk – nie am Webspace).
// Beim Start aus dem Programmordner lädt die Seite die Datei direkt; zusätzlich wird sie bei jedem Laden
// einer ONLV frisch aus dem gemerkten Programmordner gelesen (Änderungen aus anderen Modulen gelten sofort).
// Fehlt sie, fragt das Modul nach dem Programmordner bzw. zeigt einen Balken zum Verbinden;
// LV-Abrechner und LV-Gutschrift erstellen ohne passende Regel keinen Beleg.
function leModul() { return window.LV_AUSTAUSCH_MODUL || ''; }
function leStand() { const e = window.LV_EINSTELLUNGEN; return e && e.gespeichert ? String(e.gespeichert) : (window.LE_DATEI_STAND || ''); }
function leKeineRegel() {
  const q = (typeof HEADER === 'object' && HEADER && HEADER._le) || null;
  return !q || (q.optionsaufschlag < 0 && q.abrechnungsverfahren < 0 && q.bestellnr < 0 && q.standort < 0);
}
// Fehlertext für Abrechnung, Rechnung und Gutschrift ('' = in Ordnung)
function lePflichtFehler() {
  if (!window.LV_EINSTELLUNGEN) return 'LV-Einstellungen nicht geladen (daten\\lv-einstellungen.js im Programmordner) – Optionsaufschlag, Abrechnungsverfahren und Bestellnummer fehlen. Bitte „📂 Programmordner verbinden“.';
  if (leKeineRegel()) return `In den LV-Einstellungen gibt es keine Regel für dieses LV (LV-Code ${(HEADER && HEADER.lvcode) || '–'}). Bitte im Admin-Bereich unter „LV-Einstellungen“ anlegen.`;
  return '';
}
async function lvEinstellungenSicherstellen(interaktiv) {
  try {
    const h = await LVP.holen(!!interaktiv);
    if (h) {
      let f = null;
      try { f = await (await (await h.getDirectoryHandle('daten')).getFileHandle('lv-einstellungen.js')).getFile(); } catch (e) { f = null; }
      if (f) {
        const w = {}; new Function('window', await f.text())(w);
        if (w.LV_EINSTELLUNGEN) { window.LV_EINSTELLUNGEN = w.LV_EINSTELLUNGEN; window.LE_DATEI_STAND = new Date(f.lastModified).toISOString(); }
      }
    }
  } catch (e) { if (!(e && e.name === 'AbortError')) console.warn('[LV] LV-Einstellungen:', e); }
  lvEinstellungenNeuAnwenden();
  leHinweis();
  return !!window.LV_EINSTELLUNGEN;
}
function leHinweis() {
  const alt = document.getElementById('leHinweis');
  const T = s => (typeof window.lvT === 'function' ? window.lvT(s) : s);
  const relevant = leModul() !== 'digbtb' && typeof LV !== 'undefined' && LV.length;
  const fehler = relevant ? lePflichtFehler() : '';
  if (!fehler) { if (alt) alt.remove(); return; }
  const schl = fehler + '|' + !!window.LV_EINSTELLUNGEN + '|' + (document.documentElement.lang || '');
  if (alt && alt.dataset.k === schl) return;          // unverändert: nicht neu aufbauen
  const el = alt || document.createElement('div');
  el.dataset.k = schl;
  el.id = 'leHinweis'; el.className = 'lv-ordner-hinweis'; el.setAttribute('role', 'alert');
  el.innerHTML = '';
  const tx = document.createElement('span'); tx.className = 'lv-oh-text'; tx.textContent = '⚠ ' + T(fehler); el.appendChild(tx);
  if (!window.LV_EINSTELLUNGEN) {
    const b = document.createElement('button'); b.className = 'lv-oh-btn haupt'; b.type = 'button'; b.textContent = T('📂 Programmordner verbinden');
    b.onclick = () => lvEinstellungenSicherstellen(true); el.appendChild(b);
  }
  if (!alt) { const kopf = document.querySelector('#app-screen .app-header') || document.querySelector('.app-header'); if (kopf) kopf.appendChild(el); else document.body.prepend(el); }
}
window.addEventListener('DOMContentLoaded', async () => {
  // Jedes Laden einer ONLV: LV-Einstellungen frisch holen. Viewer, Abrechner und Gutschrift dürfen dabei nach dem
  // Programmordner fragen (das Laden ist eine Benutzeraktion), wenn sie nicht schon beim Start geladen wurden.
  if (typeof window.loadLVFile === 'function') {
    const orig = window.loadLVFile;
    window.loadLVFile = function (file) {
      const frage = leModul() !== 'digbtb' && !window.LV_EINSTELLUNGEN;
      const p = lvEinstellungenSicherstellen(frage);
      const r = orig.apply(this, arguments);
      setTimeout(() => p.then(() => { lvEinstellungenNeuAnwenden(); leHinweis(); }), 0);
      return r;
    };
  }
  if (window.LV_EINSTELLUNGEN) return;
  try { const w = await LVP.jsLaden('lv-einstellungen.js', false); if (w && w.LV_EINSTELLUNGEN) { window.LV_EINSTELLUNGEN = w.LV_EINSTELLUNGEN; lvEinstellungenNeuAnwenden(); } } catch (e) { /* bleibt ONLV */ }
});

// ─── Editor ───
let _le = null;
async function leOeffnen() {
  if (!window.LV_EINSTELLUNGEN) {
    try { const w = await LVP.jsLaden('lv-einstellungen.js', true); if (w && w.LV_EINSTELLUNGEN) { window.LV_EINSTELLUNGEN = w.LV_EINSTELLUNGEN; lvEinstellungenNeuAnwenden(); } }
    catch (e) { if (!(e && e.name === 'AbortError')) alert('LV-Einstellungen: ' + (e.message || e)); }
  }
  _le = JSON.parse(JSON.stringify(window.LV_EINSTELLUNGEN || { version: 1, regeln: [] }));
  if (!Array.isArray(_le.regeln)) _le.regeln = [];
  document.getElementById('leMsg').textContent = '';
  leRender();
  document.getElementById('leOverlay').classList.add('open');
}
function leSchliessen() { document.getElementById('leOverlay').classList.remove('open'); _le = null; }
const _lex = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
function leRender() {
  const h = (typeof HEADER === 'object' && HEADER) || {};
  const namen = new Set();
  [h.ag, h.bieter].forEach(n => { if (n) namen.add(n); });
  _le.regeln.forEach(r => { if (r.auftraggeber) namen.add(r.auftraggeber); if (r.auftragnehmer) namen.add(r.auftragnehmer); });
  try { (window.FIRMENDATEN && window.FIRMENDATEN.auftraggeber || []).forEach(a => a.onlvName && namen.add(a.onlvName)); (window.FIRMENDATEN && window.FIRMENDATEN.firmen || []).forEach(f => f.onlv && f.onlv.name && namen.add(f.onlv.name)); } catch (e) { /* ohne Firmendaten */ }
  document.getElementById('leNamen').innerHTML = Array.from(namen).map(n => `<option value="${_lex(n)}">`).join('');
  document.getElementById('leNeuLv').disabled = !h.lvcode;
  document.getElementById('leZeilen').innerHTML = _le.regeln.map((r, i) => `<tr data-i="${i}">
    <td><input data-k="auftraggeber" list="leNamen" value="${_lex(r.auftraggeber)}" placeholder="alle"></td>
    <td><input data-k="auftragnehmer" list="leNamen" value="${_lex(r.auftragnehmer)}" placeholder="alle"></td>
    <td><input data-k="lvcode" value="${_lex(r.lvcode)}" placeholder="alle"></td>
    <td><input data-k="optionsaufschlag" inputmode="decimal" value="${_lex(r.optionsaufschlag == null ? '' : String(r.optionsaufschlag).replace('.', ','))}" placeholder="–"></td>
    <td><select data-k="abrechnungsverfahren">${[['', '–'], ['GS', 'GS – Gutschrift'], ['RE', 'RE – Rechnung']].map(([v, l]) => `<option value="${v}"${String(r.abrechnungsverfahren || '').toUpperCase() === v ? ' selected' : ''}>${l}</option>`).join('')}</select></td>
    <td><input data-k="gueltigAb" type="date" value="${_lex(r.gueltigAb)}" aria-label="gültig ab"></td>
    <td${r.notiz ? ` title="Notiz: ${_lex(r.notiz)}"` : ''}><input data-k="bestellnr" value="${_lex(r.bestellnr)}" maxlength="40" aria-label="Bestellnummer"></td>
    <td><input data-k="standort" value="${_lex(r.standort)}" maxlength="2" aria-label="Standort (Kürzel der Betriebsstelle)" style="text-transform:uppercase"></td>
    <td class="le-x"><button type="button" title="Nächste Stufe: neue Regel mit denselben Merkmalen und neuem „gültig ab“" onclick="leStufe(${i})">＋</button><button type="button" title="Regel entfernen" onclick="leEntfernen(${i})">✕</button></td></tr>`).join('')
    || '<tr><td colspan="9" class="admin-hint">Noch keine Regel. „＋ Regel für das geladene LV“ übernimmt Auftraggeber, Auftragnehmer und LV-Code aus der ONLV.</td></tr>';
  document.querySelectorAll('#leZeilen input, #leZeilen select').forEach(el => el.addEventListener('input', () => { leUebernehmen(); leWirkung(); }));
  leWirkung();
}
function leWirkung() {
  const h = (typeof HEADER === 'object' && HEADER) || {};
  const el = document.getElementById('leWirk');
  if (!h.lvcode) { el.innerHTML = ''; return; }
  const st = leStichtag();
  const w = leWerte(_le.regeln, h, st.datum);
  const q = i => i >= 0 ? `Regel ${i + 1}` + (_leDatum((_le.regeln[i] || {}).gueltigAb) ? `, gültig ab ${_leDatum(_le.regeln[i].gueltigAb).split('-').reverse().join('.')}` : '') : 'ONLV';
  const tag = st.datum.split('-').reverse().join('.');
  el.innerHTML = `<div class="le-wirk">Geladenes LV <b>${_lex(h.lvcode)}</b> · Auftraggeber ${_lex(h.ag || '–')} · Auftragnehmer ${_lex(h.bieter || '–')}<br>
    Stichtag ${tag} (${st.quelle === 'leistung' ? 'Beginn der ersten Leistung' : 'heute'})<br>
    Wirksam: Optionsaufschlag <b>${String(w.optionsaufschlag || 0).replace('.', ',')} %</b> (${q(w.quelle.optionsaufschlag)}) · Abrechnungsverfahren <b>${_lex(w.abrechnungsverfahren || 'RE')}</b> (${q(w.quelle.abrechnungsverfahren)})
    · Bestellnummer <b>${_lex(w.bestellnr || '–')}</b>${w.quelle.bestellnr >= 0 ? ` (${q(w.quelle.bestellnr)})` : ''}
    · Standort <b>${_lex(w.standort || '–')}</b>${w.quelle.standort >= 0 ? ` (Regel ${w.quelle.standort + 1})` : ''}
    <span style="color:var(--tx3)"> · in der ONLV: ${String((h._onlv || h).optionsaufschlag || 0).replace('.', ',')} % / ${_lex((h._onlv || h).abrechnungsverfahren || '–')}</span></div>`;
}
function leUebernehmen() {
  if (!_le) return;
  document.querySelectorAll('#leZeilen tr[data-i]').forEach(tr => {
    const r = _le.regeln[+tr.dataset.i];
    tr.querySelectorAll('[data-k]').forEach(el => {
      const k = el.dataset.k, v = el.value.trim();
      if (k === 'optionsaufschlag') { if (v === '') delete r[k]; else r[k] = isFinite(parseFloat(v.replace(',', '.'))) ? +parseFloat(v.replace(',', '.')).toFixed(4) : v; }
      else if (v === '') delete r[k]; else r[k] = v;
    });
  });
}
function leNeu(fuerLv) {
  leUebernehmen();
  const h = (typeof HEADER === 'object' && HEADER) || {};
  _le.regeln.push(fuerLv ? { auftraggeber: h.ag || '', auftragnehmer: h.bieter || '', lvcode: h.lvcode || '',
    optionsaufschlag: (h._onlv || h).optionsaufschlag || 0, abrechnungsverfahren: (h._onlv || h).abrechnungsverfahren || '' } : {});
  leRender();
}
function leEntfernen(i) { leUebernehmen(); _le.regeln.splice(i, 1); leRender(); }
function leStufe(i) {
  leUebernehmen();
  const r = _le.regeln[i] || {}, n = {};
  ['auftraggeber', 'auftragnehmer', 'lvcode'].forEach(k => { if (r[k]) n[k] = r[k]; });
  if (r.optionsaufschlag !== undefined) n.optionsaufschlag = r.optionsaufschlag;
  if (r.bestellnr) n.bestellnr = r.bestellnr;
  if (r.standort) n.standort = r.standort;
  _le.regeln.splice(i + 1, 0, n);
  leRender();
  const f = document.querySelector(`#leZeilen tr[data-i="${i + 1}"] input[data-k="gueltigAb"]`); if (f) f.focus();
}
async function leSpeichern() {
  leUebernehmen();
  const msg = document.getElementById('leMsg');
  const fehler = [];
  _le.regeln = _le.regeln.filter(r => Object.keys(r).some(k => String(r[k]).trim() !== ''));
  _le.regeln.forEach((r, i) => {
    if (r.optionsaufschlag !== undefined && !(typeof r.optionsaufschlag === 'number' && r.optionsaufschlag >= 0 && r.optionsaufschlag <= 100)) fehler.push(`Regel ${i + 1}: Optionsaufschlag muss eine Zahl zwischen 0 und 100 sein`);
    if (r.abrechnungsverfahren && !['GS', 'RE'].includes(String(r.abrechnungsverfahren).toUpperCase())) fehler.push(`Regel ${i + 1}: Abrechnungsverfahren GS oder RE`);
    if (r.optionsaufschlag === undefined && !r.abrechnungsverfahren && !r.bestellnr && !r.standort) fehler.push(`Regel ${i + 1}: weder Optionsaufschlag noch Abrechnungsverfahren noch Bestellnummer noch Standort angegeben`);
    if (r.standort !== undefined) { r.standort = String(r.standort).trim().toUpperCase(); if (!/^[A-Z0-9]{2}$/.test(r.standort)) fehler.push(`Regel ${i + 1}: Standort muss ein zweistelliges Kürzel sein (Buchstaben oder Ziffern)`); }
    if (r.gueltigAb && !_leDatum(r.gueltigAb)) fehler.push(`Regel ${i + 1}: „gültig ab“ ist kein Datum`);
    const gleich = _le.regeln.findIndex((x, j) => j < i && ['auftraggeber', 'auftragnehmer', 'lvcode'].every(k => _len(x[k]) === _len(r[k])) && _leDatum(r.gueltigAb) && _leDatum(x.gueltigAb) === _leDatum(r.gueltigAb) && ((x.optionsaufschlag !== undefined && r.optionsaufschlag !== undefined) || (x.bestellnr && r.bestellnr)));
    if (gleich >= 0) fehler.push(`Regel ${i + 1}: gleiche Merkmale und gleiches „gültig ab“ wie Regel ${gleich + 1}`);
  });
  if (fehler.length) { msg.className = 'le-msg'; msg.textContent = fehler.join('\n'); return; }
  // Abrechner: geänderte Werte nach schon erstellten Belegen nur nach Rückfrage
  if (typeof BELEGE !== 'undefined' && BELEGE.length && typeof HEADER === 'object' && HEADER.lvcode) {
    const neu = leWerte(_le.regeln, HEADER, leStichtag().datum);
    const alt = BELEGE.filter(b => b.daten && b.daten.lv && b.daten.lv.lvcode === HEADER.lvcode);
    const abw = alt.filter(b => +b.daten.lv.optionsaufschlag !== +neu.optionsaufschlag || b.verfahren !== (neu.abrechnungsverfahren === 'GS' ? 'GS' : 'RE'));
    if (abw.length && !confirm(`Für dieses LV gibt es schon ${alt.length} Beleg(e) mit Optionsaufschlag ${String(alt[0].daten.lv.optionsaufschlag).replace('.', ',')} % / ${alt[0].verfahren}.\n\nNeu wären ${String(neu.optionsaufschlag).replace('.', ',')} % / ${neu.abrechnungsverfahren === 'GS' ? 'GS' : 'RE'}. Weil kumulativ abgerechnet wird, rechnet der nächste Beleg die gesamte bisherige Leistung mit dem neuen Wert und gleicht die Differenz aus.\n\nTrotzdem speichern?`)) return;
  }
  _le.version = 1;
  _le.geaendert = new Date().toISOString();
  _le.gespeichert = new Date().toISOString();
  const text = '/* LV-Module – Optionsaufschlag und Abrechnungsverfahren je Auftraggeber, Auftragnehmer und LV-Code.\n   Gepflegt im Admin-Bereich von LV-Viewer bzw. LV-Abrechner. Format: docs/Dateiformate.md, Abschnitt 9. */\nwindow.LV_EINSTELLUNGEN = ' + JSON.stringify(_le, null, 2) + ';\n';
  try {
    if (!window.LV_EINSTELLUNGEN) {
      const vorhanden = await LVP.lesen('lv-einstellungen.js', true);
      if (vorhanden != null && !confirm('Im Programmordner gibt es bereits daten\\lv-einstellungen.js, die hier nicht geladen ist.\n\nWirklich mit den Angaben aus diesem Dialog überschreiben?')) return;
    }
    await LVP.schreiben('lv-einstellungen.js', text);
  } catch (e) { msg.className = 'le-msg'; msg.textContent = 'Nicht gespeichert: ' + (e && e.name === 'AbortError' ? 'abgebrochen' : (e.message || e)); return; }
  window.LV_EINSTELLUNGEN = JSON.parse(JSON.stringify(_le));
  lvEinstellungenNeuAnwenden();
  leRender();
  msg.className = 'le-msg ok';
  msg.textContent = `Gespeichert in daten\\lv-einstellungen.js (${_le.regeln.length} Regel${_le.regeln.length === 1 ? '' : 'n'}).`;
}
