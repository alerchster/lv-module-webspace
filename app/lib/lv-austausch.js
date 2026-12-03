/* lv-austausch.js – gemeinsamer Programmteil der LV-Module (LV-Viewer, LV-digBtb, LV-Abrechner, LV-Gutschrift).
   Erzeugt beim Bau der Module – nicht von Hand ändern. Prüfwert 27ffc80784 */
(window.LV_LIB = window.LV_LIB || {})['lv-austausch'] = '27ffc80784';
/* Datenpaket: Austausch zwischen LV-Viewer, LV-digBtb, LV-Abrechner und LV-Gutschrift (Format lv-austausch 1.0) */
(function () {
  'use strict';
  const MOD = window.LV_AUSTAUSCH_MODUL || '';
  const ORDNER = 'Austausch';
  const T = s => (typeof window.lvT === 'function' ? window.lvT(s) : s);
  const MODULNAME = { viewer: 'LV-Viewer', digbtb: 'LV-digBtb', abrechner: 'LV-Abrechner', gutschrift: 'LV-Gutschrift' };
  // globale Variablen der Module (let/const sind keine window-Eigenschaften; ohne eval wegen CSP)
  const G = {
    LV: () => (typeof LV !== 'undefined' ? LV : undefined),
    HEADER: () => (typeof HEADER !== 'undefined' ? HEADER : undefined),
    XML_QUELLE: () => (typeof XML_QUELLE !== 'undefined' ? XML_QUELLE : undefined),
    MENGE: () => (typeof MENGE !== 'undefined' ? MENGE : undefined),
    DBTB: () => (typeof DBTB !== 'undefined' ? DBTB : undefined),
    ABRV: () => (typeof ABRV !== 'undefined' ? ABRV : undefined),
    _projektordnerHandle: () => (typeof _projektordnerHandle !== 'undefined' ? _projektordnerHandle : undefined),
    APP_VERSION: () => (typeof APP_VERSION !== 'undefined' ? APP_VERSION : undefined),
  };
  const g = n => { try { return G[n] ? G[n]() : window[n]; } catch (e) { return undefined; } };
  const lvGeladen = () => { const lv = g('LV'); return Array.isArray(lv) && lv.length > 0; };
  const fv = id => ((document.getElementById(id) || {}).value || '').trim();
  const hex = b => Array.from(new Uint8Array(b)).map(x => x.toString(16).padStart(2, '0')).join('');
  async function sha256(buf) { return hex(await crypto.subtle.digest('SHA-256', buf)); }
  const norm = s => String(s || '').trim().toLowerCase().replace(/\s+/g, ' ');
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const sauber = s => String(s || '').replace(/[\\/:*?"<>|\x00-\x1f]/g, '-').replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^[-.]+|[-.]+$/g, '');

  // ── Meldung (bleibt stehen, bis sie geschlossen wird oder 20 s vergangen sind) ──
  let meldTimer = null;
  function melden(titel, zeilen, fehler, anhaengen) {
    let m = document.getElementById('lvPaketMeldung');
    // eine noch sichtbare Meldung nicht verdrängen, sondern ergänzen
    if (anhaengen && m && m.isConnected) {
      let ul = m.querySelector('ul'); if (!ul) { ul = document.createElement('ul'); m.insertBefore(ul, m.querySelector('.lv-paket-zu')); }
      const li = document.createElement('li'); li.innerHTML = `<b>${esc(T(titel))}:</b> ${esc((zeilen || []).join(' · '))}`; ul.appendChild(li);
      clearTimeout(meldTimer); meldTimer = setTimeout(() => { if (m.isConnected) m.remove(); }, 20000);
      return;
    }
    if (!m) { m = document.createElement('div'); m.id = 'lvPaketMeldung'; m.setAttribute('role', 'status'); m.setAttribute('aria-live', 'polite'); document.body.appendChild(m); }
    m.className = 'lv-paket-meldung' + (fehler ? ' fehler' : '');
    m.setAttribute('data-i18n', 'nein');   // Texte sind bereits übersetzt (Dateinamen bleiben unverändert)
    m.innerHTML = `<b>${esc(T(titel))}</b>` + (zeilen && zeilen.length ? '<ul>' + zeilen.map(z => `<li>${esc(z)}</li>`).join('') + '</ul>' : '') +
      `<button type="button" class="lv-paket-zu" aria-label="${esc(T('Meldung schließen'))}" title="${esc(T('Meldung schließen'))}">×</button>`;
    m.querySelector('.lv-paket-zu').onclick = () => m.remove();
    clearTimeout(meldTimer); meldTimer = setTimeout(() => { if (m.isConnected) m.remove(); }, 20000);
  }

  // ── Sammler: Dateien, die das Modul über saveToProjectOrDownload speichert ──
  const SAMMLER = new Set();
  function sammeln() { const s = { liste: [], zuletzt: 0 }; s.ende = () => SAMMLER.delete(s); SAMMLER.add(s); return s; }
  function speichernEinhaengen() {
    const orig = window.saveToProjectOrDownload;
    if (typeof orig !== 'function' || orig._lvPaket) return;
    const neu = function (name, blob) {
      for (const s of SAMMLER) { s.liste.push({ name, blob }); s.zuletzt = Date.now(); }
      return orig.apply(this, arguments);
    };
    neu._lvPaket = true;
    window.saveToProjectOrDownload = neu;
  }

  // ── Mengen-XML merken (geht in die Pakete von LV-digBtb und LV-Abrechner) ──
  let MXML = null;
  function importEinhaengen() {
    const orig = window.importFromXML;
    if (typeof orig !== 'function' || orig._lvPaket) return;
    const neu = function (text, name) {
      const vorher = g('XML_QUELLE');
      const r = orig.apply(this, arguments);
      const q = g('XML_QUELLE');
      if (q === undefined || q === name || q !== vorher) MXML = { text: String(text), name: name || 'Leistungsverzeichnis.xml', sha: null };
      return r;
    };
    neu._lvPaket = true;
    window.importFromXML = neu;
  }
  async function ordnerRecht(modus) {
    const h = g('_projektordnerHandle');
    if (!h) return null;
    try {
      let p = await h.queryPermission({ mode: modus });
      if (p !== 'granted') p = await h.requestPermission({ mode: modus });
      return p === 'granted' ? h : null;
    } catch (e) { return null; }
  }
  async function mengenXml() {
    const q = g('XML_QUELLE') || '';
    if (MXML && (!q || MXML.name === q)) return MXML;
    if (q) {
      const h = await ordnerRecht('read');
      if (h) { try { const f = await (await h.getFileHandle(q)).getFile(); return { text: await f.text(), name: q }; } catch (e) {} }
    }
    if (!confirm(`Die Mengen-XML${q ? ` „${q}“` : ''} wurde im Projektordner nicht gefunden.\n\nJetzt auswählen? (Abbrechen = Datenpaket ohne Mengen-XML)`)) return null;
    try {
      const opts = { types: [{ description: 'Mengen-XML', accept: { 'application/xml': ['.xml'] } }] };
      const h = g('_projektordnerHandle'); if (h) opts.startIn = h;
      const [fh] = await window.showOpenFilePicker(opts);
      const f = await fh.getFile();
      return { text: await f.text(), name: f.name };
    } catch (e) { return null; }
  }

  // ── Dateityp ──
  async function dateiTyp(name, blob) {
    const ext = (name.split('.').pop() || '').toLowerCase();
    if (ext === 'dbtb') return 'bautagebuch';
    if (ext === 'abrv') return 'abrechnung';
    if (ext === 'pdf') return 'pdf';
    if (ext === 'zip') return /_Dokumentation\.zip$/i.test(name) ? 'dokumentation' : 'zip';
    if (ext === 'onlv') return 'onlv';
    if (ext === 'lvabr' || ext === 'lvgs' || ext === 'lvprj') return 'bearbeitungsstand';
    if (ext === 'xml') {
      let kopf = '';
      try { kopf = (await blob.slice(0, 4000).text()); } catch (e) {}
      if (/<(?:[\w-]+:)?lv-mengen[\s>]/.test(kopf)) return 'mengen-xml';
      if (/<lv-bestaetigung[\s>]/.test(kopf)) return 'bestaetigung';
      const m = /<lv-abrechnung[^>]*verfahren="(\w+)"/.exec(kopf);
      if (m) return m[1] === 'GU' ? 'gutschrift-xml' : 'rechnung-xml';
      return 'xml';
    }
    return 'sonstige';
  }

  // ── Datenpaket erstellen ──
  function projektDaten() {
    const H = g('HEADER') || {};
    // maßgeblich: Projektkennung des Auftraggebers (Deckblatt der Mengen-XML); LV-Code und Auftragnehmer nur zur Information
    return { bmnr: fv('db-bmnr'), pe: fv('db-pe'), baulos: fv('db-baulos'), plannr: fv('db-plannr'), vorhaben: H.vorhaben || '', auftraggeber: H.ag || '',
             lvcode: H.lvcode || '', lvbezeichnung: H.lvbez || '', auftragnehmer: H.bieter || '' };
  }
  function absender() {
    let sb = fv('db-sb-abrechnung');
    if (!sb) { const f = g('btSbName'); if (typeof f === 'function') { try { sb = f() || ''; } catch (e) {} } }
    if (!sb) sb = fv('db-sachbearbeiter') || fv('db-sb');
    const b = window.LV_BENUTZER || null;
    return { sachbearbeiter: sb, benutzer: b && (b.name || b.email) ? (b.name || b.email) : '' };
  }
  function zeitstempel(d) { const p = n => String(n).padStart(2, '0'); return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}`; }
  async function ablegen(name, blob) {
    const h = await ordnerRecht('readwrite');
    if (h) {
      try {
        const d = await h.getDirectoryHandle(ORDNER, { create: true });
        const w = await (await d.getFileHandle(name, { create: true })).createWritable();
        await w.write(blob); await w.close();
        return `${h.name}\\${ORDNER}`;
      } catch (e) { console.error(e); }
    }
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name;
    document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 2000);
    return '';
  }
  async function paketErstellen(art, kennung, dateien, beleg) {
    if (typeof window.JSZip !== 'function') { melden('Datenpaket konnte nicht erstellt werden', [T('Die ZIP-Bibliothek (lib/jszip) fehlt.')], true); return null; }
    try {
      const zip = new JSZip(), liste = [], namen = new Set();
      for (const d of dateien) {
        if (!d || namen.has(d.name)) continue;
        namen.add(d.name);
        const blob = d.blob || new Blob([d.text], { type: 'application/xml;charset=utf-8' });
        const buf = await blob.arrayBuffer();
        zip.file(d.name, buf, { createFolders: false });
        liste.push({ name: d.name, typ: d.typ || await dateiTyp(d.name, blob), groesse: buf.byteLength, sha256: await sha256(buf) });
      }
      const jetzt = new Date();
      const manifest = {
        format: 'lv-austausch', version: '1.0', art, erstellt: jetzt.toISOString(),
        modul: { name: MODULNAME[MOD] || MOD, version: g('APP_VERSION') || '' },
        absender: absender(), projekt: projektDaten(), beleg: beleg || null, dateien: liste,
      };
      zip.file('manifest.json', JSON.stringify(manifest, null, 2));
      const blob = await zip.generateAsync({ type: 'blob', compression: 'DEFLATE', compressionOptions: { level: 6 }, mimeType: 'application/zip' });
      const ART = { wfm: 'WFM', bautagebuch: 'Bautagebuch', abrechnung: 'Abrechnung', rechnung: 'Rechnung', gutschrift: 'Gutschrift', bestaetigung: 'Bestaetigung' };
      const pj = manifest.projekt, proj = [pj.bmnr, pj.pe, pj.baulos].map(sauber).filter(Boolean);
      const name = ['Austausch', ART[art] || art, ...(proj.length ? proj : [sauber(pj.lvcode) || 'LV']), sauber(kennung), zeitstempel(jetzt)].filter(Boolean).join('_') + '.zip';
      const ort = await ablegen(name, blob);
      melden('Datenpaket erstellt', [name, ort ? T('Abgelegt im Projektordner unter') + ' ' + ort : T('Kein Projektordner gewählt – als Download gespeichert.'),
        T('Inhalt:') + ' ' + liste.filter(x => x.typ !== 'anlage').map(x => x.name).join(', ') + (liste.some(x => x.typ === 'anlage') ? ` + ${liste.filter(x => x.typ === 'anlage').length} ${T('Anlagen')}` : '')]);
      window.dispatchEvent(new CustomEvent('lv-datenpaket', { detail: { name, ort, manifest, blob } }));
      return { name, ort, manifest, blob };
    } catch (e) {
      console.error(e);
      melden('Datenpaket konnte nicht erstellt werden', [String(e && e.message || e)], true);
      return null;
    }
  }
  function warten(s, namen, maxMs) {
    const start = Date.now();
    return new Promise(res => {
      const t = setInterval(() => {
        const da = namen.filter(n => s.liste.some(x => x.name === n));
        const fertig = da.length === namen.length, ruhig = s.liste.length && Date.now() - s.zuletzt > 3000;
        if (fertig || ruhig || Date.now() - start > maxMs) { clearInterval(t); res(namen.map(n => s.liste.filter(x => x.name === n).pop()).filter(Boolean)); }
      }, 200);
    });
  }

  // ── Auslöser je Modul ──
  function ausloeserEinhaengen() {
    if (MOD === 'viewer' && typeof window.exportWFM === 'function' && !window.exportWFM._lvPaket) {
      const orig = window.exportWFM;
      const neu = function () {
        const darf = typeof window.isAnbotsummeFullyAssigned !== 'function' || window.isAnbotsummeFullyAssigned();
        const s = darf ? sammeln() : null;
        let r;
        try { r = orig.apply(this, arguments); } catch (e) { if (s) s.ende(); throw e; }
        if (s) warten(s, ['Leistungsverzeichnis.pdf', 'Leistungsverzeichnis.xml'], 120000).then(liste => {
          s.ende();
          if (!liste.length) { melden('Datenpaket nicht erstellt', [T('Es wurden keine Dateien erzeugt.')], true); return; }
          if (liste.length < 2) melden('Datenpaket unvollständig', [T('Es fehlt:') + ' ' + ['Leistungsverzeichnis.pdf', 'Leistungsverzeichnis.xml'].filter(n => !liste.some(x => x.name === n)).join(', ')], true);
          return paketErstellen('wfm', '', liste.map(x => ({ name: x.name, blob: x.blob, typ: /\.pdf$/i.test(x.name) ? 'pdf' : 'mengen-xml' })));
        });
        return r;
      };
      neu._lvPaket = true; window.exportWFM = neu;
    }
    if (MOD === 'digbtb' && typeof window.btWeiterleiten === 'function' && !window.btWeiterleiten._lvPaket) {
      const orig = window.btWeiterleiten;
      const neu = async function (id) {
        const find = g('btFind'), l0 = find && find(id), vorher = l0 && l0.status;
        const r = await orig.apply(this, arguments);
        const l = find && find(id);
        if (l && l.status === 'weitergeleitet' && vorher !== 'weitergeleitet') {
          const dateien = [];
          const x = await mengenXml();
          if (x) dateien.push({ name: x.name, text: x.text, typ: 'mengen-xml' });
          dateien.push({ name: g('btbDateiname')(), text: g('btbXml')(), typ: 'bautagebuch' });
          // Anlagen dieser Leistung (Fotos, Beilagen) – der Abrechner braucht sie für die Dokumentation zum Beleg
          const fehlt = [];
          for (const e of Object.values(l.doku || {})) for (const an of (e && e.anlagen) || []) {
            try { dateien.push({ name: an.datei, blob: await window.dkDatei(an.datei), typ: 'anlage' }); } catch (x) { fehlt.push(an.datei); }
            if (an.standbild) { try { dateien.push({ name: an.standbild, blob: await window.dkDatei(an.standbild), typ: 'anlage' }); } catch (x) { /* Standbild optional */ } }
          }
          if (fehlt.length) melden('Anlagen nicht gefunden', fehlt, true);
          const kurz = g('btKurz'), label = g('btLabel');
          await paketErstellen('bautagebuch', typeof kurz === 'function' ? kurz(l) : '', dateien,
            { art: 'leistung', leistung: typeof label === 'function' ? label(l) : '', von: l.von || '', bis: l.bis || '', leistungId: l.id || '' });
        }
        return r;
      };
      neu._lvPaket = true; window.btWeiterleiten = neu;
    }
    if ((MOD === 'abrechner' || MOD === 'gutschrift') && typeof window.abrBelegDateienSpeichern === 'function' && !window.abrBelegDateienSpeichern._lvPaket) {
      const orig = window.abrBelegDateienSpeichern;
      const neu = async function (d, paket) {
        const s = sammeln();
        let ok;
        try { ok = await orig.apply(this, arguments); } finally { s.ende(); }
        if (!ok || !d) return ok;
        const basis = typeof window.abrBelegBasis === 'function' ? window.abrBelegBasis(d) : '';
        const doku = d.dokumentation && d.dokumentation.datei;
        const eigene = s.liste.filter(x => (basis && x.name.startsWith(basis)) || (doku && x.name === doku));
        const dateien = [];
        const art = MOD === 'gutschrift' ? 'gutschrift' : (d.verfahren === 'GS' ? 'abrechnung' : 'rechnung');
        if (art === 'abrechnung') { const x = await mengenXml(); if (x) dateien.push({ name: x.name, text: x.text, typ: 'mengen-xml' }); }
        eigene.forEach(x => dateien.push({ name: x.name, blob: x.blob }));
        if (doku && paket && paket.blob && !eigene.some(x => x.name === doku)) dateien.push({ name: doku, blob: paket.blob, typ: 'dokumentation' });
        const lst = d.leistung || {};
        await paketErstellen(art, d.belegnr || '', dateien,
          { art: art, nr: d.belegnr || '', datum: d.datum || '', titel: d.titel || '', leistung: lst.label || '', von: lst.von || '', bis: lst.bis || '' });
        return ok;
      };
      neu._lvPaket = true; window.abrBelegDateienSpeichern = neu;
    }
  }

  // ── Laden ──
  const RANG = { 'mengen-xml': 1, bautagebuch: 2, abrechnung: 3, 'rechnung-xml': 3, 'gutschrift-xml': 3, bestaetigung: 4 };
  const VERWENDET = {
    viewer: ['mengen-xml', 'rechnung-xml', 'gutschrift-xml'],
    digbtb: ['mengen-xml', 'bautagebuch', 'bestaetigung'],
    abrechner: ['mengen-xml', 'bautagebuch', 'bestaetigung'],
    gutschrift: ['mengen-xml', 'abrechnung'],
  };
  async function mengenXmlLaden(file, text, zeilen) {
    const sha = await sha256(new TextEncoder().encode(text));
    if (MXML && (MXML.sha || (MXML.sha = await sha256(new TextEncoder().encode(MXML.text)))) === sha) { zeilen.push(`${file.name}: ${T('bereits geladen')}`); return true; }
    const q = g('XML_QUELLE'), menge = g('MENGE');
    const schonDa = q || (menge && Object.keys(menge).length);
    if (schonDa && !confirm(`Mengen-XML „${file.name}“ aus dem Datenpaket übernehmen?\n\n` + (q ? `Geladen ist bereits „${q}“. ` : 'Es sind bereits Mengen erfasst. ') + 'Abbrechen = die geladene behalten.')) {
      zeilen.push(`${file.name}: ${T('nicht übernommen (geladene Mengen-XML behalten)')}`); return true;
    }
    const sl = g('setLoading');
    try { window.importFromXML(text, file.name); if (MXML) MXML.sha = sha; zeilen.push(`${file.name}: ${T('übernommen')}`); }
    catch (e) { zeilen.push(`${file.name}: ${e.message || e}`); }
    finally { if (typeof sl === 'function') try { sl(false); } catch (e) {} }
    return true;
  }
  async function einzelnLaden(eintraege, zeilen) {
    // eintraege: [{ file, typ, handle }]
    eintraege.sort((a, b) => (RANG[a.typ] || 9) - (RANG[b.typ] || 9));
    const abrv = [], dokuDateien = eintraege.filter(e => e.typ === 'dokumentation').map(e => e.file);
    const anl = eintraege.filter(e => e.typ === 'anlage');
    if (anl.length) zeilen.push(`${anl.length} ${T('Anlagen (Fotos, Beilagen) abgelegt')}`);
    eintraege = eintraege.filter(e => e.typ !== 'anlage');
    for (const { file, typ, handle } of eintraege) {
      if (typ === 'dokumentation' && MOD === 'gutschrift') { zeilen.push(`${file.name}: ${T('Dokumentation zur Prüfung übernommen')}`); continue; }
      if (!(VERWENDET[MOD] || []).includes(typ)) {
        const art = typ === 'pdf' || typ === 'dokumentation' ? '' : ' ' + T('(für ein anderes Modul)');
        zeilen.push(`${file.name}: ` + (handle ? T('im Projektordner abgelegt, wird hier nicht geladen') : T('wird hier nicht geladen')) + art);
        continue;
      }
      try {
        if (typ === 'mengen-xml') await mengenXmlLaden(file, await file.text(), zeilen);
        else if (typ === 'bautagebuch' && MOD === 'digbtb') { await window.btbLaden(file, handle || null); zeilen.push(`${file.name}: ${T('geöffnet')}`); }
        else if (typ === 'bautagebuch') {
          const text = await file.text();
          await window.abrDbtbLaden(file, handle || null);
          zeilen.push(`${file.name}: ` + (((g('DBTB') || {}).text === text) ? T('importiert') : T('nicht übernommen (siehe Hinweis)')));
        }
        else if (typ === 'bestaetigung') { zeilen.push(`${file.name}: ` + await window.lvBestaetigungLaden(file)); }
        else if (typ === 'abrechnung') abrv.push(file);
        else if (typ === 'rechnung-xml' || typ === 'gutschrift-xml') { await window.siImportLaden(file); zeilen.push(`${file.name}: ${T('Ist-Mengen geprüft (nur Schluss- und Gesamtbelege werden übernommen)')}`); }
      } catch (e) { zeilen.push(`${file.name}: ${e.message || e}`); }
    }
    if (abrv.length) {
      try {
        const vor = (g('ABRV') || []).length;
        await window.gsAbrvLaden(abrv, dokuDateien);
        const neu = (g('ABRV') || []).length - vor;
        zeilen.push(abrv.map(f => f.name).join(', ') + ': ' + (neu > 0 ? T('zur Prüfung importiert') : T('nicht übernommen (siehe Hinweis)')));
      }
      catch (e) { zeilen.push(`${abrv.map(f => f.name).join(', ')}: ${e.message || e}`); }
    }
  }
  // Pfad mit Unterordnern (z. B. Anlagen/T1/…); „..“ und absolute Pfade sind nicht erlaubt
  async function dateiHandle(h, pfad, anlegen) {
    const teile = String(pfad).split(/[\\/]/).filter(Boolean);
    if (!teile.length || teile.some(t => t === '..' || t === '.')) throw new Error('Ungültiger Dateiname: ' + pfad);
    let d = h;
    for (const t of teile.slice(0, -1)) d = await d.getDirectoryHandle(t, { create: anlegen });
    return d.getFileHandle(teile[teile.length - 1], { create: anlegen });
  }
  async function dateiGleich(fh, buf) {
    try { const f = await fh.getFile(); if (f.size !== buf.byteLength) return false; return (await sha256(await f.arrayBuffer())) === (await sha256(buf)); } catch (e) { return false; }
  }
  // Einzeldatei: liegt dieselbe Datei im Projektordner, wird sie über ihr Handle geöffnet (z. B. Vermerk in der .dbtb)
  async function handleImOrdner(file) {
    const h = g('_projektordnerHandle');
    if (!h) return null;
    try {
      if ((await h.queryPermission({ mode: 'readwrite' })) !== 'granted') return null;
      const fh = await h.getFileHandle(file.name);
      return (await dateiGleich(fh, await file.arrayBuffer())) ? fh : null;
    } catch (e) { return null; }
  }
  async function paketLaden(file, zeilen) {
    let zip;
    try { zip = await JSZip.loadAsync(await file.arrayBuffer()); }
    catch (e) { zeilen.push(`${file.name}: ${T('keine gültige ZIP-Datei')}`); return false; }
    const mf = zip.file('manifest.json');
    let m = null;
    try { m = mf ? JSON.parse(await mf.async('string')) : null; } catch (e) { m = null; }
    if (!m || m.format !== 'lv-austausch') {
      zeilen.push(`${file.name}: ` + (/_Dokumentation\.zip$/i.test(file.name) ? T('Dokumentation zum Beleg – nicht zu laden') : T('kein Datenpaket (manifest.json fehlt)')));
      return false;
    }
    // Vollständigkeit und Prüfsummen
    const probleme = [], dateien = [];
    for (const d of m.dateien || []) {
      const z = zip.file(d.name);
      if (!z) { probleme.push(`${d.name}: ${T('fehlt im Datenpaket')}`); continue; }
      const buf = await z.async('arraybuffer');
      if (d.sha256 && (await sha256(buf)) !== d.sha256) probleme.push(`${d.name}: ${T('Prüfsumme stimmt nicht – Datei wurde verändert')}`);
      dateien.push({ name: d.name, typ: d.typ, buf });
    }
    zip.forEach((pfad, e) => { if (!e.dir && pfad !== 'manifest.json' && !(m.dateien || []).some(d => d.name === pfad)) probleme.push(`${pfad}: ${T('nicht im Verzeichnis des Datenpakets')}`); });
    if (probleme.length && !confirm(`Das Datenpaket „${file.name}“ ist unvollständig oder wurde verändert:\n\n• ${probleme.join('\n• ')}\n\nTrotzdem übernehmen?`)) { zeilen.push(`${file.name}: ${T('nicht übernommen')}`); return false; }
    const mp = m.projekt || {}, jp = projektDaten();
    const FELD = { bmnr: 'BM-Nr.', pe: 'PE-Nr.', baulos: 'Baulos' };
    const abw = Object.keys(FELD).filter(k => norm(mp[k]) && norm(jp[k]) && norm(mp[k]) !== norm(jp[k]));
    if (abw.length && !confirm(`Das Datenpaket gehört zu einem anderen Projekt:\n\n` + abw.map(k => `${FELD[k]}: ${mp[k]} (geladen: ${jp[k]})`).join('\n') + `\n\nTrotzdem übernehmen?`)) { zeilen.push(`${file.name}: ${T('nicht übernommen')}`); return false; }
    if (norm(mp.lvcode) && norm(jp.lvcode) && norm(mp.lvcode) !== norm(jp.lvcode))
      zeilen.push(T('Hinweis:') + ' ' + T('Datenpaket aus LV') + ` „${mp.lvcode}“` + (mp.auftragnehmer ? ` (${mp.auftragnehmer})` : '') + `, ${T('geladen ist LV')} „${jp.lvcode}“`);
    // Im Projektordner ablegen (wie selbst erzeugte Dateien); bei abweichenden vorhandenen Dateien nachfragen
    const handles = {};
    const h = await ordnerRecht('readwrite');
    if (h) {
      const anders = [];
      for (const d of dateien) {
        try { const fh = await dateiHandle(h, d.name, false); if (await dateiGleich(fh, d.buf)) handles[d.name] = fh; else anders.push(d.name); } catch (e) { /* noch nicht vorhanden */ }
      }
      const ersetzen = !anders.length || confirm(`Im Projektordner „${h.name}“ gibt es bereits eine andere Fassung von:\n\n• ${anders.join('\n• ')}\n\nDurch die Fassung aus dem Datenpaket ersetzen? (Abbrechen = vorhandene Dateien behalten, das Datenpaket wird trotzdem geladen)`);
      for (const d of dateien) {
        if (handles[d.name] || (anders.includes(d.name) && !ersetzen)) continue;
        try {
          const fh = await dateiHandle(h, d.name, true);
          const w = await fh.createWritable(); await w.write(new Blob([d.buf])); await w.close();
          handles[d.name] = fh;
        } catch (e) { console.error(e); }
      }
      zeilen.push(`${T('Dateien im Projektordner abgelegt:')} ${Object.keys(handles).length} / ${dateien.length}`);
    } else zeilen.push(T('Kein Projektordner gewählt – die Dateien werden nur geladen, nicht abgelegt.'));
    const ein = [];
    for (const d of dateien) {
      const f = new File([d.buf], d.name, { type: /\.pdf$/i.test(d.name) ? 'application/pdf' : /\.zip$/i.test(d.name) ? 'application/zip' : 'application/xml' });
      ein.push({ file: f, typ: d.typ || await dateiTyp(d.name, f), handle: handles[d.name] || null });
    }
    await einzelnLaden(ein, zeilen);
    return true;
  }
  let laeuft = false, vorgemerkt = [], HINWEISE = null;
  // Hinweis ohne Rückfrage (z. B. Mengen-XML aus einem anderen LV): beim Laden eines Pakets in dessen Meldung, sonst eigene Meldung
  window.lvHinweis = text => { if (HINWEISE) HINWEISE.push(T('Hinweis:') + ' ' + T(text)); else melden('Hinweis', [T(text)]); };
  async function verarbeiten(files) {
    if (laeuft) return;
    laeuft = true;
    const zeilen = [];
    HINWEISE = zeilen;
    try {
      const pakete = files.filter(f => /\.zip$/i.test(f.name));
      const rest = [];
      for (const f of files.filter(f => !/\.zip$/i.test(f.name))) rest.push({ file: f, typ: await dateiTyp(f.name, f), handle: await handleImOrdner(f) });
      for (const p of pakete) await paketLaden(p, zeilen);
      const onlv = rest.filter(e => e.typ === 'onlv');
      if (onlv.length) zeilen.push(onlv.map(e => e.file.name).join(', ') + ': ' + T('ein neues Leistungsverzeichnis bitte über „LV laden“ öffnen'));
      if (rest.some(e => e.typ !== 'onlv')) await einzelnLaden(rest.filter(e => e.typ !== 'onlv'), zeilen);
      if (zeilen.length) melden(pakete.length ? 'Datenpaket geladen' : 'Dateien geladen', zeilen);
    } finally { laeuft = false; HINWEISE = null; }
  }
  function vormerken(files) {
    vorgemerkt = files;
    melden('Datenpaket vorgemerkt', [T('Bitte zuerst das Leistungsverzeichnis (.ONLV) laden – danach wird es übernommen.'), files.map(f => f.name).join(', ')]);
    const start = Date.now();
    const t = setInterval(() => {
      if (!vorgemerkt.length || Date.now() - start > 30 * 60000) { clearInterval(t); return; }
      const lade = document.getElementById('loading') || document.querySelector('.loading.active, .loading-overlay.active');
      if (lvGeladen() && !(lade && lade.offsetParent)) { clearInterval(t); const f = vorgemerkt; vorgemerkt = []; setTimeout(() => verarbeiten(f), 600); }
    }, 500);
  }
  const hatDateien = e => e.dataTransfer && Array.from(e.dataTransfer.types || []).includes('Files');
  function dropEinhaengen() {
    // Startbildschirm: mehrere Dateien oder ein Datenpaket → ONLV zuerst, Rest vormerken
    window.addEventListener('drop', e => {
      if (lvGeladen() || !hatDateien(e)) return;
      const files = Array.from(e.dataTransfer.files || []);
      if (!files.length || (files.length === 1 && !/\.zip$/i.test(files[0].name))) return;   // eine Einzeldatei: wie bisher
      e.preventDefault(); e.stopImmediatePropagation();
      const zone = document.getElementById('dropZone'); if (zone) zone.classList.remove('drag-over');
      const lv = files.find(f => /\.onlv$/i.test(f.name));
      const rest = files.filter(f => f !== lv);
      if (lv && typeof window.routeFile === 'function') window.routeFile(lv);
      if (rest.length) vormerken(rest);
    }, true);
    // Arbeitsbereich: Dateien und Datenpakete überall ablegen
    let tiefe = 0;
    const aus = () => { tiefe = 0; document.body.classList.remove('lv-drop-aktiv'); };
    document.addEventListener('dragenter', e => {
      if (!lvGeladen() || !hatDateien(e)) return;
      tiefe++;
      document.body.setAttribute('data-lv-drop', T('Datenpaket oder Datei hier ablegen'));
      document.body.classList.add('lv-drop-aktiv');
    });
    document.addEventListener('dragleave', () => { if (--tiefe <= 0) aus(); });
    document.addEventListener('dragover', e => { if (lvGeladen() && hatDateien(e) && !e.defaultPrevented) { e.preventDefault(); e.dataTransfer.dropEffect = 'copy'; } });
    document.addEventListener('drop', e => {
      aus();
      if (!lvGeladen() || !hatDateien(e) || e.defaultPrevented) return;   // eigene Ablagefelder (z. B. CSV) haben Vorrang
      e.preventDefault();
      const files = Array.from(e.dataTransfer.files || []);
      if (files.length) verarbeiten(files);
    });
  }

  // ══ Projektordner: gemeinsames Verzeichnis aller Module (je Browser) ══
  // Projektkennung (BM-Nr|PE-Nr|Baulos) und LV-Code → Ordner. Wird der Ordner in einem Modul gewählt,
  // übernehmen ihn die anderen Module, sobald ONLV, Mengen-XML oder Datenpaket desselben Projekts geladen sind.
  const ODB = 'lv-projektordner';
  function odb() { return new Promise((ok, err) => { const r = indexedDB.open(ODB, 1); r.onupgradeneeded = () => r.result.createObjectStore('kv'); r.onsuccess = () => ok(r.result); r.onerror = () => err(r.error); }); }
  // window.lvOrdnerSpeicher (get/set) ersetzt IndexedDB – nur für automatische Tests
  async function oGet(k) { if (window.lvOrdnerSpeicher) return window.lvOrdnerSpeicher.get(k); try { const d = await odb(); return await new Promise(ok => { const r = d.transaction('kv').objectStore('kv').get(k); r.onsuccess = () => { ok(r.result || null); d.close(); }; r.onerror = () => { ok(null); d.close(); }; }); } catch (e) { return null; } }
  async function oSet(k, v) { if (window.lvOrdnerSpeicher) return window.lvOrdnerSpeicher.set(k, v); try { const d = await odb(); await new Promise(ok => { const t = d.transaction('kv', 'readwrite'); t.objectStore('kv').put(v, k); t.oncomplete = ok; t.onerror = ok; }); d.close(); } catch (e) {} }
  function kennung() { const p = projektDaten(); const k = [p.bmnr, p.pe, p.baulos].map(norm); return k.some(Boolean) ? k.join('|') : ''; }
  function schluessel() { const H = g('HEADER') || {}, out = [], k = kennung(); if (k) out.push('p:' + k); if (norm(H.lvcode)) out.push('lv:' + norm(H.lvcode)); return out; }
  async function gleich(a, b) { try { return !!(a && b && await a.isSameEntry(b)); } catch (e) { return false; } }
  async function merken(h) {
    if (!h) return;
    const e = { handle: h, name: h.name, zeit: Date.now() };
    for (const k of schluessel()) await oSet(k, e);
    const neu = [e];
    for (const x of (await oGet('zuletzt')) || []) { if (neu.length >= 6) break; if (x && x.handle && !(await gleich(x.handle, h))) neu.push(x); }
    await oSet('zuletzt', neu);
  }
  function ordnerSetzen(h) {
    if (typeof _projektordnerHandle === 'undefined') return;
    _projektordnerHandle = h;
    try { if (typeof window._ordnerSave === 'function') window._ordnerSave(h); } catch (e) {}
    try { if (typeof window._setOrdnerLabel === 'function') window._setOrdnerLabel(h.name); } catch (e) {}
    try { if (typeof window.scanProjektordner === 'function') window.scanProjektordner(true); } catch (e) {}
  }
  async function erlauben(h) {
    try { let p = await h.queryPermission({ mode: 'readwrite' }); if (p !== 'granted') p = await h.requestPermission({ mode: 'readwrite' }); return p === 'granted'; } catch (e) { return false; }
  }
  function hinweisWeg() { const el = document.getElementById('lvOrdnerHinweis'); if (el) el.remove(); }
  async function hinweis(eintrag, akt) {
    hinweisWeg();
    const el = document.createElement('div');
    el.id = 'lvOrdnerHinweis'; el.className = 'lv-ordner-hinweis'; el.setAttribute('role', 'region'); el.setAttribute('aria-label', T('Projektordner'));
    const knopf = (text, fn, haupt) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'lv-oh-btn' + (haupt ? ' haupt' : ''); b.textContent = text; b.onclick = fn; return b; };
    const nehmen = async h => { if (!(await erlauben(h))) { melden('Kein Zugriff auf den Projektordner', [h.name], true); return; } ordnerSetzen(h); await merken(h); hinweisWeg(); melden('Projektordner festgelegt', [h.name + ' – ' + T('gilt jetzt für alle Module dieses Projekts')]); };
    const txt = document.createElement('span'); txt.className = 'lv-oh-text';
    const knoepfe = [];
    if (eintrag) {
      txt.textContent = T('Projektordner dieses Projekts:') + ' „' + eintrag.name + '“ – ' + T('bitte einmal freigeben.');
      knoepfe.push(knopf('📁 „' + eintrag.name + '“ ' + T('verwenden'), () => nehmen(eintrag.handle), true));
    } else {
      txt.textContent = T('Für dieses Projekt ist noch kein Projektordner festgelegt.');
      if (akt) knoepfe.push(knopf('📁 „' + (akt.name || T('aktueller Ordner')) + '“ ' + T('verwenden'), () => nehmen(akt), true));
      for (const x of ((await oGet('zuletzt')) || []).slice(0, 4)) {
        if (knoepfe.length >= 4 || !x || !x.handle || (akt && await gleich(x.handle, akt))) continue;
        knoepfe.push(knopf('📁 „' + x.name + '“', () => nehmen(x.handle)));
      }
      knoepfe.push(knopf(T('Anderen Ordner wählen …'), () => { if (typeof window.chooseProjektordner === 'function') window.chooseProjektordner(); }, !akt));
    }
    const zu = knopf('×', hinweisWeg); zu.className = 'lv-oh-zu'; zu.setAttribute('aria-label', T('Hinweis schließen')); zu.title = T('Hinweis schließen');
    el.append(txt, ...knoepfe, zu);
    el.setAttribute('data-i18n', 'nein');
    const kopf = document.querySelector('#app-screen .app-header') || document.querySelector('.app-header');
    if (kopf) kopf.appendChild(el); else document.body.prepend(el);
  }
  let SIG = '', GEWAEHLT = null, pruefe = false;
  async function abgleich() {
    if (pruefe) return;
    if (!lvGeladen()) { SIG = ''; return; }
    const keys = schluessel(), sig = keys.join('#');
    if (!keys.length || sig === SIG) return;
    pruefe = true;
    try {
      SIG = sig;
      const akt = g('_projektordnerHandle');
      let e = null;
      for (const k of keys) { e = await oGet(k); if (e && e.handle) break; e = null; }
      if (e) {
        if (await gleich(e.handle, akt)) { await merken(akt); hinweisWeg(); return; }
        let p = 'prompt'; try { p = await e.handle.queryPermission({ mode: 'readwrite' }); } catch (x) {}
        if (p === 'granted') { ordnerSetzen(e.handle); await merken(e.handle); hinweisWeg(); melden('Projektordner übernommen', [e.name + ' – ' + T('in einem anderen Modul für dieses Projekt gewählt')], false, true); return; }
        await hinweis(e, akt); return;
      }
      // in dieser Sitzung vor dem Laden gewählter Ordner gilt für das Projekt, das danach geladen wird
      if (akt && GEWAEHLT && await gleich(GEWAEHLT, akt)) { GEWAEHLT = null; await merken(akt); hinweisWeg(); return; }
      await hinweis(null, akt);
    } finally { pruefe = false; }
  }
  function ordnerEinhaengen() {
    if (typeof window.chooseProjektordner === 'function' && !window.chooseProjektordner._lvPaket) {
      const orig = window.chooseProjektordner;
      const neu = async function () {
        const vor = g('_projektordnerHandle');
        const r = await orig.apply(this, arguments);
        const h = g('_projektordnerHandle');
        if (h && h !== vor) {
          if (lvGeladen() && schluessel().length) { await merken(h); hinweisWeg(); SIG = schluessel().join('#'); }
          else GEWAEHLT = h;
        }
        return r;
      };
      neu._lvPaket = true; window.chooseProjektordner = neu;
    }
    setInterval(abgleich, 1000);
  }

  window.lvDatenpaket = { erstellen: paketErstellen, laden: files => verarbeiten(Array.from(files)), typ: dateiTyp };
  function start() { speichernEinhaengen(); importEinhaengen(); ausloeserEinhaengen(); dropEinhaengen(); ordnerEinhaengen(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
