// LV-digBtb mobil – Service Worker: hält das Programm am Gerät bereit, damit es auch ohne Netz startet.
// Daten (Projekte, Fotos) liegen nicht hier, sondern im Gerätespeicher des Moduls. Version c0d471acb3
'use strict';
const CACHE = 'lv-digbtb-mobil-c0d471acb3';
const DATEIEN = [
 "lv-digbtb-mobil_100.html",
 "lv-digbtb-mobil.json",
 "lib/mobil/icon-192.png",
 "lib/mobil/icon-512.png",
 "lib/mobil/icon-180.png",
 "lib/fonts/fonts.css",
 "lib/jszip-3.10.1.min.js",
 "lib/lv-austausch.js?v=27ffc80784",
 "lib/lv-barrierefrei.js?v=f7d653fb2a",
 "lib/lv-einstellungen.js?v=c9749c6637",
 "lib/lv-programmordner.js?v=555334d4bc",
 "lib/lv-sprache.js?v=5845a0052f",
 "lib/xlsx-js-style-1.2.0.js",
 "lib/fonts/dm-mono-latin-400-italic.woff2",
 "lib/fonts/dm-mono-latin-400-normal.woff2",
 "lib/fonts/dm-mono-latin-500-normal.woff2",
 "lib/fonts/dm-mono-latin-ext-400-italic.woff2",
 "lib/fonts/dm-mono-latin-ext-400-normal.woff2",
 "lib/fonts/dm-mono-latin-ext-500-normal.woff2",
 "lib/fonts/dm-sans-latin-300-normal.woff2",
 "lib/fonts/dm-sans-latin-400-italic.woff2",
 "lib/fonts/dm-sans-latin-400-normal.woff2",
 "lib/fonts/dm-sans-latin-500-normal.woff2",
 "lib/fonts/dm-sans-latin-ext-300-normal.woff2",
 "lib/fonts/dm-sans-latin-ext-400-italic.woff2",
 "lib/fonts/dm-sans-latin-ext-400-normal.woff2",
 "lib/fonts/dm-sans-latin-ext-500-normal.woff2",
 "lib/fonts/syne-latin-400-normal.woff2",
 "lib/fonts/syne-latin-600-normal.woff2",
 "lib/fonts/syne-latin-700-normal.woff2",
 "lib/fonts/syne-latin-800-normal.woff2",
 "lib/fonts/syne-latin-ext-400-normal.woff2",
 "lib/fonts/syne-latin-ext-600-normal.woff2",
 "lib/fonts/syne-latin-ext-700-normal.woff2",
 "lib/fonts/syne-latin-ext-800-normal.woff2"
];
const OPTIONAL = ["daten/lizenz.js"];
// lib/<name>.js?v=<prüfwert>: nur merken, wenn die Datei diesen Prüfwert trägt (sonst liegt am Server noch die alte Fassung)
async function passt(u, r) {
  const m = /lib\/(lv-[a-z-]+)\.js\?v=([0-9a-f]+)/.exec(u);
  if (!m) return true;
  try { return (await r.clone().text()).indexOf("['" + m[1] + "'] = '" + m[2] + "'") >= 0; } catch (x) { return false; }
}
self.addEventListener('install', e => {
  e.waitUntil((async () => {
    const c = await caches.open(CACHE);
    for (const u of DATEIEN) {
      const r = await fetch(new Request(u, { credentials: 'same-origin', cache: 'reload' }));
      if (!r.ok) throw new Error('Laden fehlgeschlagen: ' + u);
      if (await passt(u, r)) await c.put(u, r);   // veraltete lib am Server: nicht merken, später erneut vom Netz
    }
    for (const u of OPTIONAL) { try { const r = await fetch(u, { credentials: 'same-origin', cache: 'reload' }); if (r.ok) await c.put(u, r); } catch (x) {} }
    await self.skipWaiting();
  })());
});
self.addEventListener('activate', e => {
  e.waitUntil((async () => {
    for (const k of await caches.keys()) if (k.startsWith('lv-digbtb-mobil-') && k !== CACHE) await caches.delete(k);
    await self.clients.claim();
  })());
});
const BASIS = new URL('./', self.registration.scope).href;
function eigen(url) {
  if (!url.href.startsWith(BASIS)) return null;
  const rel = url.href.slice(BASIS.length).split('#')[0];
  const ohne = rel.split('?')[0];
  if (ohne === 'lv-digbtb-mobil_100.html' || ohne === 'lv-digbtb-mobil.json' || ohne.startsWith('lib/') || ohne === 'daten/lizenz.js') return rel;
  return null;
}
self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url), rel = eigen(url);
  if (!rel) return;   // alles andere (Anmeldung, Startseite, andere Module) geht unverändert ans Netz
  if (req.mode === 'navigate' || rel.split('?')[0] === 'lv-digbtb-mobil_100.html') {
    // Seite: zuerst Netz (neue Version), sonst gespeicherte Fassung. Abgelaufene Anmeldung → gespeicherte Fassung.
    e.respondWith((async () => {
      const c = await caches.open(CACHE);
      try {
        const ctl = new AbortController(), t = setTimeout(() => ctl.abort(), 6000);
        const r = await fetch(req, { signal: ctl.signal, credentials: 'same-origin' });
        clearTimeout(t);
        if (r.ok && !r.redirected) { c.put('lv-digbtb-mobil_100.html', r.clone()); return r; }
        const alt = await c.match('lv-digbtb-mobil_100.html');
        return alt || r;
      } catch (x) {
        const alt = await c.match('lv-digbtb-mobil_100.html');
        if (alt) return alt;
        throw x;
      }
    })());
    return;
  }
  // Bibliotheken: aus dem Speicher, sonst Netz (und merken)
  e.respondWith((async () => {
    const c = await caches.open(CACHE);
    const treffer = await c.match(rel, { ignoreSearch: false }) || await c.match(req);
    if (treffer) return treffer;
    try {
      const r = await fetch(req);
      if (r.ok && await passt(req.url, r)) c.put(req, r.clone());
      return r;
    } catch (x) {
      // ohne Netz: fehlende optionale Datei (z. B. Lizenz) leer ausliefern statt Ladefehler
      if (OPTIONAL.includes(rel.split('?')[0])) return new Response('', { status: 200, headers: { 'Content-Type': 'text/javascript' } });
      throw x;
    }
  })());
});
