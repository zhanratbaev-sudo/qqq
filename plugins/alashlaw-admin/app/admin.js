/*!
 * ALASHLAW Admin — приложение администратора (PWA), в стиле сайта.
 * Ноутбук: меню слева (логотип, «На сайт», разделы; внизу — аккаунт, при наведении — имя и роль).
 * Телефон: заголовок сверху и вкладки снизу.
 * Разделы: Обзор · Блог и новости · Диалоги ИИ · Законы · Сайт · Команда · Пользователи · ИИ · Журнал.
 * Что видит человек — зависит от роли (права приходят с сервера в bootstrap.caps).
 */
(function () {
	'use strict';
	var C = window.ALAD || {}, API = C.api || '/wp-json/alashlaw-admin/v1/', NONCE = C.nonce || '';
	var app = document.getElementById('app'), B = null;
	function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
	function req(base, path, body, method, retried) {
		var url = base + (base.indexOf('?') > -1 ? path.replace('?', '&') : path);
		return fetch(url, { method: method || (body ? 'POST' : 'GET'), credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': NONCE }, body: body ? JSON.stringify(body) : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
				if (r.status === 403 && j.code === 'rest_cookie_invalid_nonce' && !retried && C.ajax) return fetch(C.ajax + '?action=alashlaw_nonce', { credentials: 'same-origin', cache: 'no-store' }).then(function (x) { return x.json(); }).then(function (n) { NONCE = n.nonce; return req(base, path, body, method, true); });
				if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.status = r.status; e.code = j.code; throw e; } return j; }); });
	}
	function api(p, b, m) { return req(API, p, b, m); }
	var tT = 0;
	function toast(m) { var t = document.querySelector('.toast'); if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); } t.textContent = m; t.hidden = false; t.style.animation = 'none'; void t.offsetWidth; t.style.animation = ''; clearTimeout(tT); tT = setTimeout(function () { t.hidden = true; }, 2400); }
	function date(s) { if (!s) return ''; var d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: '2-digit' }) + (String(s).length > 10 ? ' ' + d.toTimeString().slice(0, 5) : ''); }
	function ic(n, s) { return window.ALI ? ALI.svg(n, { size: s || 20 }) : ''; }
	function asset(u) { return /^@img\//.test(u || '') ? (C.siteAssets || '') + u.slice(1) : (u || ''); }
	function initials(n) { return esc(String(n || '?').trim().charAt(0).toUpperCase()); }

	/* ---------- вход ---------- */
	function login(msg) {
		app.innerHTML = '<div class="login"><form class="login__in" id="lf"><img class="login__logo" src="' + esc((C.siteAssets || '') + 'img/logo.png') + '" alt="ALASH LAW"><h1><span>Admin</span></h1><p>Приложение администратора ALASHLAW</p><div class="card form"><label class="field"><span>Email или логин</span><input name="e" autocomplete="username" required></label><label class="field"><span>Пароль</span><input name="p" type="password" autocomplete="current-password" required></label></div><button class="btn btn--block">Войти</button><p class="err" id="le">' + esc(msg || '') + '</p></form></div>';
		/* браузер сам предлагает сохранённый логин и пароль (Chrome / Android — сразу «Войти как …») */
		if (window.PasswordCredential && navigator.credentials && !msg) navigator.credentials.get({ password: true, mediation: 'optional' }).then(function (c) {
			if (!c || !c.password) return; var f = document.getElementById('lf'); if (!f) return; f.e.value = c.id; f.p.value = c.password; f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit', { cancelable: true }));
		}).catch(function () {});
		var em, pw; // логин и пароль остаются в памяти, пока человек вводит код
		document.getElementById('lf').addEventListener('submit', function (e) {
			e.preventDefault(); var f = e.target;
			if (f.e) { em = f.e.value.trim(); pw = f.p.value; }
			var done = function (j) { NONCE = j.nonce; dev(j.device); saveCred(em, pw, j.user && j.user.name); if (!j.user || !j.user.staff) { login('У этого аккаунта нет доступа к приложению.'); return; } start(); };
			if (f.c) { req(C.siteApi, 'account/verify', { token: f.getAttribute('data-t'), code: f.c.value }).then(done).catch(function (x) { document.getElementById('le').textContent = x.message; }); return; }
			req(C.siteApi, 'account/login', { email: em, password: pw }).then(function (j) {
				if (!j.verify) return done(j);
				/* код на почту сотрудника */
				f.setAttribute('data-t', j.verify); f.querySelector('.card').innerHTML = '<label class="field"><span>Код из письма — отправлен на ' + esc(j.to) + '</span><input name="c" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required style="font-size:24px;letter-spacing:8px;text-align:center"></label>'; f.querySelector('.btn').textContent = 'Подтвердить'; document.getElementById('le').textContent = ''; f.c.focus();
				f.c.addEventListener('input', function () { if (/^\d{6}$/.test(f.c.value)) f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit', { cancelable: true })); });
			}).catch(function (x) { document.getElementById('le').textContent = x.message; });
		});
	}

	/* ---------- каркас ---------- */
	function nav() {
		var c = B.caps;
		return [['', 'Обзор', 'house', true], ['blog', 'Блог и новости', 'news', c.content], ['dialogs', 'Диалоги ИИ', 'chat', c.moderate && B.ai], ['community', 'Сообщество', 'chat', c.moderate && B.community], ['laws', 'Законы', 'book', c.content], ['site', 'Сайт', 'globe', c.site], ['team', 'Команда', 'team', c.users], ['users', 'Пользователи', 'user', c.users], ['resets', 'Пароли', 'key', c.reset], ['train', 'Обучение ИИ', 'book', c.ai && B.ai], ['ai', 'ИИ', 'sparkle', c.ai && B.ai], ['audit', 'Журнал', 'list', c.users]].filter(function (x) { return x[3]; });
	}
	function shell(cur, title, sub, body, act) {
		var n = nav(), tabs = n.slice(0, 3).concat([['more', 'Ещё', 'menu']]);
		var me = B.me;
		app.innerHTML = '<div class="layout"><aside class="side">' +
			'<div class="side__brand"><img class="brand-img" src="' + esc(B.logo || (C.siteAssets + 'img/logo.png')) + '" alt="ALASH LAW"><span>Admin</span></div>' +
			'<a class="side__back" href="' + esc(B.site) + '" target="_blank" rel="noopener">' + ic('back', 18) + 'На сайт</a>' +
			'<nav class="side__nav">' + n.map(function (x) { return '<a href="#/' + x[0] + '" class="' + (x[0] === cur ? 'on' : '') + '">' + ic(x[2]) + '<span>' + esc(x[1]) + '</span></a>'; }).join('') + '</nav>' +
			'<div class="side__foot"><a class="acc" href="#/me" data-acc>' + meAva(me, 'ava') + '<span class="acc__t"><b>' + esc(me.name) + '</b><small>' + esc(me.roleName) + '</small></span></a>' +
			'<div class="acc__pop"><b>' + esc(me.name) + '</b><span>' + esc(me.email) + '</span><span class="badge">' + esc(me.roleName) + '</span><a class="btn btn--line btn--sm" href="#/me" style="margin-bottom:6px">' + ic('user', 16) + 'Мой профиль</a><button type="button" class="btn btn--line btn--sm" data-out>' + ic('out', 16) + 'Выйти</button></div></div></aside>' +
			'<main class="main"><header class="top"><div><h1>' + esc(title) + '</h1>' + (sub ? '<p>' + esc(sub) + '</p>' : '') + '</div>' + (act ? '<div class="top__act">' + act + '</div>' : '') + '</header><div class="wrap" id="v">' + body + '</div></main>' +
			'<nav class="tabbar">' + tabs.map(function (x) { var on = x[0] === cur || (x[0] === 'more' && n.slice(3).some(function (y) { return y[0] === cur; })); return '<a href="#/' + x[0] + '" class="' + (on ? 'on' : '') + '">' + ic(x[2], 24) + '<span>' + esc(x[1]) + '</span></a>'; }).join('') + '</nav></div>';
		app.querySelectorAll('[data-out]').forEach(function (o) { o.addEventListener('click', function (e) { e.preventDefault(); logout(); }); });
		return document.getElementById('v');
	}
	/* Ключ устройства: если приложение на телефоне потеряло cookie, вход восстанавливается сам, без пароля */
	function dev(v) { try { if (v === undefined) return localStorage.getItem('al_adev') || ''; if (v) localStorage.setItem('al_adev', v); else localStorage.removeItem('al_adev'); } catch (e) {} return ''; }
	function saveCred(id, pw, name) { try { if (window.PasswordCredential && navigator.credentials) navigator.credentials.store(new PasswordCredential({ id: id, password: pw, name: name || id })).catch(function () {}); } catch (e) {} }
	function resume() {
		var d = dev(); if (!d) return Promise.reject(new Error('no device'));
		return req(C.siteApi, 'account/resume', { device: d }).then(function (j) { NONCE = j.nonce; return j; }, function (x) { if (x.code === 'als_device') dev(''); throw x; });
	}
	function logout() { var d = dev(); dev(''); if (navigator.credentials && navigator.credentials.preventSilentAccess) navigator.credentials.preventSilentAccess().catch(function () {}); req(C.siteApi, 'account/logout', { device: d }).then(function (j) { NONCE = j.nonce; login(); }).catch(function () { location.reload(); }); }
	var TINT = { house: '#1D5BD8', chat: '#16A34A', book: '#0A2A66', news: '#E5484D', team: '#7C3AED', user: '#5856D6', sparkle: '#4F46E5', list: '#6B7280', ext: '#0EA5E9', globe: '#0E9F6E', alert: '#D97706', img: '#D97706', chart: '#1D5BD8', check: '#16A34A' };
	function row(href, t, s, v, icn) { return '<a class="row" href="' + href + '"' + (/^http/.test(href) ? ' target="_blank" rel="noopener"' : '') + '>' + (icn ? '<span class="ic" style="--tint:' + (TINT[icn] || '#1D5BD8') + '">' + ic(icn, 18) + '</span>' : '') + '<span class="row__main"><span class="row__t">' + esc(t) + '</span>' + (s ? '<span class="row__s">' + esc(s) + '</span>' : '') + '</span>' + (v != null ? '<span class="row__v">' + v + '</span>' : '') + '<span class="chev">' + ic('chev', 18) + '</span></a>'; }
	function sw(id, on) { return '<label class="sw"><input type="checkbox" id="' + id + '"' + (on ? ' checked' : '') + '><i></i></label>'; }
	function seg(list, cur, attr) { return '<div class="seg">' + list.map(function (x) { return '<button type="button" ' + attr + '="' + x[0] + '" class="' + (x[0] === cur ? 'on' : '') + '">' + esc(x[1]) + '</button>'; }).join('') + '</div>'; }

	function meAva(m, cls) { return '<span class="' + cls + '">' + (m.avatar ? '<img src="' + esc(m.avatar) + '" alt="">' : initials(m.name)) + '</span>'; }
	/* Личные настройки приложения (на этом устройстве): тема, цвет, анимации, плотность, стартовый экран */
	var PREF_DEF = { theme: 'auto', accent: '#1D5BD8', motion: 'on', dense: 0, start: '' };
	function prefs(v) { var p; try { p = JSON.parse(localStorage.getItem('al_aprefs') || '{}'); } catch (e) { p = {}; } p = Object.assign({}, PREF_DEF, p); if (v) { p = Object.assign(p, v); try { localStorage.setItem('al_aprefs', JSON.stringify(p)); } catch (e) {} applyPrefs(p); } return p; }
	function applyPrefs(p) {
		var r = document.documentElement, dark = p.theme === 'dark' || (p.theme === 'auto' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
		r.setAttribute('data-theme', dark ? 'dark' : 'light'); r.style.setProperty('--accent', p.accent); r.style.setProperty('--link', p.accent);
		r.classList.toggle('no-motion', p.motion === 'off'); r.classList.toggle('acc-custom', p.accent !== PREF_DEF.accent); r.classList.toggle('dense', !!p.dense);
	}
	applyPrefs(prefs());
	if (window.matchMedia) try { matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () { applyPrefs(prefs()); }); } catch (e) {}

	/* ---------- экраны ---------- */
	var S = {};
	S[''] = function () {
		var d = B.dialogs || {}, a = B.aiStatus || {};
		var v = shell('', 'Обзор', 'Здравствуйте, ' + B.me.name.split(' ')[0] + ' · ' + B.me.roleName, '<div class="kpis">' +
			(B.ai ? '<div class="kpi">' + ic('chat') + '<b>' + (d.today || 0) + '</b><span>вопросов ИИ сегодня</span></div><div class="kpi">' + ic('chart') + '<b>' + (d.week || 0) + '</b><span>за 7 дней</span></div>' : '') +
			'<div class="kpi">' + ic('user') + '<b>' + B.users.total + '</b><span>пользователей · +' + B.users.week + ' за неделю</span></div><div class="kpi">' + ic('book') + '<b>' + B.laws.acts + '</b><span>актов · ' + B.laws.articles + ' статей</span></div></div>' +
			(B.people ? '<div class="sec"><h2>Пользователи без команды</h2><div class="card ppl"><div class="ppl__top"><div><b>' + B.people.total + '</b><span>человек на сайте</span></div><div><b>+' + B.people.week + '</b><span>за 7 дней</span></div><div><b>' + B.people.staff + '</b><span>команда (не считается)</span></div></div>' + pplChart(B.people.days) + '<div class="ppl__leg"><span><i class="ln"></i>всего</span><span><i class="br"></i>новые за день</span></div></div></div>' : '') +
			(B.caps.stats && B.ai ? '<div class="sec"><h2>Вопросы ИИ за 30 дней</h2><div class="card"><div class="chart" id="ch"></div></div></div>' : '') +
			'<div class="sec"><h2>Требует внимания</h2><div class="group">' +
			(B.caps.reset ? row('#/resets', 'Запросы на новый пароль', 'Люди, которые забыли пароль', '<span class="badge ' + (B.resets ? 'bad' : '') + '">' + (B.resets || 0) + '</span>', 'key') : '') + (B.ai && B.caps.moderate ? row('#/dialogs?f=todo', 'Плохие оценки без проверки', 'Ответы, которые пользователи отметили как неудачные', '<span class="badge ' + (d.todo ? 'bad' : '') + '">' + (d.todo || 0) + '</span>', 'alert') : '') +
			(B.ai && B.caps.ai ? row('#/ai', 'ИИ', a.lastError ? 'Есть ошибка — откройте и нажмите «Проверить ИИ»' : (a.hasKey ? 'Работает' + (a.model ? ' · ' + a.model : '') : 'Нет API‑ключа'), a.lastError ? '<span class="badge warn">ошибка</span>' : (a.hasKey ? '<span class="badge ok">вкл</span>' : '<span class="badge warn">нет ключа</span>'), 'sparkle') : '') +
			(B.caps.content ? row('#/blog', 'Блог и новости', B.blog + ' записей', null, 'news') : '') +
			(B.caps.content ? row('#/laws', 'Ссылки на adilet.zan.kz', B.links ? 'Проверено ' + date(B.links.ts) : 'Ещё не проверялись', B.links ? '<span class="badge ' + (B.links.bad ? 'warn' : 'ok') + '">' + (B.links.total - B.links.bad) + '/' + B.links.total + '</span>' : '', 'book') : '') +
			'</div></div>' + (B.ai && B.caps.moderate ? '<div class="sec"><h2>Качество ответов</h2><div class="group">' + row('#/dialogs?f=bad', 'Оценки пользователей', 'Полезно · бесполезно · отмечено ошибок', '<span class="badge ok">' + (d.up || 0) + '</span> <span class="badge bad">' + (d.down || 0) + '</span> <span class="badge warn">' + (d.errors || 0) + '</span>', 'check') + '</div></div>' : ''));
		if (B.caps.stats && B.ai) api('stats?days=30').then(function (j) { var mx = Math.max.apply(null, j.days.map(function (x) { return x.n; }).concat([1])); document.getElementById('ch').innerHTML = j.days.map(function (x) { return '<i style="height:' + Math.max(2, x.n / mx * 100) + '%" title="' + x.d.slice(5) + ': ' + x.n + '"></i>'; }).join(''); });
	};
	/* рост пользователей: линия — всего, столбики — новые за день (30 дней) */
	function pplChart(days) {
		if (!days || !days.length) return '';
		var W = 360, H = 170, P = 22, n = days.length, cMax = Math.max.apply(null, days.map(function (x) { return x.c; }).concat([1])), cMin = Math.min.apply(null, days.map(function (x) { return x.c; })), nMax = Math.max.apply(null, days.map(function (x) { return x.n; }).concat([1]));
		var lo = Math.max(0, cMin - Math.ceil((cMax - cMin) * 0.15 + 1)), sx = function (i) { return P + i * (W - 2 * P) / (n - 1); }, sy = function (v) { return H - P - (v - lo) / Math.max(1, cMax - lo) * (H - 2 * P); }, bw = (W - 2 * P) / n * 0.6;
		var bars = days.map(function (x, i) { var h = x.n / nMax * (H - 2 * P) * 0.45; return x.n ? '<rect x="' + (sx(i) - bw / 2).toFixed(1) + '" y="' + (H - P - h).toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + h.toFixed(1) + '" rx="2"><title>' + x.d.slice(5) + ': +' + x.n + '</title></rect>' : ''; }).join('');
		var line = days.map(function (x, i) { return (i ? 'L' : 'M') + sx(i).toFixed(1) + ' ' + sy(x.c).toFixed(1); }).join(' ');
		var last = days[n - 1];
		return '<svg class="ppl__ch" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Рост пользователей за 30 дней"><line x1="' + P + '" x2="' + (W - P) + '" y1="' + (H - P) + '" y2="' + (H - P) + '" class="ax"/><g class="br">' + bars + '</g><path d="' + line + ' L' + sx(n - 1).toFixed(1) + ' ' + (H - P) + ' L' + P + ' ' + (H - P) + ' Z" class="ar"/><path d="' + line + '" class="ln"/><circle cx="' + sx(n - 1).toFixed(1) + '" cy="' + sy(last.c).toFixed(1) + '" r="4.5" class="dt"/>' +
			'<text x="' + P + '" y="' + (H - 6) + '" class="tx">' + days[0].d.slice(5).split('-').reverse().join('.') + '</text><text x="' + (W - P) + '" y="' + (H - 6) + '" class="tx" text-anchor="end">' + last.d.slice(5).split('-').reverse().join('.') + '</text><text x="' + (sx(n - 1) - 8).toFixed(1) + '" y="' + (sy(last.c) - 10).toFixed(1) + '" class="tv" text-anchor="end">' + last.c + '</text></svg>';
	}
	/* ---------- мой профиль ---------- */
	S.me = function () {
		var v = shell('me', 'Мой профиль', 'Личные данные, безопасность и вид приложения', '<div class="empty">Загрузка…</div>');
		var M = null, P = prefs();
		var ACC = [['#1D5BD8', 'Синий'], ['#0A2A66', 'Тёмно‑синий'], ['#C9973F', 'Золото'], ['#16A34A', 'Зелёный'], ['#7C3AED', 'Фиолетовый'], ['#E5484D', 'Красный'], ['#0EA5E9', 'Голубой']];
		function stat(n, l) { return '<div class="me-st"><b data-count="' + n + '">0</b><span>' + esc(l) + '</span></div>'; }
		function draw() {
			v.innerHTML = '<section class="me-hero"><div class="me-hero__bg"></div><label class="me-ava" title="Сменить фото">' + (M.avatar ? '<img src="' + esc(M.avatar) + '" alt="">' : '<span>' + initials(M.name) + '</span>') + '<i>' + ic('img', 16) + '</i><input type="file" accept="image/*" id="me-f" hidden></label>' +
				'<div class="me-hero__t"><h2>' + esc(M.name) + '</h2><p>' + (M.nick ? '@' + esc(M.nick) + ' · ' : '') + esc(M.role) + '</p><p class="me-hero__s">' + esc(M.email) + ' · в команде с ' + esc(date(M.since)) + '</p></div></section>' +
				'<div class="me-stats">' + stat(M.acts, 'действий за 30 дней') + stat(M.cm.posts, 'записей в ленте') + stat(M.cm.replies, 'ответов') + stat(M.cm.likes, 'лайков получено') + stat(M.cm.followers, 'подписчиков') + '</div>' +
				'<div class="me-grid"><div class="sec"><h2>Личные данные</h2><div class="card form"><label class="field"><span>Имя (видно на сайте)</span><input id="me-n" value="' + esc(M.name) + '"></label><label class="field"><span>Ник</span><input id="me-k" value="' + esc(M.nick) + '" placeholder="alashlaw"></label><label class="field"><span>О себе (до 300 знаков)</span><textarea id="me-b" maxlength="300" style="min-height:80px">' + esc(M.bio) + '</textarea></label><div class="btns" style="margin:0"><button class="btn" id="me-s">Сохранить</button>' + (M.avatar ? '<button class="btn btn--line" id="me-ar">Убрать фото</button>' : '') + '</div></div></div>' +
				'<div class="sec"><h2>Безопасность</h2><div class="card form"><label class="field"><span>Текущий пароль</span><input type="password" id="me-o" autocomplete="current-password"></label><label class="field"><span>Новый пароль</span><input type="password" id="me-p" autocomplete="new-password" placeholder="от 8 символов, буквы и цифры"></label><div class="me-pw"><i id="me-pw"></i></div><div class="btns" style="margin:0"><button class="btn btn--line" id="me-pc">Сменить пароль</button></div></div>' +
				'<div class="group" style="margin-top:12px"><div class="row"><span class="ic" style="--tint:#0EA5E9">' + ic('globe', 18) + '</span><span class="row__main"><span class="row__t">Активные входы</span><span class="row__s">' + M.sessions + ' ' + (M.sessions === 1 ? 'устройство' : 'устройства') + '</span></span><button class="btn btn--line btn--sm" id="me-lo"' + (M.sessions > 1 ? '' : ' disabled') + '>Выйти на других</button></div></div></div></div>' +
				'<div class="sec"><h2>Вид приложения</h2><p class="hint">Сохраняется на этом устройстве.</p><div class="card form"><div class="field"><span>Тема</span>' + seg([['auto', 'Как в системе'], ['light', 'Светлая'], ['dark', 'Тёмная']], P.theme, 'data-th') + '</div>' +
				'<div class="field"><span>Цвет акцента</span><div class="me-acc">' + ACC.map(function (a) { return '<button type="button" data-ac="' + a[0] + '" title="' + a[1] + '" class="' + (P.accent === a[0] ? 'on' : '') + '" style="--c:' + a[0] + '"></button>'; }).join('') + '</div></div>' +
				'<div class="field field--row"><span>Анимации</span>' + sw('me-mo', P.motion !== 'off') + '</div><div class="field field--row"><span>Компактные списки</span>' + sw('me-de', !!P.dense) + '</div>' +
				'<label class="field"><span>Открывать при запуске</span><select id="me-st">' + [['', 'Обзор']].concat(nav().filter(function (x) { return x[0] && x[0] !== 'more'; }).map(function (x) { return [x[0], x[1]]; })).map(function (o) { return '<option value="' + o[0] + '"' + (P.start === o[0] ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select></label></div></div>';
			v.querySelectorAll('[data-count]').forEach(function (b, i) { var n = +b.getAttribute('data-count'); if (P.motion === 'off' || !n) { b.textContent = n; return; } var t0 = 0; function step(t) { if (!t0) t0 = t; var k = Math.min(1, (t - t0) / (700 + i * 120)); b.textContent = Math.round(n * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); } requestAnimationFrame(step); });
		}
		api('me').then(function (j) { M = j; draw(); }).catch(function (x) { v.innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		function save(extra) { return api('me', Object.assign({ act: 'profile', name: v.querySelector('#me-n').value, nick: v.querySelector('#me-k').value, bio: v.querySelector('#me-b').value, avatar: M.avatar }, extra || {})).then(function (j) { M = j; B.me.name = j.name; B.me.avatar = j.avatar; S.me(); toast('Сохранено'); }).catch(function (x) { toast(x.message); }); }
		v.addEventListener('change', function (e) {
			if (e.target.id === 'me-f' && e.target.files[0]) { toast('Загрузка…'); shrinkImg(e.target.files[0], 512, 300000).then(function (d) { return api('upload', { image: d, avatar: 1 }); }).then(function (j) { return save({ avatar: j.url }); }).catch(function (x) { toast(x.message); }); }
			if (e.target.id === 'me-mo') { P = prefs({ motion: e.target.checked ? 'on' : 'off' }); }
			if (e.target.id === 'me-de') { P = prefs({ dense: e.target.checked ? 1 : 0 }); }
			if (e.target.id === 'me-st') { P = prefs({ start: e.target.value }); toast('Сохранено'); }
		});
		v.addEventListener('input', function (e) {
			if (e.target.id !== 'me-p') return; var p = e.target.value, sc = (p.length >= 8 ? 1 : 0) + (p.length >= 12 ? 1 : 0) + (/\d/.test(p) && /\D/.test(p) ? 1 : 0) + (/[^0-9A-Za-zА-Яа-яЁёӘәҒғҚқҢңӨөҰұҮүҺһІі]/.test(p) ? 1 : 0);
			var bar = v.querySelector('#me-pw'); bar.style.width = (p ? 16 + sc * 21 : 0) + '%'; bar.className = p ? 'w' + Math.max(1, sc) : '';
		});
		v.addEventListener('click', function (e) {
			var b = e.target.closest('button'); if (!b) return;
			if (b.id === 'me-s') save();
			if (b.id === 'me-ar') save({ avatar: '' });
			if (b.id === 'me-pc') { b.disabled = true; api('me', { act: 'password', old: v.querySelector('#me-o').value, 'new': v.querySelector('#me-p').value }).then(function (j) { if (j.nonce) NONCE = j.nonce; b.disabled = false; v.querySelector('#me-o').value = v.querySelector('#me-p').value = ''; toast('Пароль изменён. На других устройствах нужно войти заново'); api('me').then(function (m) { M = m; draw(); }); }).catch(function (x) { b.disabled = false; toast(x.message); }); }
			if (b.id === 'me-lo') { if (!confirm('Выйти из аккаунта на всех других устройствах?')) return; api('me', { act: 'logout_others' }).then(function (j) { M = j; draw(); toast('Готово — вход остался только здесь'); }).catch(function (x) { toast(x.message); }); }
			var th = b.getAttribute('data-th'); if (th) { P = prefs({ theme: th }); v.querySelectorAll('[data-th]').forEach(function (x) { x.classList.toggle('on', x === b); }); }
			var ac = b.getAttribute('data-ac'); if (ac) { P = prefs({ accent: ac }); v.querySelectorAll('[data-ac]').forEach(function (x) { x.classList.toggle('on', x === b); }); }
		});
	};
	S.more = function () {
		shell('more', 'Ещё', '', '<div class="sec"><div class="group">' + nav().slice(3).map(function (x) { return row('#/' + x[0], x[1], '', null, x[2]); }).join('') + row(B.site, 'Открыть сайт', B.site, null, 'ext') + '</div></div><div class="sec"><div class="group"><a class="row" href="#/me">' + meAva(B.me, 'ava') + '<span class="row__main"><span class="row__t">' + esc(B.me.name) + '</span><span class="row__s">' + esc(B.me.email + ' · ' + B.me.roleName) + '</span></span><span class="chev">' + ic('chev', 18) + '</span></a><button class="row" data-out2><span class="ic" style="--tint:#DC2626">' + ic('out', 18) + '</span><span class="row__main"><span class="row__t" style="color:var(--bad)">Выйти</span></span></button></div></div>');
		app.querySelector('[data-out2]').addEventListener('click', logout);
	};

	S.dialogs = function (q) {
		var f = q.f || 'all', page = 1, rows = [];
		var v = shell('dialogs', 'Диалоги ИИ', 'Вопросы посетителей и ответы. Отмечайте «Верно / Ошибка» — так ошибки регистрируются и исправляются.', seg([['all', 'Все'], ['todo', 'Не проверены'], ['bad', 'Плохие оценки'], ['ok', 'Верно'], ['test', 'Тесты']], f, 'data-f') + '<div class="sec"><div class="group" id="dl"><div class="empty">Загрузка…</div></div><div class="more" id="dm"></div></div>');
		v.querySelector('.seg').addEventListener('click', function (e) { var b = e.target.closest('[data-f]'); if (b) location.hash = '#/dialogs?f=' + b.getAttribute('data-f'); });
		function mark(r) { return (r.rating > 0 ? '<span class="badge ok">' + ic('check', 13) + '</span>' : r.rating < 0 ? '<span class="badge bad">' + ic('alert', 13) + '</span>' : '') + (r.review === 'ok' ? ' <span class="badge ok">верно</span>' : r.review === 'error' ? ' <span class="badge bad">ошибка</span>' : ''); }
		function load() {
			api('dialogs?f=' + f + '&page=' + page).then(function (j) {
				rows = rows.concat(j.rows);
				document.getElementById('dl').innerHTML = rows.length ? rows.map(function (r, i) { return '<button class="row" data-i="' + i + '"><span class="ic" style="--tint:' + (r.mode === 'cyber' ? '#6E4BD8' : '#1D5BD8') + '">' + ic(r.mode === 'cyber' ? 'shieldlock' : 'scale', 18) + '</span><span class="row__main"><span class="row__t">' + esc(r.q) + '</span><span class="row__s">' + esc(date(r.ts) + ' · ' + (r.mode === 'cyber' ? 'Кибер' : 'Право') + ' · ' + r.lang) + '</span></span><span class="row__v">' + mark(r) + '</span><span class="chev">' + ic('chev', 18) + '</span></button>'; }).join('') : '<div class="empty">Пусто</div>';
				document.getElementById('dm').innerHTML = rows.length < j.total ? '<button class="btn btn--line btn--sm">Показать ещё</button>' : '';
			}).catch(function (x) { document.getElementById('dl').innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		}
		v.addEventListener('click', function (e) {
			if (e.target.closest('#dm button')) { page++; load(); return; }
			var b = e.target.closest('[data-i]'); if (!b) return;
			var r = rows[+b.getAttribute('data-i')];
			sheet('Диалог', '<div class="group"><div class="qa"><b>Вопрос</b><div class="pre">' + esc(r.q) + '</div></div><div class="qa"><b>Ответ · ' + esc(r.model) + '</b><div class="pre">' + esc(r.reply) + '</div>' + ((r.sources || []).length ? '<div class="btns">' + r.sources.map(function (s) { return '<a class="btn btn--line btn--sm" target="_blank" rel="noopener" href="' + esc(s.url) + '">' + ic('ext', 14) + esc((s.title || s.url).slice(0, 40)) + '</a>'; }).join('') + '</div>' : '') + '</div></div>' +
				'<div class="sec"><h2>Проверка</h2><div class="card form"><label class="field"><span>Оценка</span><select id="rv"><option value="">Не проверено</option><option value="ok"' + (r.review === 'ok' ? ' selected' : '') + '>Верно</option><option value="error"' + (r.review === 'error' ? ' selected' : '') + '>Ошибка</option></select></label><label class="field"><span>Исправление / комментарий</span><textarea id="nt" placeholder="Что не так и как правильно (со ссылкой на статью)">' + esc(r.note || '') + '</textarea></label></div><div class="btns"><button class="btn" id="sv">Сохранить</button>' + (B.caps.ai ? '<button class="btn btn--line" id="teach">' + ic('book', 16) + 'Научить ИИ</button>' : '') + '</div><p class="hint">«Научить ИИ» сохранит вопрос и ответ как образец: если вы написали исправление выше — оно станет правильным ответом, иначе — текущий ответ ИИ.</p></div>', function (box, close) {
				var tb = box.querySelector('#teach'); if (tb) tb.addEventListener('click', function () { var nt = box.querySelector('#nt').value.trim(); tb.disabled = true; kbAdd({ type: 'qa', title: r.q.slice(0, 80), q: r.q, text: nt || r.reply, mode: r.mode === 'cyber' ? 'cyber' : 'law', on: true }).then(function () { toast('Добавлено в «Обучение ИИ»'); tb.textContent = 'Добавлено'; }).catch(function (x) { tb.disabled = false; toast(x.message); }); });
				box.querySelector('#sv').addEventListener('click', function () { var rv = box.querySelector('#rv').value, nt = box.querySelector('#nt').value; api('review', { id: r.id, review: rv, note: nt }).then(function () { toast('Сохранено'); close(); rows = []; page = 1; load(); }); });
			});
		});
		load();
	};

	S.laws = function () {
		var v = shell('laws', 'Законы', 'Каталог, официальные тексты для ИИ и проверка ссылок',
			'<div class="sec"><h2>Официальные тексты с adilet.zan.kz</h2><div class="group"><div class="row"><span class="ic" style="--tint:#0A2A66">' + ic('book', 18) + '</span><span class="row__main"><span class="row__t">Все законы загружаются автоматически</span><span class="row__s wrap2">Сервер сайта сам, в фоне, скачивает действующие тексты (қазақша и по‑русски) и делит их на статьи — по одному документу, пока у каждого закона не будет полного текста. Если adilet не ответил, повторит позже.</span><div class="progress" id="ap"><i></i></div><span class="row__s wrap2" id="apt">…</span></span><button class="btn btn--sm" id="aa">Запустить заново</button></div><div id="apf"></div></div></div>' +
			'<div class="sec"><h2>Импорт вручную</h2><div class="card form"><label class="field"><span>Закон</span><select id="lw"></select></label><label class="field"><span>Язык текста</span><select id="lg"><option value="ru">Русский</option><option value="kz">Қазақша</option></select></label><label class="field"><span>Ссылка на документ (необязательно)</span><input id="lu" placeholder="https://adilet.zan.kz/rus/docs/…"></label><label class="field"><span>Текст закона (действующая редакция с adilet.zan.kz)</span><textarea id="lt" placeholder="Статья 1. …"></textarea></label></div><p class="hint">Текст делится на статьи по «Статья N.» / «N-бап.». Повторный импорт заменяет прежний.</p><div class="btns"><button class="btn" id="im">Импортировать</button></div></div>' +
			'<div class="sec"><h2>Ссылки на adilet.zan.kz</h2><div class="group" id="lk"><div class="empty">…</div></div><div class="btns"><button class="btn btn--line" id="ck">Проверить сейчас</button></div><p class="hint">Автоматически — раз в неделю. Ищется отметка «утратил силу».</p></div>' +
			'<div class="sec"><h2>Каталог</h2><div class="group" id="ll"><div class="empty">…</div></div></div>');
		var laws = [], autoT = 0;
		/* ход фоновой загрузки с adilet (обновляется каждые 15 секунд, пока открыт экран) */
		function auto(j) {
			var bar = document.getElementById('ap'), txt = document.getElementById('apt'), fl = document.getElementById('apf'); if (!bar) return;
			bar.firstChild.style.width = (j.total ? Math.round(j.have / j.total * 100) : 0) + '%';
			txt.textContent = 'Загружено ' + j.have + ' из ' + j.total + ' (закон × язык)' + (j.left ? ' · осталось ' + j.left + (j.running ? ' · идёт загрузка' : ' · ждёт запуска') : '') + (j.done && !j.left ? ' · готово ' + j.done : '');
			fl.innerHTML = (j.fails || []).length ? '<div class="row"><span class="row__main"><span class="row__t">Не загрузилось: ' + j.fails.length + '</span><span class="row__s wrap2">' + j.fails.slice(0, 12).map(function (f) { return esc(f.key) + ' — ' + esc(f.error) + ' (попыток: ' + f.tries + ')'; }).join('<br>') + '</span></span></div>' : '';
			clearTimeout(autoT); if (j.left && document.body.contains(bar)) autoT = setTimeout(function () { api('adilet/auto').then(auto).catch(function () {}); }, 15000);
		}
		api('adilet/auto').then(auto).catch(function () {});
		function draw() {
			api('laws').then(function (j) {
				laws = j.laws;
				document.getElementById('lw').innerHTML = laws.map(function (l) { return '<option value="' + esc(l.id) + '">' + esc(l.ru.slice(0, 90)) + '</option>'; }).join('');
				document.getElementById('ll').innerHTML = laws.map(function (l) { var im = l.imported || {}, tags = Object.keys(im).map(function (k) { return '<span class="badge ok">' + k + ' ' + im[k].n + '</span>'; }).join(' ') + (l.doc ? ' <button class="btn btn--line btn--sm" data-ad="' + esc(l.id) + '" data-lg="kz">adilet қаз</button><button class="btn btn--line btn--sm" data-ad="' + esc(l.id) + '" data-lg="ru">adilet рус</button>' : ''); return '<div class="row"><span class="row__main"><span class="row__t">' + esc(l.ru) + '</span><span class="row__s">' + esc(l.kz) + '</span></span><span class="row__v">' + l.articles + ' ст. ' + tags + ' <button class="btn btn--sm" data-ed="' + esc(l.id) + '">' + ic('pen', 14) + 'Тексты</button> ' + (Object.keys(im).length ? '<button class="btn btn--danger btn--sm" data-del="' + esc(l.id) + '" data-lg="' + Object.keys(im)[0] + '">Удалить ' + Object.keys(im)[0] + '</button>' : '') + ' <a class="lnk" href="' + esc(l.url) + '" target="_blank" rel="noopener">' + ic('ext', 16) + '</a></span></div>'; }).join('');
			});
			api('links').then(function (j) { document.getElementById('lk').innerHTML = j.rows && j.rows.length ? '<div class="row"><span class="row__main"><span class="row__t">Последняя проверка</span><span class="row__s">' + esc(date(j.ts)) + '</span></span></div>' + j.rows.map(function (r) { return '<a class="row" href="' + esc(r.url) + '" target="_blank" rel="noopener"><span class="row__main"><span class="row__t">' + esc(r.id) + '</span><span class="row__s">' + esc(r.url) + '</span></span><span class="badge ' + (r.status === 'ok' ? 'ok' : 'warn') + '">' + esc(r.status) + ' ' + (r.code || '') + '</span></a>'; }).join('') : '<div class="empty">Ещё не проверялись</div>'; });
		}
		v.addEventListener('click', function (e) {
			var tg = e.target.closest('button'); if (!tg) return;
			if (tg.id === 'im') { var t = document.getElementById('lt').value; if (!t.trim()) { toast('Вставьте текст'); return; } tg.disabled = true; api('import', { law: document.getElementById('lw').value, lang: document.getElementById('lg').value, url: document.getElementById('lu').value, text: t }).then(function (j) { toast(j.n ? 'Импортировано статей: ' + j.n : 'Статьи не найдены — нужен формат «Статья N.»'); if (j.n) document.getElementById('lt').value = ''; draw(); }).finally(function () { tg.disabled = false; }); }
			if (tg.id === 'ck') { tg.disabled = true; tg.textContent = 'Проверяю…'; api('links', {}).then(function () { toast('Готово'); draw(); }).finally(function () { tg.disabled = false; tg.textContent = 'Проверить сейчас'; }); }
			if (tg.hasAttribute('data-ad')) { tg.disabled = true; tg.textContent = '…'; api('adilet', { law: tg.getAttribute('data-ad'), lang: tg.getAttribute('data-lg') }).then(function (j) { toast(j.ok ? 'Загружено статей: ' + j.n : j.error); draw(); }).catch(function (x) { toast(x.message); draw(); }); return; }
			if (tg.id === 'aa') { tg.disabled = true; api('adilet/auto', {}).then(function (j) { toast('Загрузка запущена на сервере'); auto(j); }).catch(function (x) { toast(x.message); }).then(function () { tg.disabled = false; }); return; }
			if (tg.id === 'aa-old') {
				var jobs = []; laws.forEach(function (l) { if (l.doc) { jobs.push([l.id, 'ru']); jobs.push([l.id, 'kz']); } });
				var bar = document.getElementById('ap'), txt = document.getElementById('apt'), i = 0, ok = 0, fail = 0; bar.hidden = false; tg.disabled = true;
				(function next() { if (i >= jobs.length) { txt.textContent = 'Готово: ' + ok + ' загружено, ' + fail + ' с ошибкой'; tg.disabled = false; draw(); return; } var jb = jobs[i++]; txt.textContent = i + ' / ' + jobs.length + ' · ' + jb[0] + ' · ' + jb[1]; bar.firstChild.style.width = Math.round(i / jobs.length * 100) + '%'; api('adilet', { law: jb[0], lang: jb[1] }).then(function (j) { if (j.ok) ok++; else fail++; }).catch(function () { fail++; }).then(next); })();
				return;
			}
			if (tg.hasAttribute('data-ed')) { editTexts(laws.filter(function (l) { return l.id === tg.getAttribute('data-ed'); })[0]); return; }
			if (tg.hasAttribute('data-del') && confirm('Удалить импортированный текст?')) api('articles/delete', { law: tg.getAttribute('data-del'), lang: tg.getAttribute('data-lg') }).then(function () { toast('Удалено'); draw(); });
		});
		draw();
		/* полный текст закона хранится у нас: здесь его можно поправить, добавить или удалить статью */
		function editTexts(l) {
			var lg = 'kz';
			sheet(l.ru, '<p class="hint">Эти тексты показываются на странице закона на сайте и используются ИИ. Правки сохраняются только у нас.</p><div class="toolbar">' + seg([['kz', 'Қазақша'], ['ru', 'Русский']], lg, 'data-lg2') + '</div><div id="arts-ed"><div class="empty">Загрузка…</div></div><div class="btns"><button class="btn btn--line" id="art-add">' + ic('plus', 16) + 'Добавить статью</button>' + (l.doc ? '<button class="btn btn--line" id="art-adilet">Загрузить заново с adilet</button>' : '') + '</div>', function (box) {
				function load() {
					var el = box.querySelector('#arts-ed'); el.innerHTML = '<div class="empty">Загрузка…</div>';
					api('articles?law=' + encodeURIComponent(l.id) + '&lang=' + lg).then(function (j) { el.innerHTML = j.rows.length ? j.rows.map(form).join('') : '<div class="empty">Текста на этом языке ещё нет. Нажмите «Загрузить заново с adilet» или добавьте статью вручную.</div>'; });
				}
				function form(a) { a = a || { id: 0, num: '', title: '', body: '' }; return '<div class="card form art-ed" data-aid="' + a.id + '" style="margin-bottom:10px"><div class="grid2"><label class="field"><span>Номер статьи</span><input data-f="num" value="' + esc(a.num) + '"></label><label class="field"><span>Заголовок</span><input data-f="title" value="' + esc(a.title) + '"></label></div><label class="field"><span>Текст</span><textarea data-f="body" style="min-height:140px">' + esc(a.body) + '</textarea></label><div class="btns" style="margin:0"><button class="btn btn--sm" data-as>Сохранить</button>' + (a.id ? '<button class="btn btn--danger btn--sm" data-ad2>' + ic('trash', 14) + 'Удалить</button>' : '') + '</div></div>'; }
				function val(c, f) { return c.querySelector('[data-f="' + f + '"]').value; }
				box.addEventListener('click', function (e) {
					var b = e.target.closest('button'); if (!b) return;
					if (b.hasAttribute('data-lg2')) { lg = b.getAttribute('data-lg2'); box.querySelectorAll('[data-lg2]').forEach(function (x) { x.classList.toggle('on', x === b); }); load(); }
					if (b.id === 'art-add') { var el = box.querySelector('#arts-ed'); if (el.querySelector('.empty')) el.innerHTML = ''; el.insertAdjacentHTML('afterbegin', form()); }
					if (b.id === 'art-adilet') { b.disabled = true; b.textContent = 'Загружаю…'; api('adilet', { law: l.id, lang: lg }).then(function (j) { toast(j.ok ? 'Загружено статей: ' + j.n : j.error); load(); }).catch(function (x) { toast(x.message); }).then(function () { b.disabled = false; b.textContent = 'Загрузить заново с adilet'; }); }
					var c = b.closest('.art-ed'); if (!c) return;
					if (b.hasAttribute('data-as')) api('articles/save', { id: +c.getAttribute('data-aid'), law: l.id, lang: lg, num: val(c, 'num'), title: val(c, 'title'), body: val(c, 'body') }).then(function (j) { c.setAttribute('data-aid', j.id); toast('Сохранено'); }).catch(function (x) { toast(x.message); });
					if (b.hasAttribute('data-ad2') && confirm('Удалить статью?')) api('articles/save', { id: +c.getAttribute('data-aid'), law: l.id, lang: lg, num: val(c, 'num') || '-', title: '', body: val(c, 'body') || '-', delete: true }).then(function () { c.remove(); toast('Удалено'); });
				});
				load();
			});
		}
	};

	/* ---------- блог и новости ---------- */
	/* Картинка уменьшается в браузере до нужного размера и сжимается в JPEG не больше ~700 КБ:
	   хостинг не принимает большие запросы (ошибка HTTP 413 «слишком большой файл»).
	   PNG остаётся PNG только для маленьких картинок (логотип, аватар) — ради прозрачности. */
	function shrinkImg(file, max, limit) {
		limit = limit || 700000;
		return new Promise(function (ok, no) {
			if (!/^image\//.test(file.type || 'image/')) { no(new Error('Это не картинка')); return; }
			var img = new Image(), u = URL.createObjectURL(file);
			img.onload = function () {
				URL.revokeObjectURL(u);
				var png = /png|webp|gif/.test(file.type) && max <= 600, size = max, q = .86, d = '';
				for (var i = 0; i < 8; i++) {
					var k = Math.min(1, size / Math.max(img.width, img.height)), c = document.createElement('canvas'); c.width = Math.max(1, Math.round(img.width * k)); c.height = Math.max(1, Math.round(img.height * k));
					var x = c.getContext('2d'); if (!png) { x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); } x.drawImage(img, 0, 0, c.width, c.height);
					d = png ? c.toDataURL('image/png') : c.toDataURL('image/jpeg', q);
					if (d.length <= limit * 1.37) break;
					if (png) png = false; else if (q > .62) q -= .1; else size = Math.round(size * .8);
				}
				ok(d);
			};
			img.onerror = function () { URL.revokeObjectURL(u); no(new Error('Не удалось открыть картинку (формат HEIC? — сохраните фото как JPEG)')); };
			img.src = u;
		});
	}
	function upload(file, max) {
		toast('Загрузка…');
		return shrinkImg(file, max || 1600).then(function (d) { return api('upload', { image: d }); }).catch(function (e) {
			if (e && e.status === 413) return shrinkImg(file, 1000, 250000).then(function (d) { return api('upload', { image: d }); }).catch(function (e2) { throw e2 && e2.status === 413 ? new Error('Хостинг не принимает файлы даже 250 КБ (HTTP 413). Попросите хостинг увеличить лимит загрузки (client_max_body_size / LimitRequestBody).') : e2; });
			throw e;
		});
	}
	var RUB = [['news', 'Новости'], ['project', 'О проекте'], ['cyber', 'Кибербезопасность'], ['labour', 'Труд'], ['family', 'Семья'], ['tax', 'Налоги']];
	S.blog = function (q) {
		var posts = [], f = q.f || 'all';
		var v = shell('blog', 'Блог и новости', 'Записи с рубрикой «Новости» показываются на главной в блоке «Последние новости»', '<div class="card ainews" id="ain"><div class="ainews__h"><span class="ic" style="--tint:#C9973F">' + ic('spark', 20) + '</span><span class="row__main"><span class="row__t">ИИ‑статьи по новостям</span><span class="row__s wrap2" id="ain-s">Загрузка…</span></span></div></div>' + '<div class="toolbar">' + seg([['all', 'Все'], ['news', 'Новости'], ['posts', 'Статьи'], ['draft', 'Черновики']], f, 'data-f') + '</div><div class="cards" id="bl"><div class="empty">Загрузка…</div></div>', '<button class="btn" id="bn">' + ic('plus', 18) + 'Новая запись</button>');
		function draw() {
			var list = posts.filter(function (p) { return f === 'all' || (f === 'news' && p.tag === 'news') || (f === 'posts' && p.tag !== 'news') || (f === 'draft' && p.status === 'draft'); });
			document.getElementById('bl').innerHTML = list.length ? list.map(function (p) { var i = posts.indexOf(p); return '<button class="pcard" data-p="' + i + '"><span class="pcard__img">' + (p.cover ? '<img src="' + esc(asset(p.cover)) + '" alt="" loading="lazy">' : ic('img', 28)) + '</span><span class="pcard__b"><span class="pcard__m"><b>' + esc((RUB.filter(function (r) { return r[0] === p.tag; })[0] || ['', 'Статья'])[1]) + '</b>' + esc(date(p.date)) + (p.status === 'draft' ? ' · <em>черновик</em>' : '') + '</span><span class="pcard__t">' + esc(p.title_ru || p.title_kz) + '</span></span></button>'; }).join('') : '<div class="empty">Нет записей</div>';
		}
		api('blog').then(function (j) { posts = j.posts; draw(); });
		/* ИИ‑статьи: настройки, «Сгенерировать сейчас», реальные фото к статьям без фото */
		var AI = null, busy = false;
		function aiDraw() {
			var c = AI.cfg, box = document.getElementById('ain'), noPh = posts.filter(function (p) { return !p.cover || /^@img\/|\.svg$/i.test(p.cover); }).length;
			box.innerHTML = '<div class="ainews__h"><span class="ic" style="--tint:#C9973F">' + ic('spark', 20) + '</span><span class="row__main"><span class="row__t">ИИ‑статьи по новостям</span><span class="row__s wrap2">' + (AI.ready ? (c.on ? 'Включено · каждый день в ' + c.hour + ':05 · ' + c.per_day + ' статей' + (AI.today ? ' · сегодня готово ' + AI.today : '') + (AI.next ? ' · следующий запуск ' + esc(AI.next) : '') : 'Выключено — статьи пишутся только по кнопке') : 'Нет ключа ИИ — впишите его в разделе «ИИ»') + '</span></span>' + sw('ai-on', !!c.on) + '</div>' +
				'<p class="hint">Alash.ai читает ленты новостей, выбирает новости о законах и правах людей и пишет по каждой свою статью на двух языках: что произошло, что говорит закон (со ссылками на adilet), что делать. Внизу — ссылка на первоисточник. Обложка — настоящее фото из фотобанков интернета со свободной лицензией (Openverse: Flickr, Wikimedia и др.; Pexels — если указан ключ), с подписью автора. Статьи от ИИ стоит прочитать перед публикацией.</p>' +
				'<div class="grid2"><label class="field"><span>Статей в день</span><input type="number" min="1" max="10" id="ai-n" value="' + c.per_day + '"></label><label class="field"><span>Час запуска (время сайта)</span><input type="number" min="0" max="23" id="ai-h" value="' + c.hour + '"></label></div>' +
				'<label class="field"><span>Автор статей</span><input id="ai-a" value="' + esc(c.author) + '"></label>' +
				'<label class="field"><span>Ленты новостей (RSS), по одной в строке</span><textarea id="ai-f" style="min-height:84px">' + esc(c.feeds) + '</textarea></label>' +
				'<div class="field field--row"><span>Публиковать сразу (иначе — черновик на проверку)</span>' + sw('ai-p', !!c.publish) + '</div>' +
				'<div class="grid2"><label class="field"><span>Ключ Pexels (необязательно)' + (AI.pexels ? ' · сохранён, «-» — удалить' : '') + '</span><input id="ai-px" autocomplete="off" placeholder="' + (AI.pexels ? '••••••••' : 'pexels.com/api') + '"></label><label class="field"><span>Ключ Pixabay (необязательно)' + (AI.pixabay ? ' · сохранён, «-» — удалить' : '') + '</span><input id="ai-pb" autocomplete="off" placeholder="' + (AI.pixabay ? '••••••••' : 'pixabay.com/api/docs') + '"></label></div>' +
				(AI.error ? '<p class="hint" style="color:var(--bad)">Ленты: ' + esc(AI.error) + '</p>' : '') +
				'<div class="btns"><button class="btn btn--line btn--sm" id="ai-save">Сохранить</button><button class="btn btn--sm" id="ai-go"' + (AI.ready ? '' : ' disabled') + '>' + ic('spark', 16) + 'Сгенерировать сейчас</button><button class="btn btn--line btn--sm" id="ai-ph"' + (AI.ready && noPh ? '' : ' disabled') + '>' + ic('img', 16) + 'Реальные фото' + (noPh ? ' (' + noPh + ' без фото)' : '') + '</button></div><div class="ain-log" id="ai-log" hidden><div class="ai-scan__bar"><i style="width:0"></i></div><div class="ai-scan__log"></div></div>';
		}
		function aiLoad() { api('blog/ai').then(function (j) { AI = j; aiDraw(); }).catch(function (x) { document.getElementById('ain-s').textContent = x.message; }); }
		aiLoad();
		function aiCfg() { return { on: v.querySelector('#ai-on').checked ? 1 : 0, publish: v.querySelector('#ai-p').checked ? 1 : 0, per_day: +v.querySelector('#ai-n').value || 5, hour: +v.querySelector('#ai-h').value || 0, author: v.querySelector('#ai-a').value, feeds: v.querySelector('#ai-f').value, pexels: (v.querySelector('#ai-px') || {}).value || '', pixabay: (v.querySelector('#ai-pb') || {}).value || '' }; }
		function log(t, pct) { var l = v.querySelector('#ai-log'); l.hidden = false; if (pct != null) l.querySelector('i').style.width = pct + '%'; if (t) { var d = document.createElement('div'); d.textContent = t; l.querySelector('.ai-scan__log').prepend(d); } }
		v.querySelector('#ain').addEventListener('click', function (e) {
			var b = e.target.closest('button'); if (!b || busy) return;
			if (b.id === 'ai-save') { api('blog/ai', { act: 'save', cfg: aiCfg() }).then(function (j) { AI = j; aiDraw(); toast('Сохранено'); }).catch(function (x) { toast(x.message); }); }
			if (b.id === 'ai-go') {
				busy = true; b.disabled = true; var n = aiCfg().per_day, made = 0;
				api('blog/ai', { act: 'save', cfg: aiCfg() }).then(function () { log('Читаю ленты новостей и выбираю новости о праве…', 5); return api('blog/ai', { act: 'pick', n: n }); }).then(function (j) {
					var items = j.items || [];
					if (!items.length) { log(j.error ? 'Ленты недоступны: ' + j.error : 'Новых новостей о праве пока нет', 100); return; }
					log('Выбрано: ' + items.length + '. Пишу статьи (до минуты на каждую)…', 10);
					return items.reduce(function (pr, it, i) { return pr.then(function () { log('✍ ' + it.title); return api('blog/ai', { act: 'write', item: it }).then(function (r) { made++; posts = r.posts; draw(); log('✓ Готово: ' + it.title, 10 + 90 * (i + 1) / items.length); }).catch(function (x) { log('✕ ' + it.title + ' — ' + x.message, 10 + 90 * (i + 1) / items.length); }); }); }, Promise.resolve());
				}).then(function () { busy = false; toast(made ? 'Готово статей: ' + made + (aiCfg().publish ? '' : ' — они в «Черновиках»') : 'Статьи не созданы'); aiLoad(); }).catch(function (x) { busy = false; b.disabled = false; toast(x.message); });
			}
			if (b.id === 'ai-ph') {
				var list = posts.filter(function (p) { return !p.cover || /^@img\/|\.svg$/i.test(p.cover); });
				if (!confirm('Подобрать настоящие фото (Wikimedia Commons) для ' + list.length + ' статей без фото?')) return;
				busy = true; b.disabled = true; var ok = 0;
				list.reduce(function (pr, p, i) { return pr.then(function () { return api('blog/ai', { act: 'photo', id: p.id }).then(function (r) { ok++; posts = r.posts; draw(); log('✓ ' + (p.title_ru || p.title_kz), 100 * (i + 1) / list.length); }).catch(function (x) { log('✕ ' + (p.title_ru || p.title_kz) + ' — ' + x.message, 100 * (i + 1) / list.length); }); }); }, Promise.resolve())
					.then(function () { busy = false; toast('Фото поставлено: ' + ok); aiDraw(); });
			}
		});
		v.querySelector('.seg').addEventListener('click', function (e) { var b = e.target.closest('[data-f]'); if (!b) return; f = b.getAttribute('data-f'); v.querySelectorAll('.seg button').forEach(function (x) { x.classList.toggle('on', x === b); }); draw(); });
		app.querySelector('#bn').addEventListener('click', function () { edit({ date: new Date().toISOString().slice(0, 10), status: 'publish', tag: 'news' }); });
		v.addEventListener('click', function (e) { var b = e.target.closest('[data-p]'); if (b) edit(posts[+b.getAttribute('data-p')]); });
		function edit(p) {
			var fl = function (k, label, ta, h) { return '<label class="field"><span>' + label + '</span>' + (ta ? '<textarea data-k="' + k + '" style="min-height:' + (h || 160) + 'px">' + esc(p[k] || '') + '</textarea>' : '<input data-k="' + k + '" value="' + esc(p[k] || '') + '">') + '</label>'; };
			sheet(p.id ? 'Редактировать запись' : 'Новая запись',
				'<div class="cover" id="cv">' + (p.cover ? '<img src="' + esc(asset(p.cover)) + '" alt="">' : '<span>' + ic('img', 32) + 'Обложка — своя картинка</span>') + '</div><div class="btns"><label class="btn btn--line btn--sm">' + ic('img', 16) + 'Загрузить обложку<input type="file" accept="image/*" id="cf" hidden></label><button class="btn btn--line btn--sm" id="cr"' + (p.cover ? '' : ' hidden') + '>' + ic('trash', 16) + 'Убрать</button>' + (p.id ? '<button class="btn btn--line btn--sm" id="cw">' + ic('spark', 16) + (p.cover && !/^@img\//.test(p.cover) ? 'Другое фото (ИИ подберёт)' : 'Реальное фото (ИИ подберёт)') + '</button>' : '') + '</div>' +
				'<label class="field" style="margin-top:12px"><span>Подпись к фото обложки (автор, лицензия)</span><input data-k="credit" value="' + esc(p.credit || '') + '"></label><div class="card form"><label class="field"><span>Автор</span><input data-k="author" value="' + esc(p.author || 'Муратбаев Нуржан') + '"></label><div class="grid2"><label class="field"><span>Рубрика</span><select data-k="tag">' + RUB.map(function (o) { return '<option value="' + o[0] + '"' + (p.tag === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></label><label class="field"><span>Дата (своя)</span><input type="date" data-k="date" value="' + esc(p.date || '') + '"></label></div>' +
				fl('title_kz', 'Заголовок · қазақша') + fl('title_ru', 'Заголовок · по‑русски') + fl('excerpt_kz', 'Кратко · қазақша', 1, 60) + fl('excerpt_ru', 'Кратко · по‑русски', 1, 60) + fl('body_kz', 'Текст · қазақша (## подзаголовок, - список, **жирный**)', 1, 220) + fl('body_ru', 'Текст · по‑русски', 1, 220) +
				'<div class="btns"><label class="btn btn--line btn--sm">' + ic('img', 16) + 'Вставить фото в текст<input type="file" accept="image/*" id="bf" hidden></label></div><div class="field field--row"><span>Опубликовано (иначе — черновик)</span>' + sw('pub', p.status !== 'draft') + '</div></div>' +
				'<div class="btns"><button class="btn" id="ps">Сохранить</button>' + (p.id ? '<button class="btn btn--danger" id="pd">' + ic('trash', 16) + 'Удалить</button>' : '') + (p.id && p.status !== 'draft' ? '<a class="btn btn--line" target="_blank" rel="noopener" href="' + esc(B.site) + '#/blog/' + esc(p.slug) + '">' + ic('ext', 16) + 'На сайте</a>' : '') + '</div>', function (box, close) {
				var cover = p.cover || '';
				function setCover(u) { cover = u; box.querySelector('#cv').innerHTML = u ? '<img src="' + esc(asset(u)) + '" alt="">' : '<span>' + ic('img', 32) + 'Обложка — своя картинка</span>'; box.querySelector('#cr').hidden = !u; }
				box.querySelector('#cf').addEventListener('change', function (e) { var file = e.target.files[0]; if (!file) return; upload(file).then(function (j) { setCover(j.url); toast('Обложка загружена'); }).catch(function (x) { toast(x.message); }); });
				box.querySelector('#cr').addEventListener('click', function () { setCover(''); });
				var cw = box.querySelector('#cw'); if (cw) cw.addEventListener('click', function () { cw.disabled = true; toast(cover ? 'Ищу другое фото в интернете…' : 'Ищу фото в интернете…'); api('blog/ai', { act: 'photo', id: p.id }).then(function (j) { cw.disabled = false; posts = j.posts; draw(); setCover(j.photo.url); box.querySelector('[data-k="credit"]').value = j.photo.credit; cw.lastChild.textContent = 'Другое фото (ИИ подберёт)'; toast('Фото подобрано — не подходит? Нажмите ещё раз, прошлое больше не появится'); }).catch(function (x) { cw.disabled = false; toast(x.message); }); });
				var lastTa = box.querySelector('[data-k="body_ru"]'); box.querySelectorAll('textarea[data-k^="body"]').forEach(function (ta) { ta.addEventListener('focus', function () { lastTa = ta; }); });
				box.querySelector('#bf').addEventListener('change', function (e) { var file = e.target.files[0]; if (!file) return; upload(file).then(function (j) { var ta = lastTa, pos = ta.selectionStart || ta.value.length; ta.value = ta.value.slice(0, pos) + '\n\n![](' + j.url + ')\n\n' + ta.value.slice(pos); toast('Фото вставлено в текст'); e.target.value = ''; }).catch(function (x) { toast(x.message); }); });
				box.querySelector('#ps').addEventListener('click', function () {
					var d = { id: p.id || 0, slug: p.slug || '', cover: cover, status: box.querySelector('#pub').checked ? 'publish' : 'draft' };
					box.querySelectorAll('[data-k]').forEach(function (el) { d[el.getAttribute('data-k')] = el.value; });
					if (!d.title_kz && !d.title_ru) { toast('Нужен заголовок'); return; }
					if (!d.title_kz) d.title_kz = d.title_ru; if (!d.body_kz) d.body_kz = d.body_ru;
					api('blog', { post: d }).then(function (j) { posts = j.posts; draw(); toast('Сохранено'); close(); }).catch(function (x) { toast(x.message); });
				});
				var pd = box.querySelector('#pd'); if (pd) pd.addEventListener('click', function () { if (confirm('Удалить запись с сайта?')) api('blog/delete', { id: p.id }).then(function (j) { posts = j.posts; draw(); toast('Удалено'); close(); }); });
			});
		}
	};

	/* ---------- сайт: блоки главной, логотип, слайды ---------- */
	S.site = function () {
		var v = shell('site', 'Сайт', 'Блоки главной, контакты, логотип и слайды', '<div class="empty">Загрузка…</div>', '<button class="btn" id="ss">Сохранить</button>');
		var NAMES = { slides: ['Слайды наверху', 'Картинки с текстом и поиском'], groups: ['Отрасли права', '7 групп законов'], news: ['Последние новости', 'Записи блога с рубрикой «Новости»'], popular: ['Часто ищут', 'Популярные статьи законов'], cyber: ['Цифровая безопасность', 'Проверка сообщения через Alash.ai'], help: ['Помощь гражданам', 'eGov, e-Otinish, 102'], about: ['О проекте', 'Цель проекта'] };
		var ui, AU = null;
		api('site').then(function (j) {
			ui = j.ui; C.siteAssets = j.base; AU = j.auth;
			draw();
		}).catch(function (x) { v.innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		function draw() {
			v.innerHTML = '<div class="sec"><h2>Блоки главной страницы</h2><div class="group">' + Object.keys(NAMES).map(function (k) { return '<div class="row"><span class="row__main"><span class="row__t">' + esc(NAMES[k][0]) + '</span><span class="row__s">' + esc(NAMES[k][1]) + '</span></span>' + sw('b-' + k, ui.blocks[k] !== false) + '</div>'; }).join('') + '</div></div>' +
				'<div class="sec"><h2>Логотип</h2><div class="card logo-edit"><img class="logo-prev" src="' + esc(ui.logo || (C.siteAssets + 'img/logo.png')) + '" alt=""><div><p class="hint" style="margin:0 0 10px">Горизонтальный логотип (PNG или SVG) с прозрачным фоном, высота от 64 px. Сейчас стоит логотип ALASH LAW.</p><div class="btns" style="margin:0"><label class="btn btn--line btn--sm">' + ic('img', 16) + 'Загрузить логотип<input type="file" accept="image/*" id="lf2" hidden></label>' + (ui.logo ? '<button class="btn btn--line btn--sm" id="lr">Вернуть стандартный</button>' : '') + '</div></div></div></div>' +
				'<div class="sec"><h2>Контакты в подвале сайта</h2><p class="hint">Показываются внизу каждой страницы. Пустое поле — не показывается.</p><div class="card form">' +
				[['phone', 'Телефон', '+7 7XX XXX XX XX', 'tel'], ['email', 'Почта', 'info@alash-law.kz', 'email'], ['instagram', 'Instagram (ссылка или @имя)', '@alashlaw', 'text'], ['address', 'Адрес (необязательно)', 'Астана, …', 'text']].map(function (f) { return '<label class="field"><span>' + f[1] + '</span><input data-ct="' + f[0] + '" type="' + f[3] + '" placeholder="' + esc(f[2]) + '" value="' + esc((ui.contacts || {})[f[0]] || '') + '"></label>'; }).join('') + '</div></div>' +
				'<div class="sec"><h2>Слайды наверху главной</h2><p class="hint">Нажмите «Картинка», чтобы поставить своё фото (лучше горизонтальное, от 1600 px). Текст меняется в полях рядом. Поиск остаётся под слайдами.</p><div id="sl">' + ui.slides.map(slideHTML).join('') + '</div><div class="btns"><button class="btn btn--line" id="sa">' + ic('plus', 16) + 'Добавить слайд</button></div></div>' +
				(AU ? '<div class="sec"><h2>Вход и регистрация</h2><div class="group">' + [
					['registration', 'Регистрация новых людей', 'Если выключить — войти смогут только те, у кого уже есть аккаунт', true],
					['password', 'Логин и пароль', 'Обычный вход. Забытый пароль восстанавливает команда (раздел «Пароли»)', true],
					['email', 'Код на почту', 'Вход без пароля — 6 цифр в письме. Нужна рабочая почта на хостинге', true],
					['phone', 'Код по SMS', AU.smsKeys ? 'SMS‑сервис подключён' + (AU.smsError ? ' · последняя ошибка: ' + AU.smsError : '') : 'Сначала впишите логин SMS‑сервиса в консоли WordPress', AU.smsKeys],
					['google', 'Через Google', AU.googleKeys ? 'Ключи Google подключены' : 'Сначала впишите ключи Google в консоли WordPress', AU.googleKeys]
				].map(function (f) { return '<div class="row"><span class="row__main"><span class="row__t">' + esc(f[1]) + '</span><span class="row__s wrap2">' + esc(f[2]) + '</span></span>' + (f[3] ? sw('au-' + f[0], AU[f[0]]) : '<span class="badge">нет ключей</span>') + '</div>'; }).join('') + '<div class="row"><span class="row__main"><span class="row__t">eGov</span><span class="row__s">' + (AU.egov ? 'Подключён' : 'Не подключён') + '</span></span></div></div><p class="hint">Секретные ключи (SMS, Google, eGov) и пароль почтового ящика вписываются только в консоли WordPress — так безопаснее.</p></div>' : '') +
				(AU && AU.mail ? '<div class="sec"><h2>Почта сайта</h2><div class="group">' + [['verify_register', 'Подтверждение регистрации', 'Аккаунт создаётся только после 6‑значного кода из письма'], ['verify_login', 'Код при входе', 'При входе по паролю на почту приходит код'], ['news_mail', 'Новости на почту', 'Новая запись блога уходит письмом всем, кто не отписался']].map(function (f) { return '<div class="row"><span class="row__main"><span class="row__t">' + f[1] + '</span><span class="row__s wrap2">' + f[2] + '</span></span>' + sw('au-' + f[0], AU[f[0]]) + '</div>'; }).join('') + '</div><div class="group" style="margin-top:12px"><div class="row"><span class="ic" style="--tint:#C9973F">' + ic('mail', 18) + '</span><span class="row__main"><span class="row__t">' + esc(AU.mail.from) + '</span><span class="row__s wrap2">' + esc(AU.mail.smtp ? 'Через ящик на хостинге (SMTP)' : 'Через почтовый сервер хостинга — для надёжности впишите ящик в консоли WordPress') + (AU.mail.error ? '</span><span class="row__s wrap2" style="color:var(--bad)">Последняя ошибка: ' + esc(AU.mail.error) : '') + '</span></span><button class="btn btn--sm" id="mt">Проверить</button></div></div><p class="hint">Письма с кодами и новостями приходят в стиле ALASH LAW. Если почта сайта не работает, вход и регистрация проходят без кода — никто не останется за дверью. «Проверить» отправит тестовое письмо на вашу почту.</p></div>' : '') +
				(B.wpSite ? '<div class="sec"><div class="group">' + row(B.wpSite, 'Ключи SMS, Google, eGov', 'Настройки в консоли WordPress', null, 'ext') + '</div></div>' : '');
		}
		function slideHTML(s, i) { return '<div class="card slide-edit" data-s="' + i + '"><div class="slide-edit__img">' + (s.img ? '<img src="' + esc(asset(s.img)) + '" alt="">' : ic('img', 28)) + '<label class="btn btn--line btn--sm">' + ic('img', 16) + 'Картинка<input type="file" accept="image/*" data-si hidden></label></div><div class="form"><label class="field"><span>Надпись сверху (необязательно)</span><input data-sk="kicker" value="' + esc(s.kicker || '') + '"></label><label class="field"><span>Подпись к фото (автор, лицензия)</span><input data-sk="credit" value="' + esc(s.credit || '') + '"></label><div class="grid2"><label class="field"><span>Заголовок · қазақша</span><input data-sk="title_kz" value="' + esc(s.title_kz) + '"></label><label class="field"><span>Заголовок · по‑русски</span><input data-sk="title_ru" value="' + esc(s.title_ru) + '"></label><label class="field"><span>Текст · қазақша</span><input data-sk="text_kz" value="' + esc(s.text_kz) + '"></label><label class="field"><span>Текст · по‑русски</span><input data-sk="text_ru" value="' + esc(s.text_ru) + '"></label></div><div class="btns" style="margin:0"><button class="btn btn--danger btn--sm" data-sx>' + ic('trash', 16) + 'Удалить слайд</button></div></div></div>'; }
		function collect() {
			Object.keys(NAMES).forEach(function (k) { var x = v.querySelector('#b-' + k); if (x) ui.blocks[k] = x.checked; });
			ui.contacts = ui.contacts || {}; v.querySelectorAll('[data-ct]').forEach(function (inp) { ui.contacts[inp.getAttribute('data-ct')] = inp.value.trim(); });
			v.querySelectorAll('[data-s]').forEach(function (el) { var s = ui.slides[+el.getAttribute('data-s')]; el.querySelectorAll('[data-sk]').forEach(function (inp) { s[inp.getAttribute('data-sk')] = inp.value; }); });
		}
		v.addEventListener('change', function (e) {
			if (e.target.id === 'lf2' && e.target.files[0]) { collect(); upload(e.target.files[0], 512).then(function (j) { ui.logo = j.url; draw(); toast('Логотип загружен — нажмите «Сохранить»'); }).catch(function (x) { toast(x.message); }); }
			if (e.target.hasAttribute('data-si') && e.target.files[0]) { collect(); var i = +e.target.closest('[data-s]').getAttribute('data-s'); upload(e.target.files[0], 2000).then(function (j) { ui.slides[i].img = j.url; ui.slides[i].credit = ''; draw(); toast('Картинка загружена'); }).catch(function (x) { toast(x.message); }); }
		});
		v.addEventListener('click', function (e) {
			var b = e.target.closest('button'); if (!b) return;
			if (b.id === 'mt') { b.disabled = true; api('mail/test', {}).then(function (j) { b.disabled = false; if (j.ok) toast('Письмо отправлено на ' + j.to + ' — проверьте входящие и «Спам»'); else { AU.mail.error = j.error || 'сервер не принял письмо'; collect(); draw(); toast('Не отправилось'); } }).catch(function (x) { b.disabled = false; toast(x.message); }); return; }
			if (b.id === 'lr') { collect(); ui.logo = ''; draw(); }
			if (b.id === 'sa') { collect(); ui.slides.push({ img: '@img/slide-astana.svg', title_kz: '', title_ru: '', text_kz: '', text_ru: '' }); draw(); }
			if (b.hasAttribute('data-sx')) { collect(); ui.slides.splice(+b.closest('[data-s]').getAttribute('data-s'), 1); draw(); }
		});
		app.querySelector('#ss').addEventListener('click', function () { collect(); var au = null; if (AU) { au = {}; ['registration', 'password', 'email', 'phone', 'google', 'verify_register', 'verify_login', 'news_mail'].forEach(function (k) { var x = v.querySelector('#au-' + k); au[k] = x ? x.checked : !!AU[k]; }); } api('site', { ui: ui, auth: au }).then(function (j) { ui = j.ui; AU = j.auth; B.logo = ui.logo; draw(); toast('Сохранено — сайт обновлён'); }).catch(function (x) { toast(x.message); }); });
	};

	/* ---------- команда ---------- */
	S.team = function () {
		var v = shell('team', 'Команда', 'Кто работает в приложении', '<div class="empty">Загрузка…</div>', '<button class="btn" id="ti">' + ic('plus', 18) + 'Добавить</button>');
		var T = null;
		function draw(j) {
			T = j;
			v.innerHTML = '<div class="sec"><div class="group">' + j.rows.map(function (u, i) { return '<button class="row" data-u="' + i + '"><span class="ava">' + initials(u.name) + '</span><span class="row__main"><span class="row__t">' + esc(u.name) + (u.me ? ' <small class="muted">· вы</small>' : '') + '</span><span class="row__s">' + esc(u.email) + '</span></span><span class="badge ' + (u.role === 'administrator' ? 'ok' : '') + '">' + esc(u.roleName) + '</span></button>'; }).join('') + '</div></div>' +
				'<div class="sec"><h2>Роли</h2><div class="group"><div class="row"><span class="ic" style="--tint:#0A2A66">' + ic('logo', 18) + '</span><span class="row__main"><span class="row__t">Владелец</span><span class="row__s wrap2">Администратор WordPress: всё, включая консоль WordPress и API‑ключи ИИ.</span></span></div>' + Object.keys(j.about).map(function (r) { return '<div class="row"><span class="ic" style="--tint:' + (r === 'alash_admin' ? '#7C3AED' : '#0E9F6E') + '">' + ic(r === 'alash_admin' ? 'team' : 'user', 18) + '</span><span class="row__main"><span class="row__t">' + (r === 'alash_admin' ? 'Администратор' : 'Менеджер') + '</span><span class="row__s wrap2">' + esc(j.about[r]) + '</span></span></div>'; }).join('') + '</div></div>';
		}
		api('team').then(draw).catch(function (x) { v.innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		function roles() { return (T && T.canAdmin ? [['alash_admin', 'Администратор']] : []).concat([['alash_manager', 'Менеджер']]); }
		app.querySelector('#ti').addEventListener('click', function () {
			/* только из уже зарегистрированных на сайте: пароль у человека свой, здесь его не вводят */
			sheet('Добавить в команду', '<div class="search">' + ic('search', 18) + '<input id="tq" placeholder="Имя или email пользователя сайта" autocomplete="off"></div><div class="group" id="tl"><div class="empty">Начните вводить имя или email</div></div><p class="hint">Человек должен сначала зарегистрироваться на сайте (любым способом). Пароль здесь не нужен: человек входит на сайт как обычно, а в боковом меню у него появится «Админка».</p>', function (box, close) {
				var q = box.querySelector('#tq'), l = box.querySelector('#tl'), tm = 0, found = [];
				function pick(u) {
					l.innerHTML = '<div class="row"><span class="ava">' + initials(u.name) + '</span><span class="row__main"><span class="row__t">' + esc(u.name) + '</span><span class="row__s">' + esc(u.email || '') + '</span></span></div>' + roles().map(function (r) { return '<button class="row" data-pr="' + r[0] + '"><span class="row__main"><span class="row__t">Назначить: ' + r[1] + '</span></span>' + ic('chev', 16) + '</button>'; }).join('');
					l.onclick = function (ev) { var b = ev.target.closest('[data-pr]'); if (!b) return; b.disabled = true; api('team/invite', { id: u.id, role: b.getAttribute('data-pr') }).then(function (j) { draw(j); toast('Добавлено'); close(); }).catch(function (x) { b.disabled = false; toast(x.message); }); };
				}
				q.addEventListener('input', function () {
					clearTimeout(tm); var s = q.value.trim(); if (s.length < 2) { l.innerHTML = '<div class="empty">Начните вводить имя или email</div>'; return; }
					tm = setTimeout(function () { api('users?q=' + encodeURIComponent(s)).then(function (j) {
						found = (j.rows || []).filter(function (u) { return u.role !== 'administrator'; });
						l.onclick = function (ev) { var b = ev.target.closest('[data-fu]'); if (b) pick(found[+b.getAttribute('data-fu')]); };
						l.innerHTML = found.length ? found.map(function (u, i) { return '<button class="row" data-fu="' + i + '"><span class="ava">' + initials(u.name) + '</span><span class="row__main"><span class="row__t">' + esc(u.name) + '</span><span class="row__s">' + esc(u.email || (u.via || []).join(', ')) + '</span></span>' + (u.role !== 'subscriber' ? '<span class="badge ok">' + esc(u.roleName) + '</span>' : '') + '</button>'; }).join('') : '<div class="empty">Не найдено. Пусть человек сначала зарегистрируется на сайте.</div>';
					}).catch(function (x) { l.innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; }); }, 250);
				});
				setTimeout(function () { q.focus(); }, 50);
			});
		});
		v.addEventListener('click', function (e) {
			var b = e.target.closest('[data-u]'); if (!b || !T) return;
			var u = T.rows[+b.getAttribute('data-u')];
			if (u.role === 'administrator' || u.me) { toast(u.me ? 'Свою роль менять нельзя' : 'Роль владельца меняется в WordPress'); return; }
			sheet(u.name, '<div class="group">' + roles().concat([['subscriber', 'Убрать из команды']]).map(function (r) { return '<button class="row" data-r="' + r[0] + '"><span class="row__main"><span class="row__t"' + (r[0] === 'subscriber' ? ' style="color:var(--bad)"' : '') + '>' + r[1] + '</span></span>' + (u.role === r[0] ? '<span class="chk">' + ic('check', 18) + '</span>' : '') + '</button>'; }).join('') + '</div>', function (box, close) {
				box.addEventListener('click', function (ev) { var r = ev.target.closest('[data-r]'); if (r) api('users/role', { id: u.id, role: r.getAttribute('data-r') }).then(function () { toast('Сохранено'); close(); api('team').then(draw); }).catch(function (x) { toast(x.message); }); });
			});
		});
	};

	/* ---------- пользователи сайта ---------- */
	S.users = function () {
		var page = 1, q = '', rows = [];
		var v = shell('users', 'Пользователи', 'Аккаунты посетителей сайта и способ входа', '<div class="search">' + ic('search', 18) + '<input id="uq" placeholder="Поиск по имени или email"></div><div class="sec"><div class="group" id="ul"></div><div class="more" id="um"></div></div>');
		function load(reset) {
			if (reset) { rows = []; page = 1; }
			api('users?page=' + page + '&q=' + encodeURIComponent(q)).then(function (j) {
				rows = rows.concat(j.rows);
				document.getElementById('ul').innerHTML = rows.length ? rows.map(function (u) { return '<button class="row" data-ui="' + rows.indexOf(u) + '"><span class="ava">' + initials(u.name) + '</span><span class="row__main"><span class="row__t">' + esc(u.name) + '</span><span class="row__s">' + esc((u.email || '') + (u.email ? ' · ' : '') + date(u.registered)) + '</span></span><span class="row__v">' + (u.via || []).map(function (x) { return '<span class="badge">' + esc(x) + '</span>'; }).join(' ') + (u.role !== 'subscriber' ? ' <span class="badge ok">' + esc(u.roleName) + '</span>' : '') + '</span></button>'; }).join('') : '<div class="empty">Нет пользователей</div>';
				document.getElementById('um').innerHTML = rows.length < j.total ? '<button class="btn btn--line btn--sm">Показать ещё</button>' : '';
			});
		}
		var tq = 0;
		document.getElementById('uq').addEventListener('input', function (e) { clearTimeout(tq); tq = setTimeout(function () { q = e.target.value.trim(); load(true); }, 300); });
		v.addEventListener('click', function (e) {
			if (e.target.closest('#um button')) { page++; load(); return; }
			var b = e.target.closest('[data-ui]'); if (!b) return; userSheet(rows[+b.getAttribute('data-ui')], function () { load(true); });
		});
		load(true);
	};

	/* ---------- ИИ ---------- */
	S.ai = function () {
		var v = shell('ai', 'ИИ', 'Alash.ai на Google Gemini: состояние, проверка, лимиты и контрольные вопросы', '<div class="empty">Загрузка…</div>', '<button class="btn" id="apr">' + ic('check', 18) + 'Проверить ИИ</button>');
		api('ai').then(function (s) {
			v.innerHTML = '<div class="group" id="aprr" hidden></div>' + (s.lastError ? '<div class="note">' + ic('alert', 18) + '<div><b>Последняя ошибка</b><p>' + esc(s.lastError) + '</p></div></div>' : '') +
				'<div class="sec"><h2>API‑ключи Gemini</h2><div class="group"><div class="row"><span class="ic" style="--tint:#4F46E5">' + ic('key', 18) + '</span><span class="row__main"><span class="row__t">' + (s.keys.length + (s.constKey ? 1 : 0)) + ' ' + (s.keys.length === 1 ? 'ключ' : 'ключа(ей)') + '</span><span class="row__s wrap2">' + (s.keys.length ? esc(s.keys.join(' · ')) + '. ' : '') + 'Ключи добавляются и удаляются только в консоли WordPress: Настройки → ALASHLAW — AI.</span></span></div>' + (B.wpAi ? row(B.wpAi, 'Открыть настройки ключей', 'WordPress → Настройки → ALASHLAW — AI', null, 'ext') : '') + '</div></div>' +
				'<div class="sec"><div class="group">' + row('#/train', 'Обучение ИИ', 'Сведения и образцы ответов, которые Alash.ai использует', null, 'sparkle') + '</div></div>' +
				'<div class="sec"><h2>Модели по задачам</h2><p class="hint">Нагрузка разделена: одна модель проверяет записи, другая отвечает людям, третья пишет статьи. У Google лимиты считаются на каждую модель отдельно, поэтому так ИИ реже упирается в лимит. Пусто — автовыбор. Если модель недоступна, берётся следующая.</p><div class="card form">' +
				[['check', 'Проверка записей, выбор новостей, фото, голос', 'авто: flash‑lite'], ['answer', 'Ответы в чате Alash.ai и в комментариях', 'авто: flash'], ['write', 'Статьи ИИ‑новостей', 'авто: flash']].map(function (x) { var R = s.roles || {}, O = s.rolesOk || {}; return '<label class="field"><span>' + x[1] + ' — сейчас работает: ' + esc(O[x[0]] || '—') + '</span><input id="am-' + x[0] + '" value="' + esc(R[x[0]] || '') + '" placeholder="' + x[2] + '"></label>'; }).join('') +
				'<label class="field"><span>Запасная модель для всех задач (необязательно)</span><input id="am" value="' + esc(s.model) + '" placeholder="авто"></label><div class="field field--row"><span>Поиск Google и источники в ответах</span>' + sw('ag', s.grounding) + '</div></div></div>' +
				'<div class="sec"><h2>Лимиты</h2><div class="card form"><div class="grid2"><label class="field"><span>Вопросов в день без входа (0 — без лимита)</span><input type="number" id="agd" value="' + s.guest_daily + '"></label><label class="field"><span>Сообщений за 10 минут с одного устройства</span><input type="number" id="ap" value="' + s.per_ip + '"></label><label class="field"><span>Сообщений в сутки всего (0 — без лимита)</span><input type="number" id="ad" value="' + s.daily + '"></label><label class="field"><span>Хранить журнал, дней</span><input type="number" id="ar" value="' + s.keep_days + '"></label></div></div><div class="btns"><button class="btn" id="as">Сохранить</button></div></div>' +
				'<div class="sec"><h2>Контрольные вопросы</h2><p class="hint">По каждой отрасли права и кибербезопасности, на двух языках, плюс проверка отказа. Ответы попадают в «Диалоги → Тесты».</p><div class="btns" style="margin:0 0 12px"><button class="btn btn--line" id="ta">Запустить все</button> <span id="tp" class="muted"></span></div><div class="group">' +
				s.tests.map(function (t, i) { return '<div class="qa" data-t="' + i + '"><div class="qa__h"><b>' + esc(t[2]) + '</b><span class="badge">' + (t[0] === 'cyber' ? 'Кибер' : 'Право') + ' · ' + t[1] + '</span><button class="btn btn--line btn--sm" data-one="' + i + '">Тест</button></div><div class="pre" hidden></div></div>'; }).join('') + '</div></div>';
			v.querySelector('#as').addEventListener('click', function () { api('ai', { model: v.querySelector('#am').value, model_check: v.querySelector('#am-check').value, model_answer: v.querySelector('#am-answer').value, model_write: v.querySelector('#am-write').value, grounding: v.querySelector('#ag').checked, per_ip: +v.querySelector('#ap').value, daily: +v.querySelector('#ad').value, keep_days: +v.querySelector('#ar').value, guest_daily: +v.querySelector('#agd').value }).then(function () { toast('Сохранено'); }).catch(function (x) { toast(x.message); }); });
			function run(i) {
				var t = s.tests[i], box = v.querySelector('[data-t="' + i + '"] .pre'); box.hidden = false; box.textContent = '…';
				return api('ai/test', { q: t[2], mode: t[0], lang: t[1] }).then(function (j) { box.textContent = j.ok ? '[' + j.model + ' · источников: ' + (j.sources || []).length + ']\n\n' + j.reply : 'Ошибка: ' + j.error; }).catch(function (x) { box.textContent = x.message; });
			}
			v.addEventListener('click', function (e) { var b = e.target.closest('[data-one]'); if (b) run(+b.getAttribute('data-one')); });
			v.querySelector('#ta').addEventListener('click', function (e) { var i = 0, btn = e.target; btn.disabled = true; (function next() { if (i >= s.tests.length) { btn.disabled = false; v.querySelector('#tp').textContent = 'Готово'; return; } v.querySelector('#tp').textContent = (i + 1) + ' / ' + s.tests.length; run(i++).then(next); })(); });
		}).catch(function (x) { v.innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		app.querySelector('#apr').addEventListener('click', function (e) {
			var btn = e.currentTarget, box = v.querySelector('#aprr'); if (!box) return; btn.disabled = true; box.hidden = false; box.innerHTML = '<div class="row"><span class="spin"></span><span class="row__main"><span class="row__t">Проверяем каждый ключ…</span></span></div>';
			api('ai/probe', {}).then(function (j) { box.innerHTML = j.rows.map(function (r) { return '<div class="row"><span class="ic" style="--tint:' + (r.ok ? '#16A34A' : '#DC2626') + '">' + ic(r.ok ? 'check' : 'alert', 18) + '</span><span class="row__main"><span class="row__t">' + esc(r.key) + '</span><span class="row__s wrap2">' + esc(r.text) + '</span></span></div>'; }).join(''); })
				.catch(function (x) { box.innerHTML = '<div class="row"><span class="row__main"><span class="row__t" style="color:var(--bad)">' + esc(x.message) + '</span></span></div>'; }).then(function () { btn.disabled = false; });
		});
	};

	/* ---------- обучение ИИ: сведения и образцы ответов ---------- */
	function kbAdd(item) { return api('ai/kb').then(function (j) { var l = j.items || []; l.unshift(item); return api('ai/kb', { items: l }); }); }
	S.train = function (q) {
		var tab = q.t === 'qa' ? 'qa' : 'fact', KB = [];
		var v = shell('train', 'Обучение ИИ', 'Сведения — факты, которые Alash.ai должен знать. Образцы ответов — вопрос и правильный ответ: на похожие вопросы ИИ ответит так же.', '<div class="kb-top"><a class="card kb-laws" href="#/laws" id="kb-laws"><span class="ic" style="--tint:#0A2A66">' + ic('book', 18) + '</span><span><b>База законов</b><small>Загрузка…</small></span><i class="kb-bar"><i></i></i></a>' +
			'<label class="card kb-drop" id="kb-drop"><input type="file" multiple accept=".pdf,.docx,.txt,.md" hidden><span class="kb-drop__ic">' + ic('plus', 22) + '</span><b>Перетащите файлы сюда</b><small>PDF, DOCX или TXT — законы, приказы, разъяснения. Alash.ai выучит их и будет отвечать по ним.</small><span class="kb-drop__list"></span></label></div>' +
			'<div class="toolbar">' + seg([['fact', 'Сведения'], ['qa', 'Образцы ответов']], tab, 'data-tt') + '</div><p class="hint" style="margin:-4px 0 10px">Порядок важен: перетащите карточку за значок слева — верхние записи ИИ учитывает в первую очередь.</p><div id="kb"><div class="empty">Загрузка…</div></div>', '<button class="btn btn--line" id="kb-add">' + ic('plus', 16) + 'Добавить</button><button class="btn" id="kb-save">Сохранить</button>');
		var MODES = [['all', 'Везде'], ['law', 'Право'], ['cyber', 'Кибербезопасность']];
		function item(e, i) {
			var qa = e.type === 'qa';
			return '<div class="card form kb-it" data-k="' + i + '" style="margin-bottom:10px"><span class="kb-grip" data-grip title="Перетащить">' + ic('list', 16) + '</span><div class="grid2"><label class="field"><span>' + (qa ? 'Тема (коротко)' : 'Заголовок') + '</span><input data-f="title" value="' + esc(e.title) + '"></label><label class="field"><span>Где использовать</span><select data-f="mode">' + MODES.map(function (o) { return '<option value="' + o[0] + '"' + (e.mode === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></label></div>' +
				(qa ? '<label class="field"><span>Вопрос пользователя</span><textarea data-f="q" style="min-height:70px">' + esc(e.q || '') + '</textarea></label>' : '') +
				'<label class="field"><span>' + (qa ? 'Правильный ответ' : 'Текст') + '</span><textarea data-f="text" style="min-height:' + (qa ? 160 : 110) + 'px">' + esc(e.text) + '</textarea></label><div class="field field--row"><span>Включено</span><label class="sw"><input type="checkbox" data-f="on"' + (e.on !== false ? ' checked' : '') + '><i></i></label></div><div class="btns" style="margin:0"><button class="btn btn--danger btn--sm" data-kx>' + ic('trash', 14) + 'Удалить</button></div></div>';
		}
		function draw() { var el = v.querySelector('#kb'), n = 0; el.innerHTML = KB.map(function (e, i) { if ((e.type || 'fact') !== tab) return ''; n++; return item(e, i); }).join('') || '<div class="empty">' + (tab === 'qa' ? 'Образцов пока нет. Добавьте вручную или нажмите «Научить ИИ» в разделе «Диалоги ИИ».' : 'Сведений пока нет. Например: о проекте, контакты, частые вопросы, свежие изменения в законах.') + '</div>'; }
		function collect() { v.querySelectorAll('.kb-it').forEach(function (c) { var e = KB[+c.getAttribute('data-k')]; ['title', 'mode', 'text', 'q'].forEach(function (f) { var x = c.querySelector('[data-f="' + f + '"]'); if (x) e[f] = x.value; }); e.on = c.querySelector('[data-f="on"]').checked; }); }
		api('ai/kb').then(function (j) { KB = j.items || []; draw(); });
		/* база законов: сколько официальных текстов уже загружено */
		if (B.caps.content) api('laws').then(function (j) { var t = j.laws.length, d = j.laws.filter(function (l) { return Object.keys(l.imported || {}).length; }).length, el = v.querySelector('#kb-laws'); el.querySelector('small').textContent = d + ' из ' + t + ' законов с официальным текстом · откройте, чтобы загрузить все с adilet.zan.kz'; el.querySelector('.kb-bar i').style.width = Math.round(d / Math.max(1, t) * 100) + '%'; }).catch(function () {}); else v.querySelector('#kb-laws').hidden = true;
		/* файлы: перетаскивание или выбор */
		var drop = v.querySelector('#kb-drop'), fin = drop.querySelector('input'), list = drop.querySelector('.kb-drop__list');
		function upload(files) {
			files = Array.prototype.slice.call(files || []); if (!files.length) return;
			(function next() {
				var f = files.shift(); if (!f) { draw(); return; }
				var li = document.createElement('span'); li.className = 'kb-file'; li.innerHTML = '<i class="spin"></i>' + esc(f.name); list.appendChild(li);
				if (f.size > 12 * 1024 * 1024) { li.className = 'kb-file bad'; li.textContent = f.name + ' — больше 12 МБ'; next(); return; }
				var rd = new FileReader(); rd.onload = function () {
					api('ai/kb/upload', { name: f.name, data: String(rd.result).split(',')[1] || '' }).then(function (j) { KB = j.items; li.className = 'kb-file ok'; li.textContent = f.name + ' — выучено (' + j.parts + (j.parts > 1 ? ' части' : ' часть') + ')'; next(); }).catch(function (x) { li.className = 'kb-file bad'; li.textContent = f.name + ' — ' + x.message; next(); });
				}; rd.readAsDataURL(f);
			})();
		}
		fin.addEventListener('change', function () { collect(); upload(fin.files); fin.value = ''; });
		['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
		['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
		drop.addEventListener('drop', function (e) { collect(); upload(e.dataTransfer.files); });
		/* порядок карточек: перетаскивание за значок (мышь и палец) */
		v.querySelector('#kb').addEventListener('pointerdown', function (e) {
			var g = e.target.closest('[data-grip]'); if (!g) return; e.preventDefault(); collect();
			var card = g.closest('.kb-it'), box = card.parentNode, ph = document.createElement('div'), r = card.getBoundingClientRect(), dy = e.clientY - r.top;
			ph.className = 'kb-ph'; ph.style.height = r.height + 'px'; box.insertBefore(ph, card);
			card.classList.add('is-drag'); card.style.width = r.width + 'px'; card.style.top = r.top + 'px'; card.style.left = r.left + 'px';
			function mv(ev) { card.style.top = (ev.clientY - dy) + 'px'; var sib = Array.prototype.filter.call(box.querySelectorAll('.kb-it:not(.is-drag)'), function (c) { var b = c.getBoundingClientRect(); return ev.clientY < b.top + b.height / 2; })[0]; if (sib) box.insertBefore(ph, sib); else box.appendChild(ph); if (ev.clientY < 70) window.scrollBy(0, -12); else if (ev.clientY > innerHeight - 70) window.scrollBy(0, 12); }
			function up() {
				document.removeEventListener('pointermove', mv); document.removeEventListener('pointerup', up);
				box.insertBefore(card, ph); ph.remove(); card.classList.remove('is-drag'); card.style.cssText = 'margin-bottom:10px';
				var order = Array.prototype.map.call(box.querySelectorAll('.kb-it'), function (c) { return KB[+c.getAttribute('data-k')]; }), rest = KB.filter(function (x) { return order.indexOf(x) < 0; });
				KB = order.concat(rest); draw(); toast('Порядок изменён — нажмите «Сохранить»');
			}
			document.addEventListener('pointermove', mv); document.addEventListener('pointerup', up);
		});
		v.querySelector('.seg').addEventListener('click', function (e) { var b = e.target.closest('[data-tt]'); if (!b) return; collect(); tab = b.getAttribute('data-tt'); v.querySelectorAll('[data-tt]').forEach(function (x) { x.classList.toggle('on', x === b); }); draw(); });
		app.querySelector('#kb-add').addEventListener('click', function () { collect(); KB.unshift({ id: '', type: tab, title: '', q: '', text: '', mode: 'all', on: true }); draw(); var f = v.querySelector('.kb-it [data-f="' + (tab === 'qa' ? 'q' : 'title') + '"]'); if (f) f.focus(); });
		v.querySelector('#kb').addEventListener('click', function (e) { var b = e.target.closest('[data-kx]'); if (!b || !confirm('Удалить запись?')) return; collect(); KB.splice(+b.closest('.kb-it').getAttribute('data-k'), 1); draw(); });
		app.querySelector('#kb-save').addEventListener('click', function () { collect(); api('ai/kb', { items: KB }).then(function (j) { KB = j.items; draw(); toast('Сохранено — Alash.ai уже учитывает это'); }).catch(function (x) { toast(x.message); }); });
	};

	/* ---------- сообщество: модерация ленты ---------- */
	S.community = function (q) {
		var f = q.f || 'all', CA = B.community;
		var cr = function (p, b) { return req(CA, p, b); };
		var v = shell('community', 'Сообщество', 'Лента на странице «Блог». Записи публикуются сразу; мат блокируется автоматически. Здесь — жалобы, удаление и блокировка.', '<div class="card ai-scan" id="cm-ai"><div class="ai-scan__l"><span class="al-spark2">' + ic('sparkle', 20) + '</span><span><b>Alash.ai — проверка и ответы</b><small>Каждая новая запись и ответ: 1) проверка на оскорбления и запрещённое — нарушение удаляется сразу (5 удалений за 30 дней — блок на месяц, аккаунт и IP); 2) если нужна помощь — Alash.ai отвечает один раз; отвечает снова, только если человек ответил ему. Отметку видят только админы.</small><small id="cm-ai-s"></small></span></div><div class="cm-ai-r"><label class="field field--row" style="margin:0;gap:10px"><span>Автоматически</span>' + sw('cm-auto', true) + '</label><button class="btn btn--sm" id="cm-ai-go">' + ic('sparkle', 16) + 'Проверить старые</button></div><div class="ai-scan__bar" hidden><i></i></div><div class="ai-scan__log"></div></div><div class="toolbar" id="cm-seg"></div><div class="group" id="cm"><div class="empty">Загрузка…</div></div><div class="sec"><h2>Блокировки и удалённое ИИ</h2><div id="cm-bans"><div class="empty">Загрузка…</div></div></div><div class="sec"><h2>Состояние базы</h2><div class="card form" id="cm-db"><div class="empty">Проверка…</div></div></div><div class="sec"><h2>Настройки</h2><div class="card form" id="cm-set"></div></div>');
		var rows = [];
		function load() {
			cr('mod?f=' + f).then(function (j) {
				rows = j.rows; var c = j.counts;
				v.querySelector('#cm-seg').innerHTML = seg([['all', 'Все записи'], ['reported', 'Жалобы · ' + c.reported], ['hidden', 'Скрытые · ' + c.hidden]].concat(c.pending ? [['pending', 'На проверке · ' + c.pending]] : []), f, 'data-f');
				v.querySelector('#cm').innerHTML = rows.length ? rows.map(function (r, i) {
					var a = r.real || r.author;
					return '<div class="row" style="align-items:flex-start"><span class="ava">' + initials(a.name) + '</span><span class="row__main"><span class="row__t">' + esc(a.name) + (r.author.anon ? ' <span class="badge">анонимно</span>' : '') + (r.banned ? ' <span class="badge bad">заблокирован</span>' : '') + (r.ai ? ' <span class="badge ' + (r.ai.v === 'answered' ? 'warn' : 'ok') + '" title="' + esc(r.ai.why || '') + '">' + (r.ai.v === 'answered' ? 'ИИ ответил' : r.ai.v === 'checked' ? 'проверено ИИ' : 'ошибка ИИ') + '</span>' : '') + ' <small class="muted">' + esc(date(r.created.replace('T', ' ').slice(0, 16))) + (r.parent ? ' · ответ' : '') + '</small></span><span class="row__s wrap2" style="white-space:pre-wrap;color:var(--ink)">' + esc(r.body) + '</span>' + ((r.images || []).length ? '<span class="btns" style="margin-top:6px">' + r.images.map(function (u) { return '<a href="' + esc(u) + '" target="_blank" rel="noopener"><img src="' + esc(u) + '" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:10px"></a>'; }).join('') + '</span>' : '') + ((r.files || []).length ? '<span class="btns" style="margin-top:6px">' + r.files.map(function (f) { return '<a class="btn btn--line btn--sm" href="' + esc(f.url) + '" target="_blank" rel="noopener">' + ic('doc', 14) + esc(f.name || 'файл') + '</a>'; }).join('') + '</span>' : '') + (r.reports ? '<span class="row__s wrap2" style="color:var(--warn)">Жалобы (' + r.reports + '): ' + esc((r.reasons || []).join(', ')) + '</span>' : '') +
						'<span class="btns" style="margin-top:8px">' + (r.status !== 'publish' || r.reports ? '<button class="btn btn--sm" data-a="approve" data-i="' + i + '">' + ic('check', 14) + 'Опубликовать</button>' : '') + (r.status !== 'hidden' ? '<button class="btn btn--line btn--sm" data-a="hide" data-i="' + i + '">Скрыть</button>' : '') + '<button class="btn btn--danger btn--sm" data-a="delete" data-i="' + i + '">' + ic('trash', 14) + 'Удалить</button><button class="btn btn--line btn--sm" data-a="' + (r.banned ? 'unban' : 'ban') + '" data-i="' + i + '">' + (r.banned ? 'Разблокировать автора' : 'Заблокировать автора') + '</button></span></span><span class="badge ' + (r.status === 'publish' ? 'ok' : r.status === 'pending' ? 'warn' : 'bad') + '">' + ({ publish: 'опубликовано', pending: 'на проверке', hidden: 'скрыто' }[r.status] || r.status) + '</span></div>';
				}).join('') : '<div class="empty">Пусто</div>';
			}).catch(function (x) { v.querySelector('#cm').innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		}
		v.addEventListener('click', function (e) {
			var s = e.target.closest('[data-f]'); if (s) { location.hash = '#/community?f=' + s.getAttribute('data-f'); return; }
			var b = e.target.closest('[data-a]'); if (!b) return; var r = rows[+b.getAttribute('data-i')], a = b.getAttribute('data-a');
			if ((a === 'delete' || a === 'ban') && !confirm(a === 'ban' ? 'Заблокировать автора? Все его записи будут скрыты.' : 'Удалить запись вместе с ответами?')) return;
			cr('mod/act', { id: r.id, act: a }).then(function () { toast('Готово'); load(); }).catch(function (x) { toast(x.message); });
		});
		/* состояние таблицы записей: если что-то сломано — кнопка «Исправить» */
		function dbs(j) {
			var el = v.querySelector('#cm-db'), ok = j.table && !(j.missing || []).length;
			el.innerHTML = '<div class="row"><span class="row__main"><span class="row__t">' + (ok ? 'Таблица записей в порядке' : 'Таблица записей повреждена или не создана') + '</span><span class="row__s">Всего записей: ' + (j.posts || 0) + ' · опубликовано: ' + (j.published || 0) + (j.missing && j.missing.length ? ' · нет столбцов: ' + esc(j.missing.join(', ')) : '') + '</span></span><span class="badge ' + (ok ? 'ok' : 'bad') + '">' + (ok ? 'OK' : 'Ошибка') + '</span></div>' +
				(j.lastError ? '<p class="hint" style="margin:0">Последняя ошибка сохранения: <code>' + esc(j.lastError) + '</code></p>' : '') +
				'<div class="btns"><button class="btn btn--line btn--sm" id="cm-fix">Проверить и исправить</button></div>';
			el.querySelector('#cm-fix').addEventListener('click', function () { cr('mod/status', { repair: 1 }).then(function (r) { dbs(r); toast('Готово'); load(); }).catch(function (x) { toast(x.message); }); });
		}
		/* «Анализ и ответ»: по 4 записи за запрос, пока не просмотрены все */
		var aiBox = v.querySelector('#cm-ai'), aiGo = aiBox.querySelector('#cm-ai-go'), aiS = aiBox.querySelector('#cm-ai-s'), aiBar = aiBox.querySelector('.ai-scan__bar'), aiLog = aiBox.querySelector('.ai-scan__log');
		function aiState(j) { aiS.textContent = 'Старых без проверки: ' + j.left + ' · ответил ИИ: ' + j.counts.answered + ' · проверено: ' + j.counts.checked + ' · удалено: ' + (j.counts.removed || 0) + (j.ready === false ? ' · ИИ не подключён' : ''); aiGo.disabled = j.ready === false || !j.left; if (j.auto != null) aiBox.querySelector('#cm-auto').checked = !!j.auto; }
		aiBox.querySelector('#cm-auto').addEventListener('change', function (e) { cr('mod/ai', { auto: e.target.checked ? 1 : 0 }).then(function (j) { aiState(j); toast(e.target.checked ? 'Автопроверка включена' : 'Автопроверка выключена'); }).catch(function (x) { toast(x.message); }); });
		function bans(j) {
			var el = v.querySelector('#cm-bans');
			el.innerHTML = '<div class="group">' + (j.rows.length ? j.rows.map(function (b) { return '<div class="row"><span class="ic" style="--tint:#DC2626">' + ic('alert', 18) + '</span><span class="row__main"><span class="row__t">' + esc(b.name) + ' · до ' + esc(b.until) + '</span><span class="row__s wrap2">' + esc(b.why) + ' · IP заблокировано: ' + b.ips + '</span></span><button class="btn btn--line btn--sm" data-unban="' + b.id + '">Снять</button></div>'; }).join('') : '<div class="row"><span class="row__main"><span class="row__t">Заблокированных нет</span></span></div>') + '</div>' +
				(j.removed && j.removed.length ? '<p class="hint" style="margin-top:12px">Удалено Alash.ai (последние):</p><div class="group">' + j.removed.map(function (r) { return '<div class="row"><span class="row__main"><span class="row__t">' + esc(r.name) + ' <small class="muted">· нарушений за 30 дней: ' + r.strikes + '/5 · ' + esc(String(r.ts).slice(0, 16)) + '</small></span><span class="row__s wrap2">' + esc(r.why) + (r.text ? ' — «' + esc(r.text) + '»' : '') + '</span></span></div>'; }).join('') + '</div>' : '');
		}
		cr('mod/bans').then(bans).catch(function () { v.querySelector('#cm-bans').innerHTML = ''; });
		v.querySelector('#cm-bans').addEventListener('click', function (e) { var b = e.target.closest('[data-unban]'); if (!b || !confirm('Снять блокировку раньше срока?')) return; cr('mod/bans', { unban: +b.getAttribute('data-unban') }).then(function (j) { bans(j); toast('Блокировка снята'); }).catch(function (x) { toast(x.message); }); });
		cr('mod/ai').then(aiState).catch(function () { aiBox.hidden = true; });
		aiGo.addEventListener('click', function () {
			aiGo.disabled = true; aiBar.hidden = false; aiLog.innerHTML = ''; var total = 0, done = 0;
			(function step() {
				cr('mod/ai', {}).then(function (j) {
					if (!total) total = j.left + j.done.length; done += j.done.length;
					aiBar.firstChild.style.width = Math.round(done / Math.max(1, total) * 100) + '%';
					j.done.forEach(function (d) { var el = document.createElement('div'); el.className = 'ai-scan__it ' + d.v; el.innerHTML = '<b>' + (d.v === 'answered' ? 'Ответил' : d.v === 'checked' ? 'Проверено' : d.v === 'removed' ? 'Удалено' : 'Ошибка') + '</b><span>' + esc(d.text) + '</span><small>' + esc(d.why || '') + '</small>'; aiLog.insertBefore(el, aiLog.firstChild); });
					aiState(j);
					if (j.left && j.done.length) step(); else { aiGo.disabled = false; toast('Готово: просмотрено ' + done); load(); }
				}).catch(function (x) { aiGo.disabled = false; toast(x.message); });
			})();
		});
		cr('mod/status').then(dbs).catch(function (x) { v.querySelector('#cm-db').innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		cr('mod/settings').then(function (s) {
			var el = v.querySelector('#cm-set');
			el.innerHTML = '<p class="hint" style="margin:0">Записи публикуются сразу у всех. Мат и оскорбления блокирует фильтр; остальное вы удаляете здесь.</p><label class="field"><span>Скрывать запись после стольких жалоб (0 — не скрывать)</span><input type="number" min="0" id="cm-rep" value="' + s.reports_hide + '"></label><label class="field"><span>Свои запрещённые слова (мат на казахском, русском и английском уже блокируется)</span><textarea id="cm-w" style="min-height:80px">' + esc(s.words) + '</textarea></label><div class="btns" style="margin:0"><button class="btn" id="cm-save">Сохранить</button></div>';
			el.querySelector('#cm-save').addEventListener('click', function () { cr('mod/settings', { premod: false, reports_hide: +el.querySelector('#cm-rep').value, words: el.querySelector('#cm-w').value }).then(function () { toast('Сохранено'); }); });
		});
		load();
	};

	/* ---------- новый пароль: показать, скопировать, сказать куда отправлен ---------- */
	function copyText(t) {
		try { if (navigator.clipboard && navigator.clipboard.writeText) return navigator.clipboard.writeText(t).then(function () { return true; }, function () { return false; }); } catch (e) {}
		var a = document.createElement('textarea'); a.value = t; a.setAttribute('readonly', ''); a.style.cssText = 'position:fixed;opacity:0'; document.body.appendChild(a); a.select(); var ok = false; try { ok = document.execCommand('copy'); } catch (e) {} a.remove(); return Promise.resolve(ok);
	}
	function showPass(name, j) {
		var txt = 'ALASH LAW\nЛогин: ' + j.login + '\nНовый пароль: ' + j.password;
		var wa = j.wa ? 'https://wa.me/' + String(j.wa).replace(/\D/g, '') + '?text=' + encodeURIComponent('Сәлеметсіз бе! ALASH LAW сайтына кіру / Вход на сайт ALASH LAW\nЛогин: ' + j.login + '\nЖаңа құпиясөз / Новый пароль: ' + j.password + '\nКіргеннен кейін өзгертіңіз / После входа смените его в Аккаунте.') : '';
		copyText(txt).then(function (ok) {
			sheet('Новый пароль — ' + name, '<div class="card pw"><div class="pw__l">Логин</div><div class="pw__v">' + esc(j.login) + '</div><div class="pw__l">Пароль</div><div class="pw__v pw__v--big">' + esc(j.password) + '</div></div>' +
				'<p class="hint">' + (ok ? 'Логин и пароль уже скопированы. ' : '') + (j.sent === 'email' ? 'Отправлено на почту ' + esc(j.to) + '.' : j.sent === 'sms' ? 'Отправлено по SMS на ' + esc(j.to) + '.' : (j.wa ? '' : '<b style="color:var(--bad)">Автоматически отправить не удалось</b> (у аккаунта нет почты или почта на сайте не настроена) — передайте пароль человеку сами.')) + ' Все прежние входы человека завершены — пусть войдёт с новым паролем и сменит его в Аккаунте.</p>' +
				(wa ? '<p class="hint">Человек восстанавливал доступ по телефону — отправьте пароль в WhatsApp или позвоните и продиктуйте. Можно также добавить его почту: карточка человека → «Почта».</p>' : '') +
				'<div class="btns"><button class="btn" data-cp>' + ic('doc', 18) + 'Скопировать</button>' + (wa ? '<a class="btn btn--wa" target="_blank" rel="noopener" href="' + esc(wa) + '">' + ic('chat', 18) + 'Отправить в WhatsApp</a>' : '') + '</div>', function (box) {
				box.querySelector('[data-cp]').addEventListener('click', function () { copyText(txt).then(function (k) { toast(k ? 'Скопировано' : 'Не удалось скопировать'); }); });
			});
		});
	}
	function confirmSheet(title, text, btn, fn) {
		sheet(title, '<p class="hint" style="font-size:15px">' + text + '</p><div class="btns"><button class="btn btn--line" data-c>Отмена</button><button class="btn btn--bad" data-ok>' + esc(btn) + '</button></div>', function (box, close) {
			box.querySelector('[data-ok]').addEventListener('click', function () { close(); fn(); });
		});
	}
	/* карточка человека: имя, пароль, роль, блокировка, удаление */
	function userSheet(u, done) {
		var c = B.caps, owner = u.role === 'administrator', me = B.me && +u.id === +B.me.id;
		var info = [u.login ? 'Логин: ' + u.login : '', u.email ? 'Email: ' + u.email : '', u.phone ? 'Телефон: ' + u.phone : '', (u.via || []).length ? 'Вход: ' + u.via.join(', ') : '', u.registered ? 'С ' + date(u.registered) : ''].filter(Boolean);
		var act = function (k, t, icn, tint, bad) { return '<button class="row" data-a="' + k + '"><span class="ic" style="--tint:' + tint + '">' + ic(icn, 18) + '</span><span class="row__main"><span class="row__t"' + (bad ? ' style="color:var(--bad)"' : '') + '>' + t + '</span></span>' + ic('chev', 16) + '</button>'; };
		var body = '<div class="group"><div class="row"><span class="ava">' + initials(u.name) + '</span><span class="row__main"><span class="row__t">' + esc(u.name) + (u.banned ? ' <span class="badge bad">Заблокирован</span>' : '') + '</span><span class="row__s wrap2">' + esc(info.join(' · ')) + '</span></span><span class="badge">' + esc(u.roleName) + '</span></div></div>';
		if (owner || me) body += '<p class="hint">' + (me ? 'Это вы — свои данные меняются в Аккаунте на сайте.' : 'Владелец сайта меняется только в WordPress.') + '</p>';
		else body += '<div class="group" style="margin-top:12px">' + act('name', 'Изменить имя', 'pen', '#1D5BD8') + (c.reset ? act('mail', u.email ? 'Почта: ' + esc(u.email) : 'Добавить почту', 'mail', '#C9973F') + act('pass', 'Создать новый пароль', 'key', '#D97706') : '') + act('role', 'Роль: ' + esc(u.roleName), 'team', '#7C3AED') + act('ban', u.banned ? 'Разблокировать (снова может писать)' : 'Заблокировать (не сможет писать в блоге и чате)', 'lock', '#6B7280') + act('del', 'Удалить аккаунт', 'trash', '#DC2626', true) + '</div>';
		sheet(u.name, body, function (box, close) {
			box.addEventListener('click', function (e) {
				var b = e.target.closest('[data-a]'); if (!b) return; var a = b.getAttribute('data-a');
				if (a === 'pass') { close(); confirmSheet('Новый пароль', 'Создать новый пароль для «' + esc(u.name) + '»? Старый пароль перестанет работать, все входы человека завершатся.', 'Создать', function () { api('users/password', { id: u.id }).then(function (j) { showPass(u.name, j); }).catch(function (x) { toast(x.message); }); }); }
				if (a === 'del') { close(); confirmSheet('Удалить аккаунт', 'Удалить «' + esc(u.name) + '» навсегда? Вместе с ним удалятся его записи в блоге, лайки, подписки и личные сообщения. Отменить нельзя.', 'Удалить', function () { api('users/delete', { id: u.id }).then(function () { toast('Удалено'); done && done(); }).catch(function (x) { toast(x.message); }); }); }
				if (a === 'ban') api('users/ban', { id: u.id, on: !u.banned }).then(function (j) { u.banned = j.banned; toast(j.banned ? 'Заблокирован' : 'Разблокирован'); close(); done && done(); }).catch(function (x) { toast(x.message); });
				if (a === 'mail') { close(); sheet('Почта — ' + u.name, '<div class="card form"><label class="field"><span>Почта человека</span><input id="ue" type="email" inputmode="email" value="' + esc(u.email || '') + '" placeholder="name@mail.kz" autocomplete="off"></label></div><p class="hint">Если человек входил по телефону и забыл пароль — позвоните ему, запишите его почту сюда, затем «Создать новый пароль»: пароль придёт ему письмом. Дальше он сможет сам восстанавливать доступ через почту.</p><div class="btns"><button class="btn" data-sv>Сохранить</button></div>', function (bx, cl) { bx.querySelector('[data-sv]').addEventListener('click', function () { api('users/email', { id: u.id, email: bx.querySelector('#ue').value.trim() }).then(function (j) { u.email = j.email; toast('Почта сохранена'); cl(); done && done(); }).catch(function (x) { toast(x.message); }); }); }); }
				if (a === 'name') { close(); sheet('Имя', '<div class="card form"><label class="field"><span>Имя и фамилия</span><input id="un" value="' + esc(u.name) + '" autocomplete="off"></label></div><div class="btns"><button class="btn" data-sv>Сохранить</button></div>', function (bx, cl) { bx.querySelector('[data-sv]').addEventListener('click', function () { api('users/edit', { id: u.id, name: bx.querySelector('#un').value }).then(function () { toast('Сохранено'); cl(); done && done(); }).catch(function (x) { toast(x.message); }); }); }); }
				if (a === 'role') { close(); sheet('Роль — ' + u.name, '<div class="group">' + [['alash_admin', 'Администратор'], ['alash_manager', 'Менеджер'], ['subscriber', 'Обычный пользователь']].map(function (r) { return '<button class="row" data-r="' + r[0] + '"><span class="row__main"><span class="row__t">' + r[1] + '</span></span>' + (u.role === r[0] ? '<span class="chk">' + ic('check', 18) + '</span>' : '') + '</button>'; }).join('') + '</div><p class="hint">Администратор и менеджер увидят «Админку» в боковом меню сайта и войдут тем же способом, что и на сайт.</p>', function (bx, cl) { bx.addEventListener('click', function (ev) { var r = ev.target.closest('[data-r]'); if (r) api('users/role', { id: u.id, role: r.getAttribute('data-r') }).then(function () { toast('Сохранено'); cl(); done && done(); }).catch(function (x) { toast(x.message); }); }); }); }
			});
		});
	}

	/* ---------- запросы «Забыли пароль» ---------- */
	S.resets = function () {
		var v = shell('resets', 'Пароли', 'Запросы людей, которые забыли пароль', '<div class="group" id="rl"><div class="empty">…</div></div><p class="hint">Человек на сайте нажимает «Забыли пароль?» и указывает email, логин или телефон. Если он указал почту своего аккаунта, новый пароль приходит ему сам — сюда попадают только остальные. Нажмите «Новый пароль» — пароль скопируется и уйдёт на почту аккаунта; если человек с телефоном — появится кнопка «Отправить в WhatsApp».</p>');
		var R = [];
		function load() {
			api('resets').then(function (j) {
				R = j.rows || []; B.resets = R.length;
				document.getElementById('rl').innerHTML = R.length ? R.map(function (x, i) { return '<div class="row rq"><span class="ava">' + initials(x.name) + '</span><span class="row__main"><span class="row__t">' + esc(x.name) + ' <small class="muted">@' + esc(x.login) + '</small></span><span class="row__s wrap2">' + esc([x.phone ? 'SMS: ' + x.phone : '', x.email ? 'Почта: ' + x.email : '', !x.phone && !x.email ? 'Нет почты и телефона — передайте пароль сами' : '', date(x.ts)].filter(Boolean).join(' · ')) + '</span>' + (x.note ? '<span class="row__s rq__note">«' + esc(x.note) + '»</span>' : '') + '<span class="rq__btns"><button class="btn btn--sm" data-rs="' + i + '">' + ic('key', 16) + 'Новый пароль</button><button class="btn btn--line btn--sm" data-rj="' + i + '">Отклонить</button></span></span></div>'; }).join('') : '<div class="empty">Запросов нет</div>';
			}).catch(function (x) { document.getElementById('rl').innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		}
		v.addEventListener('click', function (e) {
			var b = e.target.closest('[data-rs],[data-rj]'); if (!b) return; var x = R[+(b.getAttribute('data-rs') || b.getAttribute('data-rj'))], reset = b.hasAttribute('data-rs');
			b.disabled = true;
			api('resets/do', { id: x.id, action: reset ? 'reset' : 'reject' }).then(function (j) { if (reset) showPass(x.name, j); else toast('Отклонено'); load(); }).catch(function (er) { b.disabled = false; toast(er.message); });
		});
		load();
	};

	S.audit = function () {
		var v = shell('audit', 'Журнал', 'Кто и что менял в приложении', '<div class="group" id="al"><div class="empty">…</div></div>');
		var names = { dialog_review: 'Проверка диалога', laws_import: 'Импорт закона', laws_delete: 'Удаление текста закона', laws_check_links: 'Проверка ссылок', news_save: 'Новости', user_role: 'Смена роли', ai_settings: 'Настройки ИИ', user_register: 'Регистрация на сайте', blog_save: 'Запись блога', blog_delete: 'Удаление записи', site_ui: 'Настройки сайта', team_invite: 'Добавлен в команду', user_delete: 'Удаление аккаунта', user_ban: 'Блокировка', site_auth: 'Способы входа', user_edit: 'Изменение имени', user_email: 'Изменение почты', pw_auto: 'Пароль отправлен на почту автоматически', pw_self: 'Пароль восстановлен по коду', news_mail: 'Рассылка новости', pw_request: 'Запрос нового пароля', pw_reset: 'Новый пароль выдан', pw_reject: 'Запрос пароля отклонён' };
		api('audit').then(function (j) { document.getElementById('al').innerHTML = j.rows.length ? j.rows.map(function (r) { return '<div class="row"><span class="row__main"><span class="row__t">' + esc(names[r.action] || r.action) + '</span><span class="row__s">' + esc((r.name || '—') + ' · ' + date(r.ts) + ' · ' + (r.detail || '')) + '</span></span></div>'; }).join('') : '<div class="empty">Пусто</div>'; });
	};

	/* окно: справа на ноутбуке, снизу на телефоне */
	function sheet(title, html, fn) {
		var s = document.createElement('div'); s.className = 'sheet';
		s.innerHTML = '<div class="sheet__in"><div class="sheet__h"><h3>' + esc(title) + '</h3><button class="x" data-c aria-label="Закрыть">' + ic('close', 18) + '</button></div><div class="sheet__b">' + html + '</div></div>';
		document.body.appendChild(s);
		var close = function () { s.classList.add('is-out'); setTimeout(function () { s.remove(); }, 220); };
		s.addEventListener('click', function (e) { if (e.target === s || e.target.closest('[data-c]')) close(); });
		if (fn) fn(s, close);
	}

	/* ---------- маршруты ---------- */
	function route() {
		if (!B) return;
		var h = location.hash.replace(/^#\/?/, ''), qi = h.indexOf('?'), name = (qi > -1 ? h.slice(0, qi) : h).split('/')[0], q = {};
		(qi > -1 ? h.slice(qi + 1) : '').split('&').forEach(function (p) { var kv = p.split('='); if (kv[0]) q[kv[0]] = decodeURIComponent(kv[1] || ''); });
		(S[name] || S[''])(q);
		window.scrollTo(0, 0);
	}
	window.addEventListener('hashchange', route);
	function start() {
		api('bootstrap').then(function (j) {
			B = j; var st = prefs().start; if (st && !location.hash.replace(/^#\/?/, '') && S[st]) location.replace('#/' + st); route();
			/* продлить вход (cookie на год) и получить ключ устройства, если его ещё нет */
			req(C.siteApi, 'account/me?_=' + Date.now()).then(function (m) { if (m.nonce) NONCE = m.nonce; }).catch(function () {});
			if (!dev()) req(C.siteApi, 'account/device', {}).then(function (d) { dev(d.device); }).catch(function () {});
		}).catch(function (x) { if ((x.status === 401 || x.status === 403) && dev() && !start.r) { start.r = 1; resume().then(start, function () { login(); }); return; } if (x.status === 401 || x.status === 403) login(x.status === 403 && C.logged ? 'У этого аккаунта нет доступа к приложению.' : ''); else app.innerHTML = '<div class="login"><div class="login__in"><h1>ALASH <span>Admin</span></h1><p class="err">' + esc(x.message) + '</p><p>REST API WordPress недоступен. Проверьте: Настройки → Постоянные ссылки → «Сохранить»; плагины безопасности не должны блокировать /wp-json/.</p></div></div>'; });
	}
	if ('serviceWorker' in navigator && C.sw) navigator.serviceWorker.register(C.sw).catch(function () {});
	if (C.logged) start(); else if (dev()) resume().then(start, function (x) { if (x && x.status && x.status !== 401) { start(); return; } login(); }); else login();
	/* приложение вернулось из фона — проверить вход и продлить его */
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && B) req(C.siteApi, 'account/me?_=' + Date.now()).then(function (m) { if (m.nonce) NONCE = m.nonce; }).catch(function (x) { if (x.code === 'als_guest' && dev()) resume().catch(function () {}); }); });
})();
