/*!
 * ALASH LAW — service worker: страницы — сначала сеть, без сети из кэша; файлы — из кэша с фоновым обновлением.
 * API (wp-json, /api/) и чужие сайты не кэшируются (кроме шрифтов Google).
 */
var CACHE = 'alashlaw-v38', CFG = 'alash-cfg';
self.addEventListener('install', function (e) { self.skipWaiting(); e.waitUntil(caches.open(CACHE).then(function (c) { return c.add(self.registration.scope).catch(function () {}); })); });
self.addEventListener('activate', function (e) { e.waitUntil(caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return k !== CACHE && k !== CFG; }).map(function (k) { return caches.delete(k); })); }).then(function () { return self.clients.claim(); })); });
self.addEventListener('fetch', function (e) {
	var r = e.request; if (r.method !== 'GET') return;
	var u = new URL(r.url), font = /fonts\.(googleapis|gstatic)\.com$/.test(u.hostname);
	if (u.origin !== location.origin && !font) return;
	if (/\/(api|wp-json|wp-admin|alash-admin)\//.test(u.pathname) || /rest_route=/.test(u.search)) return;
	if (r.mode === 'navigate') {
		e.respondWith(fetch(r).then(function (res) { var c = res.clone(); caches.open(CACHE).then(function (k) { k.put(r, c); }); return res; }).catch(function () { return caches.match(r).then(function (m) { return m || caches.match(self.registration.scope); }); }));
		return;
	}
	e.respondWith(caches.open(CACHE).then(function (c) { return c.match(r).then(function (hit) { var net = fetch(r).then(function (res) { if (res && (res.ok || res.type === 'opaque')) c.put(r, res.clone()); return res; }).catch(function () { return hit; }); return hit || net; }); }));
});

/* Уведомления «вам ответили»: сервер присылает пустой push, текст берём с сайта по адресу этой подписки */
function cfg() { return caches.open(CFG).then(function (c) { return c.match('/__alash/cfg'); }).then(function (r) { return r ? r.json() : {}; }).catch(function () { return {}; }); }
function apiUrl(base, p) { return base + p + (base.indexOf('?') > -1 ? '&' : '?') + '_=' + Date.now(); }
self.addEventListener('push', function (e) {
	e.waitUntil(Promise.all([cfg(), self.registration.pushManager.getSubscription(), self.clients.matchAll({ type: 'window', includeUncontrolled: true })]).then(function (a) {
		var c = a[0], sub = a[1], seen = a[2].some(function (w) { return w.visibilityState === 'visible'; });
		var generic = function () { return seen ? null : self.registration.showNotification('ALASH LAW', { body: c.lang === 'ru' ? 'Вам ответили в ленте' : 'Лентада сізге жауап берді', icon: c.icon, badge: c.badge, tag: 'alc', data: { url: self.registration.scope + '#/blog' } }); };
		if (!c.api || !sub) return generic();
		return fetch(apiUrl(c.api, 'push/pull'), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ endpoint: sub.endpoint }), cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
			var l = (j && j.items) || []; if (!l.length) return seen ? null : self.registration.getNotifications().then(function (ns) { return ns.length ? null : generic(); });
			return Promise.all(l.slice(0, 3).reverse().map(function (x) { return self.registration.showNotification(x.title, { body: x.body, icon: x.avatar || c.icon, badge: c.badge, tag: x.dm ? 'alc-dm-' + x.dm : 'alc-' + x.post, renotify: !x.again, silent: !!x.again, data: { url: self.registration.scope + (x.go || '#/t/' + x.post) } }); }));
		}).catch(generic);
	}));
});
self.addEventListener('notificationclick', function (e) {
	e.notification.close(); var url = (e.notification.data && e.notification.data.url) || self.registration.scope, h = url.indexOf('#') > -1 ? url.slice(url.indexOf('#')) : '#/';
	e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (ws) {
		for (var i = 0; i < ws.length; i++) { if (ws[i].url.indexOf(self.registration.scope) === 0 && 'focus' in ws[i]) { ws[i].postMessage({ alcGo: h }); return ws[i].focus(); } }
		return self.clients.openWindow(url);
	}));
});
