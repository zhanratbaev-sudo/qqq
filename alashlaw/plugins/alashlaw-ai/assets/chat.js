/*!
 * ALASHLAW — AI: полноэкранный чат ALASH LAW AI / ALASH CYBER AI.
 * Открывается по #/ai и #/ai/cyber (кнопка ИИ в нижнем меню или справа внизу). Кнопка «назад» браузера закрывает чат.
 * История — на устройстве; если человек вошёл в аккаунт — синхронизируется с сервером.
 */
(function () {
	'use strict';
	var A = window.ALASH;
	if (!A) return;
	var CFG = A.cfg, API = CFG.aiApi || CFG.api, esc = A.esc;
	var $ = function (s, r) { return (r || document).querySelector(s); };
	function ls(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }

	var TX = {
		kz: {
			law: 'Құқық', cyber: 'Кибер', ph: 'Сұрағыңызды жазыңыз…', ph_c: 'Хабарламаны қойыңыз…', new_chat: 'Жаңа сұхбат', history: 'Тарих', today: 'Бүгін', earlier: 'Бұрын', empty: 'Әзірге сұхбат жоқ',
			hi: 'Сәлеметсіз бе', hello_law: 'Жағдайыңызды жазыңыз — қай заң мен бап қолданылатынын, қай жерде дұрыс, қай жерде бұрыс екеніңізді және не істеу керегін айтамын.', hello_cyber: 'Күмәнді SMS, сілтеме немесе қоңырауды сипаттаңыз — фишинг белгілерін тауып, не істеу керегін айтамын.',
			s_law: [['Жұмыстан заңсыз шығарды', 'Не істеуім керек?'], ['Алимент', 'Қалай және қанша өндіріледі?'], ['Шағым жобасы', 'Әкімдікке шағым жазып беріңіз'], ['Құжатты талдау', 'PDF немесе DOCX жүктеңіз']],
			s_cyber: [['SMS тексеру', '«Картаңыз бұғатталды, сілтемеге өтіңіз»'], ['«Банктен» қоңырау', 'SMS-кодты сұрады'], ['Аккаунт бұзылды', 'Не істеу керек?'], ['Балалар қауіпсіздігі', 'Интернетте қалай қорғаймын?']],
			q_law: ['Мені жұмыстан ескертусіз шығарып жіберді. Бұл заңды ма және не істеуім керек?', 'Алимент қалай өндіріледі және мөлшері қанша?', 'Әкімдікке жол жөндеу бойынша әрекетсіздікке шағым жобасын жазып беріңіз. Жағдайым: ', ''],
			q_cyber: ['Маған мынадай SMS келді: «Картаңыз бұғатталды, kaspi-bank-security.top сілтемесіне өтіңіз». Бұл қауіпті ме?', 'Маған «банк қызметкері» қоңырау шалып, SMS-кодты сұрады. Не істеуім керек?', 'Менің Instagram аккаунтымды бұзып алды. Не істеуім керек?', 'Баламды интернеттегі қауіптерден қалай қорғаймын?'],
			disc: 'AI көмекшісі ұсынған ақпарат таныстыру және ақпараттық мақсатта берілген. Ол кәсіби заңгерлік кеңес немесе мемлекеттік органның ресми шешімі болып табылмайды. Нақты құқықтық жағдай бойынша білікті маманға жүгіну ұсынылады.',
			sources: 'Дереккөздер', copy: 'Көшіру', copied: 'Көшірілді', thanks: 'Бағаңызға рахмет', offline: 'AI серверіне қосылу мүмкін болмады — жауап ALASHLAW базасынан', off_t: 'AI серверіне қазір қосылу мүмкін емес. ALASHLAW базасынан табылғандар:', off_none: 'Базадан сәйкес бап табылмады. Сұрақты басқаша жазыңыз немесе adilet.zan.kz сайтынан іздеңіз.', off_cyber: 'AI серверіне қазір қосылу мүмкін емес. Негізгі ұсыныстар:',
			analyze: 'Осы құжатты талдаңыз: негізгі мазмұны, тәуекелдер, қолданылатын заң нормалары.', err_file: 'Тек PDF, DOCX немесе TXT, 8 МБ-қа дейін.', rate: 'Сұрақтар тым көп. Бірнеше минуттан кейін қайталаңыз.', sync: 'Тарих барлық құрылғыда сақталуы үшін', sync_a: 'кабинетке кіріңіз', close: 'Жабу'
		},
		ru: {
			law: 'Право', cyber: 'Кибер', ph: 'Опишите ситуацию…', ph_c: 'Вставьте сообщение…', new_chat: 'Новый диалог', history: 'История', today: 'Сегодня', earlier: 'Ранее', empty: 'Диалогов пока нет',
			hi: 'Здравствуйте', hello_law: 'Опишите ситуацию — скажу, какой закон и статья применяются, в чём вы правы, в чём нет и что делать дальше.', hello_cyber: 'Опишите подозрительное SMS, ссылку или звонок — найду признаки фишинга и подскажу, что делать.',
			s_law: [['Незаконно уволили', 'Что делать?'], ['Алименты', 'Как и сколько взыскивают?'], ['Проект жалобы', 'Составьте жалобу в акимат'], ['Анализ документа', 'Загрузите PDF или DOCX']],
			s_cyber: [['Проверить SMS', '«Ваша карта заблокирована, перейдите по ссылке»'], ['Звонок «из банка»', 'Просили SMS-код'], ['Взломали аккаунт', 'Что делать?'], ['Дети в интернете', 'Как защитить?']],
			q_law: ['Меня уволили без предупреждения. Это законно и что мне делать?', 'Как взыскать алименты и какой их размер?', 'Составьте проект жалобы в акимат на бездействие по ремонту дороги. Моя ситуация: ', ''],
			q_cyber: ['Мне пришло SMS: «Ваша карта заблокирована, перейдите по ссылке kaspi-bank-security.top». Это опасно?', 'Мне позвонил «сотрудник банка» и попросил SMS-код. Что делать?', 'Мой аккаунт в Instagram взломали. Что делать?', 'Как защитить ребёнка от опасностей в интернете?'],
			disc: 'Информация AI помощника носит ознакомительный и информационный характер. Она не является профессиональной юридической консультацией или официальным решением государственного органа. По конкретной правовой ситуации рекомендуется обратиться к квалифицированному специалисту.',
			sources: 'Источники', copy: 'Копировать', copied: 'Скопировано', thanks: 'Спасибо за оценку', offline: 'Нет связи с сервером AI — ответ из базы ALASHLAW', off_t: 'Сейчас нет связи с сервером AI. Найдено в базе ALASHLAW:', off_none: 'В базе не найдено подходящих статей. Переформулируйте вопрос или найдите на adilet.zan.kz.', off_cyber: 'Сейчас нет связи с сервером AI. Основные рекомендации:',
			analyze: 'Проанализируйте этот документ: суть, риски, применимые нормы закона.', err_file: 'Только PDF, DOCX или TXT до 8 МБ.', rate: 'Слишком много вопросов. Повторите через несколько минут.', sync: 'Чтобы история сохранялась на всех устройствах,', sync_a: 'войдите в кабинет', close: 'Закрыть'
		}
	};
	function tx(k) { var l = A.lang(); return TX[l][k] != null ? TX[l][k] : TX.kz[k]; }
	var SVG = {
		back: '<svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>', menu: '<svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h10"/></svg>', plus: '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>',
		clip: '<svg viewBox="0 0 24 24"><path d="m21 11-8.6 8.6a5.5 5.5 0 0 1-7.8-7.8l8.6-8.6a3.7 3.7 0 0 1 5.2 5.2L9.8 17a1.8 1.8 0 0 1-2.6-2.6l7.9-7.9"/></svg>', up: '<svg viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg>',
		copy: '<svg viewBox="0 0 24 24"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>', yes: '<svg viewBox="0 0 24 24"><path d="M7 10v11H4V10zM7 10l4-7a2 2 0 0 1 3 2l-1 5h6a2 2 0 0 1 2 2.3l-1.3 7A2 2 0 0 1 17.7 21H7"/></svg>', no: '<svg viewBox="0 0 24 24" style="transform:rotate(180deg)"><path d="M7 10v11H4V10zM7 10l4-7a2 2 0 0 1 3 2l-1 5h6a2 2 0 0 1 2 2.3l-1.3 7A2 2 0 0 1 17.7 21H7"/></svg>',
		ai: '<svg viewBox="0 0 24 24"><use href="#i-ai"/></svg>'
	};

	/* ---------- разметка ---------- */
	var box = document.createElement('div');
	box.className = 'alc'; box.id = 'alc'; box.hidden = true; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
	box.innerHTML = '<header class="alc-top"><button type="button" class="alc-ib" data-alc-close>' + SVG.back + '</button><button type="button" class="alc-ib" data-alc-hist>' + SVG.menu + '</button>' +
		'<div class="alc-mode" role="tablist"><button type="button" data-m="law"></button><button type="button" data-m="cyber"></button></div>' +
		'<button type="button" class="alc-ib" data-alc-new>' + SVG.plus + '</button></header>' +
		'<div class="alc-body"><aside class="alc-hist" id="alc-hist"></aside><main class="alc-main"><div class="alc-log" id="alc-log"><div class="alc-col" id="alc-col"></div></div>' +
		'<div class="alc-bottom"><p class="alc-status" id="alc-status" hidden></p><div class="alc-file" id="alc-file" hidden></div>' +
		'<form class="alc-form" id="alc-form" autocomplete="off"><label class="alc-clip"><input type="file" id="alc-fi" accept=".pdf,.docx,.txt" hidden>' + SVG.clip + '</label>' +
		'<textarea id="alc-in" rows="1" maxlength="4000"></textarea><button type="submit" class="alc-send" id="alc-send">' + SVG.up + '</button></form>' +
		'<p class="alc-disc" id="alc-disc"></p></div></main></div>';
	document.getElementById('al').appendChild(box);
	var col = $('#alc-col'), logEl = $('#alc-log'), input = $('#alc-in'), hist = $('#alc-hist');

	/* ---------- состояние ---------- */
	var mode = 'law', chats = ls('al_chats2') || [], cur = null, busy = false, attached = null, online = null, lastHash = '#/';
	function save() { chats = chats.filter(function (c) { return c.messages.length; }).slice(0, 60); ls('al_chats2', chats); }
	function fresh(m) { return { id: Date.now().toString(36) + Math.random().toString(36).slice(2, 6), mode: m, title: '', ts: Date.now(), messages: [] }; }
	function touch() { cur.ts = Date.now(); chats = [cur].concat(chats.filter(function (c) { return c.id !== cur.id; })); save(); renderHist(); pushSync(cur); }

	/* ---------- открыть / закрыть ---------- */
	A.route('ai', function (p) {
		var m = p[1] === 'cyber' ? 'cyber' : 'law';
		if (box.hidden) { box.hidden = false; document.body.classList.add('alc-open'); }
		if (m !== mode || !cur) { mode = m; var last = chats.filter(function (c) { return c.mode === m; })[0]; cur = last && Date.now() - last.ts < 6 * 3600e3 ? last : fresh(m); }
		if (A._pendingAsk) { var q = A._pendingAsk; A._pendingAsk = null; if (cur.messages.length) cur = fresh(mode); render(); send(q); }
		else render();
		pullSync();
	});
	A.on('leave-overlay', close);
	function close() { if (box.hidden) return; box.hidden = true; document.body.classList.remove('alc-open'); hist.classList.remove('is-sheet'); var kb = A.kb(); if (kb) kb.hide(); }
	window.addEventListener('hashchange', function (e) { var h = (e.oldURL || '').split('#')[1]; if (h != null && !/^\/ai/.test(h)) lastHash = '#' + h; });
	if (!/^#\/ai/.test(location.hash)) lastHash = location.hash || '#/';
	$('[data-alc-close]', box).addEventListener('click', function () { location.hash = lastHash || '#/'; });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) location.hash = lastHash || '#/'; });
	$('.alc-mode', box).addEventListener('click', function (e) { var b = e.target.closest('[data-m]'); if (b) location.hash = b.getAttribute('data-m') === 'cyber' ? '#/ai/cyber' : '#/ai'; });
	$('[data-alc-new]', box).addEventListener('click', function () { cur = fresh(mode); render(); });
	$('[data-alc-hist]', box).addEventListener('click', function (e) { e.stopPropagation(); hist.classList.add('is-sheet'); });
	box.addEventListener('click', function (e) { if (hist.classList.contains('is-sheet') && !hist.contains(e.target)) hist.classList.remove('is-sheet'); });
	A.on('lang', function () { if (!box.hidden) render(); });

	/* ---------- отрисовка ---------- */
	function md(src) {
		var lines = esc(src).split(/\r?\n/), out = [], list = null, para = [];
		function inl(s) {
			return s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener nofollow">$1</a>')
				.replace(/(^|[\s(])(https?:\/\/[^\s<)]+)/g, '$1<a href="$2" target="_blank" rel="noopener nofollow">$2</a>')
				.replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>').replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>').replace(/(^|\s)_([^_\n]+)_(?=\s|$|[.,])/g, '$1<em>$2</em>').replace(/`([^`]+)`/g, '<code>$1</code>');
		}
		function fp() { if (para.length) { out.push('<p>' + inl(para.join('<br>')) + '</p>'); para = []; } }
		function fl() { if (list) { out.push('<' + list.t + '>' + list.i.map(function (x) { return '<li>' + inl(x) + '</li>'; }).join('') + '</' + list.t + '>'); list = null; } }
		lines.forEach(function (ln) {
			var m;
			if (/^\s*$/.test(ln)) { fp(); fl(); return; }
			if ((m = /^#{1,6}\s+(.*)$/.exec(ln))) { fp(); fl(); out.push('<h3>' + inl(m[1]) + '</h3>'); return; }
			if ((m = /^\s*[-*•]\s+(.*)$/.exec(ln))) { fp(); if (!list || list.t !== 'ul') { fl(); list = { t: 'ul', i: [] }; } list.i.push(m[1]); return; }
			if ((m = /^\s*\d+[.)]\s+(.*)$/.exec(ln))) { fp(); if (!list || list.t !== 'ol') { fl(); list = { t: 'ol', i: [] }; } list.i.push(m[1]); return; }
			if ((m = /^&gt;\s?(.*)$/.exec(ln))) { fp(); fl(); out.push('<blockquote>' + inl(m[1]) + '</blockquote>'); return; }
			fl(); para.push(ln);
		});
		fp(); fl();
		return out.join('');
	}
	function msg(m, i) {
		if (m.role === 'user') return '<div class="alc-u">' + (m.file ? '<small>📎 ' + esc(m.file) + '</small>' : '') + esc(m.text) + '</div>';
		var src = (m.sources || []).length ? '<div class="alc-src">' + m.sources.slice(0, 6).map(function (s) { return '<a href="' + esc(s.url) + '" target="_blank" rel="noopener nofollow">' + esc(s.title || s.url.replace(/^https?:\/\/(www\.)?/, '').split('/')[0]) + ' ↗</a>'; }).join('') + '</div>' : '';
		var tools = '<div class="alc-tools"><button type="button" data-copy="' + i + '" title="' + esc(tx('copy')) + '">' + SVG.copy + '</button>' + (m.id ? '<button type="button" data-rate="1" data-i="' + i + '" class="' + (m.rating === 1 ? 'is-on' : '') + '">' + SVG.yes + '</button><button type="button" data-rate="-1" data-i="' + i + '" class="' + (m.rating === -1 ? 'is-on' : '') + '">' + SVG.no + '</button>' : '') + '</div>';
		return '<div class="alc-a"><span class="alc-a__ic">' + SVG.ai + '</span><div class="alc-md">' + md(m.text) + src + tools + '</div></div>';
	}
	function hello() {
		var u = A.account.user, s = tx(mode === 'cyber' ? 's_cyber' : 's_law');
		return '<div class="alc-hello"><span class="alc-a__ic">' + SVG.ai + '</span><h2>' + esc(tx('hi') + (u ? ', ' + u.name.split(' ')[0] : '')) + '</h2><p>' + esc(tx(mode === 'cyber' ? 'hello_cyber' : 'hello_law')) + '</p>' +
			'<div class="alc-sugg">' + s.map(function (x, i) { return '<button type="button" data-s="' + i + '"><b>' + esc(x[0]) + '</b><span>' + esc(x[1]) + '</span></button>'; }).join('') + '</div></div>';
	}
	function render() {
		$$m('[data-m]').forEach(function (b) { b.textContent = tx(b.getAttribute('data-m')); b.classList.toggle('is-on', b.getAttribute('data-m') === mode); });
		col.innerHTML = cur.messages.length ? cur.messages.map(msg).join('') : hello();
		if (busy && busy === cur.id) col.insertAdjacentHTML('beforeend', '<div class="alc-a"><span class="alc-a__ic">' + SVG.ai + '</span><span class="alc-dots"><i></i><i></i><i></i></span></div>');
		input.setAttribute('placeholder', tx(mode === 'cyber' ? 'ph_c' : 'ph')); if (input._vf) input._vf.render();
		$('#alc-disc').textContent = tx('disc');
		$('#alc-send').disabled = !!busy;
		var st = $('#alc-status'); st.hidden = online !== false; st.textContent = tx('offline');
		renderHist(); scroll();
	}
	function $$m(s) { return Array.prototype.slice.call(box.querySelectorAll(s)); }
	function scroll() { requestAnimationFrame(function () { logEl.scrollTop = cur.messages.length ? logEl.scrollHeight : 0; }); }
	function renderHist() {
		var list = chats.filter(function (c) { return c.messages.length; }), today = new Date().toDateString(), a = [], b = [];
		list.forEach(function (c) { (new Date(c.ts).toDateString() === today ? a : b).push(c); });
		var item = function (c) { return '<li><button type="button" data-chat="' + c.id + '" class="' + (c.id === cur.id ? 'is-on' : '') + '">' + esc(c.title || tx('new_chat')) + '<small>' + (c.mode === 'cyber' ? 'CYBER' : 'LAW') + ' · ' + new Date(c.ts).toLocaleDateString() + '</small></button></li>'; };
		hist.innerHTML = '<button type="button" class="alc-hist__new" data-alc-new2>' + SVG.plus.replace('<svg', '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"') + esc(tx('new_chat')) + '</button>' +
			(a.length ? '<h4>' + esc(tx('today')) + '</h4><ul>' + a.map(item).join('') + '</ul>' : '') + (b.length ? '<h4>' + esc(tx('earlier')) + '</h4><ul>' + b.map(item).join('') + '</ul>' : '') +
			(!list.length ? '<p class="alc-hist__empty">' + esc(tx('empty')) + '</p>' : '') +
			(A.account.user ? '' : '<p class="alc-hist__acc">' + esc(tx('sync')) + ' <a href="#/kabinet">' + esc(tx('sync_a')) + '</a>.</p>');
	}
	hist.addEventListener('click', function (e) {
		if (e.target.closest('[data-alc-new2]')) { cur = fresh(mode); hist.classList.remove('is-sheet'); render(); return; }
		var b = e.target.closest('[data-chat]'); if (!b) return;
		var c = chats.filter(function (x) { return x.id === b.getAttribute('data-chat'); })[0]; if (!c) return;
		cur = c; hist.classList.remove('is-sheet');
		if (c.mode !== mode) { mode = c.mode; location.hash = mode === 'cyber' ? '#/ai/cyber' : '#/ai'; } else render();
	});

	/* ---------- действия в ленте ---------- */
	col.addEventListener('click', function (e) {
		var s = e.target.closest('[data-s]');
		if (s) {
			var i = +s.getAttribute('data-s'), q = tx(mode === 'cyber' ? 'q_cyber' : 'q_law')[i];
			if (mode === 'law' && i === 3) { $('#alc-fi').click(); return; }
			if (/:\s$/.test(q)) { A.setField(input, q); focusIn(); return; }
			send(q); return;
		}
		var c = e.target.closest('[data-copy]');
		if (c) { var m = cur.messages[+c.getAttribute('data-copy')]; if (m && navigator.clipboard) navigator.clipboard.writeText(m.text).then(function () { A.toast(tx('copied')); }); return; }
		var r = e.target.closest('[data-rate]');
		if (r) {
			var mm = cur.messages[+r.getAttribute('data-i')], v = +r.getAttribute('data-rate'); if (!mm) return;
			mm.rating = mm.rating === v ? 0 : v; save(); render(); A.toast(tx('thanks'));
			fetch(API + 'feedback', { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include', body: JSON.stringify({ id: mm.id, rating: mm.rating }) }).catch(function () {});
		}
	});
	$('#alc-disc').addEventListener('click', function () { this.classList.toggle('is-open'); });

	/* ---------- файл ---------- */
	$('#alc-fi').addEventListener('change', function (e) {
		var f = e.target.files && e.target.files[0]; e.target.value = ''; if (!f || !window.ALDOCS) return;
		ALDOCS.read(f).then(function (d) { attached = d; showFile(); if (!input.value.trim()) A.setField(input, tx('analyze')); }).catch(function () { A.toast(tx('err_file')); });
	});
	function showFile() { var b = $('#alc-file'); b.hidden = !attached; b.innerHTML = attached ? '<span>📎 ' + esc(attached.name) + '</span><button type="button" class="alc-ib" aria-label="×">×</button>' : ''; if (attached) $('button', b).onclick = function () { attached = null; showFile(); }; }

	/* ---------- отправка ---------- */
	function send(text) {
		text = String(text || '').trim();
		if (busy || (!text && !attached)) return;
		if (!text) text = tx('analyze');
		var file = attached; attached = null; showFile();
		cur.messages.push({ role: 'user', text: text, file: file ? file.name : null });
		if (!cur.title) cur.title = text.slice(0, 70);
		A.setField(input, ''); var kb = A.kb(); if (kb) kb.hide();
		var chat = cur; busy = chat.id; touch(); render();
		var body = { mode: chat.mode, lang: A.lang(), session: chat.id, messages: chat.messages.filter(function (m) { return m.text; }).slice(-12).map(function (m) { return { role: m.role === 'user' ? 'user' : 'model', text: m.text }; }) };
		if (file) body.file = file.kind === 'pdf' ? { name: file.name, mime: file.mime, data: file.data } : { name: file.name, text: file.text };
		var ctl = window.AbortController ? new AbortController() : null, to = setTimeout(function () { if (ctl) ctl.abort(); }, 90000), h = { 'Content-Type': 'application/json' };
		if (A.account.nonce) h['X-WP-Nonce'] = A.account.nonce;
		fetch(API + 'chat', { method: 'POST', headers: h, credentials: 'include', body: JSON.stringify(body), signal: ctl ? ctl.signal : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (r.status === 429) return { reply: tx('rate') }; if (!r.ok || !j.reply) throw new Error(r.status); return j; }); })
			.then(function (j) { online = true; chat.messages.push({ role: 'ai', text: j.reply, sources: j.sources || [], id: j.id || null }); })
			.catch(function () { online = false; chat.messages.push({ role: 'ai', text: offline(text, chat.mode), sources: [] }); })
			.then(function () { clearTimeout(to); busy = false; touch(); if (cur === chat && !box.hidden) render(); });
	}
	function offline(q, m) {
		var L = A.L, CY = A.cyber();
		if (m === 'cyber' && CY) return tx('off_cyber') + '\n\n' + (L(CY, 'algorithm') || []).map(function (s, i) { return (i + 1) + '. ' + s; }).join('\n') + '\n\n' + CY.resources.map(function (r) { return '- [' + r.title + '](' + r.url + ')'; }).join('\n');
		var r = A.search(q, {}), arts = r.arts.slice(0, 5);
		if (!arts.length) return tx('off_none');
		return tx('off_t') + '\n\n' + arts.map(function (x) { return '### ' + L(x.law) + ', ' + A.artLabel(x.a.n) + ' — ' + L(x.a) + '\n' + L(x.a, 'sum') + '\n[adilet.zan.kz](' + A.adilet(x.law) + ')'; }).join('\n\n') + '\n\n_' + L(A.db(), 'source_note') + '_';
	}

	/* ---------- поле ввода ---------- */
	function focusIn() { if (input._vf) A.kb().show(input._vf); else input.focus(); }
	A.bindField(input, { onEnter: function (v) { send(v); } });
	input.addEventListener('input', function () { if (input._vf) return; input.style.height = 'auto'; input.style.height = Math.min(180, input.scrollHeight) + 'px'; });
	input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(input.value); } });
	$('#alc-form').addEventListener('submit', function (e) { e.preventDefault(); send(input.value); });
	if (A.kb()) {
		var obs = new MutationObserver(function () { if (!box.hidden) scroll(); });
		obs.observe(document.body, { attributes: true, attributeFilter: ['class'] });
	}

	/* ---------- синхронизация истории с аккаунтом ---------- */
	var syncT = 0, pulled = false;
	function pushSync(c) {
		if (!A.account.user) return;
		clearTimeout(syncT);
		syncT = setTimeout(function () { A.api('ai/history', { chat: { id: c.id, mode: c.mode, title: c.title, ts: c.ts, messages: c.messages.slice(-40) } }).catch(function () {}); }, 800);
	}
	function pullSync() {
		if (!A.account.user || pulled) return;
		pulled = true;
		A.api('ai/history').then(function (j) {
			(j.chats || []).forEach(function (sc) { var lc = chats.filter(function (c) { return c.id === sc.id; })[0]; if (!lc) chats.push(sc); else if (sc.ts > lc.ts) chats[chats.indexOf(lc)] = sc; });
			chats.sort(function (a, b) { return b.ts - a.ts; }); save(); renderHist();
		}).catch(function () { pulled = false; });
	}
	A.on('account', function () { pulled = false; if (!box.hidden) { pullSync(); renderHist(); } });

	/* если адрес уже #/ai при загрузке — открыть после готовности сайта */
	A.on('ready', function () { if (/^#\/ai/.test(location.hash)) A.rerender(); });
})();
