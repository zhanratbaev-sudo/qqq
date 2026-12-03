/*!
 * ALASHLAW — Қауым: лента в стиле Threads на странице «Блог».
 * Маршруты: #/blog (Лента · Жаңалықтар · Мақалалар) · #/t/<id> (пост и ответы) · #/u/<id> (профиль)
 * Мат на казахском, русском и английском отклоняет сервер (ALC_Filter).
 */
(function () {
	'use strict';
	var A = window.ALASH, C = window.ALASH_COMMUNITY || {};
	if (!A || !A.page || !C.api) return;
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var esc = A.esc, ic = function (n, s) { return A.icon(n, s ? { size: s } : undefined); };
	var TX = {
		kz: {
			title: 'Қауым', lead: 'Құқықтық жағдайыңызбен бөлісіңіз, басқалардың тәжірибесін оқыңыз, заң аясында шешім табыңыз.',
			feed: 'Лента', news: 'Жаңалықтар', articles: 'Мақалалар', top: 'Ұсынылған', fresh: 'Жаңа',
			ph: 'Жағдайыңызды бөлісіңіз…', post: 'Жариялау', reply: 'Жауап беру', reply_ph: 'Жауап жазыңыз…', replies: 'Жауаптар', no_replies: 'Әзірге жауап жоқ. Бірінші болыңыз.',
			anon: 'Аноним ретінде жариялау', topic: 'Тақырып (міндетті емес)', rules: 'Мат сөздерге, қорлауға және жеке деректерді (ЖСН, телефон, мекенжай) жариялауға тыйым салынады. Бұл — заң кеңесі емес, тәжірибе алмасу.',
			empty: 'Әзірге жазба жоқ. Бірінші болып жазыңыз!', more: 'Тағы көрсету', pending: 'Жазба модераторға жіберілді — тексерілгеннен кейін шығады.', posted: 'Жарияланды',
			del: 'Жою', del_q: 'Жазбаны жою керек пе?', report: 'Шағымдану', reported: 'Шағым жіберілді. Рахмет!', share: 'Сілтемені көшіру', copied: 'Сілтеме көшірілді',
			profile: 'Профиль', posts: 'Жазбалар', since: 'Тіркелген', ask: 'Alash.ai-дан сұрау', back: 'Лента', write: 'Жазу', login_need: 'Жазу үшін кіріңіз',
			reasons: ['Мат немесе қорлау', 'Жеке деректер', 'Спам немесе жарнама', 'Заңсыз әрекетке шақыру'], anon_name: 'Аноним', now: 'қазір', m: 'мин', h: 'сағ', d: 'күн', post_t: 'Жазба', count: 'жазба'
		},
		ru: {
			title: 'Сообщество', lead: 'Поделитесь своей правовой ситуацией, читайте опыт других и находите решения в рамках закона.',
			feed: 'Лента', news: 'Новости', articles: 'Статьи', top: 'Рекомендации', fresh: 'Новое',
			ph: 'Поделитесь своей ситуацией…', post: 'Опубликовать', reply: 'Ответить', reply_ph: 'Напишите ответ…', replies: 'Ответы', no_replies: 'Пока нет ответов. Будьте первым.',
			anon: 'Опубликовать анонимно', topic: 'Тема (необязательно)', rules: 'Запрещены мат, оскорбления и публикация личных данных (ИИН, телефон, адрес). Это обмен опытом, а не юридическая консультация.',
			empty: 'Пока нет записей. Напишите первым!', more: 'Показать ещё', pending: 'Запись отправлена модератору — появится после проверки.', posted: 'Опубликовано',
			del: 'Удалить', del_q: 'Удалить запись?', report: 'Пожаловаться', reported: 'Жалоба отправлена. Спасибо!', share: 'Скопировать ссылку', copied: 'Ссылка скопирована',
			profile: 'Профиль', posts: 'Записи', since: 'С нами с', ask: 'Спросить Alash.ai', back: 'Лента', write: 'Написать', login_need: 'Войдите, чтобы писать',
			reasons: ['Мат или оскорбления', 'Личные данные', 'Спам или реклама', 'Призыв к незаконным действиям'], anon_name: 'Аноним', now: 'сейчас', m: 'мин', h: 'ч', d: 'дн', post_t: 'Запись', count: 'записей'
		}
	};
	function tx(k) { var l = A.lang(); return TX[l] && TX[l][k] != null ? TX[l][k] : TX.kz[k]; }

	/* ---------- сеть ---------- */
	function req(path, body, retried) {
		var h = { 'Content-Type': 'application/json' }; if (A.account.nonce) h['X-WP-Nonce'] = A.account.nonce;
		return fetch(C.api + path, { method: body ? 'POST' : 'GET', headers: h, credentials: 'include', body: body ? JSON.stringify(body) : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
				if (r.status === 403 && j.code === 'rest_cookie_invalid_nonce' && !retried) return A.api('account/me').then(function (m) { if (m && m.nonce) A.account.nonce = m.nonce; return req(path, body, true); }).catch(function () { return req(path, body, true); });
				if (!r.ok) { var e = new Error(j.message || r.status); e.status = r.status; throw e; } return j; }); });
	}
	function msg(e) { var m = String(e && e.message || ''); var p = m.split(' / '); return p.length === 2 ? (A.lang() === 'ru' ? p[1] : p[0]) : m; }
	function needLogin() { if (A.user()) return false; A.toast(tx('login_need')); A.openAuth(); return true; }

	/* ---------- разметка ---------- */
	function ago(iso) {
		var s = (Date.now() - new Date(iso).getTime()) / 1000;
		if (s < 60) return tx('now'); if (s < 3600) return Math.floor(s / 60) + ' ' + tx('m'); if (s < 86400) return Math.floor(s / 3600) + ' ' + tx('h'); if (s < 86400 * 7) return Math.floor(s / 86400) + ' ' + tx('d');
		return A.fmtDate(String(iso).slice(0, 10));
	}
	function ava(a, big) { var cls = 'th-ava' + (big ? ' th-ava--big' : '') + (a.anon ? ' th-ava--anon' : ''); var inner = a.avatar ? '<img src="' + esc(a.avatar) + '" alt="">' : (a.anon ? ic('user', big ? 34 : 20) : esc((a.name || '?').charAt(0).toUpperCase())); return a.id ? '<a class="' + cls + '" href="#/u/' + a.id + '">' + inner + '</a>' : '<span class="' + cls + '">' + inner + '</span>'; }
	function linkify(t) { return esc(t).replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener nofollow ugc">$1</a>').replace(/\n/g, '<br>'); }
	function topicName(id) { var g = (A.db().groups || []).filter(function (x) { return x.id === id; })[0]; return g ? A.L(g) : ''; }
	function item(p, o) {
		o = o || {}; var a = p.author;
		return '<article class="th' + (o.big ? ' th--big' : '') + (o.reply ? ' th--reply' : '') + '" data-id="' + p.id + '">' + ava(a) +
			'<div class="th__main"><div class="th__head">' + (a.id ? '<a class="th__name" href="#/u/' + a.id + '">' + esc(a.name) + '</a>' : '<span class="th__name">' + esc(tx('anon_name')) + '</span>') +
			(a.staff ? '<span class="th__badge" title="ALASH LAW">' + ic('check', 12) + '</span>' : '') + (p.topic && topicName(p.topic) ? '<span class="th__topic">' + ic('chev', 12) + esc(topicName(p.topic)) + '</span>' : '') +
			'<span class="th__time">' + esc(ago(p.created)) + '</span><button type="button" class="th__more" data-more aria-label="…">' + ic('more', 18) + '</button></div>' +
			(p.status === 'pending' ? '<p class="th__pending">' + esc(tx('pending')) + '</p>' : '') +
			'<div class="th__body"' + (o.big || o.reply ? '' : ' data-open') + '>' + linkify(p.body) + '</div>' +
			'<div class="th__acts"><button type="button" class="th__act' + (p.liked ? ' is-on' : '') + '" data-like>' + ic(p.liked ? 'heartf' : 'heart', 20) + '<span>' + (p.likes || '') + '</span></button>' +
			(o.reply ? '' : '<a class="th__act" href="#/t/' + p.id + '">' + ic('chat', 20) + '<span>' + (p.replies || '') + '</span></a>') +
			'<button type="button" class="th__act" data-share>' + ic('send', 20) + '</button></div></div></article>';
	}

	/* ---------- окно «Написать» ---------- */
	var box = document.createElement('div'); box.className = 'al-sheet thc'; box.hidden = true;
	box.innerHTML = '<div class="al-sheet__panel" role="dialog" aria-modal="true"><button type="button" class="al-ib al-sheet__x" data-thc-x aria-label="×">' + ic('close') + '</button><div class="thc__body"></div></div>';
	document.getElementById('al').appendChild(box);
	function compose(parent, onDone) {
		if (needLogin()) return;
		var u = A.user(), groups = A.db().groups || [];
		$('.thc__body', box).innerHTML = '<div class="thc__head">' + ava({ id: 0, name: u.name, avatar: u.avatar }) + '<b>' + esc(u.name) + '</b><button type="button" class="btn btn--sm thc__top" data-thc-send>' + esc(parent ? tx('reply') : tx('post')) + '</button></div>' +
			'<form id="thc-f" class="form" novalidate><div class="thc__ta"><textarea name="body" rows="5" maxlength="3000" placeholder="' + esc(parent ? tx('reply_ph') : tx('ph')) + '"></textarea></div>' +
			(parent ? '' : '<p class="sub" style="margin:6px 4px 6px">' + esc(tx('topic')) + '</p><div class="chips" id="thc-topic">' + groups.map(function (g) { return '<button type="button" class="chip" data-tp="' + g.id + '">' + ic(g.icon) + esc(A.L(g)) + '</button>'; }).join('') + '</div>' +
				'<label class="thc__anon"><span>' + esc(tx('anon')) + '</span><span class="thc__sw"><input type="checkbox" name="anon"><i></i></span></label>') +
			'<p class="fine">' + esc(tx('rules')) + '</p><p class="err" hidden></p><div class="thc__foot"><span class="thc__count">0 / 3000</span><button class="btn">' + esc(parent ? tx('reply') : tx('post')) + '</button></div></form>';
		A.icon && window.ALI && ALI.fill(box);
		box.classList.remove('is-out'); box.hidden = false; document.body.classList.add('al-menu-open');
		var f = $('#thc-f', box), ta = f.body, topic = '', cnt = $('.thc__count', box);
		ta.addEventListener('input', function () { cnt.textContent = ta.value.length + ' / 3000'; });
		A.bindField(ta, { enter: '↵' });
		setTimeout(function () { if (ta._vf && A.kb()) A.kb().show(ta._vf); else ta.focus(); }, 150);
		/* поле текста всегда видно над клавиатурой */
		var panel = $('.al-sheet__panel', box), keep = function () { panel.scrollTop = 0; };
		setTimeout(keep, 200); setTimeout(keep, 500); ta.addEventListener('focus', keep); (ta._vf ? ta.parentNode : ta).addEventListener('click', keep);
		var tp = $('#thc-topic', box); if (tp) tp.addEventListener('click', function (e) { var b = e.target.closest('[data-tp]'); if (!b) return; var on = !b.classList.contains('is-on'); $$('.chip', tp).forEach(function (x) { x.classList.remove('is-on'); }); if (on) b.classList.add('is-on'); topic = on ? b.getAttribute('data-tp') : ''; });
		$('[data-thc-send]', box).addEventListener('click', function () { f.dispatchEvent(new Event('submit', { cancelable: true })); });
		f.addEventListener('submit', function (e) {
			e.preventDefault(); var er = $('.err', f), btn = $('.btn', f); er.hidden = true; btn.disabled = true;
			if (A.kb()) A.kb().hide();
			req('post', { body: ta.value, parent: parent || 0, anon: f.anon && f.anon.checked, topic: topic }).then(function (j) { close(); A.toast(j.pending ? tx('pending') : tx('posted')); if (onDone) onDone(j.post); })
				.catch(function (x) { er.textContent = msg(x); er.hidden = false; }).then(function () { btn.disabled = false; });
		});
	}
	function close() { if (box.hidden) return; if (A.kb()) A.kb().hide(); box.classList.add('is-out'); document.body.classList.remove('al-menu-open'); setTimeout(function () { box.hidden = true; box.classList.remove('is-out'); }, 250); }
	box.addEventListener('click', function (e) { if (e.target === box || e.target.closest('[data-thc-x]')) close(); });
	window.addEventListener('hashchange', close);

	/* меню «…»: удалить своё / пожаловаться / ссылка */
	function more(p, onDel) {
		var mine = p.mine, items = mine ? [['del', tx('del'), 'trash']] : (A.user() ? [['rep', tx('report'), 'alert']] : []);
		items.push(['share', tx('share'), 'ext']);
		var m = document.createElement('div'); m.className = 'al-sheet thm'; m.innerHTML = '<div class="al-sheet__panel"><div class="list list--sys">' + items.map(function (x) { return '<button type="button" class="row has-ic" data-m="' + x[0] + '"><span class="row__ic">' + ic(x[2]) + '</span><span class="row__main"><span class="row__t"' + (x[0] === 'del' || x[0] === 'rep' ? ' style="color:var(--bad)"' : '') + '>' + esc(x[1]) + '</span></span></button>'; }).join('') + '</div></div>';
		document.getElementById('al').appendChild(m);
		var done = function () { m.classList.add('is-out'); setTimeout(function () { m.remove(); }, 220); };
		m.addEventListener('click', function (e) {
			if (e.target === m) { done(); return; }
			var r0 = e.target.closest('[data-r]'); if (r0) { req('report', { id: p.id, reason: r0.getAttribute('data-r') }).then(function () { A.toast(tx('reported')); }).catch(function (x) { A.toast(msg(x)); }); done(); return; }
			var b = e.target.closest('[data-m]'); if (!b) return; var k = b.getAttribute('data-m');
			if (k === 'share') { share(p); done(); }
			if (k === 'del' && confirm(tx('del_q'))) req('delete', { id: p.id }).then(function () { done(); if (onDel) onDel(); }).catch(function (x) { A.toast(msg(x)); });
			if (k === 'rep') { $('.list', m).innerHTML = tx('reasons').map(function (r) { return '<button type="button" class="row" data-r="' + esc(r) + '"><span class="row__main"><span class="row__t">' + esc(r) + '</span></span></button>'; }).join(''); }
		});
	}
	function share(p) { var u = location.href.split('#')[0] + '#/t/' + p.id; if (navigator.share) navigator.share({ url: u }).catch(function () {}); else if (navigator.clipboard) navigator.clipboard.writeText(u).then(function () { A.toast(tx('copied')); }); }

	/* общий обработчик действий в списке */
	function bind(root, list, opts) {
		root.addEventListener('click', function (e) {
			var art = e.target.closest('.th'); if (!art) return; var p = list().filter(function (x) { return String(x.id) === art.getAttribute('data-id'); })[0]; if (!p) return;
			if (e.target.closest('[data-like]')) { if (needLogin()) return; var b = e.target.closest('[data-like]'); b.classList.add('is-pop'); req('like', { id: p.id }).then(function (j) { p.liked = j.liked; p.likes = j.likes; b.classList.toggle('is-on', j.liked); b.innerHTML = ic(j.liked ? 'heartf' : 'heart', 20) + '<span>' + (j.likes || '') + '</span>'; setTimeout(function () { b.classList.remove('is-pop'); }, 400); }); return; }
			if (e.target.closest('[data-share]')) { share(p); return; }
			if (e.target.closest('[data-more]')) { more(p, function () { art.remove(); if (opts && opts.onDel) opts.onDel(p); }); return; }
			if (e.target.closest('[data-open]') && !e.target.closest('a')) A.go('#/t/' + p.id);
		});
	}

	/* ---------- #/blog: Лента · Жаңалықтар · Мақалалар ---------- */
	var S = { tab: 'feed', sort: 'top' };
	function feedPage(p, q) {
		if (q && q.tab) S.tab = q.tab;
		var u = A.user();
		return '<div class="wrap wrap--narrow page c-post th-page"><div class="th-top">' + A.seg([['feed', tx('feed')], ['news', tx('news')], ['articles', tx('articles')]], S.tab, 'data-tab2').replace('class="seg"', 'class="seg seg--big"') + '</div>' +
			(S.tab === 'feed' ? '<div class="th-compose" data-compose>' + (u ? ava({ id: u.id, name: u.name, avatar: u.avatar }) : '<span class="th-ava">' + ic('user', 20) + '</span>') + '<span class="th-compose__ph">' + esc(tx('ph')) + '</span><span class="btn btn--sm">' + esc(tx('post')) + '</span></div>' +
				'<div class="th-sort">' + [['top', tx('top')], ['new', tx('fresh')]].map(function (x) { return '<button type="button" class="' + (S.sort === x[0] ? 'is-on' : '') + '" data-sort="' + x[0] + '">' + esc(x[1]) + '</button>'; }).join('') + '</div>' +
				'<div id="th-list" class="th-list"><div class="th-skel"></div><div class="th-skel"></div><div class="th-skel"></div></div><div class="th-more" id="th-more"></div>' : '<div class="posts" id="th-posts" style="margin-top:14px"></div>') +
			A.foot() + '</div><button type="button" class="th-fab" data-compose aria-label="' + esc(tx('write')) + '">' + ic('plus', 26) + '</button>';
	}
	function feedAfter() {
		var main = document.getElementById('al-main'), page = 1, list = [];
		A.segThumb(main, true);
		main.onclick = function (e) {
			var t = e.target.closest('[data-tab2]'); if (t) { S.tab = t.getAttribute('data-tab2'); history.replaceState(null, '', '#/blog' + (S.tab === 'feed' ? '' : '?tab=' + S.tab)); A.rerender(); return; }
			var s = e.target.closest('[data-sort]'); if (s) { S.sort = s.getAttribute('data-sort'); $$('[data-sort]', main).forEach(function (x) { x.classList.toggle('is-on', x === s); }); page = 1; list = []; load(); return; }
			if (e.target.closest('[data-compose]')) compose(0, function (np) { if (np.status === 'publish') { list.unshift(np); draw(); } });
			if (e.target.closest('#th-more button')) { page++; load(); }
		};
		$$('.th-fab').forEach(function (f) { f.onclick = function () { compose(0, function (np) { if (np.status === 'publish') { list.unshift(np); draw(); } }); }; });
		if (S.tab !== 'feed') {
			A.posts().then(function (b) { var el = $('#th-posts'); if (!el) return; var l = b.filter(function (x) { return S.tab === 'news' ? x.tag === 'news' : x.tag !== 'news'; }); el.innerHTML = l.map(A.postCard).join('') || '<p class="empty">—</p>'; window.ALI && ALI.fill(el); });
			return;
		}
		var el = $('#th-list');
		bind(el, function () { return list; }, { onDel: function (p) { list = list.filter(function (x) { return x !== p; }); } });
		function draw() { var e2 = $('#th-list'); if (!e2) return; e2.innerHTML = list.length ? list.map(function (x) { return item(x); }).join('') : '<p class="empty">' + esc(tx('empty')) + '</p>'; window.ALI && ALI.fill(e2); }
		function load() { req('feed?sort=' + S.sort + '&page=' + page).then(function (j) { list = page === 1 ? j.posts : list.concat(j.posts); draw(); var m = $('#th-more'); if (m) m.innerHTML = j.more ? '<button type="button" class="btn btn--plain btn--sm">' + esc(tx('more')) + '</button>' : ''; }).catch(function (x) { var e2 = $('#th-list'); if (e2) e2.innerHTML = '<p class="empty">' + esc(msg(x)) + '</p>'; }); }
		load();
	}
	A.page('blog', feedPage, feedAfter, { nav: 'blog', crumbs: function () { return [[A.t('home'), '#/'], [A.t('blog')]]; } });

	/* ---------- #/t/<id>: пост и ответы ---------- */
	A.page('t', function () { return '<div class="wrap wrap--narrow page th-page"><div id="th-one"><div class="th-skel"></div></div>' + A.foot() + '</div>'; }, function (p) {
		var id = p[1], post = null, replies = [];
		var root = $('#th-one');
		function draw() {
			if (!root || !document.body.contains(root)) return;
			root.innerHTML = item(post, { big: true }) +
				'<div class="th-ask"><button type="button" class="btn btn--sm btn--plain" data-ask-ai data-ai-only>' + ic('sparkle') + esc(tx('ask')) + '</button></div>' +
				'<p class="sub" style="margin-left:4px">' + esc(tx('replies')) + ' · ' + replies.length + '</p><div class="th-list">' + (replies.length ? replies.map(function (r) { return item(r, { reply: true }); }).join('') : '<p class="empty" style="padding:20px">' + esc(tx('no_replies')) + '</p>') + '</div>' +
				'<div class="th-compose" data-reply>' + (A.user() ? ava({ id: 0, name: A.user().name, avatar: A.user().avatar }) : '<span class="th-ava">' + ic('user', 20) + '</span>') + '<span class="th-compose__ph">' + esc(tx('reply_ph')) + '</span><span class="btn btn--sm">' + esc(tx('reply')) + '</span></div>';
			window.ALI && ALI.fill(root);
		}
		bind(root, function () { return [post].concat(replies); }, { onDel: function (x) { if (x === post) A.go('#/blog'); else { replies = replies.filter(function (r) { return r !== x; }); post.replies = Math.max(0, post.replies - 1); draw(); } } });
		root.addEventListener('click', function (e) {
			if (e.target.closest('[data-reply]')) compose(post.id, function (np) { if (np.status === 'publish') { replies.push(np); post.replies++; draw(); } });
			if (e.target.closest('[data-ask-ai]')) { A._pendingAsk = post.body; A.go('#/ai'); }
		});
		req('post/' + encodeURIComponent(id)).then(function (j) { post = j.post; replies = j.replies; draw(); A.setCrumbs([[A.t('home'), '#/'], [A.t('blog'), '#/blog'], [tx('post_t')]]); }).catch(function (x) { root.innerHTML = '<p class="empty">' + esc(msg(x)) + '</p>'; });
	}, { nav: 'blog', crumbs: function () { return [[A.t('home'), '#/'], [A.t('blog'), '#/blog'], [tx('post_t')]]; } });

	/* ---------- #/u/<id>: профиль ---------- */
	var UT = 'posts';
	A.page('u', function () { return '<div class="wrap wrap--narrow page th-page"><div id="th-user"><div class="th-skel"></div></div>' + A.foot() + '</div>'; }, function (p) {
		var root = $('#th-user'), data = null;
		function draw() {
			var u = data.user, l = UT === 'posts' ? data.posts : data.replies;
			root.innerHTML = '<section class="th-prof"><div class="th-prof__t"><h1>' + esc(u.name) + '</h1>' + (u.nick ? '<p>@' + esc(u.nick) + '</p>' : '') + '<p class="fine">' + esc(tx('since')) + ' ' + esc(A.fmtDate(u.since)) + ' · ' + u.count + ' ' + esc(tx('count')) + '</p></div>' + ava(u, true) + '</section>' +
				(data.self ? '<div class="th-prof__acts"><a class="btn btn--plain btn--sm" href="#/kabinet">' + ic('user', 16) + esc(tx('profile')) + '</a><button type="button" class="btn btn--sm" data-compose>' + ic('pen', 16) + esc(tx('write')) + '</button></div>' : '') +
				'<div class="th-sort th-sort--line">' + [['posts', tx('posts')], ['replies', tx('replies')]].map(function (x) { return '<button type="button" class="' + (UT === x[0] ? 'is-on' : '') + '" data-ut="' + x[0] + '">' + esc(x[1]) + '</button>'; }).join('') + '</div>' +
				'<div class="th-list">' + (l.length ? l.map(function (x) { return item(x, { reply: UT === 'replies' }); }).join('') : '<p class="empty">' + esc(tx('empty')) + '</p>') + '</div>';
			window.ALI && ALI.fill(root);
			A.setCrumbs([[A.t('home'), '#/'], [A.t('blog'), '#/blog'], [u.name]]);
		}
		bind(root, function () { return data ? data.posts.concat(data.replies) : []; });
		root.addEventListener('click', function (e) { var b = e.target.closest('[data-ut]'); if (b) { UT = b.getAttribute('data-ut'); draw(); } if (e.target.closest('[data-compose]')) compose(0, function () { A.rerender(); }); });
		req('user/' + encodeURIComponent(p[1])).then(function (j) { data = j; draw(); }).catch(function (x) { root.innerHTML = '<p class="empty">' + esc(msg(x)) + '</p>'; });
	}, { nav: 'blog', crumbs: function () { return [[A.t('home'), '#/'], [A.t('blog'), '#/blog'], [tx('profile')]]; } });
})();
