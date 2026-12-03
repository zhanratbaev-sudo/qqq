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
			ph: 'Жағдайыңызды бөлісіңіз…', ph2: 'Не болды? Жағдайыңызды жазыңыз…', cancel: 'Болдырмау', new_post: 'Жаңа жазба', new_reply: 'Жауап', topic_ph: 'Тақырып', anon_short: 'Аноним', cf_post: 'Жариялау керек пе?', cf_reply: 'Жауапты жіберу керек пе?', attach: 'Фото, камера немесе файл', gallery: 'Галерея', camera: 'Камера', file: 'Файл (PDF, Word)', not_saved: 'Жазба сақталмады. Қайталап көріңіз.', too_big: 'Файл тым үлкен (8 МБ дейін)', bad_img: 'Суретті ашу мүмкін болмады', cf_note: 'Жазба бірден лентада шығады. Мат пен қорлау сөздер болса — жарияланбайды.', edit: 'Өзгерту', post: 'Жариялау', reply: 'Жауап беру', reply_ph: 'Жауап жазыңыз…', replies: 'Жауаптар', no_replies: 'Әзірге жауап жоқ. Бірінші болыңыз.',
			anon: 'Аноним ретінде жариялау', topic: 'Тақырып (міндетті емес)', rules: 'Мат, қорлау және жеке деректер (ЖСН, телефон, мекенжай) — тыйым салынады.',
			empty: 'Әзірге жазба жоқ. Бірінші болып жазыңыз!', more: 'Тағы көрсету', pending: 'Жазба модераторға жіберілді — тексерілгеннен кейін шығады.', posted: 'Жарияланды',
			del: 'Жою', del_q: 'Жазбаны жою керек пе?', report: 'Шағымдану', reported: 'Шағым жіберілді. Рахмет!', share: 'Сілтемені көшіру', copied: 'Сілтеме көшірілді',
			profile: 'Профиль', posts: 'Жазбалар', since: 'Тіркелген', ask: 'Alash.ai-дан сұрау', back: 'Лента', write: 'Жазу', login_need: 'Жазу үшін кіріңіз',
			reasons: ['Мат немесе қорлау', 'Жеке деректер', 'Спам немесе жарнама', 'Заңсыз әрекетке шақыру'], anon_name: 'Аноним', now: 'қазір', m: 'мин', h: 'сағ', d: 'күн', post_t: 'Жазба', count: 'жазба'
		},
		ru: {
			title: 'Сообщество', lead: 'Поделитесь своей правовой ситуацией, читайте опыт других и находите решения в рамках закона.',
			feed: 'Лента', news: 'Новости', articles: 'Статьи', top: 'Рекомендации', fresh: 'Новое',
			ph: 'Поделитесь своей ситуацией…', ph2: 'Что случилось? Опишите ситуацию…', cancel: 'Отмена', new_post: 'Новая запись', new_reply: 'Ответ', topic_ph: 'Тема', anon_short: 'Анонимно', cf_post: 'Опубликовать запись?', cf_reply: 'Отправить ответ?', attach: 'Фото, камера или файл', gallery: 'Галерея', camera: 'Камера', file: 'Файл (PDF, Word)', not_saved: 'Запись не сохранилась. Попробуйте ещё раз.', too_big: 'Файл слишком большой (до 8 МБ)', bad_img: 'Не удалось открыть фото', cf_note: 'Запись сразу появится в ленте. Если в ней есть мат или оскорбления — она не будет опубликована.', edit: 'Изменить', post: 'Опубликовать', reply: 'Ответить', reply_ph: 'Напишите ответ…', replies: 'Ответы', no_replies: 'Пока нет ответов. Будьте первым.',
			anon: 'Опубликовать анонимно', topic: 'Тема (необязательно)', rules: 'Запрещены мат, оскорбления и личные данные (ИИН, телефон, адрес).',
			empty: 'Пока нет записей. Напишите первым!', more: 'Показать ещё', pending: 'Запись отправлена модератору — появится после проверки.', posted: 'Опубликовано',
			del: 'Удалить', del_q: 'Удалить запись?', report: 'Пожаловаться', reported: 'Жалоба отправлена. Спасибо!', share: 'Скопировать ссылку', copied: 'Ссылка скопирована',
			profile: 'Профиль', posts: 'Записи', since: 'С нами с', ask: 'Спросить Alash.ai', back: 'Лента', write: 'Написать', login_need: 'Войдите, чтобы писать',
			reasons: ['Мат или оскорбления', 'Личные данные', 'Спам или реклама', 'Призыв к незаконным действиям'], anon_name: 'Аноним', now: 'сейчас', m: 'мин', h: 'ч', d: 'дн', post_t: 'Запись', count: 'записей'
		}
	};
	function tx(k) { var l = A.lang(); return TX[l] && TX[l][k] != null ? TX[l][k] : TX.kz[k]; }

	/* ---------- сеть ---------- */
	/* адрес API: работает и с ЧПУ (/wp-json/…/), и без них (index.php?rest_route=…/) — второй «?» ломал ленту */
	function api(path) {
		var base = C.api, q = '', i = path.indexOf('?');
		if (i > -1) { q = path.slice(i + 1); path = path.slice(0, i); }
		return base + path + (base.indexOf('?') > -1 ? '&' : '?') + q;
	}
	function req(path, body, retried) {
		var h = { 'Content-Type': 'application/json' }; if (A.account.nonce) h['X-WP-Nonce'] = A.account.nonce;
		var url = api(path) + (body ? '' : '&_=' + Date.now());
		return fetch(url, { method: body ? 'POST' : 'GET', headers: h, credentials: 'include', cache: 'no-store', body: body ? JSON.stringify(body) : undefined })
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
	function pics(l) { l = l || []; if (!l.length) return ''; return '<div class="th__pics th__pics--' + Math.min(l.length, 4) + '">' + l.map(function (u, i) { return '<button type="button" class="th__pic" data-pic="' + i + '"><img src="' + esc(u) + '" alt="" loading="lazy" decoding="async"></button>'; }).join('') + '</div>'; }
	/* просмотр фото на весь экран */
	function viewer(list, i) {
		var v = document.createElement('div'); v.className = 'th-view'; var n = i;
		function draw() { v.innerHTML = '<img src="' + esc(list[n]) + '" alt="">' + (list.length > 1 ? '<span class="th-view__n">' + (n + 1) + ' / ' + list.length + '</span>' : '') + '<button type="button" class="th-view__x" aria-label="×">' + ic('close', 22) + '</button>'; }
		draw(); document.body.appendChild(v);
		var x0 = null;
		v.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		v.addEventListener('touchend', function (e) { if (x0 == null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40 && list.length > 1) { n = (n + (dx < 0 ? 1 : -1) + list.length) % list.length; draw(); } x0 = null; }, { passive: true });
		v.addEventListener('click', function (e) { if (e.target.tagName !== 'IMG' || e.target.closest('.th-view__x')) { v.classList.add('is-out'); setTimeout(function () { v.remove(); }, 200); } else if (list.length > 1) { n = (n + 1) % list.length; draw(); } });
	}
	function docs(l) { l = l || []; if (!l.length) return ''; return '<div class="th__files">' + l.map(function (f) { return '<a class="th__file" href="' + esc(f.url) + '" target="_blank" rel="noopener">' + ic('doc', 18) + '<span>' + esc(f.name || 'file') + '</span></a>'; }).join('') + '</div>'; }
	function topicName(id) { var g = (A.db().groups || []).filter(function (x) { return x.id === id; })[0]; return g ? A.L(g) : ''; }
	function item(p, o) {
		o = o || {}; var a = p.author;
		return '<article class="th' + (o.big ? ' th--big' : '') + (o.reply ? ' th--reply' : '') + '" data-id="' + p.id + '">' + ava(a) +
			'<div class="th__main"><div class="th__head">' + (a.id ? '<a class="th__name" href="#/u/' + a.id + '">' + esc(a.name) + '</a>' : '<span class="th__name">' + esc(tx('anon_name')) + '</span>') +
			(a.staff ? '<span class="th__badge" title="ALASH LAW">' + ic('check', 12) + '</span>' : '') + (p.topic && topicName(p.topic) ? '<span class="th__topic">' + ic('chev', 12) + esc(topicName(p.topic)) + '</span>' : '') +
			'<span class="th__time">' + esc(ago(p.created)) + '</span><button type="button" class="th__more" data-more aria-label="…">' + ic('more', 18) + '</button></div>' +
			(p.status === 'pending' ? '<p class="th__pending">' + esc(tx('pending')) + '</p>' : '') +
			(p.body ? '<div class="th__body"' + (o.big || o.reply ? '' : ' data-open') + '>' + linkify(p.body) + '</div>' : '') + pics(p.images) + docs(p.files) +
			'<div class="th__acts"><button type="button" class="th__act' + (p.liked ? ' is-on' : '') + '" data-like>' + ic(p.liked ? 'heartf' : 'heart', 20) + '<span>' + (p.likes || '') + '</span></button>' +
			(o.reply ? '' : '<a class="th__act" href="#/t/' + p.id + '">' + ic('chat', 20) + '<span>' + (p.replies || '') + '</span></a>') +
			'<button type="button" class="th__act" data-share>' + ic('send', 20) + '</button></div></div></article>';
	}

	/* ---------- окно «Написать» ---------- */
	var box = document.createElement('div'); box.className = 'al-sheet thc'; box.hidden = true;
	box.innerHTML = '<div class="al-sheet__panel" role="dialog" aria-modal="true" data-kb-keep></div>';
	document.getElementById('al').appendChild(box);
	function compose(parent, onDone) {
		if (needLogin()) return;
		var u = A.user(), groups = A.db().groups || [], topic = '', anon = false, imgs = [], files = [], busy = 0;
		$('.al-sheet__panel', box).innerHTML =
			'<header class="thc__bar"><button type="button" class="thc__cancel" data-thc-x>' + esc(tx('cancel')) + '</button><b>' + esc(parent ? tx('new_reply') : tx('new_post')) + '</b><span class="thc__count">0/3000</span></header>' +
			'<div class="thc__scroll"><div class="thc__row"><div class="thc__rail">' + ava({ id: 0, name: u.name, avatar: u.avatar }) + '<i></i></div><div class="thc__main">' +
				'<div class="thc__who"><b id="thc-name">' + esc(u.name) + '</b>' + (parent ? '' : '<button type="button" class="thc__tp" data-tp-open>' + ic('chev', 14) + '<span id="thc-tp">' + esc(tx('topic_ph')) + '</span></button>') + '</div>' +
				(parent ? '' : '<div class="thc__topics" id="thc-topics" hidden>' + groups.map(function (g) { return '<button type="button" class="chip" data-tp="' + g.id + '">' + ic(g.icon) + esc(A.L(g)) + '</button>'; }).join('') + '</div>') +
				'<textarea id="thc-ta" rows="3" maxlength="3000" placeholder="' + esc(parent ? tx('reply_ph') : tx('ph2')) + '"></textarea>' +
				'<div class="thc__att" id="thc-att"></div>' +
				'<div class="thc__plus-row"><button type="button" class="thc__plus" data-plus aria-label="+">' + ic('plus', 20) + '</button><span class="thc__hint">' + esc(tx('attach')) + '</span>' +
					'</div>' +
				'<p class="thc__rules">' + esc(tx('rules')) + '</p><p class="err" hidden></p></div></div></div>' +
			'<footer class="thc__foot">' + (parent ? '<span></span>' : '<button type="button" class="thc__anon" data-anon><span>' + esc(tx('anon_short')) + '</span><i class="thc__sw2"></i></button>') + '<button type="button" class="btn thc__send" data-send disabled>' + esc(parent ? tx('reply') : tx('post')) + '</button></footer>' +
			'<div class="thc__menu" id="thc-menu" hidden>' +
				'<label class="thc__mi">' + ic('img', 20) + '<span>' + esc(tx('gallery')) + '</span><input type="file" accept="image/*" multiple hidden data-pick="img"></label>' +
				'<label class="thc__mi">' + ic('camera', 20) + '<span>' + esc(tx('camera')) + '</span><input type="file" accept="image/*" capture="environment" hidden data-pick="img"></label>' +
				'<label class="thc__mi">' + ic('doc', 20) + '<span>' + esc(tx('file')) + '</span><input type="file" accept=".pdf,.doc,.docx,.txt,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain" multiple hidden data-pick="file"></label>' +
			'</div>' +
			'<div class="thc__confirm" hidden></div>';
		window.ALI && ALI.fill(box);
		box.classList.remove('is-out'); box.hidden = false; document.body.classList.add('al-menu-open');
		var ta = $('#thc-ta', box), send = $('[data-send]', box), cnt = $('.thc__count', box), er = $('.err', box), cf = $('.thc__confirm', box), menu = $('#thc-menu', box);
		function val() { return ta.value.trim(); }
		function upd() { cnt.textContent = ta.value.length + '/3000'; send.disabled = (val().length < 3 && !imgs.length && !files.length) || busy > 0; if (!ta._vf) { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 420) + 'px'; } }
		function drawAtt() {
			$('#thc-att', box).innerHTML = imgs.map(function (x, i) { return '<span class="thc__pic"><img src="' + esc(x) + '" alt=""><button type="button" data-rm="img:' + i + '" aria-label="×">' + ic('close', 14) + '</button></span>'; }).join('') +
				files.map(function (f, i) { return '<span class="thc__file">' + ic('doc', 18) + '<span>' + esc(f.name) + '</span><button type="button" data-rm="file:' + i + '" aria-label="×">' + ic('close', 14) + '</button></span>'; }).join('') +
				(busy ? '<span class="thc__pic thc__pic--wait"><span class="spin"></span></span>' : '');
			upd();
		}
		ta.addEventListener('input', upd);
		A.bindField(ta, { enter: '↵' });
		setTimeout(function () { if (ta._vf && A.kb()) A.kb().show(ta._vf); else ta.focus(); }, 180);
		/* выбор: галерея, камера, файл */
		$$('[data-pick]', box).forEach(function (inp) {
			inp.addEventListener('change', function () {
				var list = Array.prototype.slice.call(inp.files || []), kind = inp.getAttribute('data-pick'); inp.value = ''; menu.hidden = true;
				list.slice(0, 4).forEach(function (fl) {
					var isImg = kind === 'img' || /^image\//.test(fl.type);
					if (isImg && imgs.length >= 4) return; if (!isImg && files.length >= 4) return;
					busy++; drawAtt();
					(isImg ? toBlob(fl, 1600) : Promise.resolve(fl)).then(function (bl) { return upload(bl, isImg ? 'photo.jpg' : fl.name); })
						.then(function (j) { if (j.image) imgs.push(j.url); else files.push({ url: j.url, name: fl.name }); })
						.catch(function (x) { A.toast(msg(x)); }).then(function () { busy--; drawAtt(); });
				});
			});
		});
		box.querySelector('.al-sheet__panel').onclick = function (e) {
			if (e.target.closest('[data-plus]')) { if (menu.hidden && A.kb()) A.kb().hide(); menu.hidden = !menu.hidden; return; }
			if (!e.target.closest('#thc-menu')) menu.hidden = true;
			if (e.target.closest('[data-tp-open]')) { var tl = $('#thc-topics', box); tl.hidden = !tl.hidden; return; }
			var tb = e.target.closest('[data-tp]'); if (tb) { var on = !tb.classList.contains('is-on'); $$('#thc-topics .chip', box).forEach(function (x) { x.classList.remove('is-on'); }); if (on) tb.classList.add('is-on'); topic = on ? tb.getAttribute('data-tp') : ''; $('#thc-tp', box).textContent = topic ? A.L(groups.filter(function (g) { return g.id === topic; })[0]) : tx('topic_ph'); $('#thc-topics', box).hidden = true; return; }
			var rm = e.target.closest('[data-rm]'); if (rm) { var k = rm.getAttribute('data-rm').split(':'); (k[0] === 'img' ? imgs : files).splice(+k[1], 1); drawAtt(); return; }
			if (e.target.closest('[data-anon]')) { anon = !anon; e.target.closest('[data-anon]').classList.toggle('is-on', anon); $('#thc-name', box).textContent = anon ? tx('anon_name') : u.name; return; }
			if (e.target.closest('[data-send]') && !send.disabled) { confirmStep(); return; }
			if (e.target.closest('[data-cf-back]')) { cf.hidden = true; return; }
			if (e.target.closest('[data-cf-ok]')) { publish(e.target.closest('[data-cf-ok]')); }
		};
		function confirmStep() {
			if (A.kb()) A.kb().hide();
			er.hidden = true;
			cf.innerHTML = '<div class="thc__cf"><b>' + esc(parent ? tx('cf_reply') : tx('cf_post')) + '</b><div class="th thc__pv">' + ava(anon ? { id: 0, anon: true } : { id: 0, name: u.name, avatar: u.avatar }) + '<div class="th__main"><div class="th__head"><span class="th__name">' + esc(anon ? tx('anon_name') : u.name) + '</span>' + (topic ? '<span class="th__topic">' + ic('chev', 12) + esc(topicName(topic)) + '</span>' : '') + '</div>' + (val() ? '<div class="th__body">' + linkify(val()) + '</div>' : '') + pics(imgs) + docs(files) + '</div></div><p class="fine">' + esc(tx('cf_note')) + '</p><div class="thc__cf-btns"><button type="button" class="btn btn--plain" data-cf-back>' + esc(tx('edit')) + '</button><button type="button" class="btn" data-cf-ok>' + esc(parent ? tx('reply') : tx('post')) + '</button></div></div>';
			window.ALI && ALI.fill(cf); cf.hidden = false;
		}
		function publish(btn) {
			btn.disabled = true;
			req('post', { body: ta.value, parent: parent || 0, anon: anon, topic: topic, images: imgs, files: files }).then(function (j) { if (!j.post || !j.post.id) throw new Error(tx('not_saved')); close(); A.toast(tx('posted')); if (onDone) onDone(j.post); })
				.catch(function (x) { cf.hidden = true; er.textContent = msg(x); er.hidden = false; btn.disabled = false; });
		}
	}
	function toBlob(file, max) {
		return new Promise(function (ok, no) { var img = new Image(), u = URL.createObjectURL(file); img.onload = function () { var k = Math.min(1, max / Math.max(img.width, img.height)), c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u); c.toBlob(function (b) { b ? ok(b) : no(new Error('image')); }, 'image/jpeg', .86); }; img.onerror = function () { URL.revokeObjectURL(u); no(new Error(tx('bad_img'))); }; img.src = u; });
	}
	/* загрузка вложения: FormData (меньше трафика, чем base64) */
	function upload(blob, name, retried) {
		var fd = new FormData(); fd.append('file', blob, name);
		var h = {}; if (A.account.nonce) h['X-WP-Nonce'] = A.account.nonce;
		return fetch(api('upload'), { method: 'POST', headers: h, credentials: 'include', body: fd }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
			if (r.status === 403 && j.code === 'rest_cookie_invalid_nonce' && !retried) return A.api('account/me').then(function (m) { if (m && m.nonce) A.account.nonce = m.nonce; return upload(blob, name, true); });
			if (r.status === 413) throw new Error(tx('too_big'));
			if (!r.ok) { var e = new Error(j.message || r.status); e.status = r.status; throw e; } return j; }); });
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
			var pc = e.target.closest('[data-pic]'); if (pc) { viewer(p.images, +pc.getAttribute('data-pic')); return; }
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
			if (e.target.closest('[data-compose]')) compose(0, fresh);
			if (e.target.closest('#th-more button')) { page++; load(); }
		};
		/* после публикации — перечитать ленту с сервера, свежие сверху */
		function fresh() { S.sort = 'new'; $$('[data-sort]', main).forEach(function (x) { x.classList.toggle('is-on', x.getAttribute('data-sort') === 'new'); }); page = 1; list = []; load(); }
		$$('.th-fab').forEach(function (f) { f.onclick = function () { compose(0, fresh); }; });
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
