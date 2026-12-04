/*!
 * ALASH LAW — service worker: страницы — сначала сеть, без сети из кэша; файлы — из кэша с фоновым обновлением.
 * API (wp-json, /api/) и чужие сайты не кэшируются (кроме шрифтов Google).
 */
var CACHE = 'alashlaw-v18';
self.addEventListener('install', function (e) { self.skipWaiting(); e.waitUntil(caches.open(CACHE).then(function (c) { return c.add(self.registration.scope).catch(function () {}); })); });
self.addEventListener('activate', function (e) { e.waitUntil(caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); })); }).then(function () { return self.clients.claim(); })); });
self.addEventListener('fetch', function (e) {
	var r = e.request; if (r.method !== 'GET') return;
	var u = new URL(r.url), font = /fonts\.(googleapis|gstatic)\.com$/.test(u.hostname);
	if (u.origin !== location.origin && !font) return;
	if (/\/(api|wp-json|wp-admin|alash-admin|alashlaw-presentation|presentation)(\/|$)/.test(u.pathname) || /rest_route=|alash_pres=/.test(u.search)) return;
	if (r.mode === 'navigate') {
		e.respondWith(fetch(r).then(function (res) { var c = res.clone(); caches.open(CACHE).then(function (k) { k.put(r, c); }); return res; }).catch(function () { return caches.match(r).then(function (m) { return m || caches.match(self.registration.scope); }); }));
		return;
	}
	e.respondWith(caches.open(CACHE).then(function (c) { return c.match(r).then(function (hit) { var net = fetch(r).then(function (res) { if (res && (res.ok || res.type === 'opaque')) c.put(r, res.clone()); return res; }).catch(function () { return hit; }); return hit || net; }); }));
});
