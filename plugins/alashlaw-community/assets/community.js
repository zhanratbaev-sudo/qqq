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
			thread: 'Тармақ', replies_n: 'жауап', add_reply: 'Жауап қосу…', your_reply: 'Жауабыңыз:', author: 'Автор', copy_link: 'Сілтемені көшіру', save: 'Сақтау', unsave: 'Сақталғаннан алып тастау', saved_ok: 'Сақталды', unsaved_ok: 'Алып тасталды', not_int: 'Қызық емес', hide_user: 'Пайдаланушыны жасыру', hidden_ok: 'Енді көрсетпейміз', share_t: 'Бөлісу', link: 'Сілтеме', other: 'Басқа', threads: 'Тармақтар', media: 'Медиа', saved: 'Сақталған', no_saved: 'Сақталған жазба жоқ', edit_prof: 'Профильді өңдеу', share_prof: 'Профильмен бөлісу', top_r: 'Үздік', new_r: 'Жаңа', title: 'Қауым', lead: 'Құқықтық жағдайыңызбен бөлісіңіз, басқалардың тәжірибесін оқыңыз, заң аясында шешім табыңыз.',
			feed: 'Лента', news: 'Жаңалықтар', articles: 'Мақалалар', top: 'Ұсынылған', fresh: 'Жаңа',
			ph: 'Жағдайыңызды бөлісіңіз…', ph2: 'Не болды? Жағдайыңызды жазыңыз…', cancel: 'Болдырмау', new_post: 'Жаңа жазба', new_reply: 'Жауап', topic_ph: 'Тақырып', anon_short: 'Аноним', cf_post: 'Жариялау керек пе?', cf_reply: 'Жауапты жіберу керек пе?', attach: 'Фото, камера немесе файл', gallery: 'Галерея', camera: 'Камера', file: 'Файл (PDF, Word)', not_saved: 'Жазба сақталмады. Қайталап көріңіз.', too_big: 'Файл тым үлкен (8 МБ дейін)', bad_img: 'Суретті ашу мүмкін болмады', cf_note: 'Жазба бірден лентада шығады. Мат пен қорлау сөздер болса — жарияланбайды.', edit: 'Өзгерту', post: 'Жариялау', reply: 'Жауап беру', reply_ph: 'Жауап жазыңыз…', replies: 'Жауаптар', no_replies: 'Әзірге жауап жоқ. Бірінші болыңыз.',
			anon: 'Аноним ретінде жариялау', topic: 'Тақырып (міндетті емес)',
			empty: 'Әзірге жазба жоқ. Бірінші болып жазыңыз!', more: 'Тағы көрсету', pending: 'Жазба модераторға жіберілді — тексерілгеннен кейін шығады.', posted: 'Жарияланды', sending: 'Жіберілуде…', uploading: 'Фото жүктелуде…',
			del: 'Жою', del_q: 'Жазбаны жою керек пе?', report: 'Шағымдану', reported: 'Шағым жіберілді. Рахмет!', share: 'Сілтемені көшіру', copied: 'Сілтеме көшірілді',
			profile: 'Профиль', posts: 'Жазбалар', since: 'Тіркелген', ask: 'Alash.ai-дан сұрау', back: 'Лента', write: 'Жазу', login_need: 'Жазу үшін кіріңіз',
			new_n: 'жаңа жазба', np_t: 'Хабарламаларға рұқсат беріңіз', np_p: 'Сізге біреу жауап бергенде телефоныңызға бірден хабар келеді — сайт жабық болса да.', np_on: 'Рұқсат беру', np_later: 'Өткізу', follow: 'Жазылу', following: 'Жазылғансыз', friends: 'Достар', followers: 'жазылушы', following_n: 'жазылым', friends_n: 'дос', ans: 'Жауап', to_l: 'жауап:', att_doc: 'Құжат (PDF, Word)', att_photo: 'Сурет', np_ok: 'Хабарламалар қосылды', np_no: 'Хабарламалар браузер баптауында өшірілген', np_ios: 'iPhone-да хабарлама алу үшін: «Бөлісу» → «Басты экранға қосу», сосын ALASH LAW-ды сол белгіден ашыңыз.', reply_new: 'Жаңа жауап',
			reasons: ['Мат немесе қорлау', 'Жеке деректер', 'Спам немесе жарнама', 'Заңсыз әрекетке шақыру'], anon_name: 'Аноним', now: 'қазір', m: 'мин', h: 'сағ', d: 'күн', post_t: 'Жазба', count: 'жазба'
		},
		ru: {
			thread: 'Ветка', replies_n: 'ответов', add_reply: 'Добавьте ответ…', your_reply: 'Ваш ответ:', author: 'Автор', copy_link: 'Копировать ссылку', save: 'Сохранить', unsave: 'Убрать из сохранённого', saved_ok: 'Сохранено', unsaved_ok: 'Убрано', not_int: 'Не интересует', hide_user: 'Скрыть пользователя', hidden_ok: 'Больше не покажем', share_t: 'Поделиться', link: 'Ссылка', other: 'Ещё', threads: 'Ветки', media: 'Медиа', saved: 'Сохранённое', no_saved: 'Нет сохранённых записей', edit_prof: 'Редактировать профиль', share_prof: 'Поделиться профилем', top_r: 'Топ', new_r: 'Новые', title: 'Сообщество', lead: 'Поделитесь своей правовой ситуацией, читайте опыт других и находите решения в рамках закона.',
			feed: 'Лента', news: 'Новости', articles: 'Статьи', top: 'Рекомендации', fresh: 'Новое',
			ph: 'Поделитесь своей ситуацией…', ph2: 'Что случилось? Опишите ситуацию…', cancel: 'Отмена', new_post: 'Новая запись', new_reply: 'Ответ', topic_ph: 'Тема', anon_short: 'Анонимно', cf_post: 'Опубликовать запись?', cf_reply: 'Отправить ответ?', attach: 'Фото, камера или файл', gallery: 'Галерея', camera: 'Камера', file: 'Файл (PDF, Word)', not_saved: 'Запись не сохранилась. Попробуйте ещё раз.', too_big: 'Файл слишком большой (до 8 МБ)', bad_img: 'Не удалось открыть фото', cf_note: 'Запись сразу появится в ленте. Если в ней есть мат или оскорбления — она не будет опубликована.', edit: 'Изменить', post: 'Опубликовать', reply: 'Ответить', reply_ph: 'Напишите ответ…', replies: 'Ответы', no_replies: 'Пока нет ответов. Будьте первым.',
			anon: 'Опубликовать анонимно', topic: 'Тема (необязательно)',
			empty: 'Пока нет записей. Напишите первым!', more: 'Показать ещё', pending: 'Запись отправлена модератору — появится после проверки.', posted: 'Опубликовано', sending: 'Отправляется…', uploading: 'Фото загружается…',
			del: 'Удалить', del_q: 'Удалить запись?', report: 'Пожаловаться', reported: 'Жалоба отправлена. Спасибо!', share: 'Скопировать ссылку', copied: 'Ссылка скопирована',
			profile: 'Профиль', posts: 'Записи', since: 'С нами с', ask: 'Спросить Alash.ai', back: 'Лента', write: 'Написать', login_need: 'Войдите, чтобы писать',
			new_n: 'новых записей', np_t: 'Разрешите уведомления', np_p: 'Когда вам кто-то ответит, на телефон сразу придёт уведомление — даже если сайт закрыт.', np_on: 'Разрешить', np_later: 'Пропустить', follow: 'Подписаться', following: 'Вы подписаны', friends: 'Друзья', followers: 'подписчиков', following_n: 'подписок', friends_n: 'друзей', ans: 'Ответить', to_l: 'ответ:', att_doc: 'Документ (PDF, Word)', att_photo: 'Фото', np_ok: 'Уведомления включены', np_no: 'Уведомления запрещены в настройках браузера', np_ios: 'Чтобы получать уведомления на iPhone: «Поделиться» → «На экран „Домой“», затем откройте ALASH LAW с этого значка.', reply_new: 'Новый ответ',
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
	/* чтение страницы сразу после перехода — с экраном загрузки сайта, если долго */
	function req(path, body, retried) { var pr = req0(path, body, retried); return !body && !retried && A.track ? A.track(pr) : pr; }
	function req0(path, body, retried) {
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
	/* свои иконки, которых нет в общем наборе (тот же стиль линий) */
	var SV = {
		link: '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>',
		eyeoff: '<path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c5 0 9 5 9 7 0 .9-.8 2.3-2.4 3.7M6.5 6.6C4.4 8 3 10.4 3 12c0 2 4 7 9 7 1.6 0 3.1-.4 4.4-1.1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
		userx: '<circle cx="10" cy="8" r="3.6"/><path d="M3.5 20c.8-3.6 3.4-5.6 6.5-5.6 1.3 0 2.5.3 3.5.9"/><path d="m16.5 15.5 4 4m0-4-4 4"/>',
		expand: '<path d="M14 4h6v6M10 20H4v-6M20 4l-6.5 6.5M4 20l6.5-6.5"/>',
		up: '<path d="M12 19V5M6 11l6-6 6 6"/>',
		replyto: '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 6 6v4"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		cam: '<path d="M4 8.5h3l1.6-2.5h6.8L17 8.5h3v10H4z"/><circle cx="12" cy="13" r="3.4"/>',
		share: '<path d="M12 15V4M8 8l4-4 4 4"/><path d="M5 13v6.5h14V13"/>',
		down: '<path d="m7 10 5 5 5-5"/>',
		wa: '<path d="M4 20l1.2-3.8A8 8 0 1 1 8.1 19z"/><path d="M9.2 8.6c-.4 2.6 2.6 6 5.6 6.2l1-1.3-1.8-1-1 .7c-.9-.4-1.7-1.2-2.1-2.1l.7-1-1-1.8z"/>',
		tg: '<path d="M21 4.5 3 11.6l6 2.1 2.2 6.3 3.3-4 5 3.8z"/><path d="m9 13.7 8.6-6.2"/>'
	};
	function ico(n, s) { if (!SV[n]) return ic(n, s || 22); s = s || 22; return '<svg class="ali" viewBox="0 0 24 24" width="' + s + '" height="' + s + '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + SV[n] + '</svg>'; }
	/* то, что человек скрыл или сохранил, хранится только у него в браузере */
	function ls(k, d) { try { var v = JSON.parse(localStorage.getItem(k)); return v == null ? d : v; } catch (e) { return d; } }
	function lsSet(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
	function visible(p) { return ls('alc_hid', []).indexOf(p.id) < 0 && (!p.author || !p.author.id || ls('alc_hidu', []).indexOf(p.author.id) < 0); }
	function isSaved(p) { return ls('alc_saved', []).some(function (x) { return x.id === p.id; }); }
	function num(n) { n = +n || 0; if (!n) return ''; if (n < 1000) return String(n); var k = (n / 1000).toFixed(n < 10000 ? 1 : 0).replace('.0', ''); return (A.lang() === 'ru' ? k.replace('.', ',') + ' тыс.' : k.replace('.', ',') + ' мың'); }
	function postUrl(p) { return location.href.split('#')[0] + '#/t/' + p.id; }
	function folBtn(a) {
		if (!a || !a.id || a.anon || !A.user() || (A.user().id && +A.user().id === +a.id)) return '';
		return '<button type="button" class="th__fol' + (a.fol ? ' is-on' : '') + '" data-follow="' + a.id + '">' + esc(a.friend ? tx('friends') : a.fol ? tx('following') : tx('follow')) + '</button>';
	}
	function acts(p, o) {
		if (o.reply) return '<div class="th__acts"><button type="button" class="th__act' + (p.liked ? ' is-on' : '') + '" data-like>' + ic(p.liked ? 'heartf' : 'heart', 19) + '<span>' + num(p.likes) + '</span></button><button type="button" class="th__act th__act--ans" data-reply-to>' + ico('replyto', 18) + '<span>' + esc(tx('ans')) + '</span></button><button type="button" class="th__act" data-share>' + ic('send', 19) + '</button></div>';
		return '<div class="th__acts"><button type="button" class="th__act' + (p.liked ? ' is-on' : '') + '" data-like>' + ic(p.liked ? 'heartf' : 'heart', 21) + '<span>' + num(p.likes) + '</span></button>' +
			(o.reply ? '' : (o.big ? '<button type="button" class="th__act" data-focus-reply>' : '<a class="th__act" href="#/t/' + p.id + '">') + ic('chat', 21) + '<span>' + num(p.replies) + '</span>' + (o.big ? '</button>' : '</a>')) +
			'<button type="button" class="th__act" data-share>' + ic('send', 21) + '</button></div>';
	}
	/* Шапка записи в две строки, чтобы ничего не сжималось и не переносилось:
	   1) имя + золотая печать у команды; 2) роль (Alash Team / Негізін қалаушы) · тема · время.
	   Отметка Alash.ai — маленький значок справа сверху (видят только админы; у записей команды не ставится). */
	function roleName(a) {
		var ru = A.lang() === 'ru';
		return a.owner ? (ru ? 'Основатель · Alash Team' : 'Негізін қалаушы · Alash Team') : 'Alash Team';
	}
	function nameL1(p) {
		var a = p.author, team = a.staff && !a.anon;
		return '<span class="th__l1">' + (a.id ? '<a class="th__name" href="#/u/' + a.id + '">' + esc(a.name) + '</a>' : '<span class="th__name">' + esc(tx('anon_name')) + '</span>') +
			(team ? '<span class="th__seal" title="' + esc(roleName(a)) + '">' + ic('check', 10) + '</span>' : '') + '</span>';
	}
	function metaL2(p, more) {
		var a = p.author, bits = [];
		if (a.staff && !a.anon) bits.push('<span class="th__role">' + esc(roleName(a)) + '</span>');
		if (p.topic && topicName(p.topic)) bits.push('<span class="th__topic">' + esc(topicName(p.topic)) + '</span>');
		(more || []).forEach(function (x) { if (x) bits.push(x); });
		return '<span class="th__l2">' + bits.join('<i class="th__dot">·</i>') + '</span>';
	}
	function aiChip(p) {
		if (!p.ai || p.ai.v === 'error' || (p.author && p.author.staff && !p.author.anon)) return '';
		var ru = A.lang() === 'ru', ans = p.ai.v === 'answered';
		return '<span class="th__ai th__ai--' + esc(p.ai.v) + '" title="' + esc((ans ? (ru ? 'Alash.ai ответил' : 'Alash.ai жауап берді') : (ru ? 'Проверено Alash.ai' : 'Alash.ai тексерді')) + (p.ai.why ? ' — ' + p.ai.why : '') + ' · ' + (ru ? 'видят только админы' : 'тек әкімшілер көреді')) + '">' + ic(ans ? 'sparkle' : 'check', 11) + '<b>' + esc(ans ? (ru ? 'Ответ ИИ' : 'ИИ жауабы') : 'ИИ') + '</b></span>';
	}
	function nameLine(p) { return nameL1(p) + metaL2(p); }
	function newsCard(n) {
		var ru = A.lang() === 'ru', tl = (ru ? n.title_ru : n.title_kz) || n.title_ru || n.title_kz, ex = (ru ? n.excerpt_ru : n.excerpt_kz) || n.excerpt_ru || '';
		return '<a class="th-news" href="#/blog/' + esc(n.slug) + '" data-news="' + esc(n.slug) + '">' + (n.cover ? '<span class="th-news__img"><img src="' + esc(n.cover) + '" alt="" loading="lazy"></span>' : '') + '<span class="th-news__b"><span class="th-news__k">' + ic('globe', 13) + esc(ru ? 'Новости' : 'Жаңалық') + ' · ' + esc(A.fmtDate(n.date)) + '</span><b>' + esc(tl) + '</b>' + (ex ? '<small>' + esc(ex) + '</small>' : '') + '<span class="th-news__by">' + esc(n.author || 'ALASH LAW') + '</span></span></a>';
	}
	document.addEventListener('click', function (e) { var a = e.target.closest && e.target.closest('[data-news]'); if (!a) return; var l = ls('alc_news_seen', []); if (l.indexOf(a.getAttribute('data-news')) < 0) { l.unshift(a.getAttribute('data-news')); try { localStorage.setItem('alc_news_seen', JSON.stringify(l.slice(0, 100))); } catch (x) {} } }, true);
	function item(p, o) {
		o = o || {};
		var by = o.op && p.author.id && p.author.id === o.op ? ' · ' + esc(tx('author')) : '';
		var content = (p.status === 'pending' ? '<p class="th__pending">' + esc(tx('pending')) + '</p>' : '') +
			(p.body ? '<div class="th__body"' + (o.big || o.reply ? '' : ' data-open') + '>' + linkify(p.body) + '</div>' : '') + pics(p.images) + docs(p.files) + acts(p, o);
		var st = p.author && p.author.staff && !p.author.anon ? ' th--staff' : '';
		if (o.big) return '<article class="th th--big' + st + '" data-id="' + p.id + '"><div class="th__top">' + ava(p.author) + '<div class="th__who">' + nameL1(p) + metaL2(p, ['<span class="th__time">' + esc(ago(p.created)) + '</span>']) + '</div>' + aiChip(p) + (p.mine ? '' : folBtn(p.author)) + '<button type="button" class="th__more" data-more aria-label="…">' + ic('more', 20) + '</button></div>' + content + '</article>';
		return '<article class="th' + (o.reply ? ' th--reply' : '') + st + '" data-id="' + p.id + '"><div class="th__rail">' + ava(p.author) + '</div>' +
			'<div class="th__main"><div class="th__head"><div class="th__id">' + nameL1(p) + metaL2(p, [o.toName ? '<span class="th__to">' + ico('replyto', 12) + esc(o.toName) + '</span>' : '', '<span class="th__time">' + esc(ago(p.created)) + by + '</span>']) + '</div>' + aiChip(p) + '<button type="button" class="th__more" data-more aria-label="…">' + ic('more', 20) + '</button></div>' + content + '</div></article>';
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
				'<p class="err" hidden></p></div></div></div>' +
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
		function upd() { cnt.textContent = ta.value.length + '/3000'; send.disabled = (val().length < 3 && !imgs.length && !files.length) || busy > 0; if (!ta._vf || ta._vf.hybrid) { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 420) + 'px'; } }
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
			/* только подтверждение — без повторного показа текста */
			cf.innerHTML = '<div class="thc__cf thc__cf--min"><b>' + esc(parent ? tx('cf_reply') : tx('cf_post')) + '</b><div class="thc__cf-btns"><button type="button" class="btn btn--plain" data-cf-back>' + esc(tx('edit')) + '</button><button type="button" class="btn" data-cf-ok>' + esc(parent ? tx('reply') : tx('post')) + '</button></div></div>';
			window.ALI && ALI.fill(cf); cf.hidden = false;
		}
		function publish(btn) {
			if (btn.disabled) return;
			btn.disabled = true; btn.classList.add('is-busy'); btn.innerHTML = '<span class="spin"></span>' + esc(tx('sending')); box.classList.add('is-sending');
			req('post', { body: ta.value, parent: parent || 0, anon: anon, topic: topic, images: imgs, files: files }).then(function (j) { if (!j.post || !j.post.id) throw new Error(tx('not_saved')); close(); A.toast(tx('posted')); if (onDone) onDone(j.post); })
				.catch(function (x) { cf.hidden = true; er.textContent = msg(x); er.hidden = false; btn.disabled = false; btn.classList.remove('is-busy'); box.classList.remove('is-sending'); });
		}
	}
	/* поле растёт по строкам до 4-х, дальше текст прокручивается внутри */
	function grow(t) { if (!t || (t._vf && !t._vf.hybrid)) return; t.style.height = 'auto'; var cs = getComputedStyle(t), lh = parseFloat(cs.lineHeight) || 22, pad = parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom), mx = Math.round(lh * 4 + pad); t.style.height = Math.min(t.scrollHeight, mx) + 'px'; t.style.overflowY = t.scrollHeight > mx ? 'auto' : 'hidden'; }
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

	/* нижний лист как в iOS: полоска сверху, группы строк, иконка справа */
	function sheet(html, onClick) {
		var m = document.createElement('div'); m.className = 'al-sheet thm';
		m.innerHTML = '<div class="al-sheet__panel thm__p"><span class="thm__grab"></span>' + html + '</div>';
		document.getElementById('al').appendChild(m); window.ALI && ALI.fill(m);
		var done = function () { if (m._out) return; m._out = 1; m.classList.add('is-out'); setTimeout(function () { m.remove(); }, 240); };
		m.addEventListener('click', function (e) { if (e.target === m) { done(); return; } onClick(e, done, m); });
		/* смахнуть вниз — закрыть */
		var p = m.firstChild, y0 = null, dy = 0;
		p.addEventListener('touchstart', function (e) { y0 = p.scrollTop > 0 ? null : e.touches[0].clientY; dy = 0; }, { passive: true });
		p.addEventListener('touchmove', function (e) { if (y0 == null) return; dy = Math.max(0, e.touches[0].clientY - y0); p.style.transform = dy ? 'translateY(' + dy + 'px)' : ''; }, { passive: true });
		p.addEventListener('touchend', function () { if (y0 == null) return; p.style.transition = 'transform .25s'; if (dy > 90) done(); else p.style.transform = ''; setTimeout(function () { p.style.transition = ''; }, 260); y0 = null; });
		window.addEventListener('hashchange', done, { once: true });
		return m;
	}
	function group(rows) { return '<div class="thm__g">' + rows.map(function (r) { return '<button type="button" class="thm__r' + (r[3] ? ' is-bad' : '') + '" data-m="' + r[0] + '"><span>' + esc(r[1]) + '</span>' + (r[2] ? ico(r[2]) : '') + '</button>'; }).join('') + '</div>'; }
	function copy(u) {
		var ok = function () { A.toast(tx('copied')); };
		var fb = function () { var t = document.createElement('textarea'); t.value = u; t.setAttribute('readonly', ''); t.style.cssText = 'position:fixed;opacity:0'; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); ok(); } catch (e) { A.toast(u); } t.remove(); };
		if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(u).then(ok, fb); else fb();
	}

	/* меню «…» */
	function more(p, cb) {
		cb = cb || {};
		var g = [group([['link', tx('copy_link'), 'link']])], sv = isSaved(p);
		g.push(group([['save', sv ? tx('unsave') : tx('save'), sv ? 'bookmarkf' : 'bookmark']].concat(p.mine ? [] : [['hide', tx('not_int'), 'eyeoff']])));
		if (p.mine || (A.user() && A.user().staff)) g.push(group([['del', tx('del'), 'trash', 1]])); /* команда сайта может удалить любой пост или комментарий */
		if (!p.mine) {
			if (p.author.id) g.push(group([['hideu', tx('hide_user'), 'userx']]));
			if (A.user()) g.push(group([['rep', tx('report'), 'alert', 1]]));
		}
		sheet(g.join(''), function (e, done, m) {
			var r0 = e.target.closest('[data-r]'); if (r0) { req('report', { id: p.id, reason: r0.getAttribute('data-r') }).then(function () { A.toast(tx('reported')); }).catch(function (x) { A.toast(msg(x)); }); done(); return; }
			var b = e.target.closest('[data-m]'); if (!b) return; var k = b.getAttribute('data-m');
			if (k === 'link') { copy(postUrl(p)); done(); }
			if (k === 'save') { var l = ls('alc_saved', []).filter(function (x) { return x.id !== p.id; }); if (!sv) l.unshift(p); lsSet('alc_saved', l.slice(0, 100)); A.toast(sv ? tx('unsaved_ok') : tx('saved_ok')); done(); }
			if (k === 'hide') { var h = ls('alc_hid', []); h.push(p.id); lsSet('alc_hid', h.slice(-500)); A.toast(tx('hidden_ok')); done(); if (cb.onHide) cb.onHide(); }
			if (k === 'hideu') { var hu = ls('alc_hidu', []); hu.push(p.author.id); lsSet('alc_hidu', hu.slice(-200)); A.toast(tx('hidden_ok')); done(); if (cb.onHide) cb.onHide(); }
			if (k === 'del' && confirm(tx('del_q'))) req('delete', { id: p.id }).then(function () { done(); if (cb.onDel) cb.onDel(); }).catch(function (x) { A.toast(msg(x)); });
			if (k === 'rep') { m.querySelector('.thm__p').innerHTML = '<span class="thm__grab"></span><p class="thm__h">' + esc(tx('report')) + '</p><div class="thm__g">' + tx('reasons').map(function (r) { return '<button type="button" class="thm__r" data-r="' + esc(r) + '"><span>' + esc(r) + '</span>' + ico('chev', 18) + '</button>'; }).join('') + '</div>'; window.ALI && ALI.fill(m); }
		});
	}
	/* «Поделиться»: WhatsApp, Telegram, ссылка, системное меню */
	function shareSheet(u, text) {
		var t = [['chat', 'WhatsApp', 'wa'], ['tg', 'Telegram'], ['link', tx('link')]];
		if (navigator.share) t.push(['share', tx('other')]);
		sheet('<p class="thm__h">' + esc(tx('share_t')) + '</p><div class="thm__sh">' + t.map(function (x) { return '<button type="button" class="thm__si thm__si--' + (x[2] || x[0]) + '" data-s="' + (x[2] || x[0]) + '"><span>' + ico(x[0], 26) + '</span><small>' + esc(x[1]) + '</small></button>'; }).join('') + '</div>', function (e, done) {
			var b = e.target.closest('[data-s]'); if (!b) return; var k = b.getAttribute('data-s'), s = (text || '').slice(0, 120);
			if (k === 'wa') window.open('https://wa.me/?text=' + encodeURIComponent((s ? s + '\n' : '') + u), '_blank', 'noopener');
			if (k === 'tg') window.open('https://t.me/share/url?url=' + encodeURIComponent(u) + '&text=' + encodeURIComponent(s), '_blank', 'noopener');
			if (k === 'link') copy(u);
			if (k === 'share') navigator.share({ url: u, text: s }).catch(function () {});
			done();
		});
	}
	function share(p) { shareSheet(postUrl(p), p.body); }

	/* общий обработчик действий в списке */
	function bind(root, list, opts) {
		root.addEventListener('click', function (e) {
			var fb = e.target.closest('[data-follow]'); if (fb) { if (needLogin()) return; follow(+fb.getAttribute('data-follow'), list(), root); return; }
			var art = e.target.closest('.th'); if (!art) return; var p = list().filter(function (x) { return String(x.id) === art.getAttribute('data-id'); })[0]; if (!p) return;
			if (e.target.closest('[data-like]')) { if (needLogin()) return; var b = e.target.closest('[data-like]'); b.classList.add('is-pop'); req('like', { id: p.id }).then(function (j) { p.liked = j.liked; p.likes = j.likes; b.classList.toggle('is-on', j.liked); b.innerHTML = ic(j.liked ? 'heartf' : 'heart', 20) + '<span>' + (j.likes || '') + '</span>'; setTimeout(function () { b.classList.remove('is-pop'); }, 400); }); return; }
			var pc = e.target.closest('[data-pic]'); if (pc) { viewer(p.images, +pc.getAttribute('data-pic')); return; }
			if (e.target.closest('[data-share]')) { share(p); return; }
			if (e.target.closest('[data-more]')) { more(p, { onDel: function () { art.remove(); if (opts && opts.onDel) opts.onDel(p); }, onHide: function () { art.remove(); if (opts && opts.onHide) opts.onHide(p); } }); return; }
			if (e.target.closest('[data-reply-to]')) { if (opts && opts.onReplyTo) opts.onReplyTo(p); return; }
			var sel = window.getSelection && String(window.getSelection()); if (sel) return; // человек выделяет текст — не открываем запись
			if (e.target.closest('[data-open]') && !e.target.closest('a')) A.go('#/t/' + p.id);
		});
	}
	/* подписка: взаимная — «Достар / Друзья» */
	function follow(id, items, root) {
		req('follow', { id: id }).then(function (j) {
			items.forEach(function (x) { if (x && x.author && +x.author.id === id) { x.author.fol = j.following; x.author.friend = j.friends; } });
			$$('[data-follow="' + id + '"]', root).forEach(function (b) { b.classList.toggle('is-on', j.following); b.textContent = j.friends ? tx('friends') : j.following ? tx('following') : tx('follow'); });
			document.dispatchEvent(new CustomEvent('alc:follow', { detail: { id: id, j: j } }));
		}).catch(function (x) { A.toast(msg(x)); });
	}

	/* ---------- #/blog: Лента · Жаңалықтар · Мақалалар ---------- */
	var S = { tab: 'feed', sort: 'top' };
	function feedPage(p, q) {
		if (q && q.tab) S.tab = q.tab;
		var u = A.user();
		return '<div class="wrap wrap--narrow page c-post th-page"><div class="st-row st-row--feed" data-stories></div><div class="th-top">' + A.seg([['feed', tx('feed')], ['news', tx('news')], ['articles', tx('articles')]], S.tab, 'data-tab2').replace('class="seg"', 'class="seg seg--big"') + '</div>' +
			(S.tab === 'feed' ? 
				'<div class="th-sort">' + [['top', tx('top')], ['new', tx('fresh')]].map(function (x) { return '<button type="button" class="' + (S.sort === x[0] ? 'is-on' : '') + '" data-sort="' + x[0] + '">' + esc(x[1]) + '</button>'; }).join('') + '</div>' +
				'<div id="th-list" class="th-list"><div class="th-skel"></div><div class="th-skel"></div><div class="th-skel"></div></div><div class="th-more" id="th-more"></div>' : '<div class="posts" id="th-posts" style="margin-top:14px"></div>') +
			'</div>' + (S.tab === 'feed' ? '<button type="button" class="th-fab" data-compose aria-label="' + esc(tx('write')) + '">' + ic('plus', 26) + '</button>' : '');
	}
	function feedAfter() {
		var main = document.getElementById('al-main'), page = 1, list = [];
		A.segThumb(main, true);
		if (A.stories) A.stories(main.querySelector('[data-stories]'));
		main.onclick = function (e) {
			var t = e.target.closest('[data-tab2]'); if (t) { S.tab = t.getAttribute('data-tab2'); history.replaceState(null, '', '#/blog' + (S.tab === 'feed' ? '' : '?tab=' + S.tab)); A.rerender(); return; }
			var s = e.target.closest('[data-sort]'); if (s) { S.sort = s.getAttribute('data-sort'); $$('[data-sort]', main).forEach(function (x) { x.classList.toggle('is-on', x === s); }); page = 1; list = []; load(); return; }
			if (e.target.closest('[data-compose]')) compose(0, fresh);
			if (e.target.closest('#th-more button')) { page++; load(); }
		};
		/* после публикации — перечитать ленту с сервера, свежие сверху */
		function fresh() { NP.ask(true); S.sort = 'new'; $$('[data-sort]', main).forEach(function (x) { x.classList.toggle('is-on', x.getAttribute('data-sort') === 'new'); }); page = 1; list = []; load(); }
		if (S.tab !== 'feed') {
			function list2() { A.posts().then(function (b) { var el = $('#th-posts'); if (!el) return; var l = b.filter(function (x) { return S.tab === 'news' ? x.tag === 'news' : x.tag !== 'news'; }); el.innerHTML = l.map(A.postCard).join('') || '<p class="empty">—</p>'; window.ALI && ALI.fill(el); }); }
			list2();
			/* «ИИ‑новости» — только владелец сайта: 5 статей по свежим новостям, публикуются сразу по очереди */
			var u0 = A.user();
			if (S.tab === 'news' && u0 && u0.owner) {
				var pe = $('#th-posts'), ru = A.lang() === 'ru', box2 = document.createElement('div'); box2.className = 'ai-news';
				box2.innerHTML = '<button type="button" class="btn ai-news__b">' + ic('sparkle', 18) + '<span>' + esc(ru ? 'ИИ‑новости (5 статей)' : 'ЖИ‑жаңалықтар (5 мақала)') + '</span></button><div class="ai-news__log" hidden></div>';
				pe.parentNode.insertBefore(box2, pe); window.ALI && ALI.fill(box2);
				var btn = $('.ai-news__b', box2), logEl = $('.ai-news__log', box2);
				var say = function (t, cls) { logEl.hidden = false; var d = document.createElement('div'); if (cls) d.className = cls; d.textContent = t; logEl.appendChild(d); };
				btn.addEventListener('click', function () {
					if (btn.disabled) return; btn.disabled = true; btn.classList.add('is-busy'); logEl.innerHTML = ''; var made = 0;
					say(ru ? 'Читаю новости и выбираю 5 о праве…' : 'Жаңалықтарды оқып, құқыққа қатыстысын таңдап жатырмын…');
					A.api('ai/news', { act: 'pick' }).then(function (j) {
						var items = j.items || [];
						if (!items.length) { say(j.error ? (ru ? 'Ленты недоступны: ' : 'Арналар қолжетімсіз: ') + j.error : (ru ? 'Новых новостей о праве пока нет' : 'Құқық туралы жаңа жаңалық әзірге жоқ'), 'is-bad'); return; }
						return items.reduce(function (pr, it, i) { return pr.then(function () {
							say((i + 1) + '/' + items.length + ' ✍ ' + it.title);
							return A.api('ai/news', { item: it }).then(function (r) { made++; say('✓ ' + r.time + ' — ' + (r.title || it.title), 'is-ok'); A.postsReset(); list2(); }).catch(function (x) { say('✕ ' + it.title + ' — ' + msg(x), 'is-bad'); });
						}); }, Promise.resolve());
					}).catch(function (x) { say(msg(x), 'is-bad'); }).then(function () { btn.disabled = false; btn.classList.remove('is-busy'); if (made) A.toast((ru ? 'Опубликовано: ' : 'Жарияланды: ') + made); });
				});
			}
			return;
		}
		var el = $('#th-list');
		bind(el, function () { return list; }, { onDel: function (p) { list = list.filter(function (x) { return x !== p; }); } });
		function draw() { var e2 = $('#th-list'); if (!e2) return; var vl = list.filter(visible); e2.innerHTML = vl.length ? vl.map(function (x) { return x._news ? newsCard(x._news) : item(x); }).join('') : '<p class="empty">' + esc(tx('empty')) + '</p>'; window.ALI && ALI.fill(e2); }
		/* «Ұсынылған»: новости блога, подобранные под интересы человека, — между записями, с меткой «Жаңалық» */
		function withNews(posts, news) {
			if (S.sort !== 'top' || !news || !news.length) return posts;
			var seen = ls('alc_news_seen', []), out = posts.slice(), at = [2, 8, 14];
			news.filter(function (n) { return seen.indexOf(n.slug) < 0; }).forEach(function (n, i) { var x = { id: 'n-' + n.slug, _news: n }; if (out.length >= at[i]) out.splice(at[i], 0, x); else out.push(x); });
			return out;
		}
		/* живая лента: каждые 30 секунд новые записи появляются сверху, счётчики лайков и ответов обновляются */
		function liveTick() {
			/* только своя лента: после перерисовки страницы старый таймер не должен добавлять записи в новую (иначе дубль) */
			var e2 = el; if (!document.body.contains(e2) || $('#th-list') !== e2) { clearInterval(liveT); document.removeEventListener('visibilitychange', onVis); return; }
			if (document.hidden || !list.length && page > 1) return;
			req('feed?sort=new&page=1').then(function (j) {
				if (!document.body.contains(e2)) return;
				var have = {}, max = 0; list.forEach(function (x) { have[x.id] = x; if (!x._news && x.id > max) max = x.id; });
				(j.posts || []).forEach(function (np) {
					var old = have[np.id]; if (!old || (old.likes === np.likes && old.replies === np.replies)) return;
					old.likes = np.likes; old.replies = np.replies; var a = $('.th[data-id="' + np.id + '"] .th__acts', e2);
					if (a) { a.outerHTML = acts(old, {}); var a2 = $('.th[data-id="' + np.id + '"] .th__acts', e2); if (a2 && window.ALI) ALI.fill(a2); }
				});
				if (!document.body.contains(e2)) return;
				have = {}; list.forEach(function (x) { have[x.id] = x; });
				var fresh = (j.posts || []).filter(function (x) { return x.id > max && !have[x.id] && !$('.th[data-id="' + x.id + '"]', e2) && visible(x); });
				if (!fresh.length) return;
				list = fresh.concat(list);
				var emp = $('.empty', e2); if (emp) emp.remove();
				e2.insertAdjacentHTML('afterbegin', fresh.map(function (x) { return item(x).replace('class="th"', 'class="th th--new"'); }).join(''));
				window.ALI && ALI.fill(e2);
				if (window.scrollY > 300) newPill(fresh.length);
			}).catch(function () {});
		}
		function newPill(n) {
			var pl = $('.th-newpill'); if (!pl) { pl = document.createElement('button'); pl.type = 'button'; pl.className = 'th-newpill'; document.getElementById('al').appendChild(pl); pl.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); pl.remove(); }); }
			pl._n = (pl._n || 0) + n; pl.innerHTML = ico('up', 16) + '<span>' + pl._n + ' ' + esc(tx('new_n')) + '</span>';
			clearTimeout(pl._t); pl._t = setTimeout(function () { pl.remove(); }, 12000);
		}
		function onVis() { if (!document.hidden) liveTick(); }
		var liveT = setInterval(liveTick, 30000);
		document.addEventListener('visibilitychange', onVis);
		function load() { req('feed?sort=' + S.sort + '&page=' + page).then(function (j) { var pl = withNews(j.posts || [], j.news); list = page === 1 ? pl : list.concat(pl); draw(); var m = $('#th-more'); if (m) m.innerHTML = j.more ? '<button type="button" class="btn btn--plain btn--sm">' + esc(tx('more')) + '</button>' : ''; }).catch(function (x) { var e2 = $('#th-list'); if (e2) e2.innerHTML = '<p class="empty">' + esc(msg(x)) + '</p>'; }); }
		load();
	}
	A.page('blog', feedPage, feedAfter, { nav: 'blog', crumbs: function () { return [[A.t('home'), '#/'], [A.t('blog')]]; } });

	/* верхняя панель страниц «Тармақ» и профиля: назад · заголовок · действие */
	function topBar(title, sub, right) {
		return '<header class="th-bar"><button type="button" class="th-bar__b" data-back aria-label="←">' + ic('back', 22) + '</button><div class="th-bar__t"><b>' + esc(title) + '</b><small id="th-bar-s">' + esc(sub || '') + '</small></div>' + (right || '<span></span>') + '</header>';
	}
	function goBack() { if (A._thNav) history.back(); else A.go('#/blog'); }
	window.addEventListener('hashchange', function (e) { A._thNav = true; if (!/#\/t\//.test(location.hash)) document.body.classList.remove('th-one-open'); });

	/* ---------- #/t/<id>: тармақ (пост и ответы) ---------- */
	var RS = 'top';
	A.page('t', function () {
		return '<div class="wrap wrap--narrow page th-page th-page--one">' + topBar(tx('thread'), '') + '<div id="th-one"><div class="th-skel"></div><div class="th-skel"></div></div></div>' +
			'<div class="th-rbar" id="th-rbar" data-kb-keep><div class="th-att" id="rb-menu" role="menu" hidden></div><div class="th-rbar__q" hidden><button type="button" class="th-rbar__qx" data-rb-qx aria-label="×">' + ic('close', 14) + '</button><span id="rb-to"></span><p id="rb-qt"></p></div><div class="th-rbar__st" role="status" hidden></div><div class="th-rbar__att" id="rb-att"></div>' +
			'<div class="th-rbar__box">' + (A.user() ? ava({ id: 0, name: A.user().name, avatar: A.user().avatar }) : '<span class="th-ava">' + ic('user', 18) + '</span>') +
			'<div class="th-rbar__in"><textarea id="rb-ta" rows="1" maxlength="3000" placeholder="' + esc(tx('add_reply')) + '"></textarea></div>' +
			'<button type="button" class="th-rbar__i th-rbar__plus" data-rb-plus aria-label="+" aria-haspopup="menu">' + ico('plus', 22) + '</button>' +
			'<input type="file" accept="image/*" multiple hidden id="rb-file"><input type="file" accept="image/*" capture="environment" hidden id="rb-cam"><input type="file" accept=".pdf,.doc,.docx,.txt,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain" multiple hidden id="rb-doc">' +
			'<button type="button" class="th-rbar__i" data-rb-full aria-label="↗">' + ico('expand', 21) + '</button>' +
			'<button type="button" class="th-rbar__send" data-rb-send aria-label="' + esc(tx('reply')) + '" disabled>' + ico('up', 20) + '</button></div></div>';
	}, function (p) {
		var id = p[1], post = null, replies = [], imgs = [], docsL = [], busy = 0, replyTo = null, pend = [], sending = false;
		var root = $('#th-one'), main = $('.th-page--one'), bar = $('#th-rbar'), ta = $('#rb-ta');
		document.body.classList.add('th-one-open');
		function sorted() { var l = replies.filter(visible).slice(); return RS === 'new' ? l.sort(function (a, b) { return b.id - a.id; }) : l.sort(function (a, b) { var sa = a.author && a.author.staff && !a.author.anon ? 1 : 0, sb = b.author && b.author.staff && !b.author.anon ? 1 : 0; return (sb - sa) || (b.likes - a.likes) || (a.id - b.id); }); } /* «Үздік»: ответы команды ALASH LAW — первыми */
		function draw() {
			if (!root || !document.body.contains(root)) return;
			var l = sorted();
			root.innerHTML = item(post, { big: true }) +
				'<div class="th-rhead"><button type="button" class="th-rhead__s" data-rsort>' + esc(RS === 'new' ? tx('new_r') : tx('top_r')) + ico('down', 18) + '</button><button type="button" class="th-rhead__ai" data-ask-ai data-ai-only>' + ic('sparkle', 16) + esc(tx('ask')) + ic('chev', 14) + '</button></div>' +
				'<div class="th-list th-list--r">' + (l.length ? tree(l) : '<div class="th-noreply">' + ic('chat', 28) + '<p>' + esc(tx('no_replies')) + '</p></div>') + '</div>';
			window.ALI && ALI.fill(root);
			var s = $('#th-bar-s'); if (s) s.textContent = post.replies ? post.replies + ' ' + tx('replies_n') : '';
			quote();
		}
		/* ветки как в Threads: ответ человеку — под его ответом, со сдвигом и линией; видно, кому отвечают */
		function tree(l) {
			var by = {}; replies.forEach(function (r) { by[r.id] = r; });
			function top(r) { var x = r, n = 0; while (x.to && by[x.to] && n++ < 30) x = by[x.to]; return x.id; }
			function nm(r) { return r ? (r.author.id ? r.author.name : tx('anon_name')) : ''; }
			var kids = {}; replies.filter(visible).forEach(function (r) { var t = top(r); if (t !== r.id) (kids[t] = kids[t] || []).push(r); });
			return l.filter(function (r) { return top(r) === r.id; }).map(function (r) {
				var k = (kids[r.id] || []).sort(function (a, b) { return a.id - b.id; });
				return '<div class="th-br' + (k.length ? ' has-kids' : '') + '">' + item(r, { reply: true, op: post.author.id }) +
					(k.length ? '<div class="th-kids">' + k.map(function (c) { return item(c, { reply: true, op: post.author.id, toName: nm(by[c.to]) }); }).join('') + '</div>' : '') + '</div>';
			}).join('');
		}
		function quote() {
			var t = replyTo || post; if (!t) return;
			$('#rb-to').textContent = (replyTo ? tx('to_l') : tx('your_reply')) + ' ' + (t.author.id ? t.author.name : tx('anon_name'));
			$('#rb-qt').textContent = (t.body || '').replace(/\s+/g, ' ').slice(0, 90);
			bar.classList.toggle('is-to', !!replyTo);
		}
		bind(root, function () { return [post].concat(replies); }, { onReplyTo: function (r) { replyTo = r; quote(); openBar(); var nm = r.author.id ? r.author.name : ''; ta.setAttribute('placeholder', nm ? '@' + nm : tx('add_reply')); }, onDel: function (x) { if (x === post) A.go('#/blog'); else { replies = replies.filter(function (r) { return r !== x; }); post.replies = Math.max(0, post.replies - 1); draw(); } }, onHide: function (x) { if (x === post) A.go('#/blog'); else draw(); } });
		main.addEventListener('click', function (e) {
			if (e.target.closest('[data-back]')) { goBack(); return; }
			if (e.target.closest('[data-focus-reply]')) { openBar(); return; }
			if (e.target.closest('[data-rsort]')) {
				sheet('<p class="thm__h">' + esc(tx('replies')) + '</p>' + group([['top', tx('top_r'), RS === 'top' ? 'check' : ''], ['new', tx('new_r'), RS === 'new' ? 'check' : '']]), function (ev, done) { var b = ev.target.closest('[data-m]'); if (!b) return; RS = b.getAttribute('data-m'); done(); draw(); });
				return;
			}
			if (e.target.closest('[data-ask-ai]') && post) { A._pendingAsk = post.body; A.go('#/ai'); }
		});

		/* строка ответа снизу, как в Threads */
		A.bindField(ta, { enter: '↵' });
		function val() { return (ta.value || '').trim(); }
		function upd() { grow(ta); var has = val().length > 0 || imgs.length > 0 || docsL.length > 0; bar.classList.toggle('has-text', has); $('[data-rb-send]', bar).disabled = (val().length < 2 && !imgs.length && !docsL.length) || busy > 0 || sending; var st = $('.th-rbar__st', bar); st.hidden = !(sending || busy); st.innerHTML = sending || busy ? '<span class="spin"></span>' + esc(tx(sending ? 'sending' : 'uploading')) : ''; }
		function openBar() {
			if (needLogin()) return;
			bar.classList.add('is-open'); $('.th-rbar__q', bar).hidden = false;
			if (ta._vf && A.kb()) A.kb().show(ta._vf); else ta.focus();
		}
		function closeBar(force) { if (!force && (val() || imgs.length || docsL.length || busy || sending)) return; bar.classList.remove('is-open'); $('.th-rbar__q', bar).hidden = true; attMenu(false); if (replyTo) { replyTo = null; quote(); ta.setAttribute('placeholder', tx('add_reply')); } }
		function drawAtt() { $('#rb-att', bar).innerHTML = imgs.map(function (u, i) { return '<span class="thc__pic"><img src="' + esc(u) + '" alt=""><button type="button" data-rb-rm="' + i + '" aria-label="×">' + ic('close', 14) + '</button></span>'; }).join('') + docsL.map(function (f, i) { return '<span class="thc__file">' + ic('doc', 18) + '<span>' + esc(f.name) + '</span><button type="button" data-rb-rmd="' + i + '" aria-label="×">' + ic('close', 14) + '</button></span>'; }).join('') + pend.map(function (u) { return '<span class="thc__pic thc__pic--wait">' + (u ? '<img src="' + esc(u) + '" alt="">' : '') + '<span class="spin"></span></span>'; }).join(''); window.ALI && ALI.fill(bar); upd(); }
		ta.addEventListener('input', upd);
		bar.addEventListener('click', function (e) {
			if (e.target.closest('.th-rbar__in')) { openBar(); return; }
			if (e.target.closest('[data-rb-full]')) { if (needLogin()) return; var v = ta.value; compose(post.id, added); var t2 = $('#thc-ta', box); if (t2 && v) { A.setField(t2, v); } A.setField(ta, ''); closeBar(); return; }
			var rm = e.target.closest('[data-rb-rm]'); if (rm) { imgs.splice(+rm.getAttribute('data-rb-rm'), 1); drawAtt(); return; }
			var rmd = e.target.closest('[data-rb-rmd]'); if (rmd) { docsL.splice(+rmd.getAttribute('data-rb-rmd'), 1); drawAtt(); return; }
			if (e.target.closest('[data-rb-qx]')) { replyTo = null; quote(); ta.setAttribute('placeholder', tx('add_reply')); return; }
			if (e.target.closest('[data-rb-plus]')) { if (needLogin()) return; attMenu(); return; }
			var pk = e.target.closest('[data-rb-pick]'); if (pk) { attMenu(false); $('#rb-' + pk.getAttribute('data-rb-pick'), bar).click(); return; }
			var sb = e.target.closest('[data-rb-send]'); if (sb && !sb.disabled) send(sb);
		});
		/* «+» как в чате Alash.ai: фото · камера · документ */
		var menuEl = $('#rb-menu', bar);
		function attMenu(open) {
			if (open == null) open = menuEl.hidden; menuEl.hidden = !open; $('[data-rb-plus]', bar).classList.toggle('is-on', open);
			if (open) { menuEl.innerHTML = [['file', 'img', 'att_photo'], ['cam', 'cam', 'camera'], ['doc', 'doc', 'att_doc']].map(function (x) { return '<button type="button" role="menuitem" data-rb-pick="' + x[0] + '">' + ico(x[1], 22) + '<span>' + esc(tx(x[2])) + '</span></button>'; }).join(''); window.ALI && ALI.fill(menuEl); }
		}
		function takeImgs(list) {
			list = list.slice(0, 4 - imgs.length); if (list.length) openBar();
			list.forEach(function (f) { var pv = ''; try { pv = URL.createObjectURL(f); } catch (e) {} busy++; pend.push(pv); drawAtt(); toBlob(f, 1600).then(function (b) { return upload(b, 'photo.jpg'); }).then(function (j) { imgs.push(j.url); }).catch(function (x) { A.toast(msg(x)); }).then(function () { busy--; pend.splice(pend.indexOf(pv), 1); if (pv) setTimeout(function () { URL.revokeObjectURL(pv); }, 4000); drawAtt(); }); });
		}
		['#rb-file', '#rb-cam'].forEach(function (sel) { $(sel, bar).addEventListener('change', function (e) { var fl = Array.prototype.slice.call(e.target.files || []); e.target.value = ''; takeImgs(fl); }); });
		$('#rb-doc', bar).addEventListener('change', function (e) {
			var fl = Array.prototype.slice.call(e.target.files || []).slice(0, 4 - docsL.length); e.target.value = ''; if (fl.length) openBar();
			fl.forEach(function (f) { busy++; pend.push(''); drawAtt(); upload(f, f.name).then(function (j) { if (j.image) imgs.push(j.url); else docsL.push({ url: j.url, name: f.name }); }).catch(function (x) { A.toast(msg(x)); }).then(function () { busy--; pend.splice(pend.indexOf(''), 1); drawAtt(); }); });
		});
		/* Ctrl+V фото на компьютере */
		ta.addEventListener('paste', function (e) { var it = e.clipboardData && e.clipboardData.files; if (it && it.length) { e.preventDefault(); takeImgs(Array.prototype.slice.call(it).filter(function (f) { return /^image\//.test(f.type); })); } });
		document.addEventListener('pointerdown', function od(e) { if (!document.body.contains(bar)) { document.removeEventListener('pointerdown', od); return; } if (!bar.contains(e.target) && !e.target.closest('[class*="al-kb"],#al-kb')) closeBar(); });
		function added(np) { replies.push(np); post.replies++; if (!np.to) RS = 'new'; draw(); var el = $('.th[data-id="' + np.id + '"]', root); if (el) { el.classList.add('th--new'); el.scrollIntoView({ block: 'center', behavior: 'smooth' }); } }
		function send(btn) {
			if (sending || busy) return;
			sending = true; bar.classList.add('is-sending'); upd();
			req('post', { body: ta.value, parent: post.id, to: replyTo ? replyTo.id : 0, images: imgs, files: docsL }).then(function (j) {
				if (!j.post || !j.post.id) throw new Error(tx('not_saved'));
				sending = false; bar.classList.remove('is-sending');
				A.setField(ta, ''); imgs = []; docsL = []; drawAtt(); closeBar(true); if (A.kb()) A.kb().hide();
				if (!replies.some(function (r) { return r.id === j.post.id; })) added(j.post);
				A.toast(tx('posted')); NP.ask(true);
			}).catch(function (x) { sending = false; bar.classList.remove('is-sending'); A.toast(msg(x)); upd(); });
		}
		/* живая ветка: новые ответы появляются сами (каждые 10 секунд и сразу, когда пришло уведомление) */
		function liveTick() {
			if (!document.body.contains(root)) { clearInterval(liveT); document.removeEventListener('alc:reply', onRep); document.removeEventListener('visibilitychange', onRep); return; }
			if (document.hidden || !post) return;
			req('post/' + encodeURIComponent(id)).then(function (j) {
				if (!document.body.contains(root) || !j.post) return;
				var have = {}; replies.forEach(function (r) { have[r.id] = r; });
				var add = (j.replies || []).filter(function (r) { return !have[r.id]; }), ch = add.length > 0 || j.post.likes !== post.likes || j.post.replies !== post.replies;
				(j.replies || []).forEach(function (r) { var o = have[r.id]; if (o && o.likes !== r.likes) { o.likes = r.likes; ch = true; } });
				if (!ch) return;
				post.likes = j.post.likes; post.replies = j.post.replies; post.liked = j.post.liked; replies = replies.concat(add);
				var y = window.scrollY; draw(); window.scrollTo(0, y);
				add.forEach(function (r) { var el = $('.th[data-id="' + r.id + '"]', root); if (el) el.classList.add('th--new'); });
			}).catch(function () {});
		}
		function onRep(e) { if (e.type === 'visibilitychange' ? !document.hidden : (!e.detail || String(e.detail) === String(id))) liveTick(); }
		var liveT = setInterval(liveTick, 10000);
		document.addEventListener('alc:reply', onRep); document.addEventListener('visibilitychange', onRep);
		req('post/' + encodeURIComponent(id)).then(function (j) { if (j.article) { history.replaceState(null, '', '#/blog/' + j.article); A.rerender ? A.rerender() : A.go('#/blog/' + j.article); return; } post = j.post; replies = j.replies; draw(); }).catch(function (x) { root.innerHTML = '<p class="empty">' + esc(msg(x)) + '</p>'; bar.hidden = true; });
	}, { nav: 'blog', crumbs: function () { return [[tx('thread')]]; } });

	/* ---------- комментарии под статьёй блога ----------
	   Лайк, ответ человеку, подписка на автора и переход в профиль — как в ленте. */
	document.addEventListener('alash:article', function (ev) {
		var el = ev.detail && ev.detail.el, slug = ev.detail && ev.detail.slug; if (!el || !slug) return;
		var ru = A.lang() === 'ru', anchor = 0, list = [], replyTo = null, sending = false, srt = 'top';
		function head() { return '<div class="art-cm__h"><h2>' + esc(ru ? 'Комментарии' : 'Пікірлер') + (list.length ? ' <small>' + list.length + '</small>' : '') + '</h2><div class="th-sort art-cm__sort">' + [['top', tx('top')], ['new', tx('fresh')]].map(function (x) { return '<button type="button" class="' + (srt === x[0] ? 'is-on' : '') + '" data-csort="' + x[0] + '">' + esc(x[1]) + '</button>'; }).join('') + '</div></div>'; }
		function box() {
			var u = A.user();
			return '<div class="art-cm__new">' + (u ? ava({ id: 0, name: u.name, avatar: u.avatar }) : '<span class="th-ava">' + ic('user', 18) + '</span>') + '<div class="art-cm__in">' + (replyTo ? '<p class="art-cm__to">' + ico('replyto', 13) + esc(replyTo.author.id ? replyTo.author.name : tx('anon_name')) + '<button type="button" data-cx aria-label="×">' + ic('close', 13) + '</button></p>' : '') +
				'<textarea id="art-cm-ta" rows="1" maxlength="3000" placeholder="' + esc(u ? (ru ? 'Написать комментарий…' : 'Пікір жазу…') : (ru ? 'Войдите, чтобы комментировать' : 'Пікір жазу үшін кіріңіз')) + '"' + (u ? '' : ' readonly data-clogin') + '></textarea></div><button type="button" class="th-rbar__send" data-csend aria-label="' + esc(tx('reply')) + '" disabled>' + ico('up', 20) + '</button></div>';
		}
		function sorted() { var l = list.filter(visible).slice(); return srt === 'new' ? l.sort(function (a, b) { return b.id - a.id; }) : l.sort(function (a, b) { return (b.likes - a.likes) || (a.id - b.id); }); }
		function body() {
			var by = {}; list.forEach(function (r) { by[r.id] = r; });
			function top(r) { var x = r, n = 0; while (x.to && by[x.to] && n++ < 30) x = by[x.to]; return x.id; }
			var kids = {}; list.filter(visible).forEach(function (r) { var tp = top(r); if (tp !== r.id) (kids[tp] = kids[tp] || []).push(r); });
			var l = sorted().filter(function (r) { return top(r) === r.id; });
			return l.length ? l.map(function (r) { var k = (kids[r.id] || []).sort(function (a, b) { return a.id - b.id; }); return '<div class="th-br' + (k.length ? ' has-kids' : '') + '">' + item(r, { reply: true }) + (k.length ? '<div class="th-kids">' + k.map(function (c) { return item(c, { reply: true, toName: by[c.to] ? (by[c.to].author.id ? by[c.to].author.name : tx('anon_name')) : '' }); }).join('') + '</div>' : '') + '</div>'; }).join('') : '<div class="th-noreply">' + ic('chat', 28) + '<p>' + esc(ru ? 'Комментариев пока нет — будьте первым' : 'Әзірге пікір жоқ — бірінші болыңыз') + '</p></div>';
		}
		function draw() {
			if (!document.body.contains(el)) return;
			el.innerHTML = head() + box() + '<div class="th-list th-list--r" id="art-cm-l">' + body() + '</div>';
			window.ALI && ALI.fill(el);
			var ta = $('#art-cm-ta', el); if (!ta || ta.readOnly) return;
			A.bindField(ta, { enter: '↵' });
			ta.addEventListener('input', function () { grow(ta); $('[data-csend]', el).disabled = sending || (ta.value || '').trim().length < 2; });
		}
		function drawList() { var l = $('#art-cm-l', el); if (l) { l.innerHTML = body(); window.ALI && ALI.fill(l); } var h = $('.art-cm__h', el); if (h) { h.outerHTML = head(); } }
		bind(el, function () { return list; }, {
			onReplyTo: function (r) { if (needLogin()) return; var v = ($('#art-cm-ta', el) || {}).value || ''; replyTo = r; draw(); var ta = $('#art-cm-ta', el); if (ta && v) A.setField(ta, v); ta && ta.scrollIntoView({ block: 'center', behavior: 'smooth' }); if (ta && ta._vf && A.kb()) A.kb().show(ta._vf); else if (ta) ta.focus(); },
			onDel: function (x) { list = list.filter(function (r) { return r !== x; }); drawList(); }, onHide: function () { drawList(); }
		});
		el.addEventListener('click', function (e) {
			if (e.target.closest('[data-clogin]')) { needLogin(); return; }
			var cs = e.target.closest('[data-csort]'); if (cs) { srt = cs.getAttribute('data-csort'); drawList(); return; }
			if (e.target.closest('[data-cx]')) { replyTo = null; draw(); return; }
			var sb = e.target.closest('[data-csend]'); if (!sb || sb.disabled || sending) return;
			var ta = $('#art-cm-ta', el); sending = true; sb.disabled = true;
			req('post', { body: ta.value, parent: anchor, to: replyTo ? replyTo.id : 0 }).then(function (j) {
				sending = false; if (!j.post || !j.post.id) throw new Error(tx('not_saved'));
				if (!list.some(function (r) { return r.id === j.post.id; })) list.push(j.post);
				replyTo = null; srt = j.post.to ? srt : 'new'; draw(); if (A.kb()) A.kb().hide();
				var n = $('.th[data-id="' + j.post.id + '"]', el); if (n) { n.classList.add('th--new'); n.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
				A.toast(tx('posted'));
			}).catch(function (x) { sending = false; sb.disabled = false; A.toast(msg(x)); });
		});
		el.innerHTML = '<div class="th-skel"></div>';
		req('article/' + encodeURIComponent(slug)).then(function (j) { anchor = j.id; list = j.replies || []; draw(); }).catch(function () { el.innerHTML = ''; });
	});

	/* ---------- #/u/<id>: профиль ---------- */
	var UT = 'posts';
	A.page('u', function () { return '<div class="wrap wrap--narrow page th-page th-page--prof">' + topBar('', '') + '<div id="th-user"><div class="th-skel"></div></div></div>'; }, function (p) {
		var root = $('#th-user'), data = null, main = $('.th-page--prof');
		function list() {
			if (UT === 'saved') return ls('alc_saved', []);
			if (UT === 'media') return data.posts.filter(function (x) { return (x.images || []).length; });
			return (UT === 'replies' ? data.replies : data.posts).filter(visible);
		}
		function draw() {
			var u = data.user, l = list(), tabs = [['posts', tx('threads')], ['replies', tx('replies')], ['media', tx('media')]];
			if (data.self) tabs.push(['saved', tx('saved')]); else if (UT === 'saved') UT = 'posts';
			root.innerHTML = '<section class="th-prof"><div class="th-prof__t"><h1>' + esc(u.name) + '</h1>' + (u.nick ? '<p class="th-prof__nick">' + esc(u.nick) + '</p>' : '') + '</div>' + ava(u, true) + '</section>' +
				'<p class="th-prof__meta"><b>' + (u.followers || 0) + '</b> ' + esc(tx('followers')) + ' · <b>' + (u.following || 0) + '</b> ' + esc(tx('following_n')) + (u.friends ? ' · <b>' + u.friends + '</b> ' + esc(tx('friends_n')) : '') + '</p>' +
				'<p class="th-prof__meta">' + u.count + ' ' + esc(tx('count')) + ' · ' + esc(tx('since')) + ' ' + esc(A.fmtDate(u.since)) + '</p>' +
				'<div class="th-prof__acts" role="toolbar">' + (data.self
					? '<a class="btn btn--line" href="#/kabinet">' + ic('pen', 16) + esc(tx('edit_prof')) + '</a><a class="btn btn--line" href="#/friends">' + ic('people', 16) + esc(DT('friends')) + '</a><a class="btn btn--line" href="#/dm">' + ic('chat', 16) + esc(A.lang() === 'ru' ? 'Сообщения' : 'Хабарламалар') + '</a>'
					: (A.user() ? folBtn(u).replace('class="th__fol', 'class="btn th__fol th__fol--big') : '') + (u.friend ? '<a class="btn btn--line" href="#/dm/' + u.id + '">' + ic('chat', 16) + esc(DT('write')) + '</a>' : '')) +
					'<button type="button" class="btn btn--line" data-pshare>' + ic('send', 16) + esc(tx('share_prof')) + '</button></div>' +
				'<div class="th-tabs">' + tabs.map(function (x) { return '<button type="button" class="' + (UT === x[0] ? 'is-on' : '') + '" data-ut="' + x[0] + '">' + esc(x[1]) + '</button>'; }).join('') + '</div>' +
				(data.self && UT === 'posts' ? '<div class="th-compose th-compose--flat" data-compose>' + ava({ id: 0, name: u.name, avatar: u.avatar }) + '<span class="th-compose__ph">' + esc(tx('ph')) + '</span><span class="btn btn--sm">' + esc(tx('post')) + '</span></div>' : '') +
				'<div class="th-list">' + (l.length ? l.map(function (x) { return item(x, { reply: UT === 'replies' }); }).join('') : '<p class="empty">' + esc(UT === 'saved' ? tx('no_saved') : tx('empty')) + '</p>') + '</div>';
			window.ALI && ALI.fill(root);
			var t = $('.th-bar__t b', main); if (t) t.textContent = u.nick || '';
		}
		bind(root, function () { return data ? data.posts.concat(data.replies, ls('alc_saved', [])) : []; }, { onHide: function () { draw(); } });
		main.addEventListener('click', function (e) {
			if (e.target.closest('[data-back]')) { goBack(); return; }
			if (e.target.closest('[data-pshare]') && data) { shareSheet(location.href.split('#')[0] + '#/u/' + data.user.id, data.user.name); return; }
			var b = e.target.closest('[data-ut]'); if (b) { UT = b.getAttribute('data-ut'); draw(); return; }
			if (e.target.closest('[data-compose]')) compose(0, function () { A.rerender(); });
		});
		document.addEventListener('alc:follow', function onF(e) { if (!document.body.contains(root)) { document.removeEventListener('alc:follow', onF); return; } if (data && +data.user.id === e.detail.id) { data.user.fol = e.detail.j.following; data.user.friend = e.detail.j.friends; data.user.followers = e.detail.j.followers; draw(); } });
		req('user/' + encodeURIComponent(p[1])).then(function (j) { data = j; draw(); }).catch(function (x) { root.innerHTML = '<p class="empty">' + esc(msg(x)) + '</p>'; });
	}, { nav: 'blog', crumbs: function () { return [[tx('profile')]]; } });

	/* ---------- Уведомления «вам ответили» ----------
	   Пока сайт открыт — опрос каждые 30 секунд; когда закрыт — web push (service worker забирает текст сам). */
	/* ---------- #/dm и #/dm/<id>: друзья и личные сообщения ---------- */
	var DMT = {
		kz: { friends: 'Достар', write: 'Хабарлама', chats: 'Хабарламалар', all_friends: 'Барлық достар', none: 'Әзірге достарыңыз жоқ', none_p: 'Бір-біріңізге жазылсаңыз — дос боласыз және бір-біріңізге хабарлама жаза аласыз. Адамдарды блогтан табыңыз.', to_blog: 'Блогқа өту', ph: 'Хабарлама…', start: 'Сәлем жазыңыз — хабарлама тек сізге және досыңызға көрінеді', not_friend: 'Хабарлама тек достарға жазылады. Бір-біріңізге жазылыңыз.', read: 'Оқылды', you: 'Сіз: ', photo: 'Сурет', today: 'Бүгін', yday: 'Кеше', online_hint: 'Дос' },
		ru: { friends: 'Друзья', write: 'Написать', chats: 'Сообщения', all_friends: 'Все друзья', none: 'Пока нет друзей', none_p: 'Подпишитесь друг на друга — станете друзьями и сможете писать друг другу. Людей можно найти в блоге.', to_blog: 'Перейти в блог', ph: 'Сообщение…', start: 'Напишите привет — сообщения видите только вы и ваш друг', not_friend: 'Писать можно только друзьям. Подпишитесь друг на друга.', read: 'Прочитано', you: 'Вы: ', photo: 'Фото', today: 'Сегодня', yday: 'Вчера', online_hint: 'Друг' }
	};
	function DT(k) { return (DMT[A.lang() === 'ru' ? 'ru' : 'kz'])[k]; }
	function hm(iso) { var d = new Date(iso); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
	function dayLabel(iso) { var d = new Date(iso), n = new Date(), y = new Date(Date.now() - 864e5); if (d.toDateString() === n.toDateString()) return DT('today'); if (d.toDateString() === y.toDateString()) return DT('yday'); return ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2) + '.' + d.getFullYear(); }
	function shortTime(iso) { var d = new Date(iso); return d.toDateString() === new Date().toDateString() ? hm(iso) : dayLabel(iso); }

	/* Переписка в стиле WhatsApp (только личные чаты, без групп):
	   ПК — две колонки (слева чаты и поиск, справа переписка); телефон — список, а чат открывается на весь экран */
	var WA = { list: null, f: 'all', q: '' };
	var TICK1 = '<svg class="wa-tk" viewBox="0 0 16 11" width="16" height="11"><path d="M11.1.6 4.5 7.6 1.9 5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	var TICK2 = '<svg class="wa-tk" viewBox="0 0 18 11" width="18" height="11"><path d="M11.1.6 4.5 7.6 1.9 5M16.4.6 9.8 7.6l-1-1" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	function waT(k) { var ru = A.lang() === 'ru'; return ({ title: ru ? 'Сообщения' : 'Хабарламалар', search: ru ? 'Поиск' : 'Іздеу', all: ru ? 'Все' : 'Барлығы', unread: ru ? 'Непрочитанные' : 'Оқылмаған', friends: ru ? 'Друзья' : 'Достар', pick: ru ? 'Сообщения ALASH LAW' : 'ALASH LAW хабарламалары', pick_p: ru ? 'Выберите друга слева и напишите ему. Сообщения видите только вы и ваш друг.' : 'Сол жақтан досыңызды таңдап, жазыңыз. Хабарламаларды тек сіз және досыңыз көресіз.', nores: ru ? 'Ничего не найдено' : 'Ештеңе табылмады', friend: ru ? 'друг' : 'дос' })[k]; }

	/* ---------- #/friends: друзья (взаимная подписка) — профиль и кнопка «Чат» ---------- */
	A.page('friends', function () {
		return '<div class="wrap wrap--narrow page th-page fr-page"><h1>' + esc(DT('friends')) + '</h1><div id="fr-list"><div class="wa-sk"></div><div class="wa-sk"></div></div></div>';
	}, function () {
		var root = $('#fr-list');
		if (!A.user()) { root.innerHTML = '<div class="dm-empty"><p>' + esc(tx('login_need')) + '</p></div>'; A.openAuth(); return; }
		req('dm').then(function (j) {
			var fr = j.friends || []; if (A.social) A.social({ fr: fr.length, unread: j.unread || 0 });
			if (!fr.length) { root.innerHTML = '<div class="dm-empty"><span class="dm-empty__ic">' + ic('team', 34) + '</span><b>' + esc(DT('none')) + '</b><p>' + esc(DT('none_p')) + '</p><a class="btn" href="#/blog">' + esc(DT('to_blog')) + '</a></div>'; window.ALI && ALI.fill(root); return; }
			root.innerHTML = '<div class="wa-fr">' + fr.map(function (u) { return '<a class="wa-c" href="#/dm/' + u.id + '">' + ava({ name: u.name, avatar: u.avatar }) + '<span class="wa-c__m"><span class="wa-c__l1"><b>' + esc(u.name) + '</b></span><span class="wa-c__l2"><small>' + esc(u.nick ? '@' + u.nick : waT('friend')) + '</small></span></span><span class="wa-fr__go">' + ic('chev', 18) + '</span></a>'; }).join('') + '</div>';
			window.ALI && ALI.fill(root);
		}).catch(function (x) { root.innerHTML = '<p class="empty">' + esc(msg(x)) + '</p>'; });
	}, { nav: 'friends', crumbs: function () { return [[A.t('home'), '#/'], [DT('friends')]]; } });

	A.page('dm', function (p) {
		var id = p[1] ? +p[1] : 0;
		return '<div class="wa' + (id ? ' is-chat' : '') + '" id="wa">' +
			'<aside class="wa-side"><header class="wa-sh"><h1>' + esc(waT('title')) + '</h1></header>' +
			'<label class="wa-search">' + ic('search', 18) + '<input type="search" id="wa-q" autocomplete="off" placeholder="' + esc(waT('search')) + '" value="' + esc(WA.q) + '"></label>' +
			'<div class="wa-chips"><button type="button" data-wf="all" class="' + (WA.f === 'all' ? 'is-on' : '') + '">' + esc(waT('all')) + '</button><button type="button" data-wf="unread" class="' + (WA.f === 'unread' ? 'is-on' : '') + '">' + esc(waT('unread')) + '<span id="wa-un"></span></button></div>' +
			'<div class="wa-list" id="wa-list">' + (WA.list ? '' : '<div class="wa-sk"></div><div class="wa-sk"></div><div class="wa-sk"></div>') + '</div></aside>' +
			'<section class="wa-main" id="wa-main">' + (id ?
				'<header class="wa-ch"><button type="button" class="wa-ib wa-back" data-wa-back aria-label="←">' + ic('back', 22) + '</button><a class="wa-who" id="wa-who" href="#/u/' + id + '"><span class="th-ava"></span><span><b>…</b><small></small></span></a></header>' +
				'<div class="wa-msgs" id="wa-msgs"><div class="wa-wait"><span class="spin"></span></div></div>' +
				'<footer class="wa-comp" id="wa-comp" data-kb-keep><div class="th-rbar__st" role="status" hidden></div><div class="th-rbar__att" id="wa-att"></div><div class="wa-row">' +
				'<button type="button" class="wa-ib" data-wa-plus aria-label="+">' + ico('plus', 24) + '</button><input type="file" id="wa-file" accept="image/*" multiple hidden>' +
				'<div class="wa-in"><textarea id="wa-ta" rows="1" maxlength="2000" placeholder="' + esc(DT('ph')) + '"></textarea></div>' +
				'<button type="button" class="wa-send" data-wa-send aria-label="↑" disabled>' + ico('send', 21) + '</button></div></footer>'
				: '<div class="wa-empty"><span class="al-spark wa-empty__logo"><span data-icon="alash"></span></span><b>' + esc(waT('pick')) + '</b><p>' + esc(waT('pick_p')) + '</p><small>' + ic('lock', 14) + esc(A.lang() === 'ru' ? 'Только для друзей' : 'Тек достарға') + '</small></div>') +
			'</section></div>';
	}, function (p) {
		var id = p[1] ? +p[1] : 0, wa = $('#wa'), listEl = $('#wa-list'), q = $('#wa-q');
		document.body.classList.add('dm-open'); document.body.classList.toggle('dm-chat', !!id);
		function off() { if (!/^#\/dm(\/|$)/.test(location.hash)) { document.body.classList.remove('dm-open', 'dm-chat'); window.removeEventListener('hashchange', off); } }
		window.addEventListener('hashchange', off);
		if (!A.user()) { listEl.innerHTML = '<div class="dm-empty"><p>' + esc(tx('login_need')) + '</p></div>'; var cm = $('#wa-comp'); if (cm) cm.hidden = true; A.openAuth(); return; }
		A.bindField(q, {});
		/* ---- список чатов ---- */
		function rows() {
			var d = WA.list || { chats: [], friends: [] }, seen = {}, out = [];
			(d.chats || []).forEach(function (c) { seen[c.user.id] = 1; out.push(c); });
			(d.friends || []).forEach(function (u) { if (!seen[u.id]) out.push({ user: u, last: null, unread: 0 }); });
			return out;
		}
		function drawList() {
			if (!document.body.contains(listEl)) return;
			var all = rows(), s = WA.q.trim().toLowerCase(), un = all.filter(function (c) { return c.unread; }).length;
			var l = all.filter(function (c) { return (WA.f !== 'unread' || c.unread) && (!s || (c.user.name + ' ' + (c.user.nick || '')).toLowerCase().indexOf(s) > -1); });
			var u = $('#wa-un'); if (u) u.textContent = un ? ' ' + un : '';
			if (!all.length && WA.list) { listEl.innerHTML = '<div class="dm-empty"><span class="dm-empty__ic">' + ic('team', 34) + '</span><b>' + esc(DT('none')) + '</b><p>' + esc(DT('none_p')) + '</p><a class="btn" href="#/blog">' + esc(DT('to_blog')) + '</a></div>'; window.ALI && ALI.fill(listEl); return; }
			listEl.innerHTML = l.length ? l.map(function (c) {
				var x = c.last, txt = x ? (x.body || ('📷 ' + DT('photo'))) : '@' + (c.user.nick || waT('friend'));
				var tk = x && x.mine ? (x.seen ? TICK2.replace('wa-tk', 'wa-tk is-read') : TICK2) : '';
				return '<a class="wa-c' + (c.user.id === id ? ' is-on' : '') + (c.unread ? ' is-new' : '') + '" href="#/dm/' + c.user.id + '">' + ava({ id: 0, name: c.user.name, avatar: c.user.avatar }) +
					'<span class="wa-c__m"><span class="wa-c__l1"><b>' + esc(c.user.name) + '</b>' + (x ? '<time>' + esc(shortTime(x.created)) + '</time>' : '') + '</span><span class="wa-c__l2"><small>' + tk + esc(txt) + '</small>' + (c.unread ? '<em>' + c.unread + '</em>' : '') + '</span></span></a>';
			}).join('') : '<p class="wa-nores">' + esc(waT('nores')) + '</p>';
			window.ALI && ALI.fill(listEl);
		}
		function loadList() { return req('dm').then(function (j) { WA.list = j; if (A.social) A.social({ fr: (j.friends || []).length, unread: j.unread || 0 }); drawList(); }).catch(function (x) { if (!WA.list) listEl.innerHTML = '<p class="wa-nores">' + esc(msg(x)) + '</p>'; }); }
		drawList(); loadList();
		q.addEventListener('input', function () { WA.q = q.value; drawList(); });
		wa.addEventListener('click', function (e) {
			var f = e.target.closest('[data-wf]'); if (f) { WA.f = f.getAttribute('data-wf'); $$('[data-wf]', wa).forEach(function (b) { b.classList.toggle('is-on', b === f); }); drawList(); return; }
			if (e.target.closest('[data-wa-back]')) { if (A._thNav) history.back(); else A.go('#/dm'); }
		});
		var lt = setInterval(function () { if (!document.body.contains(listEl)) { clearInterval(lt); document.removeEventListener('alc:dm', onDm); return; } if (!document.hidden) loadList(); }, 15000);
		function onDm() { if (document.body.contains(listEl)) loadList(); }
		document.addEventListener('alc:dm', onDm);
		if (id) chat(id, function () { loadList(); });
	}, { nav: 'dm', crumbs: function () { return [[A.t('home'), '#/'], ['Чат']]; } });

	function chat(uid, onChange) {
		var box = $('#wa-msgs'), bar = $('#wa-comp'), ta = $('#wa-ta'), items = [], last = 0, read = 0, user = null, imgs = [], pend = [], busy = 0, sending = false, alive = true;
		A.bindField(ta, { enter: '↵' });
		function val() { return (ta.value || '').trim(); }
		function upd() {
			grow(ta);
			$('[data-wa-send]', bar).disabled = (!val() && !imgs.length) || busy > 0 || sending;
			bar.classList.toggle('has-text', !!val() || imgs.length > 0);
			var st = $('.th-rbar__st', bar); st.hidden = !(sending || busy); st.innerHTML = sending || busy ? '<span class="spin"></span>' + esc(tx(sending ? 'sending' : 'uploading')) : '';
		}
		function drawAtt() { $('#wa-att', bar).innerHTML = imgs.map(function (u, i) { return '<span class="thc__pic"><img src="' + esc(u) + '" alt=""><button type="button" data-wa-rm="' + i + '" aria-label="×">' + ic('close', 14) + '</button></span>'; }).join('') + pend.map(function (u) { return '<span class="thc__pic thc__pic--wait">' + (u ? '<img src="' + esc(u) + '" alt="">' : '') + '<span class="spin"></span></span>'; }).join(''); window.ALI && ALI.fill(bar); upd(); }
		function bubble(m, prev) {
			var day = !prev || dayLabel(prev.created) !== dayLabel(m.created), tight = prev && !day && prev.mine === m.mine;
			var tk = m.mine ? (m.id <= read ? TICK2.replace('wa-tk', 'wa-tk is-read') : TICK1) : '';
			return (day ? '<p class="wa-day"><span>' + esc(dayLabel(m.created)) + '</span></p>' : '') +
				'<div class="wa-m' + (m.mine ? ' wa-m--me' : '') + (tight ? ' is-tight' : '') + '" data-mid="' + m.id + '"><div class="wa-b">' +
				((m.images || []).length ? '<div class="wa-pics">' + m.images.map(function (u, i) { return '<button type="button" data-dpic="' + i + '"><img src="' + esc(u) + '" alt="" loading="lazy" decoding="async"></button>'; }).join('') + '</div>' : '') +
				(m.body ? '<span class="wa-t">' + linkify(m.body) + '</span>' : '') + '<span class="wa-meta"><time>' + esc(hm(m.created)) + '</time>' + tk + '</span></div></div>';
		}
		function atBottom() { return box.scrollHeight - box.scrollTop - box.clientHeight < 120; }
		function toBottom(smooth) { requestAnimationFrame(function () { box.scrollTo({ top: box.scrollHeight, behavior: smooth ? 'smooth' : 'auto' }); }); }
		function draw(mode) {
			var near = mode || atBottom();
			if (!items.length) { box.innerHTML = '<div class="wa-hello"><p>' + ic('lock', 14) + esc(user && !user.friend ? DT('not_friend') : DT('start')) + '</p></div>'; window.ALI && ALI.fill(box); return; }
			box.innerHTML = '<div class="wa-pad"></div>' + items.map(function (m, i) { return bubble(m, items[i - 1]); }).join('');
			window.ALI && ALI.fill(box);
			if (near) toBottom(mode === 'smooth');
		}
		function head() {
			var w = $('#wa-who'); if (!w || !user) return;
			w.innerHTML = ava({ id: 0, name: user.name, avatar: user.avatar }) + '<span><b>' + esc(user.name) + '</b><small>' + esc(user.friend ? (user.nick ? '@' + user.nick : waT('friend')) : DT('not_friend')) + '</small></span>';
			window.ALI && ALI.fill(w);
			bar.hidden = !user.friend;
		}
		function load(first) {
			return req('dm/' + uid + (last ? '?after=' + last : '')).then(function (j) {
				if (!alive) return;
				user = j.user; user.friend = j.friend; var rd = (j.read || 0) !== read; read = j.read || read;
				var have = {}; items.forEach(function (m) { have[m.id] = 1; });
				var add = (j.items || []).filter(function (m) { return !have[m.id]; });
				if (add.length) { items = items.concat(add); last = items[items.length - 1].id; }
				if (first) head();
				if (first || add.length || rd) draw(first ? 'jump' : (add.length ? 'smooth' : false));
				if ((first || add.length) && onChange) onChange();
			});
		}
		load(true).catch(function (x) { box.innerHTML = '<p class="wa-nores">' + esc(msg(x)) + '</p>'; bar.hidden = true; });
		var lt = setInterval(function () { if (!document.body.contains(box)) { stop(); return; } if (!document.hidden && !sending) load(false).catch(function () {}); }, 4000);
		function onDm(e) { if (String(e.detail) === String(uid)) load(false).catch(function () {}); }
		document.addEventListener('alc:dm', onDm);
		function stop() { alive = false; clearInterval(lt); document.removeEventListener('alc:dm', onDm); }
		function send() {
			if (sending || busy || (!val() && !imgs.length)) return;
			sending = true; bar.classList.add('is-sending'); upd();
			req('dm/' + uid, { body: ta.value, images: imgs }).then(function (j) {
				sending = false; bar.classList.remove('is-sending');
				A.setField(ta, ''); imgs = []; drawAtt();
				if (j.item && !items.some(function (m) { return m.id === j.item.id; })) { items.push(j.item); last = Math.max(last, j.item.id); }
				draw('smooth'); if (onChange) onChange();
			}).catch(function (x) { sending = false; bar.classList.remove('is-sending'); A.toast(msg(x)); upd(); });
		}
		ta.addEventListener('input', upd);
		/* компьютер: Enter — отправить, Shift+Enter — новая строка */
		ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && matchMedia('(pointer: fine)').matches) { e.preventDefault(); send(); } });
		bar.addEventListener('click', function (e) {
			if (e.target.closest('[data-wa-send]')) { send(); return; }
			if (e.target.closest('[data-wa-plus]')) { $('#wa-file', bar).click(); return; }
			var rm = e.target.closest('[data-wa-rm]'); if (rm) { imgs.splice(+rm.getAttribute('data-wa-rm'), 1); drawAtt(); }
		});
		function takeImgs(list) {
			list.slice(0, 4 - imgs.length).forEach(function (f) { var pv = ''; try { pv = URL.createObjectURL(f); } catch (er) {} busy++; pend.push(pv); drawAtt(); toBlob(f, 1600).then(function (b) { return upload(b, 'photo.jpg'); }).then(function (j) { imgs.push(j.url); }).catch(function (x) { A.toast(msg(x)); }).then(function () { busy--; pend.splice(pend.indexOf(pv), 1); drawAtt(); }); });
		}
		$('#wa-file', bar).addEventListener('change', function (e) { var fl = Array.prototype.slice.call(e.target.files || []); e.target.value = ''; takeImgs(fl.filter(function (f) { return /^image\//.test(f.type); })); });
		ta.addEventListener('paste', function (e) { var it = e.clipboardData && e.clipboardData.files; if (it && it.length) { e.preventDefault(); takeImgs(Array.prototype.slice.call(it).filter(function (f) { return /^image\//.test(f.type); })); } });
		box.addEventListener('click', function (e) { var b = e.target.closest('[data-dpic]'); if (!b) return; var m = items.filter(function (x) { return String(x.id) === b.closest('[data-mid]').getAttribute('data-mid'); })[0]; if (m) viewer(m.images, +b.getAttribute('data-dpic')); });
		if (matchMedia('(pointer: fine)').matches) setTimeout(function () { try { ta.focus({ preventScroll: true }); } catch (e) {} }, 100);
		upd();
	}

	var NP = (function () {
		var hasN = 'Notification' in window, hasP = hasN && 'serviceWorker' in navigator && 'PushManager' in window;
		var ios = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
		var standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
		var who = 0, subbed = false, card = null, timer = 0;
		function icon() { var l = document.querySelector('link[rel="apple-touch-icon"]') || document.querySelector('link[rel="icon"][sizes="192x192"]') || document.querySelector('link[rel="icon"]'); return l ? l.href : ''; }
		function saveCfg() { if (!window.caches) return; caches.open('alash-cfg').then(function (c) { return c.put('/__alash/cfg', new Response(JSON.stringify({ api: C.api, icon: icon(), badge: icon(), lang: A.lang() }), { headers: { 'Content-Type': 'application/json' } })); }).catch(function () {}); }
		function b64(s) { s = s.replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; var r = atob(s), a = new Uint8Array(r.length); for (var i = 0; i < r.length; i++) a[i] = r.charCodeAt(i); return a; }
		function subscribe() {
			if (!hasP || !A.user() || Notification.permission !== 'granted') return Promise.resolve(false);
			saveCfg();
			return navigator.serviceWorker.ready.then(function (reg) {
				return reg.pushManager.getSubscription().then(function (s) {
					if (s) return s;
					return req('push/key').then(function (k) { if (!k.key) throw new Error('nokey'); return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(k.key) }); });
				});
			}).then(function (s) { return req('push/sub', { sub: s.toJSON ? s.toJSON() : { endpoint: s.endpoint } }); }).then(function () { subbed = true; return true; }).catch(function () { return false; });
		}
		function unsubscribe() {
			if (!hasP) return;
			navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (s) { if (!s) return; req('push/unsub', { endpoint: s.endpoint }).catch(function () {}); return s.unsubscribe(); }).catch(function () {});
		}
		function hideCard() { if (card) { card.classList.add('is-out'); document.body.classList.remove('al-menu-open'); var c = card; card = null; setTimeout(function () { c.remove(); }, 260); } }
		/* просьба включить уведомления: карточка над нижним меню; разрешение браузер спрашивает после нажатия «Қосу» */
		function ask(force) {
			if (card || !A.user()) return;
			if (hasN && Notification.permission !== 'default') return;
			var later = +ls('alc_np_later', 0); if (!force && Date.now() - later < 3 * 864e5) return;
			var iosTip = !hasP && ios && !standalone; if (!hasP && !iosTip) return;
			if (iosTip && Date.now() - later < 14 * 864e5) return;
			/* окно поверх затемнённого экрана: колокольчик, текст, «Рұқсат беру» и «Өткізу» */
			card = document.createElement('div'); card.className = 'th-npm'; card.setAttribute('role', 'dialog'); card.setAttribute('aria-modal', 'true');
			card.innerHTML = '<div class="th-npm__p"><span class="th-npm__bell">' + ic('bell', 34) + '<i></i></span><b>' + esc(tx('np_t')) + '</b><p>' + esc(iosTip ? tx('np_ios') : tx('np_p')) + '</p>' +
				(iosTip ? '' : '<button type="button" class="btn btn--block" data-np-on>' + esc(tx('np_on')) + '</button>') + '<button type="button" class="th-npm__skip" data-np-x>' + esc(iosTip ? 'OK' : tx('np_later')) + '</button></div>';
			document.getElementById('al').appendChild(card); window.ALI && ALI.fill(card); document.body.classList.add('al-menu-open');
			card.addEventListener('click', function (e) {
				if (e.target === card || e.target.closest('[data-np-x]')) { lsSet('alc_np_later', Date.now()); hideCard(); return; }
				if (e.target.closest('[data-np-on]')) {
					hideCard();
					Notification.requestPermission().then(function (p) {
						if (p === 'granted') subscribe().then(function () { A.toast(tx('np_ok')); });
						else { lsSet('alc_np_later', Date.now()); if (p === 'denied') A.toast(tx('np_no')); }
					});
				}
			});
		}
		/* уведомление внутри сайта (вкладка открыта) */
		function inPage(x) {
			var t = document.createElement('a'); t.className = 'th-nt'; t.href = x.go || '#/t/' + x.post;
			t.innerHTML = ava({ id: 0, name: x.name, avatar: x.avatar }) + '<span><b>' + esc(x.title) + '</b><small>' + esc(x.body) + '</small></span>';
			document.getElementById('al').appendChild(t); window.ALI && ALI.fill(t);
			t.addEventListener('click', function () { t.remove(); });
			setTimeout(function () { t.classList.add('is-out'); setTimeout(function () { t.remove(); }, 300); }, 7000);
		}
		function system(x) {
			if (!hasN || Notification.permission !== 'granted') return false;
			var go = x.go || '#/t/' + x.post, o = { body: x.body, icon: x.avatar || icon(), tag: x.dm ? 'alc-dm-' + x.dm : 'alc-' + x.post, data: { url: location.href.split('#')[0] + go } };
			if ('serviceWorker' in navigator) navigator.serviceWorker.ready.then(function (r) { r.showNotification(x.title, o); }).catch(function () {});
			else { var n = new Notification(x.title, o); n.onclick = function () { window.focus(); A.go(go); n.close(); }; }
			return true;
		}
		function poll() {
			var u = A.user(), id = u ? u.id || u.nick || 1 : 0;
			if (id !== who) { if (who && !id) unsubscribe(); who = id; subbed = false; lsSet('alc_nlast', 0); lsSet('alc_dmlast', 0); }
			if (!u) return;
			if (!subbed && hasP && Notification.permission === 'granted') { subbed = true; subscribe(); }
			if (document.hidden && subbed) return; // вкладка скрыта, а push включён — сообщит service worker
			req('notif?since=' + (+ls('alc_nlast', 0) || 0) + '&dm=' + (+ls('alc_dmlast', 0) || 0)).then(function (j) {
				lsSet('alc_nlast', j.last || 0); lsSet('alc_dmlast', j.dmlast || 0);
				if (A.social && j.fr != null) A.social({ fr: j.fr, unread: j.unread });
				/* личные сообщения */
				(j.dm || []).slice(0, 3).reverse().forEach(function (x) {
					document.dispatchEvent(new CustomEvent('alc:dm', { detail: x.dm }));
					if (location.hash === '#/dm/' + x.dm && !document.hidden) return; // переписка открыта — сообщение уже видно
					if (document.hidden) system(x); else inPage(x);
				});
				(j.items || []).slice(0, 3).reverse().forEach(function (x) {
					document.dispatchEvent(new CustomEvent('alc:reply', { detail: x.post }));
					var here = location.hash === '#/t/' + x.post;
					if (document.hidden) system(x); else if (!here) inPage(x);
				});
			}).catch(function () {});
		}
		function start() {
			clearInterval(timer); timer = setInterval(poll, 30000); setTimeout(poll, 2500);
			document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
			if ('serviceWorker' in navigator) navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && e.data.alcGo) A.go(e.data.alcGo); });
			/* в блоге — через несколько секунд предложить включить уведомления */
			window.addEventListener('hashchange', function () { if (/^#\/(blog|t\/)/.test(location.hash)) setTimeout(function () { ask(false); }, 4000); });
			if (/^#\/(blog|t\/)/.test(location.hash)) setTimeout(function () { ask(false); }, 4000);
		}
		start();
		return { ask: ask, subscribe: subscribe, poll: poll };
	})();
})();
