/*!
 * ALASH LAW — приложение: две главные страницы
 *   1) «Заңдар / Законы» — поиск по законам РК и статьям (#/ , #/law/<id>)
 *   2) «AI көмекші» — ALASH LAW AI и ALASH CYBER AI (#/ai , #/ai/cyber)
 * Без фреймворков и сборки: работает с GitHub Pages, с локального сервера и внутри WordPress‑плагина.
 */
(function () {
	'use strict';
	var CFG = window.ALASH_CONFIG || {}, BASE = CFG.base || './', API = CFG.api || 'api/';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var root = document.documentElement, app = $('#al-app');
	function ls(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
	function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

	/* ------------------------------------------------------------------ i18n */
	var T = {
		kz: {
			nav_laws: 'Заңдар', nav_ai: 'AI көмекші', hero_eyebrow: 'Қазақстан Республикасының заңнамасы', hero_title: 'Заңды табыңыз. Құқығыңызды біліңіз.',
			hero_lead: 'Конституция, кодекстер және заңдар — бап бойынша іздеу, қарапайым тілдегі түсіндірме және ресми дереккөзге сілтеме.',
			search_ph: 'Мысалы: алимент, 188-бап, демалыс, алаяқтық', branches: 'Құқық салалары', all: 'Барлығы', empty: 'Ештеңе табылмады. AI көмекшіден сұрап көріңіз.',
			t_all: 'Барлығы', t_constitution: 'Конституция', t_code: 'Кодекстер', t_constitutional_law: 'Конституциялық заңдар', t_law: 'Заңдар',
			acts: 'нормативтік акт', arts: 'негізгі бап', branches_n: 'құқық саласы', art: 'бап', art_hits: 'Баптар', open: 'Ашу', key_arts: 'негізгі бап',
			news: 'Заңнамадағы өзгерістер', back: 'Артқа', official_kz: 'adilet.zan.kz — қазақша', official_ru: 'adilet.zan.kz — орысша', ask_ai: 'AI-дан сұрау', find_adilet: 'adilet.zan.kz-тен іздеу',
			filter_ph: 'Бап нөмірі немесе сөз…', no_arts: 'Бұл акт бойынша баптардың қысқаша мазмұны әзірге енгізілмеген. Толық ресми мәтінді adilet.zan.kz сайтынан қараңыз немесе AI көмекшіден сұраңыз.',
			full_text: 'Ресми мәтін', explain: 'AI түсіндірсін', link_search: 'Құжат коды тексерілмеген — сілтеме adilet.zan.kz бойынша іздеуді ашады.',
			mode_law_sub: 'Заң және құқық', mode_cyber_sub: 'Цифрлық қауіпсіздік', history: 'Сұрақтар тарихы', new_chat: '+ Жаңа', online: 'онлайн', offline: 'офлайн: тек база',
			chat_ph: 'Жағдайыңызды жазыңыз…', disc: 'AI көмекшісі ұсынған ақпарат таныстыру және ақпараттық мақсатта берілген. Ол кәсіби заңгерлік кеңес немесе мемлекеттік органның ресми шешімі болып табылмайды. Нақты құқықтық жағдай бойынша білікті маманға жүгіну ұсынылады.',
			foot_src: 'Ресми дереккөздер:', install_t: 'ALASH LAW қосымшасы', install_btn: 'Орнату',
			install_ios: 'Safari-де «Бөлісу» → «Басты экранға қосу» басыңыз', install_and: 'Телефонға қосымша ретінде орнатыңыз',
			w_law_t: 'ALASH LAW AI', w_law_p: 'Жағдайыңызды жазыңыз — қай заң мен бап қолданылатынын, қай жерде дұрыс, қай жерде бұрыс екеніңізді және келесі қадамды түсіндіремін.',
			w_cyber_t: 'ALASH CYBER AI', w_cyber_p: 'Күмәнді хабарламаны, сілтемені немесе қоңырауды сипаттаңыз — фишинг белгілерін тауып, не істеу керектігін айтамын.',
			caps_law: [['Сұраққа жауап', 'Заң, бап, түсіндірме'], ['Өтініш жобасы', 'Арыз, шағым, талап'], ['Құжатты талдау', 'PDF / DOCX'], ['Органға жүгіну', 'Қайда және қалай'], ['Құқықтық тест', '7 сұрақ'], ['Ресми дереккөз', 'adilet.zan.kz']],
			caps_cyber: [['Хабарламаны тексеру', 'SMS, мессенджер'], ['Фишинг белгілері', 'Сілтеме, сайт'], ['Алданып қалсам', 'Әрекет алгоритмі'], ['Құпиясөз және 2FA', 'Ұсыныстар'], ['Қауіпсіздік тесті', '6 сұрақ'], ['Ресми ресурстар', 'cert.gov.kz']],
			chips_law: ['Жұмыстан заңсыз шығарды, не істеймін?', 'Алимент қалай өндіріледі?', 'Сапасыз тауарды қайтару', 'Әкімдікке шағым жобасын жазып беріңіз', 'Құқықтық тест'],
			chips_cyber: ['Мына SMS қауіпті ме?', 'Банктен деп қоңырау шалды', 'Аккаунтымды бұзып алды', 'Балаларды интернетте қалай қорғаймын?', 'Қауіпсіздік тесті'],
			attach: 'Файл', err_size: 'Файл 8 МБ-тан аспауы керек.', err_type: 'Тек PDF, DOCX немесе TXT.', err_read: 'Файлды оқу мүмкін болмады.',
			analyze_doc: 'Осы құжатты талдап беріңіз: негізгі мазмұны, тәуекелдер, қолданылатын заң нормалары.',
			copy: 'Көшіру', copied: 'Көшірілді', thanks: 'Бағаңызға рахмет', sources: 'Дереккөздер', you_q: 'Сіздің сұрағыңыз',
			off_t: '⚠️ AI серверіне қазір қосылу мүмкін емес. ALASHLAW базасынан табылғандар:', off_none: 'Базадан сәйкес бап табылмады. Сұрақты басқаша жазып көріңіз немесе adilet.zan.kz сайтынан іздеңіз.',
			off_cyber: '⚠️ AI серверіне қазір қосылу мүмкін емес. Негізгі ұсыныстар:', quiz_t: 'тест', quiz_done: 'Нәтиже', quiz_next: 'Келесі сұрақ', rate_limit: 'Сұрақтар тым көп. Бірнеше минуттан кейін қайталаңыз.',
			untitled: 'Жаңа сұхбат', today: 'бүгін'
		},
		ru: {
			nav_laws: 'Законы', nav_ai: 'AI помощник', hero_eyebrow: 'Законодательство Республики Казахстан', hero_title: 'Найдите закон. Знайте свои права.',
			hero_lead: 'Конституция, кодексы и законы — поиск по статьям, объяснение простым языком и ссылка на официальный источник.',
			search_ph: 'Например: алименты, ст. 188, отпуск, мошенничество', branches: 'Отрасли права', all: 'Все', empty: 'Ничего не найдено. Спросите AI помощника.',
			t_all: 'Все', t_constitution: 'Конституция', t_code: 'Кодексы', t_constitutional_law: 'Конституционные законы', t_law: 'Законы',
			acts: 'нормативных актов', arts: 'ключевых статей', branches_n: 'отраслей права', art: 'ст.', art_hits: 'Статьи', open: 'Открыть', key_arts: 'ключевых статей',
			news: 'Изменения в законодательстве', back: 'Назад', official_kz: 'adilet.zan.kz — на казахском', official_ru: 'adilet.zan.kz — на русском', ask_ai: 'Спросить AI', find_adilet: 'Найти на adilet.zan.kz',
			filter_ph: 'Номер статьи или слово…', no_arts: 'Краткое изложение статей этого акта пока не добавлено. Полный официальный текст — на adilet.zan.kz, или спросите AI помощника.',
			full_text: 'Официальный текст', explain: 'Объяснить с AI', link_search: 'Код документа не проверен — ссылка откроет поиск на adilet.zan.kz.',
			mode_law_sub: 'Закон и право', mode_cyber_sub: 'Цифровая безопасность', history: 'История вопросов', new_chat: '+ Новый', online: 'онлайн', offline: 'офлайн: только база',
			chat_ph: 'Опишите вашу ситуацию…', disc: 'Информация AI помощника носит ознакомительный и информационный характер. Она не является профессиональной юридической консультацией или официальным решением государственного органа. По конкретной правовой ситуации рекомендуется обратиться к квалифицированному специалисту.',
			foot_src: 'Официальные источники:', install_t: 'Приложение ALASH LAW', install_btn: 'Установить',
			install_ios: 'В Safari нажмите «Поделиться» → «На экран „Домой“»', install_and: 'Установите как приложение на телефон',
			w_law_t: 'ALASH LAW AI', w_law_p: 'Опишите ситуацию — объясню, какой закон и статья применяются, в чём вы правы и в чём нет, и что делать дальше.',
			w_cyber_t: 'ALASH CYBER AI', w_cyber_p: 'Пришлите подозрительное сообщение, ссылку или опишите звонок — найду признаки фишинга и подскажу, что делать.',
			caps_law: [['Ответ на вопрос', 'Закон, статья, пояснение'], ['Проект обращения', 'Заявление, жалоба, иск'], ['Анализ документа', 'PDF / DOCX'], ['Куда обращаться', 'Порядок обращения'], ['Правовой тест', '7 вопросов'], ['Официальный источник', 'adilet.zan.kz']],
			caps_cyber: [['Проверить сообщение', 'SMS, мессенджер'], ['Признаки фишинга', 'Ссылка, сайт'], ['Если обманули', 'Алгоритм действий'], ['Пароли и 2FA', 'Рекомендации'], ['Тест безопасности', '6 вопросов'], ['Официальные ресурсы', 'cert.gov.kz']],
			chips_law: ['Незаконно уволили, что делать?', 'Как взыскать алименты?', 'Вернуть некачественный товар', 'Составьте жалобу в акимат', 'Правовой тест'],
			chips_cyber: ['Это SMS опасное?', 'Звонили «из банка»', 'Взломали аккаунт', 'Как защитить детей в интернете?', 'Тест безопасности'],
			attach: 'Файл', err_size: 'Файл не должен превышать 8 МБ.', err_type: 'Только PDF, DOCX или TXT.', err_read: 'Не удалось прочитать файл.',
			analyze_doc: 'Проанализируйте этот документ: суть, риски, применимые нормы закона.',
			copy: 'Копировать', copied: 'Скопировано', thanks: 'Спасибо за оценку', sources: 'Источники', you_q: 'Ваш вопрос',
			off_t: '⚠️ Сейчас нет связи с сервером AI. Найдено в базе ALASHLAW:', off_none: 'В базе не найдено подходящих статей. Переформулируйте вопрос или найдите на adilet.zan.kz.',
			off_cyber: '⚠️ Сейчас нет связи с сервером AI. Основные рекомендации:', quiz_t: 'тест', quiz_done: 'Результат', quiz_next: 'Следующий вопрос', rate_limit: 'Слишком много вопросов. Повторите через несколько минут.',
			untitled: 'Новый диалог', today: 'сегодня'
		}
	};
	var lang = ls('al_lang') === 'ru' ? 'ru' : (ls('al_lang') === 'kz' ? 'kz' : (/^ru/i.test(navigator.language || '') && !/kk/i.test(navigator.languages ? navigator.languages.join(',') : '') ? 'ru' : 'kz'));
	function t(k) { return (T[lang] && T[lang][k] != null) ? T[lang][k] : (T.kz[k] != null ? T.kz[k] : k); }
	function L(o, k) { k = k || ''; return o ? (o[k + (k ? '_' : '') + lang] || o[(k ? k + '_' : '') + (lang === 'kz' ? 'ru' : 'kz')] || o[lang] || '') : ''; }
	function applyI18n() {
		root.setAttribute('lang', lang === 'ru' ? 'ru' : 'kk');
		$$('[data-i]').forEach(function (el) { el.textContent = t(el.getAttribute('data-i')); });
		$$('[data-ph]').forEach(function (el) { el.setAttribute('placeholder', t(el.getAttribute('data-ph'))); if (el._vf) el._vf.render(); });
		$$('[data-lang]').forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-lang') === lang); b.setAttribute('aria-pressed', b.getAttribute('data-lang') === lang); });
	}

	/* ------------------------------------------------------------------ тема */
	$('[data-theme-toggle]').addEventListener('click', function () {
		var cur = root.getAttribute('data-theme'), dark = cur === 'dark' || (cur === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
		var next = dark ? 'light' : 'dark'; root.setAttribute('data-theme', next); ls('al_theme', next);
		$('meta[name="theme-color"]').setAttribute('content', next === 'dark' ? '#020E26' : '#042352');
	});
	try { var th = localStorage.getItem('al_theme'); if (th) root.setAttribute('data-theme', JSON.parse(th)); } catch (e) {}

	/* ------------------------------------------------------------------ данные */
	var DB = { laws: [], branches: [], news: [] }, QUIZ = null, CYBER = null;
	var byId = {};
	function load(path) { return fetch(/^https?:/.test(path) ? path : BASE + path, { cache: 'no-cache' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); }

	function adilet(law, l) {
		l = l || lang;
		if (law.doc) return 'https://adilet.zan.kz/' + (l === 'ru' ? 'rus' : 'kaz') + '/docs/' + law.doc;
		return 'https://www.google.com/search?q=' + encodeURIComponent('site:adilet.zan.kz ' + (l === 'ru' ? law.ru : law.kz));
	}

	/* ------------------------------------------------------------------ поиск */
	function norm(s) { return String(s || '').toLowerCase().replace(/ё/g, 'е'); }
	var STOP = /^(и|в|на|по|о|об|с|со|к|ко|за|из|у|не|ли|без|для|при|от|до|про|мой|моя|мои|это|был|была|если|или|но|а|да|нет|сіз|ол|бұл|және|бар|жоқ|ма|ме|бе|ба|па|пе|және|мен|бен|пен|туралы|бойынша|үшін|the|a|of|to|что|как|мне|меня|я|мен|менің|қалай|не)$/;
	function terms(q) {
		return norm(q).replace(/[«»"'.,;:!?()]/g, ' ').split(/\s+/).filter(function (w) { return w && !STOP.test(w); })
			.map(function (w) { return /^\d+(-\d+)?$/.test(w) ? w : (w.length > 5 ? w.slice(0, Math.max(4, w.length - 3)) : w); });
	}
	function artNum(q) { var m = /(?:^|\s)(?:ст\.?|статья|статьи|статье|бап|бабы|art\.?)\s*(\d+(?:-\d+)?)|(\d+(?:-\d+)?)\s*-?\s*(?:бап|бабы|баптың|ст\.?|статья)/i.exec(q) || /^\s*(\d+(?:-\d+)?)\s*$/.exec(q); return m ? (m[1] || m[2]) : null; }
	function hay(o) { return norm([o.kz, o.ru, o.sum_kz, o.sum_ru, o.tags || ''].join(' ')); }
	function search(q, opts) {
		opts = opts || {};
		var ts = terms(q), num = artNum(q), laws = [], arts = [];
		DB.laws.forEach(function (law) {
			if (opts.branch && law.branches.indexOf(opts.branch) < 0) return;
			if (opts.type && law.type !== opts.type) return;
			var h = law._h || (law._h = hay(law)), s = 0;
			ts.forEach(function (w) { if (!/^\d/.test(w) && h.indexOf(w) > -1) s += (norm(L(law)).indexOf(w) > -1 ? 3 : 1); });
			law.articles.forEach(function (a) {
				var ah = a._h || (a._h = hay(a)), as = 0;
				if (num && a.n === num) as += 6;
				ts.forEach(function (w) { if (!/^\d/.test(w) && ah.indexOf(w) > -1) as += (norm(L(a)).indexOf(w) > -1 ? 3 : 1.5); });
				if (num && !ts.filter(function (w) { return !/^\d/.test(w); }).length && a.n !== num) as = 0;
				if (as > 0) arts.push({ law: law, a: a, s: as + s * 0.3 });
			});
			if (!ts.length || s > 0) laws.push({ law: law, s: s });
		});
		laws.sort(function (a, b) { return b.s - a.s; });
		arts.sort(function (a, b) { return b.s - a.s; });
		if (arts.length) { var top = arts[0].s; arts = arts.filter(function (x) { return x.s >= top * 0.45; }); }
		return { laws: ts.length ? laws.map(function (x) { return x.law; }) : DB.laws.filter(function (l) { return (!opts.branch || l.branches.indexOf(opts.branch) > -1) && (!opts.type || l.type === opts.type); }), arts: arts };
	}
	function hl(text, q) {
		var s = esc(text), ts = terms(q).filter(function (w) { return w.length > 2 && !/^\d/.test(w); });
		ts.forEach(function (w) { s = s.replace(new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '[а-яёәіңғүұқөһa-z]*)', 'gi'), '<mark>$1</mark>'); });
		return s;
	}

	/* ------------------------------------------------------------------ страница «Заңдар» */
	var F = { q: '', branch: '', type: '' };
	var TYPES = ['', 'constitution', 'code', 'constitutional_law', 'law'];
	var ICON_ARROW = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
	var ICON_EXT = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';
	function typeLabel(ty) { return t('t_' + (ty || 'all')); }
	function renderStats() {
		var n = DB.laws.reduce(function (s, l) { return s + l.articles.length; }, 0);
		$('#al-stats').innerHTML = '<span><b>' + DB.laws.length + '</b> ' + t('acts') + '</span><span><b>' + n + '</b> ' + t('arts') + '</span><span><b>' + DB.branches.length + '</b> ' + t('branches_n') + '</span>';
	}
	function renderBranches() {
		var count = function (id) { return DB.laws.filter(function (l) { return !id || l.branches.indexOf(id) > -1; }).length; };
		$('#al-branches').innerHTML = [{ id: '', kz: t('all'), ru: t('all') }].concat(DB.branches).map(function (b) {
			return '<button type="button" class="al-chip' + (F.branch === b.id ? ' is-on' : '') + '" data-branch="' + b.id + '" role="option" aria-selected="' + (F.branch === b.id) + '">' + esc(L(b)) + '<small>' + count(b.id) + '</small></button>';
		}).join('');
		$('#al-types').innerHTML = TYPES.map(function (ty) { return '<button type="button" role="tab" data-type="' + ty + '" class="' + (F.type === ty ? 'is-on' : '') + '">' + esc(typeLabel(ty)) + '</button>'; }).join('');
		$('#al-news').innerHTML = '<h3>' + esc(t('news')) + '</h3><ul>' + DB.news.map(function (n) { return '<li><time>' + esc(n.date.split('-').reverse().join('.')) + '</time><p>' + esc(L(n)) + '</p></li>'; }).join('') + '</ul>';
		$('#al-source-note').textContent = L(DB, 'source_note');
	}
	function lawCard(law, q) {
		var badge = law.type === 'constitution' ? 'al-badge al-badge--constitution' : 'al-badge';
		return '<a class="al-card al-glass" href="#/law/' + law.id + '"><div class="al-card__top"><span class="' + badge + '">' + esc(typeLabel(law.type)) + '</span>' + (law.note_kz ? '<span class="al-badge al-badge--warn">!</span>' : '') + '<span class="al-card__year">' + law.year + '</span></div>' +
			'<h3>' + hl(L(law), q) + '</h3><p>' + hl(L(law, 'sum'), q) + '</p><div class="al-card__foot"><span>' + (law.articles.length ? law.articles.length + ' ' + t('key_arts') : 'adilet.zan.kz') + '</span>' + ICON_ARROW + '</div></a>';
	}
	function artHit(x, q) {
		return '<a class="al-hit al-glass" href="#/law/' + x.law.id + '/' + x.a.n + '"><span class="al-hit__n">' + esc(x.a.n) + '<small>' + esc(t('art')) + '</small></span><span><b>' + hl(L(x.a), q) + '</b><em>' + esc(L(x.law)) + '</em><p>' + hl(L(x.a, 'sum'), q) + '</p></span></a>';
	}
	function renderList() {
		var r = search(F.q, { branch: F.branch, type: F.type });
		$('#al-list').innerHTML = r.laws.map(function (l) { return lawCard(l, F.q); }).join('');
		$('#al-art-hits').innerHTML = F.q && r.arts.length ? '<h3>' + esc(t('art_hits')) + '</h3>' + r.arts.slice(0, 8).map(function (x) { return artHit(x, F.q); }).join('') : '';
		$('#al-empty').hidden = !!(r.laws.length || (F.q && r.arts.length));
		$('#al-q-clear').hidden = !F.q;
	}
	$('#al-branches').addEventListener('click', function (e) { var b = e.target.closest('[data-branch]'); if (!b) return; F.branch = b.getAttribute('data-branch'); renderBranches(); renderList(); });
	$('#al-types').addEventListener('click', function (e) { var b = e.target.closest('[data-type]'); if (!b) return; F.type = b.getAttribute('data-type'); renderBranches(); renderList(); });
	var qInput = $('#al-q'), qT = 0;
	qInput.addEventListener('input', function () { clearTimeout(qT); qT = setTimeout(function () { F.q = qInput.value.trim(); renderList(); }, 120); });
	qInput.addEventListener('focus', function () { $('#al-search').classList.add('is-focus'); });
	qInput.addEventListener('blur', function () { $('#al-search').classList.remove('is-focus'); });
	$('#al-q-clear').addEventListener('click', function () { setField(qInput, ''); F.q = ''; renderList(); });
	$('#al-search').addEventListener('click', function (e) { if (e.target.closest('button')) return; if (qInput._vf) KB.show(qInput._vf); else qInput.focus(); });

	/* ------------------------------------------------------------------ страница закона */
	function renderLaw(id, artN) {
		var law = byId[id], box = $('#al-law');
		if (!law) { location.hash = '#/'; return; }
		var warn = L(law, 'note') ? '<div class="al-law__warn">⚠️ <span>' + esc(L(law, 'note')) + '</span></div>' : '';
		var linkNote = law.doc ? '' : '<p class="al-note" style="text-align:left;margin-top:12px">' + esc(t('link_search')) + '</p>';
		box.innerHTML = '<div class="al-law"><a class="al-back" href="#/" data-back><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>' + esc(t('back')) + '</a>' +
			'<div class="al-law__head al-glass al-glass--strong"><span class="al-badge' + (law.type === 'constitution' ? ' al-badge--constitution' : '') + '">' + esc(typeLabel(law.type)) + ' · ' + law.year + '</span>' +
			'<h1 class="al-h2">' + esc(L(law)) + '</h1><p>' + esc(L(law, 'sum')) + '</p>' + warn +
			'<div class="al-law__actions"><a class="al-btn al-btn--brand" href="' + esc(adilet(law, 'kz')) + '" target="_blank" rel="noopener">' + ICON_EXT + esc(law.doc ? t('official_kz') : t('find_adilet')) + '</a>' +
			(law.doc ? '<a class="al-btn al-btn--ghost" href="' + esc(adilet(law, 'ru')) + '" target="_blank" rel="noopener">' + ICON_EXT + esc(t('official_ru')) + '</a>' : '') +
			'<button type="button" class="al-btn al-btn--ghost" data-ask-law>' + esc(t('ask_ai')) + '</button></div>' + linkNote + '</div>' +
			(law.articles.length ? '<div class="al-law__filter"><div class="al-search al-glass" id="al-af-box"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input type="search" id="al-af" autocomplete="off" placeholder="' + esc(t('filter_ph')) + '" data-ph="filter_ph"></div></div><div class="al-arts" id="al-arts"></div>'
				: '<div class="al-law__none al-glass">' + esc(t('no_arts')) + '</div>') + '</div>';
		var arts = $('#al-arts');
		function drawArts(q) {
			if (!arts) return;
			var list = law.articles.filter(function (a) { if (!q) return true; var n = artNum(q) || (/^\d+$/.test(q.trim()) ? q.trim() : null); if (n) return a.n === n || a.n.indexOf(n) === 0; return hay(a).indexOf(norm(q)) > -1; });
			arts.innerHTML = list.map(function (a) {
				return '<details class="al-art al-glass" id="art-' + a.n + '"' + (artN === a.n ? ' open' : '') + '><summary><span class="al-hit__n">' + esc(a.n) + '<small>' + esc(t('art')) + '</small></span><b>' + esc(L(a)) + '</b><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 9 6 6 6-6"/></svg></summary>' +
					'<div class="al-art__body"><p>' + esc(L(a, 'sum')) + '</p><div class="al-law__actions"><a class="al-btn al-btn--ghost" href="' + esc(adilet(law)) + '" target="_blank" rel="noopener">' + ICON_EXT + esc(t('full_text')) + '</a><button type="button" class="al-btn al-btn--brand" data-ask-art="' + esc(a.n) + '">' + esc(t('explain')) + '</button></div></div></details>';
			}).join('') || '<p class="al-empty">' + esc(t('empty')) + '</p>';
		}
		drawArts('');
		var af = $('#al-af');
		if (af) {
			af.addEventListener('input', function () { drawArts(af.value); });
			if (KB) { af._vf = ALKB.VField(af, { onEnter: function () { KB.hide(); } }); KB.bind(af._vf); }
			$('#al-af-box').addEventListener('click', function (e) { if (af._vf) KB.show(af._vf); else af.focus(); });
		}
		box.onclick = function (e) {
			var b = e.target.closest('[data-ask-law],[data-ask-art],[data-back]');
			if (!b) return;
			if (b.hasAttribute('data-back')) { if (history.length > 1 && lastRoute.indexOf('#/law') !== 0 && lastRoute !== '') { e.preventDefault(); history.back(); } return; }
			var a = b.hasAttribute('data-ask-art') ? law.articles.filter(function (x) { return x.n === b.getAttribute('data-ask-art'); })[0] : null;
			var q = a ? (lang === 'ru' ? 'Объясните простым языком статью ' + a.n + ' — «' + L(a) + '» (' + L(law) + '). Когда она применяется и что делать гражданину?' : L(law) + ', ' + a.n + '-бап «' + L(a) + '» — қарапайым тілмен түсіндіріп беріңіз. Қашан қолданылады және азаматқа не істеу керек?')
				: (lang === 'ru' ? 'Расскажите кратко о документе «' + L(law) + '»: что он регулирует и какие главные права и обязанности граждан в нём закреплены?' : '«' + L(law) + '» туралы қысқаша айтып беріңіз: нені реттейді және азаматтардың негізгі құқықтары мен міндеттері қандай?');
			askAI('law', q);
		};
		if (artN) setTimeout(function () { var el = document.getElementById('art-' + artN); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 250);
	}

	/* ------------------------------------------------------------------ маршруты */
	var lastRoute = '';
	function route() {
		var h = location.hash.replace(/^#/, '') || '/', parts = h.split('/').filter(Boolean), view = 'laws';
		if (parts[0] === 'ai') { view = 'ai'; setMode(parts[1] === 'cyber' ? 'cyber' : 'law', true); }
		else if (parts[0] === 'law' && parts[1]) { view = 'law'; renderLaw(decodeURIComponent(parts[1]), parts[2] ? decodeURIComponent(parts[2]) : null); }
		$$('.al-view').forEach(function (v) { v.hidden = v.getAttribute('data-view') !== view; });
		var navKey = view === 'law' ? 'laws' : view;
		$$('[data-nav]').forEach(function (a) { a.classList.toggle('is-on', a.getAttribute('data-nav') === navKey); if (a.getAttribute('data-nav') === navKey) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
		document.body.classList.toggle('al-on-ai', view === 'ai');
		pills();
		if (KB) KB.hide();
		if (view !== 'ai' || !lastRoute || lastRoute.indexOf('#/ai') !== 0) window.scrollTo(0, 0);
		if (view === 'ai') scrollLog();
		lastRoute = location.hash;
		document.title = view === 'ai' ? (mode === 'cyber' ? 'ALASH CYBER AI' : 'ALASH LAW AI') + ' — ALASHLAW' : view === 'law' && byId[parts[1]] ? L(byId[parts[1]]) + ' — ALASHLAW' : 'ALASH LAW — ' + t('hero_title');
	}
	function pills() {
		[['.al-nav', '.al-nav__pill'], ['.al-tabbar', '.al-tabbar__pill']].forEach(function (p) {
			var nav = $(p[0]), pill = $(p[1]), on = nav && $('.is-on', nav);
			if (!nav || !pill || !on || !nav.offsetWidth) return;
			pill.style.width = on.offsetWidth + 'px'; pill.style.transform = 'translateX(' + on.offsetLeft + 'px)';
		});
	}
	window.addEventListener('hashchange', route);
	window.addEventListener('resize', pills);

	/* ------------------------------------------------------------------ шапка */
	var header = $('#al-header');
	window.addEventListener('scroll', function () { header.classList.toggle('is-scrolled', window.scrollY > 8); }, { passive: true });
	$$('[data-lang]').forEach(function (b) { b.addEventListener('click', function () { lang = b.getAttribute('data-lang'); ls('al_lang', lang); applyI18n(); renderAll(); route(); }); });

	/* ================================================================== AI ЧАТ */
	var mode = 'law', chats = ls('al_chats') || [], cur = null, busy = false, pending = null;
	var log = $('#al-log'), input = $('#al-input'), form = $('#al-form'), chipsBox = $('#al-chips'), online = null;
	function saveChats() { chats = chats.slice(0, 40); ls('al_chats', chats); }
	function newChat(m) { cur = { id: Date.now().toString(36) + Math.random().toString(36).slice(2, 6), mode: m || mode, title: '', ts: Date.now(), messages: [] }; return cur; }
	function setMode(m, fromRoute) {
		if (m !== mode || !cur) {
			mode = m;
			var last = chats.filter(function (c) { return c.mode === m; })[0];
			cur = last && last.messages.length ? last : newChat(m);
		}
		$$('[data-mode]').forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-mode') === mode); b.setAttribute('aria-selected', b.getAttribute('data-mode') === mode); });
		$('#al-chat-title').textContent = mode === 'cyber' ? 'ALASH CYBER AI' : 'ALASH LAW AI';
		if (!fromRoute) { var target = mode === 'cyber' ? '#/ai/cyber' : '#/ai'; if (location.hash !== target) location.hash = target; }
		renderChat(); renderHistory();
	}
	$$('[data-mode]').forEach(function (b) { b.addEventListener('click', function () { setMode(b.getAttribute('data-mode')); }); });
	$$('[data-new-chat]').forEach(function (b) { b.addEventListener('click', function () { newChat(mode); renderChat(); renderHistory(); closeSheet(); }); });
	var hist = $('.al-history');
	function closeSheet() { hist.classList.remove('is-sheet'); }
	$('[data-history-toggle]').addEventListener('click', function (e) { e.stopPropagation(); hist.classList.toggle('is-sheet'); });
	document.addEventListener('click', function (e) { if (hist.classList.contains('is-sheet') && !hist.contains(e.target)) closeSheet(); });

	function renderHistory() {
		var list = chats.filter(function (c) { return c.messages.length; });
		$('#al-history').innerHTML = list.length ? list.map(function (c) {
			var d = new Date(c.ts), same = new Date().toDateString() === d.toDateString();
			return '<li><button type="button" data-chat-id="' + c.id + '" class="' + (cur && c.id === cur.id ? 'is-on' : '') + '">' + esc(c.title || t('untitled')) + '<small>' + (c.mode === 'cyber' ? 'CYBER' : 'LAW') + ' · ' + (same ? t('today') + ' ' + d.toTimeString().slice(0, 5) : d.toLocaleDateString()) + '</small></button></li>';
		}).join('') : '<li class="al-history__empty">—</li>';
	}
	$('#al-history').addEventListener('click', function (e) {
		var b = e.target.closest('[data-chat-id]'); if (!b) return;
		var c = chats.filter(function (x) { return x.id === b.getAttribute('data-chat-id'); })[0]; if (!c) return;
		cur = c; mode = c.mode; closeSheet(); setMode(c.mode);
	});

	/* --- Markdown (безопасный: сначала экранируем HTML) --- */
	function md(src) {
		var lines = esc(src).split(/\r?\n/), out = [], list = null, para = [];
		function inline(s) {
			return s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener nofollow">$1</a>')
				.replace(/(^|[\s(])(https?:\/\/[^\s<)]+)/g, '$1<a href="$2" target="_blank" rel="noopener nofollow">$2</a>')
				.replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>').replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>').replace(/(^|\s)_([^_\n]+)_(?=\s|$|[.,])/g, '$1<em>$2</em>').replace(/`([^`]+)`/g, '<code>$1</code>');
		}
		function flushP() { if (para.length) { out.push('<p>' + inline(para.join('<br>')) + '</p>'); para = []; } }
		function flushL() { if (list) { out.push('<' + list.t + '>' + list.items.map(function (i) { return '<li>' + inline(i) + '</li>'; }).join('') + '</' + list.t + '>'); list = null; } }
		lines.forEach(function (ln) {
			var m;
			if (/^\s*$/.test(ln)) { flushP(); flushL(); return; }
			if ((m = /^#{1,6}\s+(.*)$/.exec(ln))) { flushP(); flushL(); out.push('<h3>' + inline(m[1]) + '</h3>'); return; }
			if ((m = /^\s*[-*•]\s+(.*)$/.exec(ln))) { flushP(); if (!list || list.t !== 'ul') { flushL(); list = { t: 'ul', items: [] }; } list.items.push(m[1]); return; }
			if ((m = /^\s*\d+[.)]\s+(.*)$/.exec(ln))) { flushP(); if (!list || list.t !== 'ol') { flushL(); list = { t: 'ol', items: [] }; } list.items.push(m[1]); return; }
			if ((m = /^&gt;\s?(.*)$/.exec(ln))) { flushP(); flushL(); out.push('<blockquote>' + inline(m[1]) + '</blockquote>'); return; }
			flushL(); para.push(ln);
		});
		flushP(); flushL();
		return out.join('');
	}

	var I_UP = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11H4V10zM7 10l4-7a2 2 0 0 1 3 2l-1 5h6a2 2 0 0 1 2 2.3l-1.3 7A2 2 0 0 1 17.7 21H7"/></svg>';
	var I_DOWN = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="transform:rotate(180deg)"><path d="M7 10v11H4V10zM7 10l4-7a2 2 0 0 1 3 2l-1 5h6a2 2 0 0 1 2 2.3l-1.3 7A2 2 0 0 1 17.7 21H7"/></svg>';
	var I_COPY = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>';
	function msgHTML(m, i) {
		if (m.role === 'user') return '<div class="al-msg al-msg--user">' + (m.file ? '<span class="al-msg__file">📎 ' + esc(m.file) + '</span><br>' : '') + esc(m.text) + '</div>';
		if (m.quiz) return quizHTML(m, i);
		var src = (m.sources || []).length ? '<div class="al-src"><span>' + esc(t('sources')) + '</span>' + m.sources.slice(0, 6).map(function (s) { return '<a href="' + esc(s.url) + '" target="_blank" rel="noopener nofollow">' + ICON_EXT + esc(s.title || s.url.replace(/^https?:\/\/(www\.)?/, '').split('/')[0]) + '</a>'; }).join('') + '</div>' : '';
		var tools = m.id ? '<div class="al-msg__tools"><button type="button" data-rate="1" data-i2="' + i + '" class="' + (m.rating === 1 ? 'is-on' : '') + '" aria-label="+">' + I_UP + '</button><button type="button" data-rate="-1" data-i2="' + i + '" class="' + (m.rating === -1 ? 'is-on' : '') + '" aria-label="−">' + I_DOWN + '</button><button type="button" data-copy="' + i + '" aria-label="' + esc(t('copy')) + '">' + I_COPY + '</button>' + (m.rating ? '<small>' + esc(t('thanks')) + '</small>' : '') + '</div>'
			: '<div class="al-msg__tools"><button type="button" data-copy="' + i + '" aria-label="' + esc(t('copy')) + '">' + I_COPY + '</button></div>';
		return '<div class="al-msg al-msg--ai">' + md(m.text) + src + tools + '</div>';
	}
	function welcomeHTML() {
		var caps = t(mode === 'cyber' ? 'caps_cyber' : 'caps_law');
		return '<div class="al-welcome"><img src="' + BASE + 'assets/img/mark.svg" alt=""><h2>' + esc(t(mode === 'cyber' ? 'w_cyber_t' : 'w_law_t')) + '</h2><p>' + esc(t(mode === 'cyber' ? 'w_cyber_p' : 'w_law_p')) + '</p>' +
			'<div class="al-caps">' + caps.map(function (c, i) { return '<button type="button" class="al-cap" data-cap="' + i + '"><b>' + esc(c[0]) + '</b><span>' + esc(c[1]) + '</span></button>'; }).join('') + '</div></div>';
	}
	function renderChat() {
		if (!cur) return;
		log.innerHTML = cur.messages.length ? cur.messages.map(msgHTML).join('') : welcomeHTML();
		if (busy && pending === cur.id) log.insertAdjacentHTML('beforeend', '<div class="al-msg al-msg--ai" data-typing><span class="al-typing"><i></i><i></i><i></i></span></div>');
		chipsBox.innerHTML = t(mode === 'cyber' ? 'chips_cyber' : 'chips_law').map(function (c) { return '<button type="button">' + esc(c) + '</button>'; }).join('');
		scrollLog();
	}
	function scrollLog() { requestAnimationFrame(function () { log.scrollTop = cur && cur.messages.length ? log.scrollHeight : 0; }); }

	/* --- быстрые действия --- */
	var CAP_Q = {
		law: { kz: ['', 'Шағым (өтініш) жобасын жасауға көмектесіңіз. Жағдайым: ', '', 'Мемлекеттік органға қалай жүгінуге болады (eotinish, ХҚКО, сот)? Менің мәселем: ', 'QUIZ', 'Ресми құқықтық дереккөздер қандай және заңның қолданыстағы редакциясын қалай тексеремін?'],
			ru: ['', 'Помогите составить проект жалобы (заявления). Моя ситуация: ', '', 'Куда и как обратиться в госорган (eOtinish, ЦОН, суд)? Моя проблема: ', 'QUIZ', 'Какие официальные правовые источники есть и как проверить действующую редакцию закона?'] },
		cyber: { kz: ['Маған келген хабарламаны тексеріңіз: ', 'Фишингтің негізгі белгілерін түсіндіріңіз, мысалдармен.', 'Мені интернетте алдап кетті. Не істеуім керек?', 'Сенімді құпиясөз қалай жасаймын және 2FA қалай қосамын?', 'QUIZ', 'Цифрлық қауіпсіздік бойынша ресми ресурстар қандай?'],
			ru: ['Проверьте сообщение, которое мне пришло: ', 'Объясните основные признаки фишинга с примерами.', 'Меня обманули в интернете. Что делать?', 'Как придумать надёжный пароль и включить 2FA?', 'QUIZ', 'Какие есть официальные ресурсы по цифровой безопасности?'] }
	};
	log.addEventListener('click', function (e) {
		var c = e.target.closest('[data-cap]');
		if (c) {
			var i = +c.getAttribute('data-cap'), q = CAP_Q[mode][lang][i];
			if (mode === 'law' && i === 2) { $('#al-file').click(); return; }
			if (mode === 'law' && i === 0) { focusInput(); return; }
			if (q === 'QUIZ') { startQuiz(); return; }
			if (/[:：]\s$/.test(q)) { setField(input, q); focusInput(); return; }
			send(q); return;
		}
		var r = e.target.closest('[data-rate]');
		if (r) { rate(+r.getAttribute('data-i2'), +r.getAttribute('data-rate')); return; }
		var cp = e.target.closest('[data-copy]');
		if (cp) { var m = cur.messages[+cp.getAttribute('data-copy')]; if (m && navigator.clipboard) navigator.clipboard.writeText(m.text).then(function () { cp.innerHTML = '✓'; setTimeout(function () { cp.innerHTML = I_COPY; }, 1200); }); return; }
		var qa = e.target.closest('[data-qa]');
		if (qa) quizAnswer(+qa.getAttribute('data-qm'), +qa.getAttribute('data-qa'));
		var qn = e.target.closest('[data-qnext]');
		if (qn) quizNext(+qn.getAttribute('data-qnext'));
	});
	chipsBox.addEventListener('click', function (e) {
		var b = e.target.closest('button'); if (!b) return;
		var list = t(mode === 'cyber' ? 'chips_cyber' : 'chips_law'), i = list.indexOf(b.textContent);
		if (i === list.length - 1) { startQuiz(); return; }
		send(b.textContent);
	});

	/* --- тест (правовой / цифровая безопасность) — прямо в чате, без сервера --- */
	function startQuiz() {
		var go = function () { var qs = QUIZ[mode] || []; cur.messages.push({ role: 'ai', quiz: { set: mode, i: 0, ok: 0, picked: null, n: qs.length }, text: '' }); touch(t(mode === 'cyber' ? 'caps_cyber' : 'caps_law')[4][0]); renderChat(); };
		if (QUIZ) go(); else load('data/quiz.json').then(function (q) { QUIZ = q; go(); });
	}
	function quizHTML(m, idx) {
		var z = m.quiz, qs = (QUIZ || {})[z.set] || [], q = qs[z.i];
		if (!q) return '<div class="al-msg al-msg--ai"><h3>' + esc(t('quiz_done')) + ': ' + z.ok + ' / ' + z.n + '</h3><p>' + (z.ok === z.n ? '🏆' : z.ok >= z.n / 2 ? '👍' : '📚') + '</p></div>';
		var opts = L(q, 'o') || [];
		return '<div class="al-msg al-msg--ai"><div class="al-quiz__bar"><i style="width:' + Math.round(z.i / z.n * 100) + '%"></i></div><h3 style="margin-top:12px">' + (z.i + 1) + '/' + z.n + '. ' + esc(L(q)) + '</h3><div class="al-quiz">' +
			opts.map(function (o, j) { var cls = z.picked == null ? '' : (j === q.a ? 'is-ok' : (j === z.picked ? 'is-bad' : '')); return '<button type="button" data-qm="' + idx + '" data-qa="' + j + '" class="' + cls + '"' + (z.picked != null ? ' disabled' : '') + '>' + esc(o) + '</button>'; }).join('') + '</div>' +
			(z.picked != null ? '<p class="al-quiz__e" style="margin-top:8px">' + (z.picked === q.a ? '✅ ' : '❌ ') + esc(L(q, 'e')) + '</p><div class="al-msg__tools"><button type="button" class="al-btn al-btn--brand" style="width:auto;border-radius:999px;padding:0 16px;height:36px" data-qnext="' + idx + '">' + esc(t('quiz_next')) + ' →</button></div>' : '') + '</div>';
	}
	function quizAnswer(idx, j) { var m = cur.messages[idx]; if (!m || !m.quiz || m.quiz.picked != null) return; var q = QUIZ[m.quiz.set][m.quiz.i]; m.quiz.picked = j; if (j === q.a) m.quiz.ok++; saveChats(); renderChat(); }
	function quizNext(idx) { var m = cur.messages[idx]; if (!m || !m.quiz) return; m.quiz.i++; m.quiz.picked = null; saveChats(); renderChat(); }

	/* --- оценка ответа (журнал качества у администратора) --- */
	function rate(i, v) {
		var m = cur.messages[i]; if (!m) return;
		m.rating = m.rating === v ? 0 : v; saveChats(); renderChat();
		if (m.id) fetch(API + 'feedback', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: m.id, rating: m.rating }) }).catch(function () {});
	}

	/* --- вложение (PDF / DOCX / TXT) --- */
	var attached = null;
	$('#al-file').addEventListener('change', function (e) {
		var f = e.target.files && e.target.files[0]; e.target.value = '';
		if (!f) return;
		ALDOCS.read(f).then(function (d) { attached = d; showAttach(); if (!input.value.trim()) setField(input, t('analyze_doc')); })
			.catch(function (er) { alert(t(er && er.message === 'size' ? 'err_size' : er && er.message === 'type' ? 'err_type' : 'err_read')); });
	});
	function showAttach() {
		var box = $('#al-attach');
		if (!attached) { box.hidden = true; box.innerHTML = ''; return; }
		box.hidden = false; box.innerHTML = '<span>📎 ' + esc(attached.name) + '</span><button type="button" aria-label="×">×</button>';
		$('button', box).onclick = function () { attached = null; showAttach(); };
	}

	/* --- отправка --- */
	function touch(title) { cur.ts = Date.now(); if (!cur.title) cur.title = String(title).slice(0, 70); chats = [cur].concat(chats.filter(function (c) { return c.id !== cur.id; })); saveChats(); renderHistory(); }
	function askAI(m, q) { location.hash = m === 'cyber' ? '#/ai/cyber' : '#/ai'; setTimeout(function () { setMode(m, true); newChat(m); renderChat(); send(q); }, 60); }
	function send(text) {
		text = String(text || '').trim();
		if ((!text && !attached) || busy) return;
		if (!text) text = t('analyze_doc');
		var file = attached; attached = null; showAttach();
		cur.messages.push({ role: 'user', text: text, file: file ? file.name : null });
		touch(text); setField(input, ''); if (KB) KB.hide();
		busy = true; pending = cur.id; var chat = cur; renderChat(); updateSend();
		var payload = { mode: chat.mode, lang: lang, session: chat.id, messages: chat.messages.filter(function (m) { return !m.quiz && m.text; }).slice(-12).map(function (m) { return { role: m.role === 'user' ? 'user' : 'model', text: m.text }; }) };
		if (file) payload.file = file.kind === 'pdf' ? { name: file.name, mime: file.mime, data: file.data } : { name: file.name, text: file.text };
		var ctrl = window.AbortController ? new AbortController() : null, to = setTimeout(function () { if (ctrl) ctrl.abort(); }, 90000);
		fetch(API + 'chat', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload), signal: ctrl ? ctrl.signal : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (r.status === 429) { j.reply = t('rate_limit'); return j; } if (!r.ok || !j.reply) throw new Error(j.message || r.status); return j; }); })
			.then(function (j) { setOnline(true); chat.messages.push({ role: 'ai', text: j.reply, sources: j.sources || [], id: j.id || null }); })
			.catch(function () { setOnline(false); chat.messages.push({ role: 'ai', text: offline(text, chat.mode), sources: [] }); })
			.then(function () { clearTimeout(to); busy = false; pending = null; saveChats(); if (cur === chat) renderChat(); updateSend(); });
	}
	/* Офлайн‑ответ из локальной базы (если сервер ИИ недоступен — например, GitHub Pages без сервера) */
	function offline(q, m) {
		if (m === 'cyber' && CYBER) {
			var alg = L(CYBER, 'algorithm') || [];
			return t('off_cyber') + '\n\n' + alg.map(function (s, i) { return (i + 1) + '. ' + s; }).join('\n') + '\n\n' + CYBER.resources.map(function (r) { return '- [' + r.title + '](' + r.url + ')'; }).join('\n');
		}
		var r = search(q, {}), arts = r.arts.slice(0, 5);
		if (!arts.length) { var laws = r.laws.slice(0, 3).filter(function () { return terms(q).length; }); if (!laws.length) return t('off_none'); return t('off_t') + '\n\n' + laws.map(function (l) { return '- **' + L(l) + '** — ' + L(l, 'sum') + ' [adilet.zan.kz](' + adilet(l) + ')'; }).join('\n'); }
		return t('off_t') + '\n\n' + arts.map(function (x) { return '### ' + L(x.law) + ', ' + (lang === 'ru' ? 'ст. ' + x.a.n : x.a.n + '-бап') + ' — ' + L(x.a) + '\n' + L(x.a, 'sum') + '\n[adilet.zan.kz](' + adilet(x.law) + ')'; }).join('\n\n') + '\n\n_' + L(DB, 'source_note') + '_';
	}
	function setOnline(on) { online = on; var d = $('#al-online'); d.classList.toggle('is-off', !on); $('#al-chat-sub').textContent = t(on ? 'online' : 'offline'); }

	/* --- поле ввода --- */
	function setField(el, v) { if (el._vf) el._vf.value = v; else { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); } }
	function focusInput() { if (input._vf) KB.show(input._vf); else input.focus(); }
	function autosize() { if (input._vf) return; input.style.height = 'auto'; input.style.height = Math.min(160, input.scrollHeight) + 'px'; }
	function updateSend() { $('.al-chat__send').disabled = busy; }
	$('.al-chat__disc').addEventListener('click', function () { this.classList.toggle('is-open'); });
	input.addEventListener('input', autosize);
	input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(input.value); } });
	form.addEventListener('submit', function (e) { e.preventDefault(); send(input.value); });

	/* ------------------------------------------------------------------ клавиатура ALASH на телефоне */
	var KB = null;
	if (window.ALKB && ALKB.touch) {
		KB = ALKB.Keyboard({
			order: lang === 'ru' ? ['ru', 'kz', 'en'] : ['kz', 'ru', 'en'],
			context: function () { return cur ? cur.messages.slice(-4).map(function (m) { return m.text || ''; }).join(' ') : ''; },
			onShow: function (f) { if (f === input._vf) scrollLog(); else setTimeout(function () { var r = f.el.getBoundingClientRect(), kbH = KB.el.offsetHeight; if (r.bottom > innerHeight - kbH - 16) window.scrollBy({ top: r.bottom - (innerHeight - kbH) + 32, behavior: 'smooth' }); }, 60); }
		});
		qInput._vf = KB.bind(ALKB.VField(qInput, { onEnter: function () { KB.hide(); } }));
		input._vf = KB.bind(ALKB.VField(input, { onEnter: function (v) { send(v); } }));
	}

	/* ------------------------------------------------------------------ PWA: установка и офлайн */
	if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
		window.addEventListener('load', function () { navigator.serviceWorker.register(CFG.sw || 'sw.js', CFG.swScope ? { scope: CFG.swScope } : undefined).catch(function () {}); });
	}
	(function install() {
		var standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
		if (standalone || ls('al_install_x')) return;
		var box = $('#al-install'), ios = /iP(hone|ad|od)/.test(navigator.userAgent) && /Safari/.test(navigator.userAgent) && !/CriOS|FxiOS/.test(navigator.userAgent), deferred = null;
		function show(txt, btn) { $('#al-install-txt').textContent = txt; $('#al-install-btn').hidden = !btn; setTimeout(function () { box.hidden = false; }, 2500); }
		window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; show(t('install_and'), true); });
		if (ios) show(t('install_ios'), false);
		$('#al-install-btn').addEventListener('click', function () { if (deferred) { deferred.prompt(); deferred.userChoice.finally(function () { box.hidden = true; }); } });
		$('#al-install-x').addEventListener('click', function () { box.hidden = true; ls('al_install_x', 1); });
	})();

	/* ------------------------------------------------------------------ старт */
	function renderAll() { renderStats(); renderBranches(); renderList(); renderChat(); renderHistory(); if (online !== null) setOnline(online); }
	(function splash() {
		try {
			var ss = sessionStorage, nav = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null, reload = nav && nav.type === 'reload';
			if ((!reload && ss.getItem('al_boot')) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
			ss.setItem('al_boot', '1'); root.classList.add('al-boot');
			var t0 = performance.now(), end = function () { setTimeout(function () { root.classList.add('al-boot--out'); setTimeout(function () { root.classList.remove('al-boot', 'al-boot--out'); pills(); }, 650); }, Math.max(0, 900 - (performance.now() - t0))); };
			if (document.readyState === 'complete') end(); else window.addEventListener('load', end);
		} catch (e) {}
	})();
	applyI18n();
	Promise.all([load(CFG.lawsUrl || 'data/laws.json'), load('data/cyber.json').catch(function () { return null; })]).then(function (r) {
		DB = r[0]; CYBER = r[1];
		DB.laws.forEach(function (l) { byId[l.id] = l; });
		renderAll(); route();
	}).catch(function () { $('#al-list').innerHTML = '<p class="al-empty">Data load error</p>'; route(); });
	fetch(API + 'health', { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : Promise.reject(); }).then(function (j) { setOnline(!!(j && j.ai)); }).catch(function () { setOnline(false); });
	if (!cur) newChat('law');
	updateSend();
	window.ALASH = { search: search, md: md, send: send };
})();
