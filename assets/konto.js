// LV-Module – kleine Helfer für die Anmeldeseiten (kein Inline-Script wegen Content-Security-Policy)
(function () {
  // Start-Tab benennen: „Module“ in den Modulen springt hierher zurück
  window.name = 'lvStart';
  // Hell / Dunkel
  var root = document.documentElement;
  try { var t = localStorage.getItem('lvStartTheme'); if (t) root.dataset.theme = t; } catch (e) { /* ohne Speicher */ }
  var tb = document.getElementById('themeBtn');
  if (tb) tb.addEventListener('click', function () {
    var hell = root.dataset.theme ? root.dataset.theme === 'light' : matchMedia('(prefers-color-scheme: light)').matches;
    root.dataset.theme = hell ? 'dark' : 'light';
    try { localStorage.setItem('lvStartTheme', root.dataset.theme); } catch (e) { /* ohne Speicher */ }
  });
  // F1: Bedienungsanleitung beim Kapitel dieser Seite (Link „Hilfe“ in der Kopfleiste) – englische Anleitung bei englischer Oberfläche
  // tpb: Technische Programmbeschreibung (Umschalt+F1 bzw. Umschalt+Klick)
  function hilfeHref(a, tpb) {
    var en = typeof window.lvSprache === 'function' && window.lvSprache() === 'en';
    var h = a.getAttribute(tpb ? (en ? 'data-ten' : 'data-tde') : (en ? 'data-en' : 'data-de'));
    if (h) a.setAttribute('href', h);
    return a.href;
  }
  document.addEventListener('click', function (ev) {
    var a = ev.target && ev.target.closest ? ev.target.closest('#lvHilfeLink') : null;
    if (a) hilfeHref(a, ev.shiftKey && a.getAttribute('data-tde'));
  }, true);
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'F1' || ev.ctrlKey || ev.altKey || ev.metaKey) return;
    var a = document.getElementById('lvHilfeLink');
    if (!a) return;
    ev.preventDefault();
    var w = window.open(hilfeHref(a, ev.shiftKey && a.getAttribute('data-tde')), 'lvHilfe');
    if (w) { try { w.focus(); } catch (e) { /* egal */ } }
  });
  // QR-Code für den Microsoft Authenticator
  var qr = document.getElementById('qr');
  if (qr && window.qrcode) {
    var q = window.qrcode(0, 'M');
    q.addData(qr.getAttribute('data-uri'));
    q.make();
    qr.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
  }
  // QR-Codes zu Adressen (z. B. LV-digBtb mobil am Handy öffnen)
  document.querySelectorAll('[data-qr]').forEach(function (el) {
    if (!window.qrcode) return;
    var q = window.qrcode(0, 'M');
    q.addData(el.getAttribute('data-qr'));
    q.make();
    el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
  });
  // Passwort anzeigen
  document.querySelectorAll('.pw-zeigen').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.getAttribute('data-fuer'));
      var zeigen = i.type === 'password';
      i.type = zeigen ? 'text' : 'password';
      b.classList.toggle('an', zeigen);
      b.setAttribute('aria-label', zeigen ? 'Passwort verbergen' : 'Passwort anzeigen');
    });
  });
  // Rückfrage bei Admin-Aktionen
  document.querySelectorAll('[data-bestaetigen]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!confirm(b.getAttribute('data-bestaetigen'))) e.preventDefault(); });
  });
  var dr = document.getElementById('druckenBtn');
  if (dr) dr.addEventListener('click', function () { window.print(); });
  // Code-Feld: nur einmal absenden
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () { setTimeout(function () { f.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; }); }, 0); });
  });
})();
