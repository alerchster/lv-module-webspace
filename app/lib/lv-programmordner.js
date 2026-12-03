/* lv-programmordner.js – gemeinsamer Programmteil der LV-Module (LV-Viewer, LV-digBtb, LV-Abrechner, LV-Gutschrift).
   Erzeugt beim Bau der Module – nicht von Hand ändern. Prüfwert 555334d4bc */
(window.LV_LIB = window.LV_LIB || {})['lv-programmordner'] = '555334d4bc';
/* ═══ Gemeinsame Daten im Programmordner (daten\) ═══════════════════════════
   Beim Start aus dem Ordner (file://) werden die Dateien direkt geladen, vom Webspace aus
   über den Programmordner am eigenen Rechner (Ordnerfreigabe in Chrome/Edge). */
if (location.protocol === 'file:') document.write('<script src="daten/lv-einstellungen.js"><\/script><script src="daten/admin.js"><\/script>');

const LVP = (() => {
  const DBN = 'lv-gemeinsam';
  let handle = null;
  function idb() { return new Promise((ok, err) => { const r = indexedDB.open(DBN, 1); r.onupgradeneeded = () => r.result.createObjectStore('kv'); r.onsuccess = () => ok(r.result); r.onerror = () => err(r.error); }); }
  async function idbGet(k) { try { const d = await idb(); return await new Promise(ok => { const r = d.transaction('kv').objectStore('kv').get(k); r.onsuccess = () => ok(r.result || null); r.onerror = () => ok(null); }); } catch (e) { return null; } }
  async function idbSet(k, v) { try { const d = await idb(); await new Promise(ok => { const t = d.transaction('kv', 'readwrite'); t.objectStore('kv').put(v, k); t.oncomplete = ok; t.onerror = ok; }); } catch (e) { /* ohne Speicher */ } }
  async function gespeichert() { if (!handle) handle = await idbGet('programmordner'); return handle; }
  async function setzen(h) { handle = h; await idbSet('programmordner', h); }
  // Programmordner mit Schreibrecht; interaktiv = darf nachfragen bzw. den Ordner wählen lassen
  async function holen(interaktiv) {
    const h = await gespeichert();
    if (h) {
      let p = 'denied';
      try { p = await h.queryPermission({ mode: 'readwrite' }); if (p !== 'granted' && interaktiv) p = await h.requestPermission({ mode: 'readwrite' }); } catch (e) { p = 'denied'; }
      if (p === 'granted') return h;
      if (!interaktiv) return null;
    }
    if (!interaktiv) return null;
    if (typeof window.showDirectoryPicker !== 'function') throw new Error('Dieser Browser kann nicht in Ordner schreiben. Bitte Chrome oder Edge verwenden.');
    if (!confirm('Bitte den Programmordner wählen – den Ordner mit dem Unterordner „daten“ (Firmendaten, Einstellungen, Admin-Passwort).')) return null;
    const n = await window.showDirectoryPicker({ id: 'lv-programmordner', mode: 'readwrite' });
    let ok = false;
    for await (const e of n.values()) if (e.kind === 'directory' && (e.name === 'daten' || e.name === 'lib')) ok = true;
    if (!ok && !confirm(`Im Ordner „${n.name}“ gibt es weder „daten“ noch „lib“. Trotzdem als Programmordner verwenden?`)) return null;
    await setzen(n);
    return n;
  }
  async function lesen(name, interaktiv) {
    const h = await holen(interaktiv);
    if (!h) return null;
    try { const d = await h.getDirectoryHandle('daten'); return await (await (await d.getFileHandle(name)).getFile()).text(); }
    catch (e) { if (e && e.name === 'NotFoundError') return null; throw e; }
  }
  async function schreiben(name, text) {
    const h = await holen(true);
    if (!h) throw new Error('Kein Programmordner gewählt – nichts gespeichert.');
    const d = await h.getDirectoryHandle('daten', { create: true });
    const w = await (await d.getFileHandle(name, { create: true })).createWritable();
    await w.write(text); await w.close();
  }
  // JS-Datei (window.X = …) lesen, ohne sie in die Seite zu laden
  async function jsLaden(name, interaktiv) {
    const t = await lesen(name, interaktiv);
    if (t == null) return null;
    const w = {}; new Function('window', t)(w);
    return w;
  }
  return { holen, lesen, schreiben, jsLaden, setzen, gespeichert, name: () => (handle ? handle.name : '') };
})();

/* ═══ Admin-Passwort: Prüfwert (PBKDF2-SHA256) in daten\admin.js ═══════════
   Das Passwort selbst steht nirgends. Mit Anmeldung (Webspace, lokal mit Anmeldung)
   öffnet ein angemeldeter Administrator den Admin-Bereich ohne Passwort. */
const LV_ADMIN_ITER = 210000;
const _lvB64 = u8 => { let s = ''; u8.forEach(b => { s += String.fromCharCode(b); }); return btoa(s); };
const _lvUnB64 = s => Uint8Array.from(atob(s), c => c.charCodeAt(0));
async function _lvAdminHash(pw, salt, iter) {
  const k = await crypto.subtle.importKey('raw', new TextEncoder().encode(pw), 'PBKDF2', false, ['deriveBits']);
  return new Uint8Array(await crypto.subtle.deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt, iterations: iter }, k, 256));
}
async function lvAdminLaden(interaktiv) {
  if (window.LV_ADMIN && window.LV_ADMIN.pw) return window.LV_ADMIN;
  try { const w = await LVP.jsLaden('admin.js', interaktiv); if (w && w.LV_ADMIN && w.LV_ADMIN.pw) window.LV_ADMIN = w.LV_ADMIN; } catch (e) { /* nicht lesbar */ }
  return window.LV_ADMIN && window.LV_ADMIN.pw ? window.LV_ADMIN : null;
}
// Anmeldedialog vorbereiten: Passwort abfragen oder (beim ersten Mal) festlegen
async function lvAdminVorbereiten() {
  const a = await lvAdminLaden(false);
  const neu = !a;
  const $ = id => document.getElementById(id);
  $('admLoginPw2Wrap').style.display = neu ? '' : 'none';
  $('admLoginPw2').value = '';
  $('admLoginHint').innerHTML = neu
    ? 'Für diesen Programmordner ist noch <b>kein Admin-Passwort</b> festgelegt. Bitte jetzt festlegen (mindestens 8 Zeichen). Es gilt für alle Module dieses Ordners und wird nur als Prüfwert in <b>daten\\admin.js</b> gespeichert.'
    : 'Bitte Admin-Passwort eingeben.';
  $('admLoginOkBtn').textContent = neu ? 'Festlegen' : 'Anmelden';
  $('admLoginTitle').textContent = neu ? '🔒 Admin-Passwort festlegen' : '🔒 Admin-Anmeldung';
}
async function lvAdminPruefen(pw) {
  const err = document.getElementById('admLoginError');
  err.textContent = 'Passwort falsch.';
  const a = window.LV_ADMIN && window.LV_ADMIN.pw ? window.LV_ADMIN : null;
  if (!a) {
    const pw2 = document.getElementById('admLoginPw2').value;
    if (pw.length < 8) { err.textContent = 'Das Passwort braucht mindestens 8 Zeichen.'; return false; }
    if (pw !== pw2) { err.textContent = 'Die beiden Eingaben stimmen nicht überein.'; return false; }
    if (await lvAdminLaden(true)) { err.textContent = 'Im Programmordner gibt es bereits ein Admin-Passwort. Bitte dieses eingeben.'; await lvAdminVorbereiten(); return false; }
    return lvAdminSetzen(pw, err);
  }
  try {
    const h = await _lvAdminHash(pw, _lvUnB64(a.pw.salt), a.pw.iter);
    return _lvB64(h) === a.pw.hash;
  } catch (e) { return false; }
}
async function lvAdminSetzen(pw, errEl) {
  try {
    const salt = crypto.getRandomValues(new Uint8Array(16));
    const rec = { version: 1, pw: { salt: _lvB64(salt), iter: LV_ADMIN_ITER, hash: _lvB64(await _lvAdminHash(pw, salt, LV_ADMIN_ITER)) }, geaendert: new Date().toISOString() };
    await LVP.schreiben('admin.js', '/* LV-Module – Admin-Passwort als Prüfwert (PBKDF2-SHA256). Das Passwort selbst ist nicht gespeichert.\n   Passwort vergessen: diese Datei löschen und im Admin-Bereich ein neues festlegen. */\nwindow.LV_ADMIN = ' + JSON.stringify(rec, null, 1) + ';\n');
    window.LV_ADMIN = rec;
    return true;
  } catch (e) {
    const t = 'Admin-Passwort nicht gespeichert: ' + (e && e.name === 'AbortError' ? 'abgebrochen' : (e.message || e));
    if (errEl) errEl.textContent = t; else alert(t);
    return false;
  }
}
// Alte Klartext-Passwörter aus dem Browserspeicher entfernen
(function () {
  try {
    for (let i = localStorage.length - 1; i >= 0; i--) {
      const k = localStorage.key(i);
      if (!/_admin_config$/.test(k)) continue;
      const v = JSON.parse(localStorage.getItem(k) || 'null');
      if (v && 'password' in v) { delete v.password; localStorage.setItem(k, JSON.stringify(v)); }
    }
  } catch (e) { /* ohne Speicher */ }
})();
// Programmordner im Admin-Bereich wählen (LV-Viewer): danach LV-Einstellungen direkt aus daten\ lesen
async function lvProgrammordnerWaehlen() {
  if (typeof window.showDirectoryPicker !== 'function') { alert('Dieser Browser kann keine Ordner beschreiben. Bitte Chrome oder Edge verwenden.'); return; }
  let h;
  try { h = await window.showDirectoryPicker({ id: 'lv-programmordner', mode: 'readwrite' }); }
  catch (e) { if (!(e && e.name === 'AbortError')) alert('Programmordner: ' + (e.message || e)); return; }
  let ok = false;
  for await (const e of h.values()) if (e.kind === 'directory' && (e.name === 'daten' || e.name === 'lib')) ok = true;
  if (!ok && !confirm(`Im Ordner „${h.name}“ gibt es weder „daten“ noch „lib“. Trotzdem als Programmordner verwenden?`)) return;
  await LVP.setzen(h);
  try {
    const w = await LVP.jsLaden('lv-einstellungen.js', true);
    if (w && w.LV_EINSTELLUNGEN) { window.LV_EINSTELLUNGEN = w.LV_EINSTELLUNGEN; if (typeof lvEinstellungenNeuAnwenden === 'function') lvEinstellungenNeuAnwenden(); }
    else alert('Im Programmordner gibt es noch keine daten\\lv-einstellungen.js. Sie entsteht beim ersten Speichern der LV-Einstellungen.');
  } catch (e) { alert('LV-Einstellungen: ' + (e.message || e)); }
  try { await lvAdminLaden(false); } catch (e) { /* ohne admin.js */ }
  lvProgrammStatus();
}
async function lvProgrammStatus() {
  const el = document.getElementById('admLvpStatus'); if (!el) return;
  const h = await LVP.gespeichert();
  el.textContent = h ? '📂 ' + h.name + (window.LV_EINSTELLUNGEN ? ' · LV-Einstellungen geladen' : '') : (location.protocol === 'file:' && window.LV_EINSTELLUNGEN ? '— nicht gewählt (LV-Einstellungen aus dem Startordner geladen) —' : '— nicht gewählt —');
  const st = document.getElementById('admLeStatus');
  if (st && typeof leStatusText === 'function') st.textContent = leStatusText();
}
// Admin-Bereich bei Anmeldung: Passwortfelder ausblenden
function lvAdminBereichAnpassen() {
  const b = window.LV_BENUTZER;
  const hint = document.getElementById('admPwHinweis');
  const tab = document.getElementById('admInpPw') && document.getElementById('admInpPw').closest('table');
  const warn = document.getElementById('admPwWarn');
  if (b && b.admin) {
    if (hint) hint.innerHTML = '🔑 Zugang über die Anmeldung als <b>Administrator</b> (' + b.name.replace(/[<>&"]/g, '') + ') – ein eigenes Admin-Passwort ist nicht nötig.';
    if (tab) tab.style.display = 'none';
    if (warn) warn.style.display = 'none';
  }
  const st = document.getElementById('admLeStatus');
  if (st && typeof leStatusText === 'function') st.textContent = leStatusText();
  lvProgrammStatus();
}
