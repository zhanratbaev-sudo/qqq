/*!
 * ALASH LAW — сайт (плагин «ALASHLAW — Сайт»).
 * Страницы: #/ (главная), #/zan (законы), #/zan/<id>[/<статья>], #/test/law|cyber, #/kabinet.
 * ИИ‑чат подключается отдельным плагином «ALASHLAW — AI» и регистрирует маршрут #/ai через window.ALASH.route().
 */
(function () {
	'use strict';
	var CFG = window.ALASH_CONFIG || {}, BASE = CFG.base || './', API = CFG.api || 'api/';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var root = document.documentElement;
	function ls(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
	function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

	/* ------------------------------------------------------------ тексты */
	var T = {
		kz: {
			nav_laws: 'Заңдар', nav_cyber: 'Цифрлық қауіпсіздік', nav_help: 'Азаматқа көмек', nav_tests: 'Тесттер', login: 'Кіру', cabinet: 'Кабинет',
			hero_t: 'Қазақстан заңдары — түсінікті тілмен', hero_p: 'Заңды, бапты және оның қарапайым түсіндірмесін табыңыз. Жағдайыңызды AI көмекшіге жазыңыз — қай жерде дұрыс, қай жерде бұрыс екеніңізді және не істеу керегін айтады.',
			search_ph: 'Алимент, 188-бап, демалыс…', find: 'Іздеу', ask_ai: 'AI көмекшіден сұрау', all_laws: 'Барлық заңдар', ai_fab: 'AI көмекші',
			sec_branches: 'Құқық салалары', see_all: 'Барлығы →', sec_popular: 'Жиі ізделетін баптар', sec_help: 'Азаматқа көмек', sec_tests: 'Өзіңізді тексеріңіз', sec_news: 'Заңнамадағы өзгерістер',
			cy_t: 'Цифрлық қауіпсіздік', cy_p: 'Күмәнді SMS, сілтеме немесе «банктен» қоңырау? Хабарламаны AI-ға жіберіңіз — фишинг белгілерін тауып, не істеу керегін айтады.', cy_btn: 'Хабарламаны тексеру', cy_alg: 'Алданып қалсаңыз',
			test_law: 'Құқықтық сауаттылық', test_law_s: '7 сұрақ · 2 минут', test_cyber: 'Цифрлық қауіпсіздік', test_cyber_s: '6 сұрақ · 2 минут',
			tab_home: 'Басты', tab_laws: 'Заңдар', tab_tests: 'Тест', tab_acc: 'Кабинет',
			laws_t: 'Заңдар', laws_p: 'Конституция, кодекстер және заңдар. Атауы, сөз немесе бап нөмірі бойынша іздеңіз.', empty: 'Ештеңе табылмады.', all: 'Барлығы',
			t_constitution: 'Конституция', t_code: 'Кодекстер', t_constitutional_law: 'Конституциялық заңдар', t_law: 'Заңдар', t_all: 'Барлығы',
			acts: 'нормативтік акт', arts: 'негізгі бап', branches_n: 'құқық саласы', art: 'бап', arts_found: 'Баптар', acts_found: 'Нормативтік актілер', n_arts: 'бап',
			foot_p: 'Құқықтық ақпараттық платформа. Мемлекеттік орган емес. Ресми мәтін — adilet.zan.kz.',
			back: 'Артқа', official_kz: 'Ресми мәтін (қаз)', official_ru: 'Ресми мәтін (орыс)', find_adilet: 'adilet.zan.kz-тен іздеу', ask_law: 'AI-дан сұрау', explain: 'AI түсіндірсін', save: 'Сақтау', saved: 'Сақталды', unsave: 'Сақталғаннан алу',
			key_arts: 'Негізгі баптар', no_arts: 'Баптардың қысқаша мазмұны әзірге жоқ. Толық мәтін — adilet.zan.kz сайтында.', link_search: 'Құжат коды тексерілмеген — сілтеме adilet.zan.kz бойынша іздеуді ашады.',
			q_of: 'сұрақ', next: 'Келесі', finish: 'Нәтиже', result: 'Нәтиже', again: 'Қайта тапсыру', correct: 'дұрыс жауап', to_cab: 'Нәтиже кабинетке сақталды', login_save: 'Нәтижені сақтау үшін кабинетке кіріңіз',
			tab_login: 'Кіру', tab_reg: 'Тіркелу', name: 'Атыңыз', email: 'Email', password: 'Құпиясөз', pass_hint: 'Кемінде 8 таңба', consent: 'Дербес деректерді өңдеуге келісемін (тек есептік жазба үшін: аты және email).',
			do_login: 'Кіру', do_reg: 'Есептік жазба ашу', logout: 'Шығу', acc_t: 'Кабинет', acc_p: 'Сақталған заңдар, тест нәтижелері және AI сұхбаттары барлық құрылғыда.',
			my_laws: 'Сақталған заңдар', my_results: 'Тест нәтижелері', none: 'Әзірге жоқ.', acc_off: 'Есептік жазба alashlaw.com сайтында қолжетімді.', err_net: 'Байланыс қатесі. Қайталап көріңіз.',
			help: [['eGov', 'Мемлекеттік қызметтер: анықтамалар, тіркеу, жәрдемақы', 'https://egov.kz/'], ['e-Otinish', 'Мемлекеттік органдарға ресми өтініш және шағым', 'https://eotinish.kz/'], ['102 · 112', 'Полиция · Төтенше жағдай — тегін', 'tel:102'], ['Әділет', 'Заңдардың ресми мәтіндері — adilet.zan.kz', 'https://adilet.zan.kz/'], ['Тегін заң көмегі', 'Мемлекет кепілдік беретін заң көмегі (адвокаттар алқасы)', 'https://www.gov.kz/'], ['KZ-CERT', 'Фишинг сайттар мен киберинциденттер туралы хабарлау', 'https://cert.gov.kz/']]
		},
		ru: {
			nav_laws: 'Законы', nav_cyber: 'Цифровая безопасность', nav_help: 'Помощь гражданам', nav_tests: 'Тесты', login: 'Войти', cabinet: 'Кабинет',
			hero_t: 'Законы Казахстана — понятным языком', hero_p: 'Найдите закон, статью и её простое объяснение. Опишите ситуацию AI помощнику — он скажет, в чём вы правы, в чём нет и что делать дальше.',
			search_ph: 'Алименты, ст. 188, отпуск…', find: 'Найти', ask_ai: 'Спросить AI помощника', all_laws: 'Все законы', ai_fab: 'AI помощник',
			sec_branches: 'Отрасли права', see_all: 'Все →', sec_popular: 'Часто ищут', sec_help: 'Помощь гражданам', sec_tests: 'Проверьте себя', sec_news: 'Изменения в законодательстве',
			cy_t: 'Цифровая безопасность', cy_p: 'Подозрительное SMS, ссылка или звонок «из банка»? Отправьте сообщение AI — он найдёт признаки фишинга и подскажет, что делать.', cy_btn: 'Проверить сообщение', cy_alg: 'Если вас обманули',
			test_law: 'Правовая грамотность', test_law_s: '7 вопросов · 2 минуты', test_cyber: 'Цифровая безопасность', test_cyber_s: '6 вопросов · 2 минуты',
			tab_home: 'Главная', tab_laws: 'Законы', tab_tests: 'Тест', tab_acc: 'Кабинет',
			laws_t: 'Законы', laws_p: 'Конституция, кодексы и законы. Ищите по названию, словам или номеру статьи.', empty: 'Ничего не найдено.', all: 'Все',
			t_constitution: 'Конституция', t_code: 'Кодексы', t_constitutional_law: 'Конституционные законы', t_law: 'Законы', t_all: 'Все',
			acts: 'нормативных актов', arts: 'ключевых статей', branches_n: 'отраслей права', art: 'ст.', arts_found: 'Статьи', acts_found: 'Нормативные акты', n_arts: 'ст.',
			foot_p: 'Правовая информационная платформа. Не является государственным органом. Официальный текст — adilet.zan.kz.',
			back: 'Назад', official_kz: 'Официальный текст (каз)', official_ru: 'Официальный текст (рус)', find_adilet: 'Найти на adilet.zan.kz', ask_law: 'Спросить AI', explain: 'Объяснить с AI', save: 'Сохранить', saved: 'Сохранено', unsave: 'Убрать из сохранённых',
			key_arts: 'Ключевые статьи', no_arts: 'Краткое изложение статей пока не добавлено. Полный текст — на adilet.zan.kz.', link_search: 'Код документа не проверен — ссылка откроет поиск на adilet.zan.kz.',
			q_of: 'вопрос', next: 'Дальше', finish: 'Результат', result: 'Результат', again: 'Пройти ещё раз', correct: 'правильный ответ', to_cab: 'Результат сохранён в кабинете', login_save: 'Войдите, чтобы сохранять результаты',
			tab_login: 'Вход', tab_reg: 'Регистрация', name: 'Имя', email: 'Email', password: 'Пароль', pass_hint: 'Не менее 8 символов', consent: 'Согласен(на) на обработку персональных данных (только для аккаунта: имя и email).',
			do_login: 'Войти', do_reg: 'Создать аккаунт', logout: 'Выйти', acc_t: 'Кабинет', acc_p: 'Сохранённые законы, результаты тестов и диалоги с AI — на всех устройствах.',
			my_laws: 'Сохранённые законы', my_results: 'Результаты тестов', none: 'Пока пусто.', acc_off: 'Аккаунт доступен на сайте alashlaw.com.', err_net: 'Ошибка связи. Попробуйте ещё раз.',
			help: [['eGov', 'Госуслуги: справки, регистрация, пособия', 'https://egov.kz/'], ['e-Otinish', 'Официальные обращения и жалобы в госорганы', 'https://eotinish.kz/'], ['102 · 112', 'Полиция · Экстренные службы — бесплатно', 'tel:102'], ['Әділет', 'Официальные тексты законов — adilet.zan.kz', 'https://adilet.zan.kz/'], ['Бесплатная юр. помощь', 'Гарантированная государством помощь (коллегия адвокатов)', 'https://www.gov.kz/'], ['KZ-CERT', 'Сообщить о фишинговом сайте или киберинциденте', 'https://cert.gov.kz/']]
		}
	};
	var lang = ls('al_lang') || (/^ru/i.test(navigator.language || '') ? 'ru' : 'kz');
	function t(k) { return T[lang][k] != null ? T[lang][k] : (T.kz[k] != null ? T.kz[k] : k); }
	function L(o, k) { if (!o) return ''; var a = (k ? k + '_' : '') + lang, b = (k ? k + '_' : '') + (lang === 'kz' ? 'ru' : 'kz'); return o[a] || o[b] || ''; }
	function applyI18n() {
		root.lang = lang === 'ru' ? 'ru' : 'kk';
		$$('[data-i]').forEach(function (el) { el.textContent = t(el.getAttribute('data-i')); });
		$$('[data-ph]').forEach(function (el) { el.setAttribute('placeholder', t(el.getAttribute('data-ph'))); if (el._vf) el._vf.render(); });
		$('[data-lang-toggle]').textContent = lang === 'kz' ? 'РУС' : 'ҚАЗ';
		accLabel();
	}

	/* ------------------------------------------------------------ данные */
	var DB = { laws: [], branches: [], news: [] }, CY = null, QZ = null, byId = {};
	function load(p) { return fetch(/^https?:|^\//.test(p) ? p : BASE + p, { cache: 'no-cache', credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); }
	function adilet(law, l) {
		l = l || lang;
		if (law.doc) return 'https://adilet.zan.kz/' + (l === 'ru' ? 'rus' : 'kaz') + '/docs/' + law.doc;
		return 'https://www.google.com/search?q=' + encodeURIComponent('site:adilet.zan.kz ' + (l === 'ru' ? law.ru : law.kz));
	}

	/* ------------------------------------------------------------ поиск */
	function norm(s) { return String(s || '').toLowerCase().replace(/ё/g, 'е'); }
	var STOP = /^(и|в|на|по|о|об|с|со|к|за|из|у|не|ли|без|для|при|от|до|про|мой|моя|это|если|или|но|а|да|нет|ма|ме|бе|ба|па|пе|және|мен|бен|пен|туралы|бойынша|үшін|что|как|мне|меня|я|менің|қалай|не|бұл|бар|жоқ)$/;
	function terms(q) { return norm(q).replace(/[«»"'.,;:!?()]/g, ' ').split(/\s+/).filter(function (w) { return w && !STOP.test(w); }).map(function (w) { return /^\d+(-\d+)?$/.test(w) ? w : (w.length > 5 ? w.slice(0, Math.max(4, w.length - 3)) : w); }); }
	function artNum(q) { var m = /(?:^|\s)(?:ст\.?|статья|статьи|статье|бап|бабы|art\.?)\s*(\d+(?:-\d+)?)|(\d+(?:-\d+)?)\s*-?\s*(?:бап|бабы|баптың|ст\.?|статья)/i.exec(q) || /^\s*(\d+(?:-\d+)?)\s*$/.exec(q); return m ? (m[1] || m[2]) : null; }
	function hay(o) { return norm([o.kz, o.ru, o.sum_kz, o.sum_ru, o.tags || ''].join(' ')); }
	function search(q, o) {
		o = o || {};
		var ts = terms(q), words = ts.filter(function (w) { return !/^\d/.test(w); }), num = artNum(q), laws = [], arts = [];
		DB.laws.forEach(function (law) {
			if (o.branch && law.branches.indexOf(o.branch) < 0) return;
			if (o.type && law.type !== o.type) return;
			var h = law._h || (law._h = hay(law)), s = 0;
			words.forEach(function (w) { if (h.indexOf(w) > -1) s += norm(L(law)).indexOf(w) > -1 ? 3 : 1; });
			law.articles.forEach(function (a) {
				var ah = a._h || (a._h = hay(a)), as = 0;
				if (num && a.n === num) as += 6;
				words.forEach(function (w) { if (ah.indexOf(w) > -1) as += norm(L(a)).indexOf(w) > -1 ? 3 : 1.5; });
				if (num && !words.length && a.n !== num) as = 0;
				if (as > 0) arts.push({ law: law, a: a, s: as + s * 0.3 });
			});
			if (!ts.length || s > 0) laws.push({ law: law, s: s });
		});
		laws.sort(function (a, b) { return b.s - a.s; });
		arts.sort(function (a, b) { return b.s - a.s; });
		if (arts.length) { var top = arts[0].s; arts = arts.filter(function (x) { return x.s >= top * 0.45; }); }
		return { laws: laws.map(function (x) { return x.law; }), arts: arts };
	}
	function hl(text, q) {
		var s = esc(text);
		terms(q || '').filter(function (w) { return w.length > 2 && !/^\d/.test(w); }).forEach(function (w) { s = s.replace(new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '[а-яёәіңғүұқөһa-z]*)', 'gi'), '<mark>$1</mark>'); });
		return s;
	}
	function artLabel(n) { return lang === 'ru' ? 'ст. ' + n : n + '-бап'; }

	/* ------------------------------------------------------------ иконки отраслей (линейные, минимальные) */
	var IC = {
		landmark: '<path d="M3 21h18M5 21V10M19 21V10M9 21V10M15 21V10M2 10l10-6 10 6z"/>', scale: '<path d="M12 3v18M7 21h10M5 7h14M5 7l-3 7a3 3 0 0 0 6 0zM19 7l-3 7a3 3 0 0 0 6 0z"/>',
		shield: '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/>', stamp: '<path d="M9 3h6v7l3 3v3H6v-3l3-3zM5 21h14"/>', briefcase: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
		family: '<circle cx="8" cy="7" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2 20a6 6 0 0 1 12 0M14 20a4 4 0 0 1 8 0"/>', coins: '<ellipse cx="9" cy="7" rx="6" ry="3"/><path d="M3 7v5c0 1.7 2.7 3 6 3s6-1.3 6-3V7M9 15v2c0 1.7 2.7 3 6 3s6-1.3 6-3v-5c0-1.7-2.7-3-6-3"/>',
		map: '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2zM9 4v14M15 6v14"/>', home: '<path d="M4 10.5 12 4l8 6.5V20H4z"/><path d="M10 20v-6h4v6"/>', bag: '<path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 0 1 6 0v2"/>',
		book: '<path d="M4 5a2 2 0 0 1 2-2h13v15H6a2 2 0 0 0-2 2zM4 20a2 2 0 0 0 2 1h13"/>', heart: '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/>', store: '<path d="M3 9l2-5h14l2 5M4 9v11h16V9M3 9h18M9 20v-6h6v6"/>',
		lock: '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>', gavel: '<path d="m14 4 6 6M11 7l6 6M8.5 9.5l6 6M3 21l7-7"/>', cyber: '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="m9 12 2 2 4-4"/>', flag: '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>', phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>'
	};
	function icon(n) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' + (IC[n] || IC.book) + '</svg>'; }

	/* ------------------------------------------------------------ главная */
	var HELP_IC = ['landmark', 'stamp', 'phone', 'book', 'scale', 'cyber'];
	var POPULAR = [['family', '139'], ['labour', '56'], ['criminal', '190'], ['civil-general', '178'], ['labour', '88'], ['constitution', '16']];
	function renderHome() {
		var n = DB.laws.reduce(function (s, l) { return s + l.articles.length; }, 0);
		$('#al-stats').innerHTML = '<b>' + DB.laws.length + '</b> ' + t('acts') + ' · <b>' + n + '</b> ' + t('arts') + ' · <b>' + DB.branches.length + '</b> ' + t('branches_n');
		$('#al-branches').innerHTML = DB.branches.filter(function (b) { return b.id !== 'state'; }).map(function (b) {
			var c = DB.laws.filter(function (l) { return l.branches.indexOf(b.id) > -1; }).length;
			return '<a class="al-tile" href="#/zan?b=' + b.id + '">' + icon(b.icon) + '<b>' + esc(L(b)) + '</b><span>' + c + ' ' + t('acts') + '</span></a>';
		}).join('');
		$('#al-popular').innerHTML = POPULAR.map(function (p) { var law = byId[p[0]], a = law && law.articles.filter(function (x) { return x.n === p[1]; })[0]; return a ? artRow(law, a, '') : ''; }).join('');
		if (CY) {
			$('#al-signs').innerHTML = (L(CY.topics[0], 'signs') || []).concat((L(CY.topics[1], 'signs') || []).slice(0, 1)).map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('');
			$('#al-alg').innerHTML = (L(CY, 'algorithm') || []).map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('');
		}
		$('#al-help').innerHTML = t('help').map(function (h, i) { return '<a class="al-link" href="' + esc(h[2]) + '"' + (/^http/.test(h[2]) ? ' target="_blank" rel="noopener"' : '') + '><span class="al-link__ic">' + icon(HELP_IC[i]) + '</span><span><b>' + esc(h[0]) + '</b><span>' + esc(h[1]) + '</span></span><i>↗</i></a>'; }).join('');
		$('#al-news').innerHTML = (DB.news || []).map(function (x) { return '<li><time>' + esc(x.date.split('-').reverse().join('.')) + '</time><p>' + (x.law && byId[x.law] ? '<a href="#/zan/' + x.law + '">' + esc(L(x)) + '</a>' : esc(L(x))) + '</p></li>'; }).join('');
	}
	function artRow(law, a, q) { return '<a class="al-row al-row--art" href="#/zan/' + law.id + '/' + a.n + '"><span class="al-num">' + esc(a.n) + '<small>' + esc(t('art')) + '</small></span><span class="al-row__t">' + hl(L(a), q) + '</span><span class="al-row__s">' + esc(L(law)) + '</span></a>'; }
	function lawRow(law, q) { return '<a class="al-row" href="#/zan/' + law.id + '"><span class="al-row__t">' + hl(L(law), q) + '</span><span class="al-row__s"><span class="al-tag">' + esc(t('t_' + law.type)) + '</span>' + hl(L(law, 'sum'), q) + '</span><span class="al-row__m">' + (law.articles.length ? law.articles.length + ' ' + t('n_arts') : law.year) + '</span></a>'; }

	/* ------------------------------------------------------------ страница законов */
	var F = { q: '', b: '', ty: '' };
	function renderZan() {
		$('#al-zan-br').innerHTML = [{ id: '', kz: t('all'), ru: t('all') }].concat(DB.branches).map(function (b) { return '<button type="button" class="al-chip' + (F.b === b.id ? ' is-on' : '') + '" data-b="' + b.id + '">' + esc(L(b)) + '</button>'; }).join('');
		$('#al-zan-types').innerHTML = ['', 'constitution', 'code', 'constitutional_law', 'law'].map(function (ty) { return '<button type="button" data-ty="' + ty + '" class="' + (F.ty === ty ? 'is-on' : '') + '">' + esc(t('t_' + (ty || 'all'))) + '</button>'; }).join('');
		var r = search(F.q, { branch: F.b, type: F.ty });
		$('#al-zan-arts').innerHTML = F.q && r.arts.length ? '<h3>' + esc(t('arts_found')) + '</h3><div class="al-list">' + r.arts.slice(0, 8).map(function (x) { return artRow(x.law, x.a, F.q); }).join('') + '</div><h3>' + esc(t('acts_found')) + '</h3>' : '';
		$('#al-zan-list').innerHTML = r.laws.map(function (l) { return lawRow(l, F.q); }).join('');
		$('#al-zan-empty').hidden = !!(r.laws.length || (F.q && r.arts.length));
		$('#al-zan-x').hidden = !F.q;
		$('#al-src-note').textContent = L(DB, 'source_note');
	}
	$('#al-zan-br').addEventListener('click', function (e) { var b = e.target.closest('[data-b]'); if (b) { F.b = b.getAttribute('data-b'); renderZan(); } });
	$('#al-zan-types').addEventListener('click', function (e) { var b = e.target.closest('[data-ty]'); if (b) { F.ty = b.getAttribute('data-ty'); renderZan(); } });
	var zq = $('#al-zan-q'), zT = 0;
	zq.addEventListener('input', function () { clearTimeout(zT); zT = setTimeout(function () { F.q = zq.value.trim(); renderZan(); }, 120); });
	$('#al-zan-x').addEventListener('click', function () { setField(zq, ''); F.q = ''; renderZan(); });
	$('#al-zan-search').addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); });
	$('#al-hero-search').addEventListener('submit', function (e) { e.preventDefault(); goSearch(); });
	function goSearch() { var q = $('#al-hero-q').value.trim(); if (KB) KB.hide(); location.hash = '#/zan' + (q ? '?q=' + encodeURIComponent(q) : ''); }

	/* ------------------------------------------------------------ страница закона */
	function renderLaw(id, n) {
		var law = byId[id], box = $('#al-law');
		if (!law) { location.hash = '#/zan'; return; }
		var isSaved = ACC.user && (ACC.data.saved || []).indexOf(id) > -1;
		box.innerHTML = '<a class="al-back" href="#/zan" data-back>← ' + esc(t('back')) + '</a>' +
			'<p class="al-law__meta">' + esc(t('t_' + law.type)) + ' · ' + law.year + '</p><h1 class="al-h2">' + esc(L(law)) + '</h1><p class="al-p">' + esc(L(law, 'sum')) + '</p>' +
			(L(law, 'note') ? '<p class="al-note">' + esc(L(law, 'note')) + '</p>' : '') +
			'<div class="al-actions"><a class="al-btn al-btn--brand al-btn--sm" href="' + esc(adilet(law, 'kz')) + '" target="_blank" rel="noopener">' + esc(law.doc ? t('official_kz') : t('find_adilet')) + ' ↗</a>' +
			(law.doc ? '<a class="al-btn al-btn--line al-btn--sm" href="' + esc(adilet(law, 'ru')) + '" target="_blank" rel="noopener">' + esc(t('official_ru')) + ' ↗</a>' : '') +
			'<button type="button" class="al-btn al-btn--line al-btn--sm" data-ask data-ai-only>' + esc(t('ask_law')) + '</button>' +
			'<button type="button" class="al-btn al-btn--ghost al-btn--sm" data-save>' + esc(isSaved ? '★ ' + t('saved') : '☆ ' + t('save')) + '</button></div>' +
			(law.doc ? '' : '<p class="al-fine" style="margin-top:12px">' + esc(t('link_search')) + '</p>') +
			(law.articles.length ? '<p class="al-label" style="margin-top:40px">' + esc(t('key_arts')) + '</p><div class="al-acc-list" style="margin-top:0">' + law.articles.map(function (a) {
				return '<details class="al-art" id="art-' + esc(a.n) + '"' + (n === a.n ? ' open' : '') + '><summary><span class="al-num">' + esc(a.n) + '<small>' + esc(t('art')) + '</small></span><b>' + esc(L(a)) + '</b><svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></summary><div class="al-art__body"><p>' + esc(L(a, 'sum')) + '</p><div class="al-actions"><a class="al-btn al-btn--line al-btn--sm" href="' + esc(adilet(law)) + '" target="_blank" rel="noopener">' + esc(t('official_' + lang)) + ' ↗</a><button type="button" class="al-btn al-btn--brand al-btn--sm" data-ask-art="' + esc(a.n) + '" data-ai-only>' + esc(t('explain')) + '</button></div></div></details>';
			}).join('') + '</div>' : '<p class="al-note" style="background:var(--bg-2)">' + esc(t('no_arts')) + '</p>');
		box.onclick = function (e) {
			if (e.target.closest('[data-back]') && history.length > 1 && prevView && prevView !== 'law') { e.preventDefault(); history.back(); return; }
			if (e.target.closest('[data-save]')) { toggleSave(id); return; }
			var b = e.target.closest('[data-ask],[data-ask-art]'); if (!b) return;
			var a = b.hasAttribute('data-ask-art') ? law.articles.filter(function (x) { return x.n === b.getAttribute('data-ask-art'); })[0] : null;
			var q = a ? (lang === 'ru' ? 'Объясните простым языком ' + artLabel(a.n) + ' «' + L(a) + '» (' + L(law) + '): когда применяется и что делать гражданину?' : L(law) + ', ' + artLabel(a.n) + ' «' + L(a) + '» — қарапайым тілмен түсіндіріңіз: қашан қолданылады және азаматқа не істеу керек?')
				: (lang === 'ru' ? 'Кратко: что регулирует «' + L(law) + '» и какие главные права и обязанности граждан там закреплены?' : 'Қысқаша: «' + L(law) + '» нені реттейді және азаматтардың негізгі құқықтары мен міндеттері қандай?');
			openAI('law', q);
		};
		if (n) setTimeout(function () { var el = document.getElementById('art-' + n); if (el) el.scrollIntoView({ block: 'center' }); }, 60);
	}

	/* ------------------------------------------------------------ тест */
	var QS = null;
	function renderTest(set) {
		var box = $('#al-test');
		if (!QZ) { load('data/quiz.json').then(function (q) { QZ = q; renderTest(set); }); return; }
		var qs = QZ[set] || [];
		if (!QS || QS.set !== set || QS.done === 'reset') QS = { set: set, i: 0, ans: [], done: false };
		var title = t(set === 'cyber' ? 'test_cyber' : 'test_law');
		if (QS.i >= qs.length) {
			var ok = QS.ans.filter(function (a, i) { return a === qs[i].a; }).length, pct = Math.round(ok / qs.length * 100);
			if (!QS.done) { QS.done = true; saveResult(set, ok, qs.length, pct); }
			box.innerHTML = '<a class="al-back" href="#/">← ' + esc(t('back')) + '</a><p class="al-law__meta">' + esc(title) + '</p><h1 class="al-h2">' + esc(t('result')) + '</h1><p class="al-score">' + pct + '%</p><p class="al-p">' + ok + ' / ' + qs.length + '</p>' +
				'<p class="al-fine" style="margin-top:8px">' + esc(ACC.user ? t('to_cab') : t('login_save')) + '</p>' +
				'<ul class="al-review" style="margin-top:24px;border-top:1px solid var(--line)">' + qs.map(function (q, i) { var good = QS.ans[i] === q.a; return '<li><b>' + esc(L(q)) + '</b><span class="' + (good ? 'ok' : 'bad') + '">' + (good ? '✓ ' : '✕ ') + esc((L(q, 'o') || [])[QS.ans[i]] || '') + '</span>' + (good ? '' : '<br><span class="al-fine">' + esc(t('correct')) + ': ' + esc((L(q, 'o') || [])[q.a]) + '</span>') + '<br><span class="al-fine">' + esc(L(q, 'e')) + '</span></li>'; }).join('') + '</ul>' +
				'<div class="al-actions"><button type="button" class="al-btn al-btn--brand" data-again>' + esc(t('again')) + '</button>' + (ACC.user ? '' : '<a class="al-btn al-btn--line" href="#/kabinet">' + esc(t('login')) + '</a>') + '</div>';
			box.onclick = function (e) { if (e.target.closest('[data-again]')) { QS = null; renderTest(set); } };
			return;
		}
		var q = qs[QS.i], picked = QS.ans[QS.i];
		box.innerHTML = '<a class="al-back" href="#/">← ' + esc(t('back')) + '</a><p class="al-law__meta">' + esc(title) + ' · ' + (QS.i + 1) + ' / ' + qs.length + '</p><div class="al-progress"><i style="width:' + Math.round(QS.i / qs.length * 100) + '%"></i></div>' +
			'<h1 class="al-q">' + esc(L(q)) + '</h1><div class="al-opts">' + (L(q, 'o') || []).map(function (o, j) { var c = picked == null ? '' : j === q.a ? ' is-ok' : j === picked ? ' is-bad' : ''; return '<button type="button" class="al-opt' + c + '" data-o="' + j + '"' + (picked != null ? ' disabled' : '') + '>' + esc(o) + '</button>'; }).join('') + '</div>' +
			(picked != null ? '<p class="al-expl">' + (picked === q.a ? '✓ ' : '✕ ') + esc(L(q, 'e')) + '</p><div class="al-actions"><button type="button" class="al-btn al-btn--brand" data-next>' + esc(QS.i + 1 < qs.length ? t('next') : t('finish')) + ' →</button></div>' : '');
		box.onclick = function (e) {
			var o = e.target.closest('[data-o]');
			if (o && QS.ans[QS.i] == null) { QS.ans[QS.i] = +o.getAttribute('data-o'); renderTest(set); return; }
			if (e.target.closest('[data-next]')) { QS.i++; renderTest(set); window.scrollTo(0, 0); }
		};
	}

	/* ------------------------------------------------------------ аккаунт */
	var ACC = { on: null, user: null, nonce: CFG.nonce || '', data: { saved: [], results: [] } };
	function api(path, body, method) {
		var h = { 'Content-Type': 'application/json' };
		if (ACC.nonce) h['X-WP-Nonce'] = ACC.nonce;
		return fetch(API + path, { method: method || (body ? 'POST' : 'GET'), headers: h, credentials: 'include', body: body ? JSON.stringify(body) : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { var e = new Error(j.message || r.status); e.status = r.status; throw e; } return j; }); });
	}
	function setUser(j) { ACC.user = j && j.user || null; if (j && j.nonce) ACC.nonce = j.nonce; ACC.data = (j && j.data) || ACC.data || { saved: [], results: [] }; accLabel(); fire('account', ACC); }
	function accLabel() { var l = $('[data-acc-label]'); if (l) l.textContent = ACC.user ? ACC.user.name.split(' ')[0] : t('login'); }
	function accCheck() {
		return api('account/me').then(function (j) { ACC.on = true; setUser(j); }).catch(function (e) { ACC.on = e.status === 401 || e.status === 403 ? true : false; setUser(null); });
	}
	function toggleSave(id) {
		if (!ACC.user) { toast(t('login_save').replace(/нәтижені|результаты/i, '')); location.hash = '#/kabinet'; return; }
		var s = ACC.data.saved || [], i = s.indexOf(id);
		if (i > -1) s.splice(i, 1); else s.unshift(id);
		ACC.data.saved = s.slice(0, 200);
		api('account/data', { saved: ACC.data.saved }).catch(function () {});
		toast(i > -1 ? '☆' : '★ ' + t('saved'));
		route();
	}
	function saveResult(set, ok, n, pct) {
		var r = { set: set, ok: ok, n: n, pct: pct, date: new Date().toISOString().slice(0, 10) };
		if (!ACC.user) return;
		ACC.data.results = [r].concat(ACC.data.results || []).slice(0, 50);
		api('account/data', { results: ACC.data.results }).catch(function () {});
	}
	var accTab = 'login';
	function renderAcc() {
		var box = $('#al-acc');
		if (ACC.on === false) { box.innerHTML = '<h1 class="al-h2">' + esc(t('acc_t')) + '</h1><p class="al-p">' + esc(t('acc_off')) + '</p><div class="al-actions"><a class="al-btn al-btn--brand" href="' + esc((CFG.site || 'https://alashlaw.com') + '/#/kabinet') + '">alashlaw.com</a></div>'; return; }
		if (ACC.user) {
			var u = ACC.user, saved = (ACC.data.saved || []).map(function (id) { return byId[id]; }).filter(Boolean), res = ACC.data.results || [];
			box.innerHTML = '<h1 class="al-h2">' + esc(t('acc_t')) + '</h1><div class="al-profile"><span class="al-avatar">' + esc((u.name || '?').charAt(0).toUpperCase()) + '</span><span><b>' + esc(u.name) + '</b><span>' + esc(u.email) + '</span></span></div>' +
				'<p class="al-label" style="margin-top:40px">' + esc(t('my_laws')) + '</p><div class="al-list">' + (saved.length ? saved.map(function (l) { return lawRow(l, ''); }).join('') : '<p class="al-fine" style="padding:16px 0">' + esc(t('none')) + '</p>') + '</div>' +
				'<p class="al-label" style="margin-top:40px">' + esc(t('my_results')) + '</p><ul class="al-review" style="border-top:1px solid var(--line)">' + (res.length ? res.map(function (r) { return '<li><b>' + esc(t(r.set === 'cyber' ? 'test_cyber' : 'test_law')) + ' — ' + r.pct + '%</b><span class="al-fine">' + esc(r.date) + ' · ' + r.ok + ' / ' + r.n + '</span></li>'; }).join('') : '<li class="al-fine">' + esc(t('none')) + '</li>') + '</ul>' +
				'<div class="al-actions" style="margin-top:32px"><button type="button" class="al-btn al-btn--line" data-logout>' + esc(t('logout')) + '</button></div>';
			box.onclick = function (e) { if (e.target.closest('[data-logout]')) api('account/logout', {}).then(setUser).catch(function () { setUser(null); }).then(renderAcc); };
			return;
		}
		var reg = accTab === 'reg';
		box.innerHTML = '<h1 class="al-h2">' + esc(t('acc_t')) + '</h1><p class="al-p">' + esc(t('acc_p')) + '</p>' +
			'<div class="al-seg" role="tablist"><button type="button" data-tab="login" class="' + (reg ? '' : 'is-on') + '">' + esc(t('tab_login')) + '</button><button type="button" data-tab="reg" class="' + (reg ? 'is-on' : '') + '">' + esc(t('tab_reg')) + '</button></div>' +
			'<form class="al-form" id="al-acc-form" novalidate>' +
			(reg ? '<label class="al-field"><span>' + esc(t('name')) + '</span><span class="al-input"><input name="name" type="text" autocomplete="name" maxlength="60" placeholder="' + esc(t('name')) + '"></span></label>' : '') +
			'<label class="al-field"><span>' + esc(t('email')) + '</span><span class="al-input"><input name="email" type="email" autocomplete="email" placeholder="name@mail.kz"></span></label>' +
			'<label class="al-field"><span>' + esc(t('password')) + '</span><span class="al-input"><input name="password" type="password" autocomplete="' + (reg ? 'new-password' : 'current-password') + '" placeholder="' + esc(reg ? t('pass_hint') : '••••••••') + '"></span></label>' +
			(reg ? '<label class="al-check"><input type="checkbox" name="consent"> <span>' + esc(t('consent')) + '</span></label>' : '') +
			'<p class="al-err" id="al-acc-err" hidden></p><button type="submit" class="al-btn al-btn--brand al-btn--block">' + esc(reg ? t('do_reg') : t('do_login')) + '</button></form>';
		var form = $('#al-acc-form');
		$$('input[type=text],input[type=email],input[type=password]', form).forEach(function (inp) { bindField(inp, { enter: 'OK', onEnter: function () { KB.hide(); } }); });
		box.onclick = function (e) { var b = e.target.closest('[data-tab]'); if (b) { accTab = b.getAttribute('data-tab'); renderAcc(); } };
		form.addEventListener('submit', function (e) {
			e.preventDefault(); if (KB) KB.hide();
			var d = { email: form.email.value.trim(), password: form.password.value }, err = $('#al-acc-err');
			if (reg) { d.name = form.name.value.trim(); d.consent = form.consent.checked; }
			err.hidden = true;
			api(reg ? 'account/register' : 'account/login', d).then(function (j) { setUser(j); renderAcc(); }).catch(function (x) { err.textContent = x.status ? x.message : t('err_net'); err.hidden = false; });
		});
	}

	/* ------------------------------------------------------------ поля и клавиатура ALASH */
	var KB = null;
	if (window.ALKB && ALKB.touch) KB = ALKB.Keyboard({ order: lang === 'ru' ? ['ru', 'kz', 'en'] : ['kz', 'ru', 'en'], context: function () { return ''; } });
	function bindField(inp, o) {
		o = o || {};
		var box = inp.closest('.al-search,.al-input') || inp.parentNode;
		if (KB) { inp._vf = KB.bind(ALKB.VField(inp, o)); box.addEventListener('click', function (e) { if (!e.target.closest('button')) KB.show(inp._vf); }); }
		else { box.addEventListener('click', function (e) { if (!e.target.closest('button')) inp.focus(); }); inp.addEventListener('focus', function () { box.classList.add('is-focus'); }); inp.addEventListener('blur', function () { box.classList.remove('is-focus'); }); }
		return inp;
	}
	function setField(el, v) { if (el._vf) el._vf.value = v; else { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); } }
	bindField($('#al-hero-q'), { enter: t('find'), onEnter: goSearch });
	bindField(zq, { onEnter: function () { KB.hide(); } });

	/* ------------------------------------------------------------ маршруты */
	var routes = {}, hooks = {}, prevView = '', curView = '';
	function on(n, f) { (hooks[n] = hooks[n] || []).push(f); }
	function fire(n, d) { (hooks[n] || []).forEach(function (f) { try { f(d); } catch (e) { if (window.console) console.error(e); } }); }
	function parseHash() { var h = location.hash.replace(/^#/, '') || '/', qi = h.indexOf('?'), qs = qi > -1 ? h.slice(qi + 1) : '', path = (qi > -1 ? h.slice(0, qi) : h).split('/').filter(Boolean), q = {}; qs.split('&').forEach(function (p) { var kv = p.split('='); if (kv[0]) q[kv[0]] = decodeURIComponent((kv[1] || '').replace(/\+/g, ' ')); }); return { path: path, q: q }; }
	function route() {
		var r = parseHash(), p = r.path, view = 'home';
		if (p[0] && routes[p[0]]) { routes[p[0]](p, r.q); return; } // маршруты плагинов (например, #/ai)
		fire('leave-overlay');
		if (p[0] === 'zan' && p[1]) { view = 'law'; renderLaw(decodeURIComponent(p[1]), p[2] ? decodeURIComponent(p[2]) : null); }
		else if (p[0] === 'zan') { view = 'zan'; if (r.q.q != null) { F.q = r.q.q; setField(zq, F.q); } if (r.q.b != null) { F.b = r.q.b; } renderZan(); }
		else if (p[0] === 'test') { view = 'test'; renderTest(p[1] === 'cyber' ? 'cyber' : 'law'); }
		else if (p[0] === 'kabinet') { view = 'kabinet'; renderAcc(); }
		$$('.al-view').forEach(function (v) { v.hidden = v.getAttribute('data-view') !== view; });
		var nav = view === 'law' ? 'zan' : view;
		$$('[data-nav]').forEach(function (a) { var on = a.getAttribute('data-nav') === nav; a.classList.toggle('is-on', on); if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
		if (KB) KB.hide();
		if (view !== curView || view === 'law') window.scrollTo(0, 0);
		prevView = curView; curView = view;
		document.title = (view === 'home' ? 'ALASH LAW — ' + t('hero_t') : view === 'law' && byId[p[1]] ? L(byId[p[1]]) + ' — ALASH LAW' : (t({ zan: 'laws_t', test: 'nav_tests', kabinet: 'acc_t' }[view] || 'laws_t')) + ' — ALASH LAW');
	}
	window.addEventListener('hashchange', route);
	$$('[data-goto]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); var id = a.getAttribute('data-goto'); if (curView !== 'home') { location.hash = '#/'; setTimeout(function () { var el = document.getElementById(id); if (el) el.scrollIntoView(); }, 80); } else { var el = document.getElementById(id); if (el) el.scrollIntoView(); } }); });

	/* ------------------------------------------------------------ ИИ (если включён плагин ALASHLAW — AI) */
	function openAI(mode, q) { if (!CFG.ai) return; ALASH._pendingAsk = q || null; location.hash = mode === 'cyber' ? '#/ai/cyber' : '#/ai'; }
	document.addEventListener('click', function (e) { var b = e.target.closest('[data-ai]'); if (b) { e.preventDefault(); openAI(b.getAttribute('data-ai')); } });
	if (!CFG.ai) document.body.classList.add('al-no-ai');

	/* ------------------------------------------------------------ прочее */
	var head = $('#al-head');
	window.addEventListener('scroll', function () { head.classList.toggle('is-scrolled', window.scrollY > 4); }, { passive: true });
	$('[data-lang-toggle]').addEventListener('click', function () { lang = lang === 'kz' ? 'ru' : 'kz'; ls('al_lang', lang); applyI18n(); renderAll(); route(); fire('lang', lang); });
	var tT = 0;
	function toast(msg) { var el = $('#al-toast'); el.textContent = msg; el.hidden = false; clearTimeout(tT); tT = setTimeout(function () { el.hidden = true; }, 2200); }
	if ('serviceWorker' in navigator && (location.protocol === 'https:' || /^(localhost|127\.0\.0\.1)$/.test(location.hostname))) {
		window.addEventListener('load', function () { navigator.serviceWorker.register(CFG.sw || 'sw.js', CFG.swScope ? { scope: CFG.swScope } : undefined).catch(function () {}); });
	}
	function renderAll() { renderHome(); if (curView === 'zan') renderZan(); }

	/* Публичный API для плагина ИИ */
	window.ALASH = {
		cfg: CFG, t: t, L: L, esc: esc, lang: function () { return lang; }, on: on, route: function (name, fn) { routes[name] = fn; }, rerender: route,
		search: search, adilet: adilet, artLabel: artLabel, db: function () { return DB; }, cyber: function () { return CY; }, kb: function () { return KB; }, bindField: bindField, setField: setField,
		account: ACC, api: api, toast: toast, _pendingAsk: null
	};

	applyI18n();
	Promise.all([load(CFG.lawsUrl || 'data/laws.json'), load('data/cyber.json').catch(function () { return null; })]).then(function (r) {
		DB = r[0]; CY = r[1]; DB.laws.forEach(function (l) { byId[l.id] = l; });
		renderAll(); route(); fire('ready');
	}).catch(function () { route(); });
	accCheck().then(function () { if (curView === 'kabinet' || curView === 'law') route(); });
})();
