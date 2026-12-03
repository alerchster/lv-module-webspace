// LV-Module – Programmordner gleich nach der Anmeldung verbinden (Startseite, ohne Inline-Script wegen CSP)
// Gleiche Ablage wie lib/lv-programmordner.js (IndexedDB „lv-gemeinsam“ / „kv“ / „programmordner“):
// Die Module (gleiche Adresse) übernehmen den Ordner samt Freigabe und laden beim Öffnen einer ONLV
// daten\lv-einstellungen.js (Abrechnungsverfahren, Optionsaufschlag, Bestellung) ohne Rückfrage.
// Nichts davon wird an den Server übertragen.
(function () {
  'use strict';
  var box = document.getElementById('progOrdner');
  if (!box) return;
  var status = box.querySelector('[data-po="status"]');
  var detail = box.querySelector('[data-po="detail"]');
  var knopf = box.querySelector('[data-po="knopf"]');
  var anders = box.querySelector('[data-po="anders"]');
  var T = function (s) { return typeof window.lvT === 'function' ? window.lvT(s) : s; };

  function idb() {
    return new Promise(function (ok, err) {
      var r = indexedDB.open('lv-gemeinsam', 1);
      r.onupgradeneeded = function () { r.result.createObjectStore('kv'); };
      r.onsuccess = function () { ok(r.result); };
      r.onerror = function () { err(r.error); };
    });
  }
  function idbGet(k) {
    return idb().then(function (d) {
      return new Promise(function (ok) { var r = d.transaction('kv').objectStore('kv').get(k); r.onsuccess = function () { ok(r.result || null); }; r.onerror = function () { ok(null); }; });
    }).catch(function () { return null; });
  }
  function idbSet(k, v) {
    return idb().then(function (d) {
      return new Promise(function (ok) { var t = d.transaction('kv', 'readwrite'); t.objectStore('kv').put(v, k); t.oncomplete = ok; t.onerror = ok; });
    });
  }
  function datum(iso) {
    var d = new Date(iso);
    if (isNaN(d)) return '';
    var z = function (n) { return (n < 10 ? '0' : '') + n; };
    return z(d.getDate()) + '.' + z(d.getMonth() + 1) + '.' + d.getFullYear() + ' ' + z(d.getHours()) + ':' + z(d.getMinutes());
  }
  // daten\lv-einstellungen.js ohne eval lesen: window.LV_EINSTELLUNGEN = { … };
  function einstellungenLesen(h) {
    return h.getDirectoryHandle('daten')
      .then(function (d) { return d.getFileHandle('lv-einstellungen.js'); })
      .then(function (f) { return f.getFile(); })
      .then(function (f) {
        return f.text().then(function (t) {
          var i = t.indexOf('LV_EINSTELLUNGEN');
          var a = i < 0 ? -1 : t.indexOf('{', i);
          var e = t.lastIndexOf('}');
          var le = null;
          try { if (a >= 0 && e > a) le = JSON.parse(t.slice(a, e + 1)); } catch (x) { le = null; }
          return { le: le, stand: le && le.gespeichert ? le.gespeichert : new Date(f.lastModified).toISOString() };
        });
      })
      .catch(function () { return null; });
  }
  function zeile(teile) {
    detail.textContent = '';
    teile.forEach(function (t) {
      var el = document.createElement(t.b ? 'b' : 'span');
      el.textContent = t.b ? t.b : T(t.t);
      detail.appendChild(el);
    });
  }
  function setzen(zustand, h, info) {
    box.dataset.zustand = zustand;
    anders.hidden = zustand !== 'ok' && zustand !== 'ohne-le';
    if (zustand === 'fehlt') {
      status.textContent = T('Noch nicht verbunden');
      zeile([{ t: 'Einmal verbinden – dann laden die Module beim Öffnen einer ONLV gleich Abrechnungsverfahren und Optionsaufschlag aus daten\\lv-einstellungen.js.' }]);
      knopf.textContent = T('📂 Programmordner verbinden');
      knopf.hidden = false;
    } else if (zustand === 'frage') {
      status.textContent = T('Zugriff bestätigen');
      zeile([{ t: 'Gespeicherter Ordner:' }, { b: ' ' + h.name + ' ' }, { t: '– der Browser fragt nach der Freigabe für diese Sitzung.' }]);
      knopf.textContent = T('🔓 Zugriff erlauben');
      knopf.hidden = false;
    } else if (zustand === 'ok') {
      var n = info.le && info.le.regeln ? info.le.regeln.length : 0;
      status.textContent = T('✓ Verbunden');
      zeile([{ b: h.name }, { t: ' · LV-Einstellungen:' }, { b: ' ' + n + ' ' }, { t: n === 1 ? 'Regel' : 'Regeln' }, { t: ' · gespeichert' }, { b: ' ' + datum(info.stand) }]);
      knopf.hidden = true;
    } else if (zustand === 'ohne-le') {
      status.textContent = T('⚠ Verbunden, aber ohne LV-Einstellungen');
      zeile([{ b: h.name }, { t: ' · daten\\lv-einstellungen.js fehlt oder ist nicht lesbar. Bitte im Admin-Bereich von LV-Viewer oder LV-Abrechner anlegen – ohne sie lassen sich keine Rechnungen und Gutschriften erstellen.' }]);
      knopf.hidden = true;
    } else {
      status.textContent = T('Nicht verfügbar');
      zeile([{ t: 'Dieser Browser kann keinen Ordner freigeben. Bitte Chrome oder Edge verwenden.' }]);
      knopf.hidden = true;
    }
  }
  function pruefen(h) {
    return einstellungenLesen(h).then(function (info) {
      if (info && info.le) setzen('ok', h, info); else setzen('ohne-le', h);
    });
  }
  function anzeigen() {
    if (typeof window.showDirectoryPicker !== 'function' || !window.indexedDB) {
      // Smartphone/Tablet: kein Programmordner nötig (LV-digBtb mobil arbeitet mit dem Gerätespeicher)
      if (window.matchMedia && matchMedia('(pointer: coarse)').matches) { box.hidden = true; return Promise.resolve(); }
      setzen('nein'); return Promise.resolve();
    }
    return idbGet('programmordner').then(function (h) {
      if (!h || typeof h.queryPermission !== 'function') { setzen('fehlt'); return; }
      return h.queryPermission({ mode: 'readwrite' }).then(function (p) {
        if (p === 'granted') return pruefen(h);
        setzen('frage', h);
      }, function () { setzen('fehlt'); });
    });
  }
  function waehlen() {
    return window.showDirectoryPicker({ id: 'lv-programmordner', mode: 'readwrite' }).then(function (n) {
      return n.getDirectoryHandle('daten').then(function () { return true; }, function () { return false; }).then(function (hatDaten) {
        if (!hatDaten && !confirm(T('Im gewählten Ordner gibt es keinen Unterordner „daten“. Trotzdem als Programmordner verwenden?'))) return null;
        return idbSet('programmordner', n).then(function () { return n; });
      });
    });
  }
  function fehler(e) {
    if (e && e.name === 'AbortError') return anzeigen();
    console.warn('[LV] Programmordner:', e);
    return anzeigen();
  }
  knopf.addEventListener('click', function () {
    knopf.disabled = true;
    var weiter;
    if (box.dataset.zustand === 'frage') {
      weiter = idbGet('programmordner').then(function (h) {
        return h.requestPermission({ mode: 'readwrite' }).then(function (p) { return p === 'granted' ? pruefen(h) : anzeigen(); });
      });
    } else {
      weiter = waehlen().then(function (n) { return n ? pruefen(n) : anzeigen(); });
    }
    weiter.catch(fehler).then(function () { knopf.disabled = false; });
  });
  anders.addEventListener('click', function () {
    anders.disabled = true;
    waehlen().then(function (n) { return n ? pruefen(n) : anzeigen(); }).catch(fehler).then(function () { anders.disabled = false; });
  });
  // Nach einer Änderung in einem Modul-Tab (z. B. LV-Einstellungen gespeichert) beim Zurückkommen aktualisieren
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') anzeigen(); });
  anzeigen();
})();
