/* lv-barrierefrei.js – gemeinsamer Programmteil der LV-Module (LV-Viewer, LV-digBtb, LV-Abrechner, LV-Gutschrift).
   Erzeugt beim Bau der Module – nicht von Hand ändern. Prüfwert f8d2012a4e */
(window.LV_LIB = window.LV_LIB || {})['lv-barrierefrei'] = 'f8d2012a4e';
/* ═══ Barrierefreiheit (WCAG 2.1 AA) ═══════════════════════════════════════════
   Tastatur:  Tab/Umschalt+Tab · Enter/Leertaste löst Schalter aus · Esc schließt Dialoge
              Pfeil ←/→ bei Gruppen: zu-/aufklappen · Pfeil ↑/↓ in Mengenfeldern: vorige/nächste Position
              F4 im Mengenfeld: Mengenrechner · Alt+Enter: Position im Detail
              Pfeil ←/→ in der Registerleiste: Bereich wechseln
              F1: Bedienungsanleitung beim aktuellen Kapitel
   ════════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';
  const $q = (s, r) => Array.from((r || document).querySelectorAll(s));
  const txt = e => (e ? e.textContent : '').replace(/\s+/g, ' ').trim();
  const sichtbar = e => !!e && e.isConnected && (e.offsetWidth > 0 || e.offsetHeight > 0 || e.getClientRects().length > 0)
    && getComputedStyle(e).visibility !== 'hidden';
  const FOKUS = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
  const INTERAKTIV = 'a[href],button,input,select,textarea';
  const MENGE = 'input.menge-input, input.abr-menge, input.bt-menge, input[data-a11y-menge]';
  const T = s => (typeof window.lvT === 'function' ? window.lvT(s) : s);
  const nurSymbole = s => !/[A-Za-zÄÖÜäöüß0-9]/.test(s || '');
  const ersterText = e => { if (!e) return ''; for (const n of e.childNodes) if (n.nodeType === 3 && n.textContent.trim()) return n.textContent.trim(); return txt(e); };

  // ── Hinweistext für Mengenfelder (aria-describedby) ──
  let hilfe = null;
  function hilfeId() {
    if (!hilfe) {
      hilfe = document.createElement('div');
      hilfe.id = 'a11y-hilfe-menge'; hilfe.className = 'a11y-sr';
      hilfe.textContent = T('Pfeil auf oder ab: vorige oder nächste Position. F4: Mengenrechner. Alt+Enter: Position im Detail.');
      (document.getElementById('app-screen') || document.body).appendChild(hilfe);
    }
    return hilfe.id;
  }

  // ── 1. Landmarken, Sprunglink, Meldungen ──
  function landmarken() {
    for (const id of ['upload-screen', 'app-screen']) {
      const e = document.getElementById(id);
      if (e && !e.hasAttribute('role')) e.setAttribute('role', 'main');
    }
    const ac = document.querySelector('.app-content');
    if (ac && !ac.hasAttribute('tabindex')) { ac.tabIndex = 0; ac.setAttribute('role', 'region'); ac.setAttribute('aria-label', T('Arbeitsbereich')); }
    for (const f of $q('.cr-footer')) if (!f.hasAttribute('role')) f.setAttribute('role', 'contentinfo');
    for (const t of $q('#err-toast, #me-toast, [id$="-toast"]')) if (!t.hasAttribute('role')) { t.setAttribute('role', 'status'); t.setAttribute('aria-live', 'polite'); t.setAttribute('aria-atomic', 'true'); }
    for (const t of $q('#db-footer-info, #loading')) if (!t.hasAttribute('aria-live')) t.setAttribute('aria-live', 'polite');
    if (!document.querySelector('.a11y-skip')) {
      const a = document.createElement('a');
      a.className = 'a11y-skip'; a.href = '#a11y-inhalt'; a.textContent = T('Zum Inhalt springen');
      const ziel0 = document.createElement('span'); ziel0.id = 'a11y-inhalt'; ziel0.tabIndex = -1;
      (document.getElementById('app-screen') || document.body).prepend(ziel0);
      a.addEventListener('click', ev => {
        ev.preventDefault();
        const main = $q('[role=main]').find(sichtbar);
        const ziel = (main && ($q('[role=tabpanel]', main).find(sichtbar) || main)) || document.body;
        const erstes = $q(FOKUS, ziel).find(e => sichtbar(e) && !e.closest('.app-header'));
        const z = erstes || ziel;
        if (!erstes && !z.hasAttribute('tabindex')) { z.tabIndex = -1; z.setAttribute('data-a11y-ziel', ''); }
        z.focus();
      });
      document.body.insertBefore(a, document.body.firstChild);
    }
  }

  // ── 2. Registerleiste als Tabs ──
  function tabs() {
    for (const bar of $q('.tab-bar')) {
      if (!bar.hasAttribute('role')) { bar.setAttribute('role', 'tablist'); bar.setAttribute('aria-label', T('Bereiche')); }
      const btns = $q('.tab-btn', bar);
      for (const b of btns) {
        b.setAttribute('role', 'tab');
        const akt = b.classList.contains('active');
        b.setAttribute('aria-selected', akt ? 'true' : 'false');
        b.tabIndex = akt ? 0 : -1;
        const m = /switchTab\(\s*'(\w+)'/.exec(b.getAttribute('onclick') || '');
        const p = m && document.getElementById(m[1] + '-panel');
        if (p) {
          if (!b.id) b.id = 'tab-' + m[1];
          b.setAttribute('aria-controls', p.id);
          p.setAttribute('role', 'tabpanel'); p.setAttribute('aria-labelledby', b.id);
        }
      }
      if (btns.length && !btns.some(b => b.tabIndex === 0)) { const v = btns.find(sichtbar); if (v) v.tabIndex = 0; }
    }
  }

  // ── 3. Anklickbare Nicht-Schalter: fokussierbar, Rolle, Zustand ──
  function klickbar() {
    for (const e of $q('[onclick]:not(button):not(a):not(input):not(select):not(textarea):not(label):not(option):not(summary)')) {
      if (!e.hasAttribute('data-a11y')) {
        e.setAttribute('data-a11y', '');
        if (!e.hasAttribute('tabindex')) e.tabIndex = 0;
        if (!e.hasAttribute('role') && !e.querySelector(INTERAKTIV) && !/^(TR|TD|TH|LI)$/.test(e.tagName)) e.setAttribute('role', 'button');
        const t = e.getAttribute('title');
        if (t && !e.hasAttribute('aria-label') && nurSymbole(txt(e))) e.setAttribute('aria-label', t);
      }
      // Auf-/Zuklapp-Zustand
      if (e.classList.contains('og-inner')) {
        const og = e.closest('.row-og');
        if (og) e.setAttribute('aria-expanded', og.classList.contains('og-collapsed') ? 'false' : 'true');
      } else {
        const m = /toggleLangtext\((\d+)\)/.exec(e.getAttribute('onclick') || '');
        if (m) {
          const lt = document.getElementById('lt' + m[1]);
          if (lt) { e.setAttribute('aria-expanded', lt.classList.contains('open') ? 'true' : 'false'); e.setAttribute('aria-controls', lt.id); }
          if (!e.hasAttribute('aria-label')) e.setAttribute('aria-label', T('Langtext') + ' ' + ersterText(e)); e.setAttribute('data-a11y-gen', '');
        }
      }
    }
    // Symbol-Schalter (nur ⊞, ✕, ⟳ …) bekommen ihren Tooltip als Namen
    for (const b of $q('button:not([aria-label])[title], [role=button]:not([aria-label])[title]')) if (nurSymbole(txt(b))) b.setAttribute('aria-label', b.getAttribute('title'));
    for (const s of $q('svg:not([aria-hidden])')) if (s.closest('button')) s.setAttribute('aria-hidden', 'true');
  }

  // ── 4. Feldnamen ──
  function spaltenKopf(td) {
    const tab = td.closest('table'); if (!tab) return '';
    const tr = td.parentElement; let pos = 0;
    for (const c of tr.cells) { if (c === td) break; pos += c.colSpan || 1; }
    const kopf = tab.tHead && tab.tHead.rows.length ? tab.tHead.rows[tab.tHead.rows.length - 1] : null;
    if (!kopf) return '';
    let p = 0;
    for (const c of kopf.cells) { const s = c.colSpan || 1; if (pos >= p && pos < p + s) return txt(c); p += s; }
    return '';
  }
  function zeilenKey(td) {
    const tr = td.parentElement;
    const teile = [];
    for (const c of tr.cells) { if (c === td) continue; if (c.querySelector('input,select,textarea,button')) continue; const s = txt(c); if (s) teile.push(s.slice(0, 50)); if (teile.length === 2) break; }
    return teile.join(' ');
  }
  function vorText(e) {
    let p = e;
    for (let i = 0; i < 3 && p; i++, p = p.parentElement) {
      for (let s = p.previousElementSibling, k = 0; s && k < 3; s = s.previousElementSibling, k++) {
        if (s.matches(INTERAKTIV) || s.querySelector(INTERAKTIV)) break;
        const t = txt(s);
        if (t && t.length <= 80) return t;
      }
      const par = p.parentElement;
      if (par) {
        const l = Array.from(par.children).find(c => c !== p && /label|lbl|(^|-)l$/.test(c.className || '') && !c.querySelector(INTERAKTIV));
        if (l && txt(l)) return txt(l);
      }
    }
    return '';
  }
  function feldName(e) {
    if (e.classList.contains('menge-input')) {
      const row = e.closest('.row-pos');
      if (row) return (T('Menge') + ' ' + txt(row.querySelector('.p-nr')) + ' ' + ersterText(row.querySelector('.p-sw'))).trim();
    }
    const td = e.closest('td');
    if (td) {
      const k = spaltenKopf(td), z = zeilenKey(td);
      if (k || z) return (k + (k && z ? ' – ' : '') + z).trim();
    }
    return vorText(e) || e.getAttribute('title') || e.getAttribute('placeholder') || '';
  }
  const SONDERNAMEN = { get apVTextbox() { return T('Bestätigungstext des Protokolls'); } };
  function felder() {
    for (const e of $q('input:not([type=hidden]):not([type=file]),select,textarea')) {
      if (e.hasAttribute('aria-label') || e.hasAttribute('aria-labelledby') || (e.labels && e.labels.length)) continue;
      const n = SONDERNAMEN[e.id] || feldName(e) || e.getAttribute('title') || (e.tagName === 'TEXTAREA' ? T('Text') : '');
      if (n) { e.setAttribute('aria-label', n.slice(0, 160)); e.setAttribute('data-a11y-gen', ''); }
    }
    for (const e of $q(MENGE)) {
      if (!e.hasAttribute('aria-describedby')) e.setAttribute('aria-describedby', hilfeId());
      if (!e.hasAttribute('aria-keyshortcuts')) e.setAttribute('aria-keyshortcuts', 'F4 Alt+Enter');
      const b = rechnerZu(e);
      if (b && !b.hasAttribute('data-a11y-r')) { b.setAttribute('data-a11y-r', ''); b.setAttribute('aria-label', T('Mengenrechner') + ' – ' + (e.getAttribute('aria-label') || feldName(e))); b.setAttribute('data-a11y-gen', ''); }
    }
    for (const e of $q('input[type=file]')) if (!e.hasAttribute('aria-label')) { e.setAttribute('aria-label', T('Datei wählen')); }
  }
  function rechnerZu(e) {
    const w = e.closest('.menge-wrap, .calc-feld, td');
    return w ? w.querySelector('.btn-calc') : null;
  }

  // ── 5. Tabellenköpfe ──
  function tabellen() {
    for (const th of $q('th:not([scope])')) th.setAttribute('scope', th.closest('thead') ? 'col' : 'row');
    for (const th of $q('th:not([data-a11y-th])')) {
      th.setAttribute('data-a11y-th', '');
      if (txt(th) || th.querySelector('input,button,select')) continue;
      const tab = th.closest('table'), i = th.cellIndex;
      const zelle = tab && tab.tBodies[0] && tab.tBodies[0].rows[0] && tab.tBodies[0].rows[0].cells[i];
      const n = T(!zelle ? 'Spalte' : zelle.querySelector('input[type=checkbox]') ? 'Auswahl' : zelle.querySelector('button') ? 'Aktionen' : 'Spalte');
      const sp = document.createElement('span'); sp.className = 'a11y-sr'; sp.textContent = n; th.appendChild(sp);
    }
  }

  // ── 6. Dialoge: Rolle, Name, Fokus hinein/zurück, Fokusfalle, Esc ──
  const DLG_RE = /overlay|modal/i;
  const stapel = [];   // [{d, zurueck}]
  function dialoge() {
    for (const d of Array.from(document.body.children)) {
      if (!DLG_RE.test((d.className || '') + ' ' + d.id)) continue;
      if (!d.hasAttribute('role')) { d.setAttribute('role', 'dialog'); d.setAttribute('aria-modal', 'true'); }
      const offen = sichtbar(d);
      const i = stapel.findIndex(s => s.d === d);
      if (offen && i < 0) {
        const h = d.querySelector('h1,h2,h3,h4,[class*="title"],[class*="-head"],[class*="titel"]');
        if (h) { const c = h.cloneNode(true); c.querySelectorAll('button').forEach(b => b.remove()); const n = txt(c); if (n) d.setAttribute('aria-label', n.slice(0, 100)); }
        stapel.push({ d, zurueck: document.activeElement });
        setTimeout(() => {
          if (!sichtbar(d) || d.contains(document.activeElement)) return;
          const f = $q('[autofocus]', d).find(sichtbar)
            || $q('input:not([type=hidden]):not([readonly]):not([type=file]),select,textarea', d).find(sichtbar)
            || $q(FOKUS, d).find(sichtbar);
          if (f) f.focus();
        }, 60);
      } else if (!offen && i >= 0) {
        const [s] = stapel.splice(i, 1);
        if (!stapel.length && s.zurueck && s.zurueck.isConnected && sichtbar(s.zurueck) && (!document.activeElement || document.activeElement === document.body || !sichtbar(document.activeElement))) {
          try { s.zurueck.focus(); } catch (e) {}
        }
      }
    }
  }
  const oben = () => { for (let i = stapel.length - 1; i >= 0; i--) if (sichtbar(stapel[i].d)) return stapel[i].d; return null; };
  function schliesser(d) {
    const b = $q('button', d).filter(sichtbar);
    return b.find(x => /(^|\s)(admin-close|pd-close|audit-close|calc-btn-cancel|prj-sw-cancel|ap-btn-sec|miss-cancel)(\s|$)/.test(x.className))
      || b.find(x => /^(✕|×)$/.test(txt(x)))
      || b.find(x => /^(Abbrechen|Schließen)$/.test(txt(x)));
  }

  // ── Tastatur ──
  let escDlg = null;
  document.addEventListener('keydown', ev => {
    if (ev.key === 'Escape') escDlg = oben();
  }, true);
  document.addEventListener('keydown', ev => {
    const t = ev.target;
    // Esc: Dialog schließen, falls das Modul ihn nicht selbst geschlossen hat
    if (ev.key === 'Escape' && escDlg) {
      const d = escDlg; escDlg = null;
      setTimeout(() => { if (sichtbar(d)) { const b = schliesser(d); if (b) b.click(); } }, 0);
      return;
    }
    // Fokusfalle im obersten Dialog
    if (ev.key === 'Tab') {
      const d = oben();
      if (d) {
        const f = $q(FOKUS, d).filter(sichtbar);
        if (!f.length) { ev.preventDefault(); return; }
        const i = f.indexOf(document.activeElement);
        if (ev.shiftKey && (i <= 0)) { ev.preventDefault(); f[f.length - 1].focus(); }
        else if (!ev.shiftKey && (i === f.length - 1 || i < 0)) { ev.preventDefault(); f[0].focus(); }
      }
      return;
    }
    if (!t || !t.matches) return;
    // Registerleiste
    if (t.getAttribute('role') === 'tab' && /^(ArrowLeft|ArrowRight|Home|End)$/.test(ev.key)) {
      const alle = $q('[role=tab]', t.closest('[role=tablist]')).filter(sichtbar);
      let i = alle.indexOf(t);
      i = ev.key === 'Home' ? 0 : ev.key === 'End' ? alle.length - 1 : (i + (ev.key === 'ArrowRight' ? 1 : -1) + alle.length) % alle.length;
      ev.preventDefault(); alle[i].focus(); alle[i].click();
      return;
    }
    // Enter / Leertaste auf nachgerüsteten Schaltern
    if ((ev.key === 'Enter' || ev.key === ' ') && t.hasAttribute('data-a11y') && t === ev.target && !ev.altKey && !ev.ctrlKey) {
      ev.preventDefault(); t.click(); return;
    }
    // Gruppen auf-/zuklappen
    if (t.classList.contains('og-inner') && (ev.key === 'ArrowRight' || ev.key === 'ArrowLeft')) {
      const zu = t.getAttribute('aria-expanded') === 'false';
      if ((ev.key === 'ArrowRight') === zu) t.click();
      ev.preventDefault(); return;
    }
    // ↑/↓ in der LV-Liste
    if ((ev.key === 'ArrowDown' || ev.key === 'ArrowUp') && !ev.altKey && !ev.ctrlKey && !ev.shiftKey) {
      const menge = t.matches(MENGE);
      const zeile = t.matches('.og-inner, [data-a11y][onclick*="toggleLangtext"]');
      if (menge || zeile) {
        const box = t.closest('table, #lv-body, .lv-list, [role=tabpanel]') || document.body;
        const sel = menge ? (t.matches('.menge-input') ? '.menge-input' : MENGE) : '.og-inner, [data-a11y][onclick*="toggleLangtext"], .menge-input';
        const liste = $q(sel, box).filter(e => sichtbar(e) && !e.disabled);
        const i = liste.indexOf(t), n = liste[i + (ev.key === 'ArrowDown' ? 1 : -1)];
        ev.preventDefault();
        if (n) { n.focus(); if (n.select) try { n.select(); } catch (e) {} n.scrollIntoView({ block: 'nearest' }); }
        return;
      }
    }
    // F4: Mengenrechner
    if (ev.key === 'F4' && t.matches(MENGE)) {
      const b = rechnerZu(t);
      if (b) { ev.preventDefault(); b.click(); }
      return;
    }
    // Alt+Enter: Position im Detail (wie Doppelklick)
    if (ev.key === 'Enter' && ev.altKey) {
      let r = t.parentElement && t.parentElement.closest('[ondblclick]');
      while (r && /stopPropagation/.test(r.getAttribute('ondblclick'))) r = r.parentElement && r.parentElement.closest('[ondblclick]');
      if (r) { ev.preventDefault(); r.dispatchEvent(new MouseEvent('dblclick', { bubbles: true })); }
    }
  });


  // ── Hilfe (F1): Bedienungsanleitung beim Kapitel öffnen, in dem man gerade arbeitet ──
  //    PDFs: Webspace app/docs/, lokal docs/ · Seiten je Kapitel: hilfe/hilfe_seiten.json (beim Bau eingesetzt)
  const HILFE_SEITEN = {"viewer":{"0":4,"1":4,"1.1":4,"1.2":4,"1.3":4,"2":5,"2.1":5,"2.2":5,"2.3":6,"2.4":6,"2.5":6,"3":7,"3.1":7,"3.2":7,"3.3":8,"4":8,"4.1":9,"4.2":9,"4.3":9,"4.4":10,"4.5":10,"4.6":10,"5":10,"5.1":10,"5.2":11,"5.3":11,"5.4":11,"5.5":12,"5.6":12,"5.7":13,"5.8":13,"5.9":14,"5.10":14,"6":14,"6.1":14,"6.2":15,"6.3":16,"6.4":16,"7":16,"7.1":16,"7.2":17,"7.3":18,"7.4":19,"7.5":19,"8":20,"8.1":20,"8.2":21,"8.3":21,"8.4":21,"8.5":21,"9":21,"9.1":22,"9.2":22,"10":22,"10.1":22,"10.2":23,"10.3":24,"10.4":24,"10.5":24,"10.6":25,"10.7":26,"10.8":26,"A":27,"B":28,"C":28},"digbtb":{"0":4,"1":4,"1.1":4,"1.2":4,"1.3":4,"2":4,"2.1":4,"2.2":5,"2.3":6,"3":6,"3.1":6,"3.2":6,"3.3":7,"3.4":7,"4":7,"4.1":7,"4.2":8,"5":9,"5.1":9,"5.2":9,"5.3":10,"5.4":10,"5.5":11,"5.6":11,"5.7":12,"5.8":12,"5.9":13,"5.10":13,"6":13,"6.1":13,"7":15,"7.1":15,"7.2":16,"7.3":16,"7.4":17,"8":17,"8.1":17,"A":17,"B":18,"C":18},"mobil":{"0":3,"1":3,"1.1":3,"1.2":3,"1.3":3,"2":3,"3":4,"4":5,"4.1":5,"4.2":6,"5":7,"5.1":7,"5.2":8,"6":9,"6.1":9,"6.2":10,"7":11},"abrechner":{"0":3,"1":3,"1.1":3,"1.2":3,"1.3":3,"2":3,"3":5,"3.1":5,"3.2":5,"3.3":5,"3.4":6,"3.5":6,"4":6,"4.1":6,"4.2":7,"5":8,"5.1":8,"5.2":8,"5.3":9,"5.4":9,"5.5":11,"5.6":12,"6":12,"7":12,"7.1":12,"7.2":13,"7.3":13,"A":13,"B":14,"C":14},"gutschrift":{"0":3,"1":3,"1.1":3,"1.2":3,"1.3":3,"2":3,"3":4,"3.1":4,"3.2":4,"3.3":5,"3.4":5,"3.5":5,"4":5,"5":6,"5.1":6,"5.2":7,"5.3":8,"5.4":8,"5.5":9,"5.6":10,"5.7":11,"6":11,"7":11,"A":12,"B":12,"C":13},"start":{"0":5,"1":5,"1.1":5,"1.2":5,"1.3":6,"2":6,"2.1":7,"2.2":7,"2.3":8,"2.4":9,"2.5":9,"2.6":9,"3":10,"3.1":10,"3.2":11,"4":12,"4.1":12,"4.2":12,"4.3":13,"4.4":13,"4.5":13,"5":14,"5.1":15,"5.2":15,"6":16,"6.1":16,"6.2":17,"6.3":18,"6.4":18,"7":19,"8":20,"8.1":20,"8.2":20,"8.3":20,"9":20,"9.1":21,"9.2":22,"9.3":23,"9.4":24,"9.5":24,"9.6":25,"10":25,"11":26,"A":26,"B":27},"tpb":{"viewer":{"1":3,"1.1":3,"1.2":3,"1.3":4,"1.4":4,"2":4,"2.1":4,"2.2":5,"2.3":5,"3":5,"3.1":5,"3.2":6,"3.2.1":6,"3.2.2":6,"3.2.3":6,"3.2.4":6,"3.3":6,"4":6,"4.1":7,"4.2":8,"5":8,"5.1":8,"5.2":8,"6":9,"6.1":9,"6.2":9,"6.3":9,"7":9,"7.1":9,"7.1.1":10,"7.2":10,"7.2.1":10,"7.2.2":10,"7.2.3":10,"7.3":11,"7.4":11,"8":11,"8.1":11,"8.2":11,"8.3":12,"8.4":12,"9":12,"10":13,"11":13,"12":14},"digbtb":{"1":3,"1.1":3,"1.2":3,"1.3":4,"1.4":4,"2":4,"2.1":4,"2.2":4,"2.3":4,"3":5,"3.1":5,"3.2":5,"3.2.1":5,"3.2.2":5,"3.2.3":5,"3.3":6,"4":6,"4.1":6,"4.2":7,"4.3":7,"5":7,"6":7,"6.1":7,"6.2":8,"6.3":8,"7":8,"7.1":8,"7.1.1":9,"7.2":9,"7.3":9,"7.4":9,"8":10,"9":10,"10":10,"11":10,"12":11},"mobil":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":3,"2":4,"2.1":4,"2.2":4,"3":4,"3.1":4,"3.2":4,"3.3":4,"4":5,"5":5,"6":5,"7":6,"7.1":6,"7.2":6,"7.3":6,"8":6,"9":6,"10":7},"abrechner":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":4,"2":4,"2.1":4,"2.2":4,"2.3":4,"3":5,"3.1":5,"3.2":5,"3.2.1":5,"3.2.2":5,"3.2.3":5,"3.3":5,"4":6,"4.1":6,"4.2":6,"4.3":7,"5":7,"6":7,"6.1":7,"6.2":8,"6.3":8,"7":8,"7.1":8,"7.1.1":9,"7.2":9,"7.3":9,"7.4":9,"8":10,"9":10,"10":10,"11":10,"12":11},"gutschrift":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":3,"2":4,"3":4,"3.1":4,"3.2":4,"3.3":4,"4":5,"4.1":5,"4.2":5,"4.3":5,"5":6,"6":6,"6.1":6,"6.2":6,"6.3":7,"7":7,"7.1":7,"7.1.1":7,"7.2":7,"7.3":8,"7.4":8,"8":8,"9":8,"10":8,"11":9,"12":9},"start":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":4,"2":4,"2.1":4,"2.2":4,"3":5,"3.1":5,"3.2":5,"4":6,"4.1":6,"4.2":6,"4.3":6,"4.4":6,"4.5":7,"4.6":7,"4.7":7,"4.8":8,"4.9":8,"5":8,"6":9,"6.1":9,"6.2":9,"6.3":10,"7":10,"8":10,"9":10,"9.1":10,"9.2":10,"9.3":11,"10":11}},"en":{"viewer":{"0":4,"1":4,"1.1":4,"1.2":4,"1.3":4,"2":5,"2.1":5,"2.2":5,"2.3":6,"2.4":6,"2.5":6,"3":7,"3.1":7,"3.2":7,"3.3":8,"4":8,"4.1":9,"4.2":9,"4.3":9,"4.4":9,"4.5":9,"4.6":9,"5":10,"5.1":10,"5.2":10,"5.3":10,"5.4":11,"5.5":11,"5.6":12,"5.7":12,"5.8":13,"5.9":13,"5.10":14,"6":14,"6.1":14,"6.2":14,"6.3":15,"6.4":16,"7":16,"7.1":16,"7.2":17,"7.3":17,"7.4":18,"7.5":19,"8":19,"8.1":19,"8.2":20,"8.3":20,"8.4":20,"8.5":20,"9":20,"9.1":21,"9.2":21,"10":21,"10.1":21,"10.2":22,"10.3":23,"10.4":23,"10.5":23,"10.6":24,"10.7":25,"10.8":25,"A":26,"B":27,"C":27},"digbtb":{"0":4,"1":4,"1.1":4,"1.2":4,"1.3":4,"2":4,"2.1":4,"2.2":5,"2.3":6,"3":6,"3.1":6,"3.2":6,"3.3":7,"3.4":7,"4":7,"4.1":7,"4.2":8,"5":9,"5.1":9,"5.2":9,"5.3":10,"5.4":10,"5.5":11,"5.6":11,"5.7":12,"5.8":12,"5.9":13,"5.10":13,"6":13,"6.1":13,"7":15,"7.1":15,"7.2":16,"7.3":16,"7.4":16,"8":17,"8.1":17,"A":17,"B":17,"C":18},"mobil":{"0":3,"1":3,"1.1":3,"1.2":3,"1.3":3,"2":3,"3":4,"4":5,"4.1":5,"4.2":6,"5":7,"5.1":7,"5.2":8,"6":9,"6.1":9,"6.2":10,"7":11},"abrechner":{"0":3,"1":3,"1.1":3,"1.2":3,"1.3":3,"2":3,"3":5,"3.1":5,"3.2":5,"3.3":5,"3.4":6,"3.5":6,"4":6,"4.1":6,"4.2":7,"5":8,"5.1":8,"5.2":8,"5.3":9,"5.4":9,"5.5":11,"5.6":12,"6":12,"7":12,"7.1":12,"7.2":13,"7.3":13,"A":13,"B":14,"C":14},"gutschrift":{"0":3,"1":3,"1.1":3,"1.2":3,"1.3":3,"2":3,"3":4,"3.1":4,"3.2":4,"3.3":5,"3.4":5,"3.5":5,"4":5,"5":6,"5.1":6,"5.2":7,"5.3":8,"5.4":8,"5.5":9,"5.6":11,"5.7":12,"6":12,"7":12,"A":13,"B":13,"C":14},"start":{"0":5,"1":5,"1.1":5,"1.2":5,"1.3":6,"2":6,"2.1":7,"2.2":7,"2.3":7,"2.4":9,"2.5":9,"2.6":9,"3":10,"3.1":10,"3.2":11,"4":12,"4.1":12,"4.2":12,"4.3":13,"4.4":13,"4.5":13,"5":13,"5.1":15,"5.2":15,"6":16,"6.1":16,"6.2":17,"6.3":18,"6.4":18,"7":19,"8":20,"8.1":20,"8.2":20,"8.3":20,"9":20,"9.1":21,"9.2":22,"9.3":23,"9.4":24,"9.5":24,"9.6":25,"10":25,"11":26,"A":26,"B":27},"tpb":{"viewer":{"1":3,"1.1":3,"1.2":3,"1.3":4,"1.4":4,"2":4,"2.1":4,"2.2":4,"2.3":5,"3":5,"3.1":5,"3.2":6,"3.2.1":6,"3.2.2":6,"3.2.3":6,"3.2.4":6,"3.3":6,"4":6,"4.1":7,"4.2":8,"5":8,"5.1":8,"5.2":8,"6":9,"6.1":9,"6.2":9,"6.3":9,"7":9,"7.1":9,"7.1.1":10,"7.2":10,"7.2.1":10,"7.2.2":10,"7.2.3":10,"7.3":11,"7.4":11,"8":11,"8.1":11,"8.2":11,"8.3":12,"8.4":12,"9":12,"10":13,"11":13,"12":14},"digbtb":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":4,"2":4,"2.1":4,"2.2":4,"2.3":4,"3":5,"3.1":5,"3.2":5,"3.2.1":5,"3.2.2":5,"3.2.3":5,"3.3":5,"4":6,"4.1":6,"4.2":6,"4.3":7,"5":7,"6":7,"6.1":7,"6.2":7,"6.3":8,"7":8,"7.1":8,"7.1.1":9,"7.2":9,"7.3":9,"7.4":9,"8":9,"9":10,"10":10,"11":10,"12":11},"mobil":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":3,"2":4,"2.1":4,"2.2":4,"3":4,"3.1":4,"3.2":4,"3.3":4,"4":5,"5":5,"6":5,"7":6,"7.1":6,"7.2":6,"7.3":6,"8":6,"9":6,"10":7},"abrechner":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":4,"2":4,"2.1":4,"2.2":4,"2.3":4,"3":5,"3.1":5,"3.2":5,"3.2.1":5,"3.2.2":5,"3.2.3":5,"3.3":5,"4":6,"4.1":6,"4.2":6,"4.3":7,"5":7,"6":7,"6.1":7,"6.2":8,"6.3":8,"7":8,"7.1":8,"7.1.1":9,"7.2":9,"7.3":9,"7.4":9,"8":10,"9":10,"10":10,"11":10,"12":11},"gutschrift":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":4,"2":4,"3":4,"3.1":4,"3.2":4,"3.3":5,"4":5,"4.1":5,"4.2":5,"4.3":5,"5":6,"6":6,"6.1":6,"6.2":6,"6.3":7,"7":7,"7.1":7,"7.1.1":7,"7.2":7,"7.3":8,"7.4":8,"8":8,"9":8,"10":8,"11":9,"12":9},"start":{"1":3,"1.1":3,"1.2":3,"1.3":3,"1.4":4,"2":4,"2.1":4,"2.2":4,"3":5,"3.1":5,"3.2":5,"4":6,"4.1":6,"4.2":6,"4.3":6,"4.4":6,"4.5":7,"4.6":7,"4.7":7,"4.8":8,"4.9":8,"5":8,"6":9,"6.1":9,"6.2":9,"6.3":9,"7":10,"8":10,"9":10,"9.1":10,"9.2":10,"9.3":11,"10":11}}}};
  const HILFE_DATEI = { viewer: 'Bedienungsanleitung_LV-Viewer.pdf', digbtb: 'Bedienungsanleitung_LV-digBtb.pdf', mobil: 'Bedienungsanleitung_LV-digBtb-mobil.pdf',
    abrechner: 'Bedienungsanleitung_LV-Abrechner.pdf', gutschrift: 'Bedienungsanleitung_LV-Gutschrift.pdf' };
  // Englische Oberfläche: englische Anleitungen (gleiche Kapitelnummern), falls vorhanden – sonst die deutschen
  const HILFE_DATEI_EN = { viewer: 'User-Manual_LV-Viewer.pdf', digbtb: 'User-Manual_LV-digBtb.pdf', mobil: 'User-Manual_LV-digBtb-mobil.pdf',
    abrechner: 'User-Manual_LV-Abrechner.pdf', gutschrift: 'User-Manual_LV-Gutschrift.pdf' };
  const hilfeEn = modul => typeof window.lvSprache === 'function' && window.lvSprache() === 'en' && !!(HILFE_SEITEN.en && HILFE_SEITEN.en[modul]);
  // Umschalt+F1: Technische Programmbeschreibung beim passenden Kapitel (Seiten: HILFE_SEITEN.tpb bzw. .en.tpb)
  const TPB_DATEI = { viewer: 'Technische-Programmbeschreibung_LV-Viewer.pdf', digbtb: 'Technische-Programmbeschreibung_LV-digBtb.pdf',
    mobil: 'Technische-Programmbeschreibung_LV-digBtb-mobil.pdf', abrechner: 'Technische-Programmbeschreibung_LV-Abrechner.pdf',
    gutschrift: 'Technische-Programmbeschreibung_LV-Gutschrift.pdf' };
  const TPB_DATEI_EN = { viewer: 'Technical-Description_LV-Viewer.pdf', digbtb: 'Technical-Description_LV-digBtb.pdf',
    mobil: 'Technical-Description_LV-digBtb-mobil.pdf', abrechner: 'Technical-Description_LV-Abrechner.pdf',
    gutschrift: 'Technical-Description_LV-Gutschrift.pdf' };
  // Kapitel der Bedienungsanleitung → Kapitel der Technischen Programmbeschreibung (längster passender Anfang gilt, sonst 1)
  const TPB_KAPITEL = {
    viewer: { '2': '1', '4': '3.2', '4.3': '3.2.3', '5': '4', '5.7': '3.2.4', '5.9': '9', '5.10': '3.3', '6': '4.1', '7.2': '4.2', '7': '4', '8': '5', '8.5': '5.1',
              '9': '9', '10': '8', '10.1': '8.2', '10.2': '8.3', '10.3': '8.3', '10.4': '8.3', '10.5': '8.3', '10.6': '8.3', '10.7': '8.4', '10.8': '8.4' },
    digbtb: { '2': '1', '4': '3.2', '5.1': '4', '5.2': '3.2.2', '5.3': '3.2.2', '5.4': '5', '5.5': '3.2.2', '5.6': '4.2', '5.7': '4.2', '5.9': '5', '5.10': '3.3',
              '6': '4.3', '7': '3.2.3', '8': '8' },
    abrechner: { '2': '1', '4': '3', '5.1': '3.2.1', '5.2': '5', '5.3': '4.1', '5.4': '4.2', '5.5': '3.2.1', '5.6': '3.2.3', '6': '4', '7': '8', '7.2': '10' },
    gutschrift: { '2': '1', '4': '4.3', '5.1': '4.1', '5.2': '3.2', '5.3': '4.2', '5.4': '4.1', '5.5': '4.3', '5.6': '3.2', '6': '4', '7': '8' },
    mobil: { '3': '3', '4': '4', '5': '4', '6': '4', '7': '4' },
  };
  function tpbKapitel(modul, kap) {
    const m = TPB_KAPITEL[modul] || {};
    for (let k = String(kap || ''); k; k = k.includes('.') ? k.slice(0, k.lastIndexOf('.')) : '') if (m[k]) return m[k];
    return '1';
  }
  function hilfeModul() {
    const f = decodeURIComponent(location.pathname.split('/').pop() || '').toLowerCase();
    if (f.startsWith('lv-digbtb-mobil') || window.LVMobil) return 'mobil';
    const m = /^lv-(viewer|digbtb|abrechner|gutschrift)/.exec(f);
    if (m) return m[1];
    const t = document.title || '';
    return /Gutschrift/i.test(t) ? 'gutschrift' : /Abrechner/i.test(t) ? 'abrechner' : /digBtb/i.test(t) ? 'digbtb' : 'viewer';
  }
  const offen = id => sichtbar(document.getElementById(id));
  const CALC = 'calc' + 'Overlay';   // Mengenrechner (Name zerlegt: der Bau prüft, ob er schon eingefügt ist)
  const reiter = k => { const b = document.getElementById('tab-' + k); return !!b && b.classList.contains('active') && offen('app-screen'); };
  const fokusIn = s => { const a = document.activeElement; return !!(a && a.closest && a.closest(s)); };
  const fokusText = re => { const a = document.activeElement; return !!a && a !== document.body && a.matches && a.matches('button,a[href],[role=button],[role=tab]') && re.test(txt(a)); };
  const adminTab = () => { const a = document.querySelector('#adminOverlay .admin-tab.active'); return a ? a.getAttribute('data-atab') : ''; };
  const gv = n => { try { switch (n) {   // Zustände der Module (globale let-Variablen)
    case 'ABR_VIEW': return typeof ABR_VIEW !== 'undefined' ? ABR_VIEW : '';
    case 'BT_VIEW': return typeof BT_VIEW !== 'undefined' ? BT_VIEW : '';
    case 'AG': return typeof tbRolle === 'function' && tbRolle() === 'AG';
  } } catch (e) {} return ''; };
  // Regeln: erste zutreffende gilt (Dialoge vor Registern)
  const HILFE_REGELN = {
    viewer: [
      [() => offen('admLoginOverlay'), '10.1'],
      [() => offen('leOverlay'), '10.8'],
      [() => offen('adminOverlay'), () => ({ kabel: '10.2', oberfl: '10.3', minbreite: '10.4', melv: '10.5', pw: '10.7' })[adminTab()] || '10'],
      [() => offen(CALC), '5.3'],
      [() => offen('posDetailOverlay'), '5.4'],
      [() => offen('auditOverlay'), '5.7'],
      [() => offen('nachtragOverlay'), '5.8'],
      [() => offen('tplSaveOverlay') || offen('tplApplyOverlay'), '4.2'],
      [() => offen('reportOverlay'), '7.5'],
      [() => offen('apModalOverlay') || offen('apConfirmOverlay'), '7.1'],
      [() => offen('missOverlay'), '6.4'],
      [() => offen('prjSwitchOverlay'), '9'],
      [() => offen('upload-screen'), '2.2'],
      [() => reiter('db'), () => fokusIn('#db-laa-table') ? '4.3' : '4'],
      [() => reiter('lv'), () => fokusIn('.search-wrap, #searchInput, [type=search]') ? '5.5' : fokusIn('input.menge-input') ? '5.2' : '5'],
      [() => reiter('ap'), '7.1'], [() => reiter('me'), '6'], [() => reiter('ka'), '7.2'], [() => reiter('ps'), '7.3'],
      [() => reiter('si'), '7.4'], [() => reiter('dash'), '7.5'],
    ],
    digbtb: [
      [() => offen('admLoginOverlay') || offen('adminOverlay'), '8.1'],
      [() => offen('agOverlay'), '6.1'],
      [() => offen('tbOverlay'), '7.1'],
      [() => offen('dkOverlay'), '5.4'],
      [() => offen(CALC), '5.3'],
      [() => offen('posDetailOverlay') || offen('auditOverlay') || offen('abwOverlay'), '4.2'],
      [() => offen('upload-screen'), '2.1'],
      [() => reiter('db'), '4.1'], [() => reiter('lv'), '4.2'],
      [() => reiter('bt'), () => gv('AG') ? '6.1' : offen('btNeuMenu') ? '5.2' : fokusText(/weiterleiten/i) ? '5.6' : fokusText(/zurücknehmen/i) ? '5.7' : fokusText(/Excel/) ? '5.9' : gv('BT_VIEW') && gv('BT_VIEW') !== 'uebersicht' ? '5.3' : '5.1'],
      [() => reiter('tb'), '7'],
    ],
    abrechner: [
      [() => offen('admLoginOverlay'), '7'],
      [() => offen('fdOverlay'), '7.1'],
      [() => offen('leOverlay'), '7.3'],
      [() => offen('adminOverlay'), '7'],
      [() => offen('reportOverlay'), '6'],
      [() => offen('dkOverlay') || offen(CALC), '5.3'],
      [() => offen('posDetailOverlay') || offen('auditOverlay') || offen('abwOverlay'), '4.2'],
      [() => offen('upload-screen'), '2'],
      [() => reiter('db'), '4.1'], [() => reiter('lv'), '4.2'],
      [() => reiter('si'), () => fokusText(/Bautagebuch importieren/) ? '5.2' : fokusText(/Beleg/) ? '5.4' : gv('ABR_VIEW') === 'neu' ? '5.5' : gv('ABR_VIEW') && gv('ABR_VIEW') !== 'uebersicht' ? '5.3' : '5.1'],
      [() => reiter('dash'), '6'],
    ],
    gutschrift: [
      [() => offen('admLoginOverlay') || offen('adminOverlay') || offen('fdOverlay') || offen('leOverlay'), '7'],
      [() => offen('reportOverlay'), '6'],
      [() => offen('dkOverlay') || offen(CALC), '5.3'],
      [() => offen('abwOverlay'), '5.4'],
      [() => offen('posDetailOverlay') || offen('auditOverlay'), '5.3'],
      [() => offen('upload-screen'), '2'],
      [() => reiter('db') || reiter('lv'), '4'],
      [() => reiter('si'), () => fokusText(/importieren/) ? '5.1' : fokusText(/Gutschrift/) ? '5.5' : gv('ABR_VIEW') === 'neu' ? '5.6' : gv('ABR_VIEW') && gv('ABR_VIEW') !== 'uebersicht' ? '5.3' : '5.2'],
      [() => reiter('dash'), '6'],
    ],
    mobil: [
      [() => offen(CALC), '4.1'],
      [() => offen('dkOverlay'), '4.2'],
      [() => offen('agOverlay'), '6.2'],
      [() => offen('tbOverlay'), '6.1'],
      [() => true, () => { const M = window.LVMobil || {}; return !M.projekt ? '3' : ({ start: '3', erfassen: '4', leistungen: '5', tagebuch: '6', projekt: '7' })[M.seite] || '3'; }],
    ],
  };
  function hilfeKapitel(modul) {
    for (const [wenn, kap] of HILFE_REGELN[modul] || []) {
      let ja = false; try { ja = wenn(); } catch (e) {}
      if (ja) { try { return typeof kap === 'function' ? kap() : kap; } catch (e) { return ''; } }
    }
    return '';
  }
  function hilfeSeite(modul, kap, en, tpb) {
    const q = en ? (HILFE_SEITEN.en || {}) : HILFE_SEITEN;
    const s = (tpb ? (q.tpb || {})[modul] : q[modul]) || {};
    for (let k = String(kap || ''); k; k = k.includes('.') ? k.slice(0, k.lastIndexOf('.')) : '') if (s[k]) return s[k];
    return 0;
  }
  // Öffnet die Anleitung (neuer Tab „lvHilfe“); kap optional, sonst aus dem aktuellen Zustand.
  // art 'tpb': Technische Programmbeschreibung (Kapitel aus TPB_KAPITEL bzw. kap als TPB-Kapitel)
  window.lvHilfe = function (kap, art) {
    const modul = hilfeModul();
    const tpb = art === 'tpb';
    const k = tpb ? (kap || tpbKapitel(modul, hilfeKapitel(modul))) : (kap || hilfeKapitel(modul));
    const sprEn = typeof window.lvSprache === 'function' && window.lvSprache() === 'en';
    const en = tpb ? sprEn && !!((HILFE_SEITEN.en || {}).tpb || {})[modul] : hilfeEn(modul);
    const seite = hilfeSeite(modul, k, en, tpb);
    const datei = tpb ? (en ? TPB_DATEI_EN : TPB_DATEI)[modul] : (en ? HILFE_DATEI_EN : HILFE_DATEI)[modul];
    const url = 'docs/' + datei + (seite ? '?s=' + seite + '#page=' + seite : '');
    const w = window.open(url, 'lvHilfe');
    if (w) { try { w.focus(); } catch (e) {} }
    return { modul, kapitel: k, seite, url, sprache: en ? 'en' : 'de', art: tpb ? 'tpb' : 'anleitung' };
  };
  document.addEventListener('keydown', ev => {
    if (ev.key === 'F1' && !ev.ctrlKey && !ev.altKey && !ev.metaKey) { ev.preventDefault(); window.lvHilfe(null, ev.shiftKey ? 'tpb' : ''); }
  });
  // Knopf „❓ Hilfe“ in der Kopfleiste (nicht in LV-digBtb mobil – dort im eigenen Kopf)
  function hilfeKnopf() {
    if (hilfeModul() === 'mobil' || document.getElementById('lvHilfeBtn')) return;
    const r = document.querySelector('#app-screen .tb-right') || document.querySelector('.tb-right');
    if (!r) return;
    const b = document.createElement('button');
    b.type = 'button'; b.id = 'lvHilfeBtn'; b.className = 'btn-zoom';
    b.textContent = T('❓ Hilfe'); b.title = T('Bedienungsanleitung beim aktuellen Kapitel öffnen (F1; Umschalt+F1 bzw. Umschalt+Klick: Technische Dokumentation)');
    b.addEventListener('click', ev => window.lvHilfe(null, ev.shiftKey ? 'tpb' : ''));
    const vor = document.getElementById('btnMode');
    if (vor && vor.parentElement === r) r.insertBefore(b, vor); else r.appendChild(b);
  }

  // ── Lauf: einmal beim Start, danach bei jeder DOM-Änderung (gebündelt) ──
  let geplant = false;
  function lauf() {
    geplant = false;
    try { landmarken(); tabs(); klickbar(); felder(); tabellen(); dialoge(); } catch (e) { console.warn('Barrierefreiheit:', e); }
  }
  function planen() { if (!geplant) { geplant = true; requestAnimationFrame(lauf); } }
  function start() {
    try { hilfeKnopf(); } catch (e) {}
    lauf();
    new MutationObserver(planen).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
  }
  window.lvA11yLauf = lauf;
  // Sprachwechsel: selbst erzeugte Namen neu bilden
  window.lvA11yNeu = function () {
    for (const e of $q('[data-a11y-gen]')) { e.removeAttribute('aria-label'); e.removeAttribute('data-a11y-gen'); }
    for (const b of $q('[data-a11y-r]')) b.removeAttribute('data-a11y-r');
    if (hilfe) hilfe.textContent = T('Pfeil auf oder ab: vorige oder nächste Position. F4: Mengenrechner. Alt+Enter: Position im Detail.');
    const sk = document.querySelector('.a11y-skip'); if (sk) sk.textContent = T('Zum Inhalt springen');
    const hb = document.getElementById('lvHilfeBtn'); if (hb) { hb.textContent = T('❓ Hilfe'); hb.title = T('Bedienungsanleitung beim aktuellen Kapitel öffnen (F1)'); }
    lauf();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
