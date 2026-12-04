/*!
 * ALASHLAW — AI «Алаш»: полноэкранный чат (режимы «Право» и «Кибер») с голосовым вводом.
 * Голос: MediaRecorder + анализатор громкости (живая волна) → расшифровка на сервере (Gemini понимает аудио);
 * если сервер недоступен — распознавание речи браузера. Ответ можно прослушать (синтез речи).
 * Открывается по #/ai и #/ai/cyber, закрывается «назад».
 */
(function () {
	'use strict';
	var A = window.ALASH;
	if (!A) return;
	var CFG = A.cfg, API = CFG.aiApi || CFG.api, esc = A.esc;
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	function ls(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
	var touch = !!(window.ALKB && ALKB.touch);

	var TX = {
		kz: {
			law: 'Құқық', cyber: 'Кибер', ph: 'Alash.ai-ға жазыңыз…', ph_c: 'Хабарламаны қойыңыз…', new_chat: 'Жаңа сұхбат', today: 'Бүгін', earlier: 'Бұрын', empty: 'Әзірге сұхбат жоқ',
			hi: 'Сәлем! Мен — Alash.ai', hello_law: 'Жағдайыңызды жазыңыз немесе айтыңыз — қай заң қолданылатынын, қай жерде дұрыс, қай жерде бұрыс екеніңізді және не істеу керегін түсіндіремін.', hello_cyber: 'Күмәнді SMS, сілтеме немесе қоңырау туралы жазыңыз — фишинг белгілерін тауып, не істеу керегін айтамын.',
			s_law: ['Жұмыстан заңсыз шығарды', 'Алимент қалай өндіріледі?', 'Әкімдікке шағым жазу', 'Құжатты талдау'],
			s_cyber: ['Бұл SMS қауіпті ме?', '«Банктен» қоңырау шалды', 'Аккаунтымды бұзды', 'Баланы интернетте қорғау'],
			q_law: ['Мені жұмыстан ескертусіз шығарды. Бұл заңды ма және не істеуім керек?', 'Алимент қалай өндіріледі және мөлшері қанша?', 'Әкімдікке шағым жобасын жазып беріңіз. Жағдайым: ', ''],
			q_cyber: ['Маған мынадай SMS келді: «Картаңыз бұғатталды, kaspi-bank-security.top сілтемесіне өтіңіз». Бұл қауіпті ме?', 'Маған «банк қызметкері» қоңырау шалып, SMS-кодты сұрады. Не істеуім керек?', 'Менің аккаунтымды бұзып алды. Не істеуім керек?', 'Баламды интернеттегі қауіптерден қалай қорғаймын?'],
			disc: 'AI көмекшісі ұсынған ақпарат таныстыру және ақпараттық мақсатта берілген. Ол кәсіби заңгерлік кеңес немесе мемлекеттік органның ресми шешімі болып табылмайды. Нақты құқықтық жағдай бойынша білікті маманға жүгіну ұсынылады.',
			think: 'Alash.ai ойланып жатыр', copied: 'Көшірілді', thanks: 'Рахмет!', off_t: 'Қазір AI серверіне қосылу мүмкін емес. ALASHLAW базасынан табылғандар:', off_none: 'Базадан сәйкес бап табылмады. Сұрақты басқаша жазыңыз немесе adilet.zan.kz сайтынан іздеңіз.', off_cyber: 'Қазір AI серверіне қосылу мүмкін емес. Негізгі ұсыныстар:',
			analyze: 'Осы құжатты талдаңыз: негізгі мазмұны, тәуекелдер, қолданылатын заң нормалары.', photo: 'Сурет', camera: 'Камера', doc: 'Құжат (PDF, DOCX, TXT)', analyze_img: 'Осы суретті қараңыз: не көрсетілген және заң тұрғысынан маңызды не бар?', err_big: 'Файл тым үлкен: құжат 8 МБ-қа дейін, сурет 25 МБ-қа дейін.', err_files: 'Бүгінгі файл лимиті таусылды. Ертең қайталаңыз немесе кіріңіз.', err_file: 'Тек PDF, DOCX немесе TXT, 8 МБ-қа дейін.', rate: 'Сұрақтар тым көп. Бірнеше минуттан кейін қайталаңыз.', sync: 'Тарих барлық құрылғыда сақталуы үшін', sync_a: 'аккаунтқа кіріңіз',
			listen: 'Тыңдап тұрмын…', conn: 'Микрофон қосылуда…', decode: 'Сөзіңізді танып жатырмын…', err_nokey: 'Alash.ai әлі қосылмаған: әкімші API кілтін қосуы керек. Төменде — ALASHLAW базасынан табылғандар.', err_blocked: 'Сайт серверіне сұрау жетпеді (REST API жабық немесе кэш). Бетті жаңартып көріңіз.', err_ai: 'Alash.ai қазір жауап бере алмады. Себебі: ', need_login: 'Тіркелусіз сұрақтар лимиті бітті. Alash.ai-ды толық пайдалану үшін кіріңіз — eGov, Google, телефон немесе email арқылы.', login: 'Кіру', left: 'Тіркелусіз қалған сұрақтар: ', no_mic: 'Микрофонға рұқсат жоқ. Браузер баптауларынан рұқсат беріңіз.', no_voice: 'Дауысты тану мүмкін болмады. Қайталап көріңіз немесе жазыңыз.', kbd: 'Пернетақта', stop: 'Жіберу', cancel: 'Болдырмау'
		},
		ru: {
			law: 'Право', cyber: 'Кибер', ph: 'Напишите Alash.ai…', ph_c: 'Вставьте сообщение…', new_chat: 'Новый диалог', today: 'Сегодня', earlier: 'Ранее', empty: 'Диалогов пока нет',
			hi: 'Привет! Я — Alash.ai', hello_law: 'Напишите или расскажите голосом о ситуации — объясню, какой закон применяется, в чём вы правы, в чём нет и что делать дальше.', hello_cyber: 'Опишите подозрительное SMS, ссылку или звонок — найду признаки фишинга и подскажу, что делать.',
			s_law: ['Незаконно уволили', 'Как взыскать алименты?', 'Жалоба в акимат', 'Анализ документа'],
			s_cyber: ['Это SMS опасное?', 'Звонили «из банка»', 'Взломали аккаунт', 'Ребёнок в интернете'],
			q_law: ['Меня уволили без предупреждения. Это законно и что мне делать?', 'Как взыскать алименты и какой их размер?', 'Составьте проект жалобы в акимат. Моя ситуация: ', ''],
			q_cyber: ['Мне пришло SMS: «Ваша карта заблокирована, перейдите по ссылке kaspi-bank-security.top». Это опасно?', 'Мне позвонил «сотрудник банка» и попросил SMS-код. Что делать?', 'Мой аккаунт взломали. Что делать?', 'Как защитить ребёнка от опасностей в интернете?'],
			disc: 'Информация AI помощника носит ознакомительный и информационный характер. Она не является профессиональной юридической консультацией или официальным решением государственного органа. По конкретной правовой ситуации рекомендуется обратиться к квалифицированному специалисту.',
			think: 'Alash.ai думает', copied: 'Скопировано', thanks: 'Спасибо!', off_t: 'Сейчас нет связи с сервером AI. Найдено в базе ALASHLAW:', off_none: 'В базе не найдено подходящих статей. Переформулируйте вопрос или найдите на adilet.zan.kz.', off_cyber: 'Сейчас нет связи с сервером AI. Основные рекомендации:',
			analyze: 'Проанализируйте этот документ: суть, риски, применимые нормы закона.', photo: 'Фото', camera: 'Камера', doc: 'Документ (PDF, DOCX, TXT)', analyze_img: 'Посмотрите это изображение: что на нём и что важно с точки зрения закона?', err_big: 'Файл слишком большой: документ до 8 МБ, фото до 25 МБ.', err_files: 'Лимит файлов на сегодня исчерпан. Попробуйте завтра или войдите.', err_file: 'Только PDF, DOCX, TXT или фото; документ до 8 МБ.', rate: 'Слишком много вопросов. Повторите через несколько минут.', sync: 'Чтобы история сохранялась на всех устройствах,', sync_a: 'войдите в аккаунт',
			listen: 'Слушаю…', conn: 'Подключаю микрофон…', decode: 'Распознаю речь…', err_nokey: 'Alash.ai ещё не подключён: администратор должен добавить API‑ключ. Ниже — найденное в базе ALASHLAW.', err_blocked: 'Запрос не дошёл до сервера сайта (REST API закрыт или кэш). Обновите страницу.', err_ai: 'Alash.ai сейчас не смог ответить. Причина: ', need_login: 'Лимит вопросов без регистрации исчерпан. Войдите, чтобы пользоваться Alash.ai полностью — через eGov, Google, телефон или email.', login: 'Войти', left: 'Без регистрации осталось вопросов: ', no_mic: 'Нет доступа к микрофону. Разрешите его в настройках браузера.', no_voice: 'Не удалось распознать голос. Повторите или напишите.', kbd: 'Клавиатура', stop: 'Отправить', cancel: 'Отмена'
		}
	};
	function tx(k) { var l = A.lang(); return TX[l][k] != null ? TX[l][k] : TX.kz[k]; }
	function sv(d, w) { return '<svg class="i" viewBox="0 0 24 24"' + (w ? ' width="' + w + '" height="' + w + '"' : '') + '>' + d + '</svg>'; }
	var S = {
		down: sv('<path d="m6 9 6 6 6-6"/>'), back: sv('<path d="m14.5 6-6 6 6 6"/>'), menu: sv('<path d="M4 7h16M4 12h10M4 17h16"/>'), plus: sv('<path d="M12 5v14M5 12h14"/>'), edit: sv('<path d="M4.5 19.5h4l10-10-4-4-10 10z"/><path d="M13 6.5l4 4"/>'),
		up: sv('<path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/>'), mic: sv('<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/>'), kbd: sv('<rect x="2.5" y="6" width="19" height="12" rx="2.5"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10"/>'),
		x: sv('<path d="M6 6l12 12M18 6 6 18"/>'), copy: sv('<rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/>'), spk: sv('<path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z"/><path d="M15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11"/>'),
		yes: sv('<path d="M7 10.5v9.5H4v-9.5zM7 10.5 11 3.5a2 2 0 0 1 3 2l-1 5h6a2 2 0 0 1 2 2.3l-1.3 6.5A2 2 0 0 1 17.7 21H7"/>'), no: sv('<g transform="rotate(180 12 12)"><path d="M7 10.5v9.5H4v-9.5zM7 10.5 11 3.5a2 2 0 0 1 3 2l-1 5h6a2 2 0 0 1 2 2.3l-1.3 6.5A2 2 0 0 1 17.7 21H7"/></g>'),
		clip: sv('<path d="m20.5 11.5-8.2 8.2a5.3 5.3 0 0 1-7.5-7.5l8.2-8.2a3.5 3.5 0 0 1 5 5l-8.2 8.2a1.8 1.8 0 0 1-2.5-2.5l7.6-7.6"/>'), ext: sv('<path d="M14 4.5h5.5V10M19.5 4.5l-8.5 8.5M17.5 14v5.5h-13v-13H10"/>'), stop: '<svg viewBox="0 0 24 24"><rect x="6.5" y="6.5" width="11" height="11" rx="2.5"/></svg>',
		img: sv('<rect x="3.5" y="4.5" width="17" height="15" rx="3"/><circle cx="9" cy="10" r="1.8"/><path d="m4 17 5-4.5 4 3.5 2.5-2 4.5 4"/>'), cam: sv('<path d="M4 8.5h3l1.6-2.5h6.8L17 8.5h3v10H4z"/><circle cx="12" cy="13" r="3.4"/>'), doc: sv('<path d="M7 3.5h7l4.5 4.5v12.5H7z"/><path d="M14 3.5V8h4.5M9.5 12.5h6M9.5 16h6"/>'),
		spark: window.ALI ? ALI.svg('alash') : '', user: window.ALI ? ALI.svg('user') : ''
	};

	/* ---------- разметка ---------- */
	var box = document.createElement('div');
	box.className = 'alc'; box.id = 'alc'; box.hidden = true; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
	box.innerHTML = '<header class="alc-top"><button type="button" class="alc-ib" data-alc-close aria-label="Back">' + S.back + '</button><div class="alc-mode" id="alc-mode"></div><div class="alc-top__r"><button type="button" class="alc-ib" data-alc-hist aria-label="History">' + S.menu + '</button><button type="button" class="alc-ib" data-alc-new aria-label="New">' + S.edit + '</button><button type="button" class="alc-accb" id="alc-accb" data-alc-acc></button></div></header>' +
		'<div class="alc-body"><aside class="alc-hist" id="alc-hist"></aside><main class="alc-main"><div class="alc-log" id="alc-log"><div class="alc-col" id="alc-col"></div></div>' +
		'<div class="alc-bottom" id="alc-bottom"><div class="alc-strip" id="alc-strip"></div><div class="alc-file" id="alc-file" hidden></div>' +
		'<form class="alc-form" id="alc-form" autocomplete="off"><button type="button" class="alc-plus" id="alc-plus" aria-label="+" aria-haspopup="menu">' + S.plus + '</button>' +
		'<input type="file" id="alc-fi" accept=".pdf,.docx,.txt" hidden><input type="file" id="alc-fimg" accept="image/*" hidden><input type="file" id="alc-fcam" accept="image/*" capture="environment" hidden>' +
		'<div class="alc-att" id="alc-att" role="menu" hidden data-kb-keep></div>' +
		'<textarea id="alc-in" rows="1" maxlength="4000"></textarea><button type="button" class="alc-act is-mic" id="alc-act" aria-label="Mic">' + S.mic + '</button></form>' +
		'<div class="alc-voice" id="alc-voice" data-state="conn" hidden><p class="alc-voice__txt" id="alc-vt"></p><div class="alc-wave" id="alc-wave">' + new Array(29).join('<i></i>') + '</div><span class="alc-voice__time" id="alc-vtime">0:00</span>' +
		'<div class="alc-voice__ctl"><button type="button" class="alc-ib alc-v-kbd" data-v-kbd aria-label="Keyboard">' + S.kbd + '</button><button type="button" class="alc-rec" data-v-stop aria-label="Send">' + S.up + '</button><button type="button" class="alc-ib alc-v-x" data-v-x aria-label="Cancel">' + S.x + '</button></div></div>' +
		'<p class="alc-disc" id="alc-disc"></p></div>' +
		'</main></div>';
	document.getElementById('al').appendChild(box);
	var col = $('#alc-col'), logEl = $('#alc-log'), input = $('#alc-in'), hist = $('#alc-hist'), act = $('#alc-act'), voiceEl = $('#alc-voice'), bottom = $('#alc-bottom');

	/* ---------- состояние ---------- */
	var mode = 'law', chats = ls('al_chats3') || [], cur = null, busy = false, attached = null, lastHash = '#/', speakNext = false;
	function save() { chats = chats.filter(function (c) { return c.messages.length; }).slice(0, 60); ls('al_chats3', chats); }
	function fresh(m) { return { id: Date.now().toString(36) + Math.random().toString(36).slice(2, 6), mode: m, title: '', ts: Date.now(), messages: [] }; }
	function touchChat() { cur.ts = Date.now(); chats = [cur].concat(chats.filter(function (c) { return c.id !== cur.id; })); save(); renderHist(); pushSync(cur); }

	/* ---------- открыть / закрыть ---------- */
	A.route('ai', function (p) {
		var m = p[1] === 'cyber' ? 'cyber' : 'law';
		if (box.hidden) { box.classList.remove('is-out'); box.hidden = false; document.body.classList.add('alc-open'); }
		if (m !== mode || !cur) { mode = m; var last = chats.filter(function (c) { return c.mode === m; })[0]; cur = last && Date.now() - last.ts < 6 * 3600e3 ? last : fresh(m); }
		render();
		if (A._pendingAsk) { var q = A._pendingAsk; A._pendingAsk = null; if (cur.messages.length) { cur = fresh(mode); render(); } send(q); }
		pullSync();
	});
	A.on('leave-overlay', close);
	function close() { if (box.hidden) return; stopVoice(false); stopSpeak(); var kb = A.kb(); if (kb) kb.hide(); hist.classList.remove('is-sheet'); box.classList.add('is-out'); document.body.classList.remove('alc-open'); setTimeout(function () { box.hidden = true; box.classList.remove('is-out'); }, 280); }
	window.addEventListener('hashchange', function (e) { var h = (e.oldURL || '').split('#')[1]; if (h != null && !/^\/ai/.test(h)) lastHash = '#' + h; });
	if (!/^#\/ai/.test(location.hash)) lastHash = location.hash || '#/';
	$('[data-alc-close]', box).addEventListener('click', function () { location.hash = lastHash || '#/'; });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) location.hash = lastHash || '#/'; });
	$('#alc-mode').addEventListener('click', function (e) { var b = e.target.closest('[data-m]'); if (b && b.getAttribute('data-m') !== mode) location.hash = b.getAttribute('data-m') === 'cyber' ? '#/ai/cyber' : '#/ai'; });
	$('[data-alc-new]', box).addEventListener('click', function () { cur = fresh(mode); render(); });
	box.addEventListener('click', function (e) { if (!e.target.closest('[data-alc-acc]')) return; if (A.account.user) { location.hash = '#/kabinet'; } else if (A.openAuth) A.openAuth(); });
	$('[data-alc-hist]', box).addEventListener('click', function (e) { e.stopPropagation(); hist.classList.add('is-sheet'); });
	box.addEventListener('click', function (e) { if (hist.classList.contains('is-sheet') && !hist.contains(e.target) && !e.target.closest('[data-alc-hist]')) hist.classList.remove('is-sheet'); });
	A.on('lang', function () { if (!box.hidden) render(); });

	/* ---------- отрисовка ---------- */
	function md(src) {
		var lines = esc(src).split(/\r?\n/), out = [], list = null, para = [];
		function inl(s) {
			return s.replace(/\[([^\]]+)\]\((#\/[^\s)]+)\)/g, '<a href="$2">$1</a>').replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, function (m0, t1, u) { return u.indexOf(location.origin + '/') === 0 ? '<a href="' + u + '">' + t1 + '</a>' : '<a href="' + u + '" target="_blank" rel="noopener nofollow">' + t1 + '</a>'; })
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
		fp(); fl(); return out.join('');
	}
	/* без эмодзи и стикеров, без чужих алфавитов — и в старых сообщениях из истории */
	function clean(t) { return String(t || '').replace(/[\u{1F000}-\u{1FFFF}\u{2600}-\u{27BF}\u{2300}-\u{23FF}\u{2B00}-\u{2BFF}\u{FE00}-\u{FE0F}\u{200D}\u{20E3}]/gu, '').replace(/[\u0590-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF\u4E00-\u9FFF]+/g, ''); }
	function msg(m, i) {
		if (m.role === 'user') return '<div class="alc-u">' + (m.thumb ? '<img class="alc-u__img" src="' + esc(m.thumb) + '" alt="">' : m.file ? '<small>' + S.clip + esc(m.file) + '</small>' : m.voice ? '<small>' + S.mic + '</small>' : '') + esc(m.text) + '</div>';
		var src = (m.sources || []).length ? '<div class="alc-src">' + m.sources.slice(0, 6).map(function (s) { var own = s.url.indexOf(location.origin + '/') === 0; return '<a href="' + esc(s.url) + '"' + (own ? '' : ' target="_blank" rel="noopener nofollow"') + '>' + S.ext + esc(s.title || s.url.replace(/^https?:\/\/(www\.)?/, '').split('/')[0]) + '</a>'; }).join('') + '</div>' : '';
		var tools = '<div class="alc-tools"><button type="button" data-copy="' + i + '" aria-label="Copy">' + S.copy + '</button>' + ('speechSynthesis' in window ? '<button type="button" data-say="' + i + '" aria-label="Speak">' + S.spk + '</button>' : '') +
			(m.id ? '<button type="button" data-rate="1" data-i="' + i + '" class="' + (m.rating === 1 ? 'is-on' : '') + '" aria-label="+">' + S.yes + '</button><button type="button" data-rate="-1" data-i="' + i + '" class="' + (m.rating === -1 ? 'is-on' : '') + '" aria-label="−">' + S.no + '</button>' : '') + '</div>';
		return '<div class="alc-a"><span class="alc-a__who"><span class="alc-mini">' + S.spark + '</span>Alash.ai</span><div class="alc-md">' + md(clean(m.text)) + '</div>' + (m.login && !A.account.user ? '<button type="button" class="alc-login" data-alc-acc>' + S.user + esc(tx('login')) + '</button>' : '') + src + (m.login ? '' : tools) + '</div>';
	}
	function accBtn() { var u = A.account.user, b = $('#alc-accb'); if (!b) return; b.innerHTML = u ? (u.avatar ? '<img src="' + esc(u.avatar) + '" alt="">' : '<span>' + esc((u.name || '?').charAt(0).toUpperCase()) + '</span>') : S.user + '<b>' + esc(tx('login')) + '</b>'; b.className = 'alc-accb' + (u ? ' is-in' : ''); b.title = u ? u.name : tx('login'); }
	function render() {
		box.classList.toggle('is-empty', !cur.messages.length);
		accBtn();
		$('#alc-mode').innerHTML = '<div class="seg">' + ['law', 'cyber'].map(function (k) { return '<button type="button" data-m="' + k + '" class="' + (k === mode ? 'is-on' : '') + '">' + esc(tx(k)) + '</button>'; }).join('') + '<i class="seg__thumb"></i></div>';
		thumb();
		col.innerHTML = cur.messages.length ? cur.messages.map(msg).join('') : '<div class="alc-hello"><span class="al-spark alc-orn-big">' + S.spark + '</span><h2>' + esc(tx('hi')) + (A.account.user ? ', ' + esc(A.account.user.name.split(' ')[0]) : '') + '</h2><p>' + esc(tx(mode === 'cyber' ? 'hello_cyber' : 'hello_law')) + '</p></div>';
		if (busy && busy === cur.id) col.insertAdjacentHTML('beforeend', '<div class="alc-a"><span class="alc-a__who"><span class="alc-mini">' + S.spark + '</span>Alash.ai</span><span class="alc-think">' + esc(tx('think')) + '<i></i><i></i><i></i></span></div>');
		$('#alc-strip').innerHTML = cur.messages.length ? '' : tx(mode === 'cyber' ? 's_cyber' : 's_law').map(function (s, i) { return '<button type="button" data-s="' + i + '">' + esc(s) + '</button>'; }).join('');
		input.setAttribute('placeholder', tx(mode === 'cyber' ? 'ph_c' : 'ph')); if (input._vf) input._vf.render();
		$('#alc-disc').textContent = tx('disc');
		updAct(); renderHist();
		if (typeNext) { typeNext = false; var last = col.lastElementChild; if (last && last.classList.contains('alc-a')) { smooth(); typeIn(last); return; } }
		typing = null; scroll();
	}
	/* Ответ появляется постепенно: текст «набирается», лента плавно едет вниз, кнопки появляются в конце */
	var typeNext = false, typing = null, follow = true;
	logEl.addEventListener('scroll', function () { follow = logEl.scrollHeight - logEl.scrollTop - logEl.clientHeight < 80; }, { passive: true });
	function typeIn(a) {
		var md = $('.alc-md', a); if (!md || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
		var nodes = [], w = document.createTreeWalker(md, NodeFilter.SHOW_TEXT, null), n, total = 0;
		while ((n = w.nextNode())) { nodes.push({ n: n, t: n.nodeValue, b: n.parentElement.closest('p,li,h3,blockquote') }); total += n.nodeValue.length; n.nodeValue = ''; }
		nodes.forEach(function (x) { if (x.b) x.b.classList.add('tw-wait'); });
		a.classList.add('is-typing'); follow = true;
		var i = 0, pos = 0, t0 = performance.now(), dur = Math.min(4200, Math.max(700, total * 9)), my = {};
		typing = my;
		(function step(now) {
			if (typing !== my) return;
			var target = Math.min(total, Math.round(total * Math.min(1, (now - t0) / dur)));
			while (pos < target && i < nodes.length) {
				var x = nodes[i], need = target - pos, have = x.t.length - x.n.nodeValue.length;
				if (x.b) x.b.classList.remove('tw-wait');
				if (need >= have) { x.n.nodeValue = x.t; pos += have; i++; } else { x.n.nodeValue = x.t.slice(0, x.n.nodeValue.length + need); pos += need; }
			}
			if (follow) { var gap = logEl.scrollHeight - logEl.clientHeight - logEl.scrollTop; if (gap > 0) logEl.scrollTop += Math.max(1, gap * 0.18); }
			if (pos < total) requestAnimationFrame(step);
			else { typing = null; a.classList.remove('is-typing'); a.classList.add('is-done'); smooth(); }
		})(t0);
	}
	function smooth() { if (!follow) return; logEl.scrollTo({ top: logEl.scrollHeight, behavior: 'smooth' }); }
	function thumb() { requestAnimationFrame(function () { var s = $('#alc-mode .seg'), on = s && $('.is-on', s), th = s && $('.seg__thumb', s); if (on && th) { th.style.width = on.offsetWidth + 'px'; th.style.transform = 'translateX(' + (on.offsetLeft - 2) + 'px)'; } }); }
	function scroll() { requestAnimationFrame(function () { if (busy) smooth(); else logEl.scrollTop = logEl.scrollHeight; }); }
	if (window.ResizeObserver) new ResizeObserver(function () { if (!box.hidden && !typing) logEl.scrollTop = logEl.scrollHeight; }).observe(logEl);
	function renderHist() {
		var list = chats.filter(function (c) { return c.messages.length; }), today = new Date().toDateString(), a = [], b = [];
		list.forEach(function (c) { (new Date(c.ts).toDateString() === today ? a : b).push(c); });
		var item = function (c) { return '<li><button type="button" data-chat="' + c.id + '" class="' + (cur && c.id === cur.id ? 'is-on' : '') + '">' + esc(c.title || tx('new_chat')) + '<small>' + esc(tx(c.mode)) + ' · ' + new Date(c.ts).toLocaleDateString() + '</small></button></li>'; };
		hist.innerHTML = '<div class="alc-hist__brand"><span class="alc-mini">' + S.spark + '</span><b>Alash<i>.ai</i></b></div><button type="button" class="alc-hist__new" data-new2>' + S.edit + esc(tx('new_chat')) + '</button>' + (a.length ? '<h4>' + esc(tx('today')) + '</h4><ul>' + a.map(item).join('') + '</ul>' : '') + (b.length ? '<h4>' + esc(tx('earlier')) + '</h4><ul>' + b.map(item).join('') + '</ul>' : '') + (!list.length ? '<p class="alc-hist__empty">' + esc(tx('empty')) + '</p>' : '') + (A.account.user ? '' : '<p class="alc-hist__acc">' + esc(tx('sync')) + ' <a href="#/kabinet">' + esc(tx('sync_a')) + '</a>.</p>');
	}
	hist.addEventListener('click', function (e) {
		if (e.target.closest('[data-new2]')) { cur = fresh(mode); hist.classList.remove('is-sheet'); render(); return; }
		var b = e.target.closest('[data-chat]'); if (!b) return;
		var c = chats.filter(function (x) { return x.id === b.getAttribute('data-chat'); })[0]; if (!c) return;
		cur = c; hist.classList.remove('is-sheet');
		if (c.mode !== mode) { mode = c.mode; location.hash = mode === 'cyber' ? '#/ai/cyber' : '#/ai'; } else render();
	});

	/* ---------- действия ---------- */
	$('#alc-strip').addEventListener('click', function (e) {
		var s = e.target.closest('[data-s]'); if (!s) return;
		var i = +s.getAttribute('data-s'), q = tx(mode === 'cyber' ? 'q_cyber' : 'q_law')[i];
		if (mode === 'law' && i === 3) { $('#alc-fi').click(); return; }
		if (/:\s$/.test(q)) { A.setField(input, q); focusIn(); return; }
		send(q);
	});
	col.addEventListener('click', function (e) {
		var c = e.target.closest('[data-copy]');
		if (c) { var m = cur.messages[+c.getAttribute('data-copy')]; if (m && navigator.clipboard) navigator.clipboard.writeText(m.text).then(function () { A.toast(tx('copied')); }); return; }
		var sp = e.target.closest('[data-say]');
		if (sp) { var mm = cur.messages[+sp.getAttribute('data-say')]; if (sp.classList.contains('is-on')) stopSpeak(); else { $$('[data-say]', col).forEach(function (x) { x.classList.remove('is-on'); }); sp.classList.add('is-on'); speak(mm.text, sp); } return; }
		var r = e.target.closest('[data-rate]');
		if (r) {
			var x = cur.messages[+r.getAttribute('data-i')], v = +r.getAttribute('data-rate'); if (!x) return;
			x.rating = x.rating === v ? 0 : v; save(); render(); A.toast(tx('thanks'));
			fetch(API + 'feedback', { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include', body: JSON.stringify({ id: x.id, rating: x.rating }) }).catch(function () {});
		}
	});
	$('#alc-disc').addEventListener('click', function () { this.classList.toggle('is-open'); });

	/* ---------- файл ---------- */
	function takeFile(f) {
		if (!f || !window.ALDOCS) return;
		ALDOCS.read(f).then(function (d) { attached = d; showFile(); if (!input.value.trim()) A.setField(input, tx(d.kind === 'image' ? 'analyze_img' : 'analyze')); }).catch(function (er) { A.toast(tx(er && er.message === 'size' ? 'err_big' : 'err_file')); });
	}
	['#alc-fi', '#alc-fimg', '#alc-fcam'].forEach(function (id) { $(id).addEventListener('change', function (e) { var f = e.target.files && e.target.files[0]; e.target.value = ''; takeFile(f); }); });
	/* «+»: фото · камера · документ */
	var att = $('#alc-att');
	function attMenu(open) {
		if (open == null) open = att.hidden; att.hidden = !open; $('#alc-plus').classList.toggle('is-on', open);
		if (open) { var kb = A.kb(); if (kb) kb.hide(); att.innerHTML = [['fimg', 'img', 'photo'], ['fcam', 'cam', 'camera'], ['fi', 'doc', 'doc']].map(function (x) { return '<button type="button" role="menuitem" data-pick="' + x[0] + '">' + S[x[1]] + '<span>' + esc(tx(x[2])) + '</span></button>'; }).join(''); }
	}
	$('#alc-plus').addEventListener('click', function (e) { e.stopPropagation(); attMenu(); });
	att.addEventListener('click', function (e) { var b = e.target.closest('[data-pick]'); if (!b) return; attMenu(false); $('#alc-' + b.getAttribute('data-pick')).click(); });
	document.addEventListener('pointerdown', function (e) { if (!att.hidden && !att.contains(e.target) && !e.target.closest('#alc-plus')) attMenu(false); }, true);
	/* Ctrl+V картинки или файла на компьютере, перетаскивание файла в чат */
	input.addEventListener('paste', function (e) { var it = e.clipboardData && e.clipboardData.files; if (it && it.length) { e.preventDefault(); takeFile(it[0]); } });
	box.addEventListener('dragover', function (e) { if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') > -1) { e.preventDefault(); box.classList.add('is-drop'); } });
	box.addEventListener('dragleave', function (e) { if (e.target === box || !box.contains(e.relatedTarget)) box.classList.remove('is-drop'); });
	box.addEventListener('drop', function (e) { box.classList.remove('is-drop'); var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]; if (f) { e.preventDefault(); takeFile(f); } });
	function showFile() { var b = $('#alc-file'); b.hidden = !attached; b.innerHTML = attached ? (attached.thumb ? '<img src="' + esc(attached.thumb) + '" alt="">' : S.clip) + '<span>' + esc(attached.name) + '</span><button type="button" class="alc-ib" style="width:32px;height:32px" aria-label="×">' + S.x + '</button>' : ''; if (attached) $('button', b).onclick = function () { attached = null; showFile(); updAct(); }; updAct(); }

	/* ---------- поле и кнопка «микрофон / отправить» ---------- */
	function hasText() { return !!(input.value.trim() || attached); }
	function updAct() { var t = hasText(); act.classList.toggle('is-mic', !t); act.innerHTML = t ? S.up : S.mic; act.setAttribute('aria-label', t ? 'Send' : 'Mic'); act.disabled = !!busy && t; }
	function focusIn() { if (input._vf) A.kb().show(input._vf); else input.focus(); }
	A.bindField(input, { onEnter: function (v) { send(v); }, onMic: startVoice });
	input.addEventListener('input', function () { updAct(); if (input._vf && !input._vf.hybrid) return; input.style.height = 'auto'; input.style.height = Math.min(160, input.scrollHeight) + 'px'; });
	input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(input.value); } });
	$('#alc-form').addEventListener('submit', function (e) { e.preventDefault(); send(input.value); });
	act.addEventListener('click', function () { if (hasText()) send(input.value); else startVoice(); });

	/* ---------- отправка ---------- */
	function send(text, viaVoice) {
		text = String(text || '').trim();
		if (busy || (!text && !attached)) return;
		if (!text) text = tx('analyze');
		var file = attached; attached = null; showFile();
		cur.messages.push({ role: 'user', text: text, file: file ? file.name : null, thumb: file && file.thumb ? file.thumb : null, voice: !!viaVoice });
		if (!cur.title) cur.title = text.slice(0, 70);
		A.setField(input, ''); speakNext = !!viaVoice;
		var chat = cur; busy = chat.id; touchChat(); render();
		var body = { mode: chat.mode, lang: A.lang(), session: chat.id, messages: chat.messages.filter(function (m) { return m.text; }).slice(-12).map(function (m) { return { role: m.role === 'user' ? 'user' : 'model', text: m.text }; }) };
		if (file) body.file = file.kind === 'pdf' || file.kind === 'image' ? { name: file.name, mime: file.mime, data: file.data } : { name: file.name, text: file.text };
		A.api('chat', body).then(function (j) { if (!j.reply) throw new Error('empty'); typeNext = true; chat.messages.push({ role: 'ai', text: j.reply + (j.guestLeft >= 0 && j.guestLeft <= 2 ? '\n\n_' + tx('left') + j.guestLeft + '_' : ''), sources: j.sources || [], id: j.id || null, login: j.guestLeft === 0 }); })
			.catch(function (e) {
				if (e.code === 'ala_login') { chat.messages.push({ role: 'ai', text: tx('need_login'), login: true, err: true }); return; }
				if (e.code === 'ala_big' || e.status === 413) { chat.messages.push({ role: 'ai', text: tx('err_big'), err: true }); return; }
				if (e.code === 'ala_files') { chat.messages.push({ role: 'ai', text: tx('err_files'), login: !A.account.user, err: true }); return; }
				var why = e.status === 429 ? tx('rate') : e.status === 503 ? tx('err_nokey') : (e.status === 401 || e.status === 403 || e.status === 404) ? tx('err_blocked') + ' (' + (e.code || e.status) + ')' : e.status ? tx('err_ai') + (e.message || e.status) : '';
				chat.messages.push({ role: 'ai', text: (why ? why + '\n\n' : '') + (e.status === 429 ? '' : offline(text, chat.mode)), sources: [], err: true });
			})
			.then(function () { busy = false; touchChat(); if (cur === chat && !box.hidden) { render(); if (speakNext) { var i = chat.messages.length - 1, b = $('[data-say="' + i + '"]', col); if (b) b.classList.add('is-on'); speak(chat.messages[i].text, b); } } speakNext = false; });
	}
	function offline(q, m) {
		var L = A.L, CY = A.cyber();
		if (m === 'cyber' && CY) return tx('off_cyber') + '\n\n' + (L(CY, 'algorithm') || []).map(function (s, i) { return (i + 1) + '. ' + s; }).join('\n') + '\n\n' + CY.resources.map(function (r) { return '- [' + r.title + '](' + r.url + ')'; }).join('\n');
		var r = A.search(q, {}), arts = r.arts.slice(0, 5);
		if (!arts.length) return tx('off_none');
		return tx('off_t') + '\n\n' + arts.map(function (x) { return '### ' + L(x.law) + ', ' + A.artLabel(x.a.n) + ' — ' + L(x.a) + '\n' + L(x.a, 'sum') + '\n[' + (A.lang() === 'ru' ? 'Открыть закон' : 'Заңды ашу') + '](' + A.adilet(x.law) + '/' + x.a.n + ')'; }).join('\n\n');
	}

	/* ============================================================ голосовой режим */
	var V = null, bars = $$('#alc-wave i');
	function vtext(s) { var el = $('#alc-vt'); el.textContent = s; }
	function vstate(st, txt) { voiceEl.setAttribute('data-state', st); vtext(txt || ''); }
	function pickMime() { var c = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus']; for (var i = 0; i < c.length; i++) if (window.MediaRecorder && MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(c[i])) return c[i]; return ''; }
	function startVoice() {
		if (V || busy) return;
		stopSpeak();
		var kb = A.kb(); if (kb) kb.hide();
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { A.toast(tx('no_mic')); return; }
		V = { chunks: [], live: '', t0: Date.now(), raf: 0, timer: 0 };
		bottom.classList.add('is-voice'); voiceEl.hidden = false; voiceEl.classList.remove('is-out'); vstate('conn', tx('conn')); $('#alc-vtime').textContent = '0:00';
		var V0 = V;
		navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } }).then(function (stream) {
			if (V !== V0) { stream.getTracks().forEach(function (t) { t.stop(); }); return; }
			var V1 = V0; V1.stream = stream;
			try {
				var AC = window.AudioContext || window.webkitAudioContext; V.ac = new AC(); var src = V.ac.createMediaStreamSource(stream); V.an = V.ac.createAnalyser(); V.an.fftSize = 256; V.an.smoothingTimeConstant = .7; src.connect(V.an); V.buf = new Uint8Array(V.an.frequencyBinCount);
			} catch (e) {}
			var mt = pickMime(); try { V.rec = mt ? new MediaRecorder(stream, { mimeType: mt }) : new MediaRecorder(stream); } catch (e) { V.rec = null; }
			if (V.rec) { V.mime = V.rec.mimeType || mt || 'audio/webm'; V.rec.ondataavailable = function (e) { if (e.data && e.data.size) V1.chunks.push(e.data); }; V.rec.start(250); }
			var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
			if (SR) { try { V.sr = new SR(); V.sr.lang = A.lang() === 'ru' ? 'ru-RU' : 'kk-KZ'; V.sr.continuous = true; V.sr.interimResults = true; V.sr.onresult = function (e) { var s = ''; for (var i = 0; i < e.results.length; i++) s += e.results[i][0].transcript; V1.live = s; }; V.sr.onerror = function () {}; V.sr.start(); } catch (e) { V.sr = null; } }
			V.t0 = Date.now(); vstate('rec', tx('listen')); loop(); V.timer = setInterval(tick, 250);
		}).catch(function () { A.toast(tx('no_mic')); endVoice(true); });
	}
	function loop() {
		if (!V) return;
		V.raf = requestAnimationFrame(loop);
		if (!V.an) return;
		V.an.getByteFrequencyData(V.buf);
		var n = bars.length, step = Math.floor(V.buf.length * .7 / n), sum = 0;
		for (var i = 0; i < n; i++) { var v = 0; for (var j = 0; j < step; j++) v += V.buf[i * step + j]; v = v / step / 255; sum += v; var mid = 1 - Math.abs(i - n / 2) / (n / 2) * .45; bars[i].style.transform = 'scaleY(' + Math.max(.08, Math.min(1, v * 1.6 * mid)).toFixed(3) + ')'; }
		var lvl = sum / n; voiceEl.style.setProperty('--lvl', (1 + lvl * .9).toFixed(3));
	}
	function tick() { if (!V) return; var s = Math.floor((Date.now() - V.t0) / 1000); $('#alc-vtime').textContent = Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); if (s >= 90) stopVoice(true); }
	function stopVoice(sendIt) {
		if (!V) return;
		var v = V; cancelAnimationFrame(v.raf); clearInterval(v.timer);
		if (v.sr) { try { v.sr.stop(); } catch (e) {} }
		if (!sendIt) { try { if (v.rec && v.rec.state !== 'inactive') v.rec.stop(); } catch (e) {} cleanup(v); V = null; endVoice(true); return; }
		vstate('dec', tx('decode')); bars.forEach(function (b) { b.style.transform = ''; });
		var finish = function () {
			cleanup(v);
			var live = (v.live || '').trim(), blob = v.chunks.length ? new Blob(v.chunks, { type: v.mime }) : null;
			var viaServer = blob && blob.size > 1500 ? transcribe(blob, v.mime) : Promise.reject();
			viaServer.catch(function () { return live; }).then(function (text) {
				text = (text || live || '').trim(); V = null;
				if (!text) { vstate('msg', tx('no_voice')); setTimeout(function () { endVoice(true); }, 1600); return; }
				vstate('msg', text);
				setTimeout(function () { endVoice(true); send(text, true); }, 450);
			});
		};
		if (v.rec && v.rec.state !== 'inactive') { v.rec.onstop = finish; try { v.rec.stop(); } catch (e) { finish(); } } else finish();
	}
	function cleanup(v) { try { v.stream && v.stream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {} try { v.ac && v.ac.close(); } catch (e) {} }
	function endVoice(showKb) {
		if (voiceEl.hidden) return;
		voiceEl.classList.add('is-out');
		setTimeout(function () { voiceEl.hidden = true; voiceEl.classList.remove('is-out'); bottom.classList.remove('is-voice'); if (showKb && touch && !box.hidden && input._vf) A.kb().show(input._vf); }, 280);
	}
	function transcribe(blob, mime) {
		return new Promise(function (ok, no) {
			var fr = new FileReader();
			fr.onload = function () { A.api('ai/transcribe', { mime: (mime || 'audio/webm').split(';')[0], data: String(fr.result).split(',')[1] || '', lang: A.lang() }).then(function (j) { ok(j.text || ''); }).catch(no); };
			fr.onerror = no; fr.readAsDataURL(blob);
		});
	}
	voiceEl.addEventListener('click', function (e) {
		if (e.target.closest('[data-v-stop]')) { if (V && voiceEl.getAttribute('data-state') === 'rec') stopVoice(true); return; }
		if (e.target.closest('[data-v-x]')) { if (V) stopVoice(false); else endVoice(false); return; }
		if (e.target.closest('[data-v-kbd]')) { var live = V && V.live; stopVoice(false); if (live) A.setField(input, live); }
	});

	/* ---------- озвучка ответа ---------- */
	function plain(s) { return String(s).replace(/\[([^\]]+)\]\([^)]+\)/g, '$1').replace(/https?:\/\/\S+/g, '').replace(/[#*_>`]/g, '').replace(/\n+/g, '. '); }
	function speak(text, btn) {
		if (!('speechSynthesis' in window)) return;
		stopSpeak();
		var u = new SpeechSynthesisUtterance(plain(text).slice(0, 3000)), want = A.lang() === 'ru' ? 'ru' : 'kk', vs = speechSynthesis.getVoices();
		var v = vs.filter(function (x) { return x.lang && x.lang.toLowerCase().indexOf(want) === 0; })[0] || vs.filter(function (x) { return x.lang && x.lang.toLowerCase().indexOf('ru') === 0; })[0];
		if (v) { u.voice = v; u.lang = v.lang; } else u.lang = want === 'ru' ? 'ru-RU' : 'kk-KZ';
		u.rate = 1.02; u.onend = u.onerror = function () { if (btn) btn.classList.remove('is-on'); };
		speechSynthesis.speak(u);
	}
	function stopSpeak() { if ('speechSynthesis' in window) speechSynthesis.cancel(); $$('[data-say].is-on', col).forEach(function (x) { x.classList.remove('is-on'); }); }

	/* ---------- синхронизация истории с аккаунтом ---------- */
	var syncT = 0, pulled = false;
	function pushSync(c) { if (!A.account.user) return; clearTimeout(syncT); syncT = setTimeout(function () { A.api('ai/history', { chat: { id: c.id, mode: c.mode, title: c.title, ts: c.ts, messages: c.messages.slice(-40).map(function (m) { if (!m.thumb) return m; var x = {}; for (var k in m) if (k !== 'thumb') x[k] = m[k]; return x; }) } }).catch(function () {}); }, 800); }
	function pullSync() {
		if (!A.account.user || pulled) return; pulled = true;
		A.api('ai/history').then(function (j) { (j.chats || []).forEach(function (sc) { var lc = chats.filter(function (c) { return c.id === sc.id; })[0]; if (!lc) chats.push(sc); else if (sc.ts > lc.ts) chats[chats.indexOf(lc)] = sc; }); chats.sort(function (a, b) { return b.ts - a.ts; }); save(); renderHist(); }).catch(function () { pulled = false; });
	}
	A.on('account', function () { accBtn(); pulled = false; if (!box.hidden) { pullSync(); renderHist(); } });
	A.on('ready', function () { if (/^#\/ai/.test(location.hash)) A.rerender(); });
})();
