/*!
 * ALASHLAW Admin — приложение администратора (PWA).
 * Экраны: Обзор · Диалоги ИИ · База законов · Новости · Пользователи и роли · ИИ (ключи, тесты) · Журнал действий.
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
				/* устаревший nonce (кэш страницы) — берём свежий и повторяем */
				if (r.status === 403 && j.code === 'rest_cookie_invalid_nonce' && !retried && C.ajax) return fetch(C.ajax + '?action=alashlaw_nonce', { credentials: 'same-origin', cache: 'no-store' }).then(function (x) { return x.json(); }).then(function (n) { NONCE = n.nonce; return req(base, path, body, method, true); });
				if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.status = r.status; e.code = j.code; throw e; } return j; }); });
	}
	function api(p, b, m) { return req(API, p, b, m); }
	var tT = 0;
	function toast(m) { var t = document.querySelector('.toast'); if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); } t.textContent = m; t.hidden = false; clearTimeout(tT); tT = setTimeout(function () { t.hidden = true; }, 2200); }
	function date(s) { if (!s) return ''; var d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit' }) + ' ' + d.toTimeString().slice(0, 5); }

	var I = {
		home: '<path d="M4 10.5 12 4l8 6.5V20H4z"/>', chat: '<path d="M4 5h16v11H9l-5 4z"/>', book: '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h11"/>', news: '<path d="M4 5h13v14H6a2 2 0 0 1-2-2zM17 9h3v8a2 2 0 0 1-2 2M8 9h5M8 13h5"/>',
		users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6 6 0 0 0-4-5.6"/>', ai: '<path d="M11 3c.5 3.9 2.6 6 6.5 6.5-3.9.5-6 2.6-6.5 6.5-.5-3.9-2.6-6-6.5-6.5C8.4 9 10.5 6.9 11 3Z"/><path d="M18.5 14.5c.2 1.6 1 2.4 2.5 2.5-1.6.2-2.4 1-2.5 2.5-.2-1.6-1-2.4-2.5-2.5 1.6-.2 2.4-1 2.5-2.5Z"/>',
		log: '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>', img: '<rect x="3.5" y="5" width="17" height="14" rx="2.5"/><circle cx="9" cy="10" r="1.6"/><path d="m20.5 16-5-5L6 19"/>', down: '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>', more: '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>', chev: '<path d="m9 6 6 6-6 6"/>', ext: '<path d="M14 4h6v6M20 4l-9 9M18 14v5H5V6h5"/>', out: '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>'
	};
	function svg(n, s) { return '<svg class="i" viewBox="0 0 24 24" width="' + (s || 22) + '" height="' + (s || 22) + '">' + I[n] + '</svg>'; }

	/* ---------- вход ---------- */
	function login(msg) {
		app.innerHTML = '<div class="login"><form class="login__in g" id="lf"><h1>ALASH<span>ADMIN</span></h1><p>Приложение администратора ALASHLAW</p><div class="group"><label class="field"><span>Email или логин</span><input name="e" autocomplete="username" required></label><label class="field"><span>Пароль</span><input name="p" type="password" autocomplete="current-password" required></label></div><button class="btn">Войти</button><p class="err" id="le">' + esc(msg || '') + '</p></form></div>';
		document.getElementById('lf').addEventListener('submit', function (e) {
			e.preventDefault(); var f = e.target;
			req(C.siteApi, 'account/login', { email: f.e.value.trim(), password: f.p.value }).then(function (j) { NONCE = j.nonce; if (!j.user || !j.user.staff) { login('У этого аккаунта нет доступа к панели.'); return; } start(); })
				.catch(function (x) { document.getElementById('le').textContent = x.message; });
		});
	}

	/* ---------- каркас ---------- */
	function nav() {
		var c = B.caps, items = [['#/', 'Обзор', 'home', true], ['#/blog', 'Блог', 'news', c.content], ['#/dialogs', 'Диалоги ИИ', 'chat', c.moderate && B.ai], ['#/laws', 'База законов', 'book', c.content], ['#/news', 'Новости', 'news', c.content], ['#/users', 'Пользователи', 'users', c.users], ['#/ai', 'ИИ', 'ai', c.ai && B.ai], ['#/audit', 'Журнал действий', 'log', c.users]];
		return items.filter(function (x) { return x[3]; });
	}
	function shell(cur, title, sub, body, act) {
		var n = nav(), tabs = n.slice(0, 3).concat([['#/more', 'Ещё', 'more']]);
		app.innerHTML = '<div class="layout"><aside class="side"><div class="side__brand">ALASH<span>ADMIN</span></div>' + n.map(function (x) { return '<a href="' + x[0] + '" class="' + (x[0] === cur ? 'on' : '') + '">' + svg(x[2], 20) + esc(x[1]) + '</a>'; }).join('') +
			'<a href="' + esc(B.site) + '" target="_blank">' + svg('ext', 20) + 'Открыть сайт</a><div class="side__foot">' + esc(B.me.name) + '<br>' + esc(B.me.roleName) + ' · <a href="#" data-out>Выйти</a></div></aside>' +
			'<main class="main"><header class="top"><div class="top__row"><div><h1>' + esc(title) + '</h1>' + (sub ? '<p>' + esc(sub) + '</p>' : '') + '</div>' + (act ? '<div class="top__act">' + act + '</div>' : '') + '</div></header><div class="wrap" id="v">' + body + '</div></main>' +
			'<nav class="tabbar">' + tabs.map(function (x) { var on = x[0] === cur || (x[0] === '#/more' && n.slice(3).some(function (y) { return y[0] === cur; })); return '<a href="' + x[0] + '" class="' + (on ? 'on' : '') + '">' + svg(x[2], 24) + esc(x[1]) + '</a>'; }).join('') + '</nav></div>';
		var o = app.querySelector('[data-out]'); if (o) o.addEventListener('click', function (e) { e.preventDefault(); logout(); });
		return document.getElementById('v');
	}
	function logout() { req(C.siteApi, 'account/logout', {}).then(function (j) { NONCE = j.nonce; login(); }).catch(function () { location.reload(); }); }
	var TINT = { home: '#1D5BD8', chat: '#16A34A', book: '#0A2A66', news: '#D97706', users: '#7C3AED', ai: '#4F46E5', log: '#6B7280', ext: '#0EA5E9', out: '#DC2626', img: '#D97706' };
	function row(href, t, s, v, ic) { return '<a class="row" href="' + href + '">' + (ic ? '<span class="ic" style="--tint:' + (TINT[ic] || '#1D5BD8') + '">' + svg(ic, 18) + '</span>' : '') + '<span class="row__main"><span class="row__t">' + esc(t) + '</span>' + (s ? '<span class="row__s">' + esc(s) + '</span>' : '') + '</span>' + (v != null ? '<span class="row__v">' + v + '</span>' : '') + '<span class="chev">' + svg('chev', 18) + '</span></a>'; }

	/* ---------- экраны ---------- */
	var S = {};
	S[''] = function () {
		var d = B.dialogs || {}, a = B.aiStatus || {};
		var v = shell('#/', 'Обзор', 'Здравствуйте, ' + B.me.name.split(' ')[0] + ' · ' + B.me.roleName, '<div class="kpis">' +
			(B.ai ? '<div class="kpi"><b>' + (d.today || 0) + '</b><span>вопросов ИИ сегодня</span></div><div class="kpi"><b>' + (d.week || 0) + '</b><span>за 7 дней</span></div>' : '') +
			'<div class="kpi"><b>' + B.users.total + '</b><span>пользователей (+' + B.users.week + ' за неделю)</span></div><div class="kpi"><b>' + B.laws.acts + '</b><span>актов · ' + B.laws.articles + ' статей · ' + B.laws.imported + ' офиц.</span></div></div>' +
			(B.caps.stats && B.ai ? '<div class="sec"><h2>Вопросы ИИ за 30 дней</h2><div class="chart" id="ch"></div></div>' : '') +
			'<div class="sec"><h2>Требует внимания</h2><div class="group">' +
			(B.ai && B.caps.moderate ? row('#/dialogs?f=todo', 'Плохие оценки без проверки', '👎 от пользователей — проверьте и исправьте', '<span class="badge ' + (d.todo ? 'bad' : '') + '">' + (d.todo || 0) + '</span>', 'chat') : '') +
			(B.ai && B.caps.ai ? row('#/ai', 'ИИ', a.hasKey ? 'Работает' + (a.model ? ' · ' + a.model : '') : 'Добавьте ключ Gemini', a.hasKey ? '<span class="badge ok">вкл</span>' : '<span class="badge warn">нет ключа</span>', 'ai') : (B.ai ? '' : row('#/', 'Плагин ALASHLAW — AI выключен', 'Чат не показывается на сайте', null, 'ai'))) +
			(B.caps.content ? row('#/laws', 'Ссылки на adilet.zan.kz', B.links ? 'Проверено ' + date(B.links.ts) : 'Ещё не проверялись', B.links ? '<span class="badge ' + (B.links.bad ? 'warn' : 'ok') + '">' + (B.links.total - B.links.bad) + '/' + B.links.total + '</span>' : '', 'book') : '') +
			'</div></div>' + (B.ai && B.caps.moderate ? '<div class="sec"><h2>Качество ответов</h2><div class="group">' + row('#/dialogs?f=bad', 'Оценки пользователей', 'Нравится / не нравится / отмечено ошибок', '👍 ' + (d.up || 0) + ' · 👎 ' + (d.down || 0) + ' · ⚠ ' + (d.errors || 0), 'chat') + '</div></div>' : ''));
		if (B.caps.stats && B.ai) api('stats?days=30').then(function (j) { var mx = Math.max.apply(null, j.days.map(function (x) { return x.n; }).concat([1])); document.getElementById('ch').innerHTML = j.days.map(function (x) { return '<i style="height:' + Math.max(2, x.n / mx * 100) + '%" data-t="' + x.d.slice(5) + ': ' + x.n + '"></i>'; }).join(''); });
	};
	S.more = function () {
		shell('#/more', 'Ещё', '', '<div class="sec"><div class="group">' + nav().slice(3).map(function (x) { return row(x[0], x[1], '', null, x[2]); }).join('') + row(B.site, 'Открыть сайт', B.site, null, 'ext') + '</div></div><div class="sec"><div class="group"><div class="row"><span class="row__main"><span class="row__t">' + esc(B.me.name) + '</span><span class="row__s">' + esc(B.me.email + ' · ' + B.me.roleName) + '</span></span></div><button class="row" data-out2><span class="ic">' + svg('out', 18) + '</span><span class="row__main"><span class="row__t" style="color:var(--bad)">Выйти</span></span></button></div></div>');
		app.querySelector('[data-out2]').addEventListener('click', logout);
	};

	S.dialogs = function (q) {
		var f = q.f || 'all', page = 1, rows = [];
		var v = shell('#/dialogs', 'Диалоги ИИ', 'Вопросы посетителей и ответы ИИ. Отмечайте «Верно / Ошибка» — так регистрируются и исправляются ошибки.', '<div class="seg" id="fs">' + [['all', 'Все'], ['todo', 'Не проверены'], ['bad', '👎 и ошибки'], ['ok', 'Верно'], ['test', 'Тесты']].map(function (x) { return '<button data-f="' + x[0] + '" class="' + (x[0] === f ? 'on' : '') + '">' + x[1] + '</button>'; }).join('') + '</div><div class="sec"><div class="group" id="dl"><div class="empty">Загрузка…</div></div><div class="more" id="dm"></div></div>');
		document.getElementById('fs').addEventListener('click', function (e) { var b = e.target.closest('[data-f]'); if (b) location.hash = '#/dialogs?f=' + b.getAttribute('data-f'); });
		function load() {
			api('dialogs?f=' + f + '&page=' + page).then(function (j) {
				rows = rows.concat(j.rows);
				document.getElementById('dl').innerHTML = rows.length ? rows.map(function (r, i) { return '<button class="row" data-i="' + i + '"><span class="row__main"><span class="row__t">' + esc(r.q) + '</span><span class="row__s">' + esc(date(r.ts) + ' · ' + r.mode.toUpperCase() + ' · ' + r.lang) + '</span></span><span class="row__v">' + (r.rating > 0 ? '👍' : r.rating < 0 ? '👎' : '') + ' ' + (r.review === 'ok' ? '<span class="badge ok">верно</span>' : r.review === 'error' ? '<span class="badge bad">ошибка</span>' : '') + '</span><span class="chev">' + svg('chev', 18) + '</span></button>'; }).join('') : '<div class="empty">Пусто</div>';
				document.getElementById('dm').innerHTML = rows.length < j.total ? '<button class="btn btn--line btn--sm">Показать ещё</button>' : '';
			}).catch(function (x) { document.getElementById('dl').innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
		}
		v.addEventListener('click', function (e) {
			if (e.target.closest('#dm button')) { page++; load(); return; }
			var b = e.target.closest('[data-i]'); if (!b) return;
			var r = rows[+b.getAttribute('data-i')];
			sheet('Диалог', '<div class="group"><div class="qa"><b>Вопрос</b><div class="pre">' + esc(r.q) + '</div></div><div class="qa"><b>Ответ ИИ · ' + esc(r.model) + '</b><div class="pre">' + esc(r.reply) + '</div>' + ((r.sources || []).length ? '<div class="btns">' + r.sources.map(function (s) { return '<a class="btn btn--line btn--sm" target="_blank" rel="noopener" href="' + esc(s.url) + '">' + esc((s.title || s.url).slice(0, 40)) + '</a>'; }).join('') + '</div>' : '') + '</div></div>' +
				'<div class="sec"><h2>Проверка</h2><div class="group"><label class="field"><span>Оценка</span><select id="rv"><option value="">Не проверено</option><option value="ok"' + (r.review === 'ok' ? ' selected' : '') + '>Верно</option><option value="error"' + (r.review === 'error' ? ' selected' : '') + '>Ошибка</option></select></label><label class="field"><span>Исправление / комментарий</span><textarea id="nt" placeholder="Что не так и как правильно (со ссылкой на статью)">' + esc(r.note || '') + '</textarea></label></div><div class="btns"><button class="btn" id="sv">Сохранить</button></div></div>', function (box, close) {
				box.querySelector('#sv').addEventListener('click', function () { var rv = box.querySelector('#rv').value, nt = box.querySelector('#nt').value; api('review', { id: r.id, review: rv, note: nt }).then(function () { r.review = rv; r.note = nt; toast('Сохранено'); close(); rows = []; page = 1; load(); }); });
			});
		});
		load();
	};

	S.laws = function () {
		var v = shell('#/laws', 'База законов', 'Каталог, официальные тексты для ИИ и проверка ссылок', '<div class="sec"><h2>Официальные тексты с adilet.zan.kz</h2><div class="group"><div class="row"><span class="ic" style="--tint:#0A2A66">' + svg('down', 18) + '</span><span class="row__main"><span class="row__t">Загрузить все законы с adilet</span><span class="row__s wrap2">Сервер сайта скачает действующие тексты всех законов с кодом документа (қазақша и по‑русски) и разделит их на статьи. Каждый закон получит полный текст на своей странице.</span><div class="progress" id="ap" hidden><i></i></div><span class="row__s" id="apt"></span></span><button class="btn btn--sm" id="aa">Загрузить</button></div></div></div><div class="sec"><h2>Импорт вручную</h2><div class="group"><label class="field"><span>Закон</span><select id="lw"></select></label><label class="field"><span>Язык текста</span><select id="lg"><option value="ru">Русский</option><option value="kz">Қазақша</option></select></label><label class="field"><span>Ссылка на документ (необязательно)</span><input id="lu" placeholder="https://adilet.zan.kz/rus/docs/…"></label><label class="field"><span>Текст закона (скопируйте с adilet.zan.kz — действующая редакция)</span><textarea id="lt" placeholder="Статья 1. …"></textarea></label></div><p class="hint">Текст делится на статьи по «Статья N.» / «N-бап.». ИИ будет цитировать официальный текст, статьи появятся на странице закона. Повторный импорт заменяет прежний.</p><div class="btns"><button class="btn" id="im">Импортировать</button></div></div>' +
			'<div class="sec"><h2>Ссылки на adilet.zan.kz</h2><div class="group" id="lk"><div class="empty">…</div></div><div class="btns"><button class="btn btn--line" id="ck">Проверить сейчас</button></div><p class="hint">Автоматически — раз в неделю. Ищется отметка «утратил силу».</p></div>' +
			'<div class="sec"><h2>Каталог</h2><div class="group" id="ll"><div class="empty">…</div></div></div>');
		var laws = [];
		function draw() {
			api('laws').then(function (j) {
				laws = j.laws;
				document.getElementById('lw').innerHTML = laws.map(function (l) { return '<option value="' + esc(l.id) + '">' + esc(l.ru.slice(0, 90)) + '</option>'; }).join('');
				document.getElementById('ll').innerHTML = laws.map(function (l) { var im = l.imported || {}, tags = Object.keys(im).map(function (k) { return '<span class="badge ok">' + k + ' ' + im[k].n + '</span>'; }).join(' ') + (l.doc ? ' <button class="btn btn--line btn--sm" data-ad="' + esc(l.id) + '" data-lg="kz">adilet қаз</button><button class="btn btn--line btn--sm" data-ad="' + esc(l.id) + '" data-lg="ru">adilet рус</button>' : ''); return '<div class="row"><span class="row__main"><span class="row__t">' + esc(l.ru) + '</span><span class="row__s">' + esc(l.kz) + '</span></span><span class="row__v">' + l.articles + ' ст. ' + tags + ' ' + (Object.keys(im).length ? '<button class="btn btn--danger btn--sm" data-del="' + esc(l.id) + '" data-lg="' + Object.keys(im)[0] + '">Удалить ' + Object.keys(im)[0] + '</button>' : '') + ' <a href="' + esc(l.url) + '" target="_blank" rel="noopener">↗</a></span></div>'; }).join('');
			});
			api('links').then(function (j) { document.getElementById('lk').innerHTML = j.rows && j.rows.length ? '<div class="row"><span class="row__main"><span class="row__t">Последняя проверка</span><span class="row__s">' + esc(date(j.ts)) + '</span></span></div>' + j.rows.map(function (r) { return '<a class="row" href="' + esc(r.url) + '" target="_blank" rel="noopener"><span class="row__main"><span class="row__t">' + esc(r.id) + '</span><span class="row__s">' + esc(r.url) + '</span></span><span class="badge ' + (r.status === 'ok' ? 'ok' : 'warn') + '">' + esc(r.status) + ' ' + (r.code || '') + '</span></a>'; }).join('') : '<div class="empty">Ещё не проверялись</div>'; });
		}
		v.addEventListener('click', function (e) {
			if (e.target.id === 'im') { var t = document.getElementById('lt').value; if (!t.trim()) { toast('Вставьте текст'); return; } e.target.disabled = true; api('import', { law: document.getElementById('lw').value, lang: document.getElementById('lg').value, url: document.getElementById('lu').value, text: t }).then(function (j) { toast(j.n ? 'Импортировано статей: ' + j.n : 'Статьи не найдены — нужен формат «Статья N.»'); if (j.n) document.getElementById('lt').value = ''; draw(); }).finally(function () { e.target.disabled = false; }); }
			if (e.target.id === 'ck') { e.target.disabled = true; e.target.textContent = 'Проверяю…'; api('links', {}).then(function () { toast('Готово'); draw(); }).finally(function () { e.target.disabled = false; e.target.textContent = 'Проверить сейчас'; }); }
			var ad = e.target.closest('[data-ad]'); if (ad) { ad.disabled = true; ad.textContent = '…'; api('adilet', { law: ad.getAttribute('data-ad'), lang: ad.getAttribute('data-lg') }).then(function (j) { toast(j.ok ? 'Загружено статей: ' + j.n : j.error); draw(); }).catch(function (x) { toast(x.message); draw(); }); return; }
			if (e.target.id === 'aa') {
				var jobs = []; laws.forEach(function (l) { if (l.doc) { jobs.push([l.id, 'ru']); jobs.push([l.id, 'kz']); } });
				var bar = document.getElementById('ap'), txt = document.getElementById('apt'), i = 0, ok = 0, fail = 0; bar.hidden = false; e.target.disabled = true;
				(function next() { if (i >= jobs.length) { txt.textContent = 'Готово: ' + ok + ' загружено, ' + fail + ' с ошибкой'; e.target.disabled = false; draw(); return; } var jb = jobs[i++]; txt.textContent = (i) + ' / ' + jobs.length + ' · ' + jb[0] + ' · ' + jb[1]; bar.firstChild.style.width = Math.round(i / jobs.length * 100) + '%'; api('adilet', { law: jb[0], lang: jb[1] }).then(function (j) { if (j.ok) ok++; else fail++; }).catch(function () { fail++; }).then(next); })();
				return;
			}
			var d = e.target.closest('[data-del]'); if (d && confirm('Удалить импортированный текст?')) api('articles/delete', { law: d.getAttribute('data-del'), lang: d.getAttribute('data-lg') }).then(function () { toast('Удалено'); draw(); });
		});
		draw();
	};

	/* ---------- блог ---------- */
	function shrinkImg(file, max) {
		return new Promise(function (ok, no) { var img = new Image(), u = URL.createObjectURL(file); img.onload = function () { var k = Math.min(1, max / Math.max(img.width, img.height)), c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u); ok(c.toDataURL('image/jpeg', .85)); }; img.onerror = no; img.src = u; });
	}
	S.blog = function () {
		var posts = [];
		var v = shell('#/blog', 'Блог', 'Статьи на главной странице сайта (қазақша и по‑русски)', '<div class="btns" style="margin:0 0 12px"><button class="btn" id="bn">+ Новая статья</button></div><div class="group" id="bl"><div class="empty">Загрузка…</div></div>');
		function draw() { document.getElementById('bl').innerHTML = posts.length ? posts.map(function (p, i) { return '<button class="row" data-p="' + i + '"><span class="ic" style="--tint:#D97706">' + svg('news', 18) + '</span><span class="row__main"><span class="row__t">' + esc(p.title_kz || p.title_ru) + '</span><span class="row__s">' + esc(p.date + ' · ' + (p.title_ru || '')) + '</span></span><span class="row__v">' + (p.status === 'draft' ? '<span class="badge warn">черновик</span>' : '<span class="badge ok">опубликовано</span>') + '</span><span class="chev">' + svg('chev', 18) + '</span></button>'; }).join('') : '<div class="empty">Статей нет</div>'; }
		api('blog').then(function (j) { posts = j.posts; draw(); });
		v.addEventListener('click', function (e) { if (e.target.id === 'bn') edit({ date: new Date().toISOString().slice(0, 10), status: 'publish', tag: 'project' }); var b = e.target.closest('[data-p]'); if (b) edit(posts[+b.getAttribute('data-p')]); });
		function edit(p) {
			var f = function (k, label, ta, h) { return '<label class="field"><span>' + label + '</span>' + (ta ? '<textarea data-k="' + k + '" style="min-height:' + (h || 160) + 'px">' + esc(p[k] || '') + '</textarea>' : '<input data-k="' + k + '" value="' + esc(p[k] || '') + '">') + '</label>'; };
			sheet(p.id ? 'Редактировать статью' : 'Новая статья', '<div class="group"><div class="field"><span>Обложка</span><div class="cover" id="cv" style="' + (p.cover ? 'background-image:url(' + esc(p.cover) + ')' : '') + '"></div><div class="btns"><label class="btn btn--line btn--sm">' + svg('img', 16) + 'Загрузить фото<input type="file" accept="image/*" id="cf" hidden></label>' + (p.cover ? '<button class="btn btn--danger btn--sm" id="cr">Убрать</button>' : '') + '</div></div>' +
				f('title_kz', 'Заголовок · қазақша') + f('title_ru', 'Заголовок · по‑русски') + f('excerpt_kz', 'Кратко · қазақша', 1, 60) + f('excerpt_ru', 'Кратко · по‑русски', 1, 60) + f('body_kz', 'Текст · қазақша (## подзаголовок, - список, **жирный**)', 1, 220) + f('body_ru', 'Текст · по‑русски', 1, 220) + '<div class="btns"><label class="btn btn--line btn--sm">' + svg('img', 16) + 'Вставить фото в текст<input type="file" accept="image/*" id="bf" hidden></label></div>' +
				'<label class="field"><span>Рубрика</span><select data-k="tag">' + [['project', 'О проекте'], ['cyber', 'Кибербезопасность'], ['labour', 'Труд'], ['family', 'Семья'], ['tax', 'Налоги'], ['news', 'Новости']].map(function (o) { return '<option value="' + o[0] + '"' + (p.tag === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></label>' +
				'<label class="field"><span>Дата</span><input type="date" data-k="date" value="' + esc(p.date || '') + '"></label><label class="field switch"><span>Опубликовано (иначе — черновик)</span><input type="checkbox" id="pub"' + (p.status !== 'draft' ? ' checked' : '') + '></label></div>' +
				'<div class="btns"><button class="btn" id="ps">Сохранить</button>' + (p.id ? '<button class="btn btn--danger" id="pd">Удалить</button>' : '') + '</div>', function (box, close) {
				var cover = p.cover || '';
				box.querySelector('#cf').addEventListener('change', function (e) { var file = e.target.files[0]; if (!file) return; toast('Загрузка…'); shrinkImg(file, 1600).then(function (d) { return api('upload', { image: d }); }).then(function (j) { cover = j.url; box.querySelector('#cv').style.backgroundImage = 'url(' + j.url + ')'; toast('Фото загружено'); }).catch(function (x) { toast(x.message); }); });
				var lastTa = box.querySelector('[data-k="body_ru"]'); box.querySelectorAll('textarea[data-k^="body"]').forEach(function (ta) { ta.addEventListener('focus', function () { lastTa = ta; }); });
				box.querySelector('#bf').addEventListener('change', function (e) { var file = e.target.files[0]; if (!file) return; toast('Загрузка…'); shrinkImg(file, 1600).then(function (d) { return api('upload', { image: d }); }).then(function (j) { var ta = lastTa, pos = ta.selectionStart || ta.value.length, ins = '\n\n![](' + j.url + ')\n\n'; ta.value = ta.value.slice(0, pos) + ins + ta.value.slice(pos); toast('Фото вставлено в текст'); e.target.value = ''; }).catch(function (x) { toast(x.message); }); });
				var cr = box.querySelector('#cr'); if (cr) cr.addEventListener('click', function () { cover = ''; box.querySelector('#cv').style.backgroundImage = ''; });
				box.querySelector('#ps').addEventListener('click', function () {
					var d = { id: p.id || 0, cover: cover, status: box.querySelector('#pub').checked ? 'publish' : 'draft' };
					box.querySelectorAll('[data-k]').forEach(function (el) { d[el.getAttribute('data-k')] = el.value; });
					if (!d.title_kz && !d.title_ru) { toast('Нужен заголовок'); return; }
					if (!d.title_kz) d.title_kz = d.title_ru; if (!d.body_kz) d.body_kz = d.body_ru;
					api('blog', { post: d }).then(function (j) { posts = j.posts; draw(); toast('Сохранено'); close(); }).catch(function (x) { toast(x.message); });
				});
				var pd = box.querySelector('#pd'); if (pd) pd.addEventListener('click', function () { if (confirm('Удалить статью?')) api('blog/delete', { id: p.id }).then(function (j) { posts = j.posts; draw(); toast('Удалено'); close(); }); });
			});
		}
	};

	S.news = function () {
		var items = [];
		var v = shell('#/news', 'Новости законодательства', 'Блок «Изменения в законодательстве» на главной', '<div class="sec"><div class="group" id="nl"></div><div class="btns"><button class="btn btn--line" id="na">+ Добавить</button><button class="btn" id="ns">Сохранить</button></div></div><div class="sec"><h2>Встроенные</h2><div class="group" id="nb"></div></div>');
		function draw() {
			document.getElementById('nl').innerHTML = items.length ? items.map(function (n, i) { return '<div class="field" data-n="' + i + '"><span>Дата · қазақша · по‑русски <button class="btn btn--danger btn--sm" data-x="' + i + '" style="float:right">Удалить</button></span><input type="date" data-k="date" value="' + esc(n.date) + '"><textarea data-k="kz" style="min-height:60px" placeholder="Қазақша">' + esc(n.kz) + '</textarea><textarea data-k="ru" style="min-height:60px" placeholder="По-русски">' + esc(n.ru) + '</textarea></div>'; }).join('') : '<div class="empty">Нет своих новостей</div>';
		}
		api('news').then(function (j) { items = j.items; draw(); document.getElementById('nb').innerHTML = j.builtin.map(function (n) { return '<div class="row"><span class="row__main"><span class="row__t">' + esc(n.ru) + '</span><span class="row__s">' + esc(n.date) + '</span></span></div>'; }).join(''); });
		v.addEventListener('input', function (e) { var f = e.target.closest('[data-n]'); if (f) items[+f.getAttribute('data-n')][e.target.getAttribute('data-k')] = e.target.value; });
		v.addEventListener('click', function (e) {
			if (e.target.id === 'na') { items.unshift({ date: new Date().toISOString().slice(0, 10), kz: '', ru: '' }); draw(); }
			if (e.target.id === 'ns') api('news', { items: items }).then(function (j) { items = j.items; draw(); toast('Сохранено'); });
			var x = e.target.closest('[data-x]'); if (x) { items.splice(+x.getAttribute('data-x'), 1); draw(); }
		});
	};

	S.users = function () {
		var roles = {}, page = 1, q = '';
		var v = shell('#/users', 'Пользователи', 'Аккаунты сайта и роли сотрудников', '<div class="group"><label class="field"><input id="uq" placeholder="Поиск по имени или email"></label></div><div class="sec"><div class="group" id="ul"></div><div class="more" id="um"></div></div><p class="hint" style="margin:0 16px">Роли: Администратор — всё, кроме пользователей; Модератор — диалоги ИИ; Контент‑менеджер — законы и новости; Аналитик — статистика. Super Admin — администратор WordPress.</p>');
		var rows = [];
		function load(reset) {
			if (reset) { rows = []; page = 1; }
			api('users?page=' + page + '&q=' + encodeURIComponent(q)).then(function (j) {
				roles = j.roles; rows = rows.concat(j.rows);
				document.getElementById('ul').innerHTML = rows.length ? rows.map(function (u, i) { return '<button class="row" data-u="' + i + '"><span class="row__main"><span class="row__t">' + esc(u.name) + '</span><span class="row__s">' + esc(u.email + ' · ' + date(u.registered)) + '</span></span><span class="badge">' + esc(u.roleName) + '</span><span class="chev">' + svg('chev', 18) + '</span></button>'; }).join('') : '<div class="empty">Нет пользователей</div>';
				document.getElementById('um').innerHTML = rows.length < j.total ? '<button class="btn btn--line btn--sm">Показать ещё</button>' : '';
			});
		}
		var tq = 0;
		document.getElementById('uq').addEventListener('input', function (e) { clearTimeout(tq); tq = setTimeout(function () { q = e.target.value.trim(); load(true); }, 300); });
		v.addEventListener('click', function (e) {
			if (e.target.closest('#um button')) { page++; load(); return; }
			var b = e.target.closest('[data-u]'); if (!b) return;
			var u = rows[+b.getAttribute('data-u')];
			if (u.role === 'administrator' || u.id === B.me.id) { toast('Эту роль нельзя изменить здесь'); return; }
			sheet(u.name, '<div class="group">' + ['subscriber', 'alash_admin', 'alash_moderator', 'alash_content', 'alash_analyst'].map(function (r) { return '<button class="row" data-r="' + r + '"><span class="row__main"><span class="row__t">' + esc(roles[r]) + '</span></span>' + (u.role === r ? '<span class="badge ok">✓</span>' : '') + '</button>'; }).join('') + '</div>', function (box, close) {
				box.addEventListener('click', function (ev) { var r = ev.target.closest('[data-r]'); if (r) api('users/role', { id: u.id, role: r.getAttribute('data-r') }).then(function () { toast('Роль изменена'); close(); load(true); }).catch(function (x) { toast(x.message); }); });
			});
		});
		load(true);
	};

	S.ai = function () {
		var v = shell('#/ai', 'ИИ', 'ALASH LAW AI и ALASH CYBER AI (Google Gemini)', '<div class="empty">Загрузка…</div>');
		api('ai').then(function (s) {
			v.innerHTML = (s.lastError ? '<div class="group"><div class="row"><span class="row__main"><span class="row__t" style="color:var(--bad)">Последняя ошибка</span><span class="row__s wrap2">' + esc(s.lastError) + '</span></span></div></div>' : '') +
				'<div class="sec"><h2>API‑ключи Gemini · ' + s.keys.length + '</h2><div class="group">' + (s.keys.length ? s.keys.map(function (k, i) { return '<div class="row"><span class="ic" style="--tint:#4F46E5">' + svg('ai', 18) + '</span><span class="row__main"><span class="row__t" style="font-family:ui-monospace,monospace">' + esc(k) + '</span><span class="row__s">Ключ ' + (i + 1) + '</span></span><button class="btn btn--danger btn--sm" data-rk="' + i + '">Удалить</button></div>'; }).join('') : '<div class="row"><span class="row__main"><span class="row__t">Ключей нет</span><span class="row__s">Без ключа Алаш отвечает только из базы законов</span></span></div>') + (s.constKey ? '<div class="row"><span class="row__main"><span class="row__t">+ ключ из wp-config.php</span></span></div>' : '') + '<label class="field"><span>Добавить ключи (можно несколько — по одному в строке). Запросы делятся между ключами по кругу.</span><textarea id="ak" style="min-height:70px" placeholder="AIza…"></textarea></label></div><div class="btns"><button class="btn" id="aadd">Добавить ключи</button></div></div><div class="sec"><h2>Модель</h2><div class="group"><label class="field"><span>Модель (последняя рабочая: ' + esc(s.modelOk || '—') + ')</span><input id="am" value="' + esc(s.model) + '"></label><label class="field switch"><span>Поиск Google и источники в ответах</span><input type="checkbox" id="ag"' + (s.grounding ? ' checked' : '') + '></label></div>' +
				'<div class="sec"><h2>Лимиты</h2><div class="group"><label class="field"><span>Сообщений за 10 минут с одного устройства</span><input type="number" id="ap" value="' + s.per_ip + '"></label><label class="field"><span>Сообщений в сутки всего (0 — без лимита)</span><input type="number" id="ad" value="' + s.daily + '"></label><label class="field"><span>Хранить журнал, дней</span><input type="number" id="ar" value="' + s.keep_days + '"></label></div></div>' +
				'<div class="btns"><button class="btn" id="as">Сохранить</button> <button class="btn btn--line" id="apr">Проверить ИИ</button></div><div class="group" id="aprr" hidden></div></div>' +
				'<div class="sec"><h2>Тестирование (ТЗ, раздел 8)</h2><p class="hint" style="margin:0 16px 8px">Контрольные вопросы по каждой отрасли права и кибербезопасности на двух языках, плюс проверка отказа. Ответы попадают в «Диалоги → Тесты», там отмечайте «Верно / Ошибка».</p><div class="btns" style="margin:0 0 12px"><button class="btn btn--line" id="ta">Запустить все</button> <span id="tp" class="row__s"></span></div><div class="group">' +
				s.tests.map(function (t, i) { return '<div class="qa" data-t="' + i + '"><b>' + esc(t[2]) + '</b><span class="badge">' + t[0].toUpperCase() + ' ' + t[1] + '</span> <button class="btn btn--line btn--sm" data-one="' + i + '">Тест</button><div class="pre" style="margin-top:8px"></div></div>'; }).join('') + '</div></div>';
			function save(extra) { return api('ai', Object.assign({ model: v.querySelector('#am').value, grounding: v.querySelector('#ag').checked, per_ip: +v.querySelector('#ap').value, daily: +v.querySelector('#ad').value, keep_days: +v.querySelector('#ar').value, addKeys: '' }, extra || {})).then(function () { toast('Сохранено'); S.ai(); }); }
			v.querySelector('#as').addEventListener('click', function () { save(); });
			v.querySelector('#apr').addEventListener('click', function (e) { var btn = e.target, box = v.querySelector('#aprr'); btn.disabled = true; box.hidden = false; box.innerHTML = '<div class="row"><span class="row__main"><span class="row__t">Проверяем каждый ключ…</span></span></div>'; api('ai/probe', {}).then(function (j) { box.innerHTML = j.rows.map(function (r) { return '<div class="row"><span class="row__main"><span class="row__t" style="color:' + (r.ok ? 'var(--ok,#1E9E5A)' : 'var(--bad)') + '">' + (r.ok ? 'Работает' : 'Ошибка') + ' · <span style="font-family:ui-monospace,monospace">' + esc(r.key) + '</span></span><span class="row__s wrap2">' + esc(r.text) + '</span></span></div>'; }).join(''); }).catch(function (x) { box.innerHTML = '<div class="row"><span class="row__main"><span class="row__t" style="color:var(--bad)">' + esc(x.message) + '</span></span></div>'; }).then(function () { btn.disabled = false; }); });
			v.querySelector('#aadd').addEventListener('click', function () { var k = v.querySelector('#ak').value.trim(); if (!k) { toast('Вставьте ключ'); return; } save({ addKeys: k }); });
			v.querySelectorAll('[data-rk]').forEach(function (b) { b.addEventListener('click', function () { if (confirm('Удалить этот ключ?')) save({ removeKey: +b.getAttribute('data-rk') }); }); });
			function run(i) {
				var t = s.tests[i], box = v.querySelector('[data-t="' + i + '"] .pre'); box.textContent = '…';
				return api('ai/test', { q: t[2], mode: t[0], lang: t[1] }).then(function (j) { box.textContent = j.ok ? '[' + j.model + ' · источников: ' + (j.sources || []).length + ']\n\n' + j.reply : 'Ошибка: ' + j.error; }).catch(function (x) { box.textContent = x.message; });
			}
			v.addEventListener('click', function (e) { var b = e.target.closest('[data-one]'); if (b) run(+b.getAttribute('data-one')); });
			v.querySelector('#ta').addEventListener('click', function (e) { var i = 0, btn = e.target; btn.disabled = true; (function next() { if (i >= s.tests.length) { btn.disabled = false; v.querySelector('#tp').textContent = 'Готово'; return; } v.querySelector('#tp').textContent = (i + 1) + ' / ' + s.tests.length; run(i++).then(next); })(); });
		}).catch(function (x) { v.innerHTML = '<div class="empty">' + esc(x.message) + '</div>'; });
	};

	S.audit = function () {
		var v = shell('#/audit', 'Журнал действий', 'Кто и что менял в панели', '<div class="group" id="al"><div class="empty">…</div></div>');
		var names = { dialog_review: 'Проверка диалога', laws_import: 'Импорт закона', laws_delete: 'Удаление текста закона', laws_check_links: 'Проверка ссылок', news_save: 'Новости', user_role: 'Смена роли', ai_settings: 'Настройки ИИ', user_register: 'Регистрация на сайте' };
		api('audit').then(function (j) { document.getElementById('al').innerHTML = j.rows.length ? j.rows.map(function (r) { return '<div class="row"><span class="row__main"><span class="row__t">' + esc(names[r.action] || r.action) + '</span><span class="row__s">' + esc((r.name || '—') + ' · ' + date(r.ts) + ' · ' + (r.detail || '')) + '</span></span></div>'; }).join('') : '<div class="empty">Пусто</div>'; });
	};

	function sheet(title, html, fn) {
		var s = document.createElement('div'); s.className = 'sheet';
		s.innerHTML = '<div class="sheet__in"><div class="sheet__h"><h3>' + esc(title) + '</h3><button class="btn btn--line btn--sm" data-c>Закрыть</button></div>' + html + '</div>';
		document.body.appendChild(s);
		var close = function () { s.remove(); };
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
		api('bootstrap').then(function (j) { B = j; route(); }).catch(function (x) { if (x.status === 401 || x.status === 403) login(x.status === 403 && C.logged ? 'У этого аккаунта нет доступа к панели.' : ''); else app.innerHTML = '<div class="login"><div class="login__in g"><h1>ALASH<span>ADMIN</span></h1><p class="err">' + esc(x.message) + '</p><p>REST API WordPress недоступен. Проверьте: Настройки → Постоянные ссылки → «Сохранить»; плагины безопасности не должны блокировать /wp-json/.</p></div></div>'; });
	}
	if ('serviceWorker' in navigator && C.sw) navigator.serviceWorker.register(C.sw).catch(function () {});
	if (!C.logged) login(); else start();
})();
