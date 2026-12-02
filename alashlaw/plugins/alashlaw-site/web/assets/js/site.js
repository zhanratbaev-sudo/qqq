/*!
 * ALASH LAW — сайт (плагин «ALASHLAW — Сайт»), Liquid Glass.
 * Маршруты: #/ · #/zan · #/zan/t/<тип> · #/zan/b/<отрасль> · #/zan/<закон>[/<статья>] · #/blog[/<slug>] · #/cyber · #/help · #/about
 *           #/kabinet[/name|nick|password|saved|forgot]
 * ИИ «Алаш» подключается плагином «ALASHLAW — AI» через window.ALASH.route('ai', …).
 */
(function () {
	'use strict';
	var CFG = window.ALASH_CONFIG || {}, BASE = CFG.base || './', API = CFG.api || 'api/';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var root = document.documentElement, main = $('#al-main');
	function ls(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
	function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
	var ic = function (n, o) { return window.ALI ? ALI.svg(n, o) : ''; };

	/* ============================================================ тексты */
	var T = {
		kz: {
			tab_laws: 'Заңдар', tab_acc: 'Аккаунт', home: 'Басты', laws: 'Заңдар', blog: 'Блог', cyber: 'Цифрлық қауіпсіздік', help: 'Азаматқа көмек', about: 'Жоба туралы', account: 'Аккаунт', settings: 'Баптаулар', menu: 'Мәзір',
			intro_t: 'Мен — Алаш', intro_p: 'Сіздің AI көмекшіңіз. Заң, құқық немесе цифрлық қауіпсіздік бойынша кез келген сұрақ қойыңыз.',
			hero_t: 'Қазақстан заңдары — түсінікті тілмен', hero_p: 'Заңды, бапты және оның қарапайым түсіндірмесін табыңыз. Ал жағдайыңызды төмендегі Алашқа жазыңыз.',
			search_ph: 'Алимент, 188-бап, демалыс…', acts: 'нормативтік акт', arts: 'негізгі бап', branches_n: 'құқық саласы',
			sec_branches: 'Құқық салалары', sec_popular: 'Жиі ізделетін баптар', sec_blog: 'Блог', sec_cyber: 'Цифрлық қауіпсіздік', sec_help: 'Азаматқа көмек', sec_about: 'Жоба туралы', all: 'Барлығы', more: 'Толығырақ',
			t_all: 'Барлығы', t_constitution: 'Конституция', t_code: 'Кодекстер', t_constitutional_law: 'Конституциялық заңдар', t_law: 'Заңдар', branches: 'Құқық салалары', types: 'Акт түрлері',
			art: 'бап', n_arts: 'бап', arts_found: 'Баптар', acts_found: 'Нормативтік актілер', empty: 'Ештеңе табылмады. Сұрағыңызды Алашқа жазып көріңіз.',
			laws_p: 'Конституция, кодекстер және заңдар. Атауы, сөз немесе бап нөмірі бойынша іздеңіз.',
			official_kz: 'Ресми мәтін · қаз', official_ru: 'Ресми мәтін · орыс', find_adilet: 'adilet.zan.kz-тен іздеу', ask: 'Алаштан сұрау', save: 'Сақтау', saved: 'Сақталды',
			key_arts: 'Негізгі баптар', full_text: 'Толық мәтін', in_law_ph: 'Осы заңнан іздеу…', no_arts: 'Бұл акттің баптары әлі жүктелмеген. Ресми мәтін — adilet.zan.kz сайтында.', link_search: 'Құжат коды тексерілмеген — сілтеме adilet.zan.kz бойынша іздеуді ашады.', official_src: 'Ресми мәтін · adilet.zan.kz', summary_src: 'Қысқаша мазмұны — ақпараттық түсіндірме',
			cy_lead: 'Күмәнді SMS, сілтеме немесе «банктен» қоңырау? Хабарламаны Алашқа жіберіңіз — фишинг белгілерін тауып, не істеу керегін айтады.', cy_check: 'Хабарламаны тексеру', cy_signs: 'Алаяқтық белгілері', cy_alg: 'Алданып қалсаңыз', resources: 'Ресми ресурстар',
			help_lead: 'Мемлекеттік қызметтер, өтініштер және тегін заң көмегі — бір жерде.', about_lead: 'ALASH — құқықтық сауаттылық пен цифрлық қауіпсіздікке арналған жоба.',
			about_body: 'ALASH — Қазақстан азаматтарының құқықтық сауаттылығын арттыруға және цифрлық қауіпсіздігін нығайтуға бағытталған инновациялық жоба. ALASHLAW сайты жасанды интеллект көмекшісі арқылы заңнаманы түсіндіруге, құқықтық ақпарат іздеуге, құжаттарды талдауға және интернеттегі киберқауіптерден қорғану жолдарын ұсынуға мүмкіндік береді.',
			about_goal: 'Мақсатымыз — заңды білетін және цифрлық ортада қауіпсіз әрекет ететін саналы қоғам қалыптастыру.', about_tech: 'Технологиялар: AI/ML · Web',
			foot_p: 'Құқықтық ақпараттық платформа. Мемлекеттік орган емес. Ресми мәтін — adilet.zan.kz.',
			login: 'Кіру', register: 'Тіркелу', name: 'Аты', nick: 'Лақап аты', email: 'Email', password: 'Құпиясөз', pass_hint: 'Кемінде 8 таңба', consent: 'Дербес деректерімді (аты және email) өңдеуге келісемін.',
			forgot: 'Құпиясөзді ұмыттыңыз ба?', forgot_t: 'Құпиясөзді қалпына келтіру', forgot_p: 'Email-ді жазыңыз — қалпына келтіру сілтемесін жібереміз.', forgot_btn: 'Сілтеме жіберу', forgot_ok: 'Егер бұл email тіркелген болса, хат жіберілді. Поштаңызды тексеріңіз.',
			acc_lead: 'Сақталған заңдар, Алашпен сұхбаттар және баптаулар — барлық құрылғыда.', profile: 'Профиль', photo: 'Фото', change_photo: 'Фотоны өзгерту', remove_photo: 'Фотоны алып тастау',
			app: 'Қосымша', language: 'Тіл', theme: 'Тақырып', light: 'Ашық', dark: 'Қараңғы', auto: 'Жүйе', security: 'Қауіпсіздік', change_pw: 'Құпиясөзді өзгерту', cur_pw: 'Қазіргі құпиясөз', new_pw: 'Жаңа құпиясөз',
			mine: 'Менің', saved_laws: 'Сақталған заңдар', chats: 'Алашпен сұхбаттар', logout: 'Шығу', save_btn: 'Сақтау', done: 'Сақталды', none: 'Әзірге бос.', since: 'Тіркелген',
			acc_off: 'Аккаунт alashlaw.com сайтында қолжетімді.', err_net: 'Байланыс қатесі. Қайталап көріңіз.', login_need: 'Сақтау үшін аккаунтқа кіріңіз',
			help_items: [['landmark', 'eGov', 'Мемлекеттік қызметтер: анықтамалар, тіркеу, жәрдемақы', 'https://egov.kz/'], ['doc', 'e-Otinish', 'Мемлекеттік органдарға ресми өтініш және шағым', 'https://eotinish.kz/'], ['phone', '102 · 112', 'Полиция · Төтенше жағдай — тегін', 'tel:102'], ['book', 'Әділет', 'Заңдардың ресми мәтіндері', 'https://adilet.zan.kz/'], ['scale', 'Тегін заң көмегі', 'Мемлекет кепілдік беретін заң көмегі', 'https://www.gov.kz/'], ['cyber', 'KZ-CERT', 'Фишинг сайттар мен киберинциденттер туралы хабарлау', 'https://cert.gov.kz/']],
			help_how: 'Мемлекеттік органға қалай жүгінуге болады', help_steps: ['Мәселені нақты сипаттаңыз: не болды, қашан, кім.', 'Қай орган жауапты екенін анықтаңыз (әкімдік, полиция, инспекция, сот).', 'eotinish.kz арқылы немесе ХҚКО-да өтініш беріңіз — жауап берудің заңды мерзімі бар.', 'Жауап қанағаттандырмаса — жоғары тұрған органға немесе сотқа шағымданыңыз.', 'Жағдайыңызды Алашқа жазыңыз — ол өтініш жобасын дайындап береді.']
		},
		ru: {
			tab_laws: 'Законы', tab_acc: 'Аккаунт', home: 'Главная', laws: 'Законы', blog: 'Блог', cyber: 'Цифровая безопасность', help: 'Помощь гражданам', about: 'О проекте', account: 'Аккаунт', settings: 'Настройки', menu: 'Меню',
			intro_t: 'Я — Алаш', intro_p: 'Ваш AI‑помощник. Задайте любой вопрос о законе, правах или цифровой безопасности.',
			hero_t: 'Законы Казахстана — понятным языком', hero_p: 'Найдите закон, статью и её простое объяснение. А свою ситуацию опишите Алашу внизу.',
			search_ph: 'Алименты, ст. 188, отпуск…', acts: 'нормативных актов', arts: 'ключевых статей', branches_n: 'отраслей права',
			sec_branches: 'Отрасли права', sec_popular: 'Часто ищут', sec_blog: 'Блог', sec_cyber: 'Цифровая безопасность', sec_help: 'Помощь гражданам', sec_about: 'О проекте', all: 'Все', more: 'Подробнее',
			t_all: 'Все', t_constitution: 'Конституция', t_code: 'Кодексы', t_constitutional_law: 'Конституционные законы', t_law: 'Законы', branches: 'Отрасли права', types: 'Виды актов',
			art: 'ст.', n_arts: 'ст.', arts_found: 'Статьи', acts_found: 'Нормативные акты', empty: 'Ничего не найдено. Попробуйте спросить Алаша.',
			laws_p: 'Конституция, кодексы и законы. Ищите по названию, словам или номеру статьи.',
			official_kz: 'Официальный текст · каз', official_ru: 'Официальный текст · рус', find_adilet: 'Найти на adilet.zan.kz', ask: 'Спросить Алаша', save: 'Сохранить', saved: 'Сохранено',
			key_arts: 'Ключевые статьи', full_text: 'Полный текст', in_law_ph: 'Поиск в этом законе…', no_arts: 'Статьи этого акта ещё не загружены. Официальный текст — на adilet.zan.kz.', link_search: 'Код документа не проверен — ссылка откроет поиск на adilet.zan.kz.', official_src: 'Официальный текст · adilet.zan.kz', summary_src: 'Краткое изложение — информационное пояснение',
			cy_lead: 'Подозрительное SMS, ссылка или звонок «из банка»? Отправьте сообщение Алашу — он найдёт признаки фишинга и подскажет, что делать.', cy_check: 'Проверить сообщение', cy_signs: 'Признаки мошенничества', cy_alg: 'Если вас обманули', resources: 'Официальные ресурсы',
			help_lead: 'Госуслуги, обращения и бесплатная юридическая помощь — в одном месте.', about_lead: 'ALASH — проект о правовой грамотности и цифровой безопасности.',
			about_body: 'ALASH — инновационный проект, направленный на повышение правовой грамотности граждан Казахстана и укрепление их цифровой безопасности. Сайт ALASHLAW с помощью ИИ‑помощника объясняет законы, помогает искать правовую информацию, анализировать документы и защищаться от киберугроз в интернете.',
			about_goal: 'Наша цель — сформировать осознанное общество, которое знает закон и безопасно действует в цифровой среде.', about_tech: 'Технологии: AI/ML · Web',
			foot_p: 'Правовая информационная платформа. Не является государственным органом. Официальный текст — adilet.zan.kz.',
			login: 'Вход', register: 'Регистрация', name: 'Имя', nick: 'Никнейм', email: 'Email', password: 'Пароль', pass_hint: 'Не менее 8 символов', consent: 'Согласен(на) на обработку персональных данных (имя и email).',
			forgot: 'Забыли пароль?', forgot_t: 'Восстановление пароля', forgot_p: 'Укажите email — пришлём ссылку для восстановления.', forgot_btn: 'Отправить ссылку', forgot_ok: 'Если этот email зарегистрирован, письмо отправлено. Проверьте почту.',
			acc_lead: 'Сохранённые законы, диалоги с Алашем и настройки — на всех устройствах.', profile: 'Профиль', photo: 'Фото', change_photo: 'Сменить фото', remove_photo: 'Удалить фото',
			app: 'Приложение', language: 'Язык', theme: 'Оформление', light: 'Светлое', dark: 'Тёмное', auto: 'Системное', security: 'Безопасность', change_pw: 'Сменить пароль', cur_pw: 'Текущий пароль', new_pw: 'Новый пароль',
			mine: 'Моё', saved_laws: 'Сохранённые законы', chats: 'Диалоги с Алашем', logout: 'Выйти', save_btn: 'Сохранить', done: 'Сохранено', none: 'Пока пусто.', since: 'С нами с',
			acc_off: 'Аккаунт доступен на сайте alashlaw.com.', err_net: 'Ошибка связи. Попробуйте ещё раз.', login_need: 'Войдите, чтобы сохранять',
			help_items: [['landmark', 'eGov', 'Госуслуги: справки, регистрация, пособия', 'https://egov.kz/'], ['doc', 'e-Otinish', 'Официальные обращения и жалобы в госорганы', 'https://eotinish.kz/'], ['phone', '102 · 112', 'Полиция · Экстренные службы — бесплатно', 'tel:102'], ['book', 'Әділет', 'Официальные тексты законов', 'https://adilet.zan.kz/'], ['scale', 'Бесплатная юрпомощь', 'Гарантированная государством юридическая помощь', 'https://www.gov.kz/'], ['cyber', 'KZ-CERT', 'Сообщить о фишинговом сайте или киберинциденте', 'https://cert.gov.kz/']],
			help_how: 'Как обратиться в госорган', help_steps: ['Опишите проблему конкретно: что случилось, когда, кто.', 'Определите ответственный орган (акимат, полиция, инспекция, суд).', 'Подайте обращение через eotinish.kz или в ЦОН — у ответа есть законный срок.', 'Не устраивает ответ — обжалуйте в вышестоящий орган или в суд.', 'Опишите ситуацию Алашу — он подготовит проект обращения.']
		}
	};
	var lang = ls('al_lang') || (/^ru/i.test(navigator.language || '') ? 'ru' : 'kz');
	function t(k) { return T[lang][k] != null ? T[lang][k] : T.kz[k]; }
	function L(o, k) { if (!o) return ''; var a = (k ? k + '_' : '') + lang, b = (k ? k + '_' : '') + (lang === 'kz' ? 'ru' : 'kz'); return o[a] || o[b] || ''; }
	function staticI18n() { root.lang = lang === 'ru' ? 'ru' : 'kk'; $$('[data-i]').forEach(function (el) { el.textContent = t(el.getAttribute('data-i')); }); $$('[data-ph]').forEach(function (el) { el.setAttribute('placeholder', t(el.getAttribute('data-ph'))); if (el._vf) el._vf.render(); }); }

	/* ============================================================ тема (по умолчанию — светлая) */
	function themePref() { return ls('al_theme') || 'light'; }
	function applyTheme(p) {
		p = p || themePref();
		var dark = p === 'dark' || (p === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
		root.setAttribute('data-theme', dark ? 'dark' : 'light');
		var m = $('meta[name="theme-color"]'); if (m) m.setAttribute('content', dark ? '#05070D' : '#EEF1F6');
	}
	matchMedia('(prefers-color-scheme: dark)').addEventListener && matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () { if (themePref() === 'auto') applyTheme('auto'); });

	/* ============================================================ данные */
	var DB = { laws: [], branches: [], news: [] }, CY = null, BLOG = null, byId = {}, brById = {};
	function load(p) { return fetch(/^https?:|^\//.test(p) ? p : BASE + p, { cache: 'no-cache', credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); }
	function adilet(law, l) { l = l || lang; return law.doc ? 'https://adilet.zan.kz/' + (l === 'ru' ? 'rus' : 'kaz') + '/docs/' + law.doc : 'https://www.google.com/search?q=' + encodeURIComponent('site:adilet.zan.kz ' + (l === 'ru' ? law.ru : law.kz)); }
	function loadBlog() { if (BLOG) return Promise.resolve(BLOG); return load(CFG.blogUrl || 'data/blog.json').then(function (j) { BLOG = (j.posts || j).map(function (p, i) { p.slug = p.slug || ('p' + i); return p; }); return BLOG; }).catch(function () { BLOG = []; return BLOG; }); }

	/* ============================================================ поиск */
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
		laws.sort(function (a, b) { return b.s - a.s; }); arts.sort(function (a, b) { return b.s - a.s; });
		if (arts.length) { var top = arts[0].s; arts = arts.filter(function (x) { return x.s >= top * 0.45; }); }
		return { laws: laws.map(function (x) { return x.law; }), arts: arts };
	}
	function hl(text, q) { var s = esc(text); terms(q || '').filter(function (w) { return w.length > 2 && !/^\d/.test(w); }).forEach(function (w) { s = s.replace(new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '[а-яёәіңғүұқөһa-z]*)', 'gi'), '<mark>$1</mark>'); }); return s; }
	function artLabel(n) { return lang === 'ru' ? 'ст. ' + n : n + '-бап'; }
	var TYPE_IC = { constitution: 'landmark', code: 'book', constitutional_law: 'flag', law: 'doc' };
	function lawIcon(l) { var b = brById[l.branches[0]]; return l.type === 'constitution' ? 'landmark' : (b ? b.icon : TYPE_IC[l.type]); }

	/* ============================================================ разметка‑помощники */
	function row(href, title, sub, o) { o = o || {}; return '<a class="row press' + (o.ic ? ' has-ic' : '') + '" href="' + href + '"' + (o.ext ? ' target="_blank" rel="noopener"' : '') + '>' + (o.ic ? '<span class="row__ic' + (o.solid ? ' row__ic--solid' : '') + '">' + ic(o.ic) + '</span>' : '') + (o.num != null ? '<span class="num">' + esc(o.num) + '<small>' + esc(t('art')) + '</small></span>' : '') + '<span class="row__main"><span class="row__t">' + (o.raw ? title : esc(title)) + '</span>' + (sub ? '<span class="row__s">' + (o.raw ? sub : esc(sub)) + '</span>' : '') + '</span>' + (o.v ? '<span class="row__v">' + esc(o.v) + '</span>' : '') + '<span class="row__chev">' + ic(o.ext ? 'ext' : 'chev', { anim: false }) + '</span></a>'; }
	function lawRow(l, q) { return row('#/zan/' + l.id, hl(L(l), q), '<b style="color:rgb(var(--tint));font-weight:600">' + esc(t('t_' + l.type)) + '</b> · ' + hl(L(l, 'sum'), q), { ic: lawIcon(l), raw: true, v: l.articles.length ? l.articles.length + ' ' + t('n_arts') : '' }); }
	function artRow(l, a, q) { return row('#/zan/' + l.id + '/' + a.n, hl(L(a), q), esc(L(l)), { num: a.n, raw: true }); }
	function secHead(icn, title, href) { return '<div class="sec__h"><span class="sec__ic">' + ic(icn) + '</span><h2>' + esc(title) + '</h2>' + (href ? '<a class="sec__more" href="' + href + '">' + esc(t('all')) + ic('chev', { anim: false }) + '</a>' : '') + '</div>'; }
	function md(src) {
		var lines = esc(src).split(/\r?\n/), out = [], list = null, para = [];
		function inl(s) { return s.replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>').replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>'); }
		function fp() { if (para.length) { out.push('<p>' + inl(para.join('<br>')) + '</p>'); para = []; } }
		function fl() { if (list) { out.push('<' + list.t + '>' + list.i.map(function (x) { return '<li>' + inl(x) + '</li>'; }).join('') + '</' + list.t + '>'); list = null; } }
		lines.forEach(function (ln) { var m; if (/^\s*$/.test(ln)) { fp(); fl(); return; } if ((m = /^#{1,4}\s+(.*)$/.exec(ln))) { fp(); fl(); out.push('<h3>' + inl(m[1]) + '</h3>'); return; } if ((m = /^\s*[-•]\s+(.*)$/.exec(ln))) { fp(); if (!list || list.t !== 'ul') { fl(); list = { t: 'ul', i: [] }; } list.i.push(m[1]); return; } if ((m = /^\s*\d+[.)]\s+(.*)$/.exec(ln))) { fp(); if (!list || list.t !== 'ol') { fl(); list = { t: 'ol', i: [] }; } list.i.push(m[1]); return; } fl(); para.push(ln); });
		fp(); fl(); return out.join('');
	}
	var TAG = { project: ['t-about', 'star'], cyber: ['t-cyber', 'cyber'], labour: ['t-laws', 'briefcase'], tax: ['t-blog', 'coins'], family: ['t-help', 'family'] };
	function postTag(p) { return TAG[p.tag] || ['t-blog', 'news']; }
	function postCard(p) { var tg = postTag(p); return '<a class="post press ' + tg[0] + '" href="#/blog/' + esc(p.slug) + '"><span class="post__cover">' + (p.cover ? '<img src="' + esc(p.cover) + '" alt="" loading="lazy">' : ic(tg[1])) + '</span><span class="post__body"><span class="post__meta">' + esc(fmtDate(p.date)) + '</span><span class="post__t">' + esc(L(p, 'title')) + '</span><span class="post__x">' + esc(L(p, 'excerpt')) + '</span></span></a>'; }
	function fmtDate(d) { if (!d) return ''; var p = d.split('-'); return p[2] + '.' + p[1] + '.' + p[0]; }
	function seg(items, cur, attr) { return '<div class="seg" role="tablist">' + items.map(function (x) { return '<button type="button" ' + attr + '="' + x[0] + '" class="' + (x[0] === cur ? 'is-on' : '') + '">' + esc(x[1]) + '</button>'; }).join('') + '<i class="seg__thumb"></i></div>'; }
	function segThumb(box, instant) { $$('.seg', box).forEach(function (s) { var on = $('.is-on', s), th = $('.seg__thumb', s); if (!on || !th) return; if (instant) th.style.transition = 'none'; th.style.width = on.offsetWidth + 'px'; th.style.transform = 'translateX(' + (on.offsetLeft - 3) + 'px)'; if (instant) { void th.offsetWidth; th.style.transition = ''; } }); }
	function foot() { return '<footer class="foot"><span class="al-word">ALASH<span>LAW</span></span><p class="fine" style="margin-top:8px">' + esc(t('foot_p')) + '</p><div class="foot__links"><a href="https://adilet.zan.kz/" target="_blank" rel="noopener">adilet.zan.kz</a><a href="https://egov.kz/" target="_blank" rel="noopener">egov.kz</a><a href="https://eotinish.kz/" target="_blank" rel="noopener">eotinish.kz</a><a href="https://cert.gov.kz/" target="_blank" rel="noopener">cert.gov.kz</a><a href="#/about">' + esc(t('about')) + '</a></div><p class="fine" style="margin-top:12px">© ALASHLAW · alashlaw.com</p></footer>'; }

	/* ============================================================ страницы */
	var P = {};
	P.home = function () {
		var nArts = DB.laws.reduce(function (s, l) { return s + l.articles.length; }, 0);
		var pop = [['family', '139'], ['labour', '56'], ['criminal', '190'], ['civil-general', '178'], ['labour', '88'], ['constitution', '16']].map(function (x) { var l = byId[x[0]], a = l && l.articles.filter(function (y) { return y.n === x[1]; })[0]; return a ? artRow(l, a, '') : ''; }).join('');
		var signs = CY ? (L(CY.topics[0], 'signs') || []).slice(0, 3) : [];
		return '<div class="wrap page">' +
			'<section class="hero"><span class="hero__deco">' + ic('scale') + '</span><p class="kicker">KNOW YOUR RIGHTS. PROTECT YOUR FUTURE.</p><h1 class="lt">' + esc(t('hero_t')) + '</h1><p class="lead">' + esc(t('hero_p')) + '</p>' +
			'<form class="al-field" id="hero-form" role="search"><span class="al-field__ic">' + ic('search', { anim: false }) + '</span><input type="search" id="hero-q" autocomplete="off" placeholder="' + esc(t('search_ph')) + '" enterkeyhint="search"></form>' +
			'<p class="hero__stats"><span><b>' + DB.laws.length + '</b> ' + esc(t('acts')) + '</span><span><b>' + nArts + '</b> ' + esc(t('arts')) + '</span><span><b>' + DB.branches.length + '</b> ' + esc(t('branches_n')) + '</span></p></section>' +
			'<section class="sec t-laws">' + secHead('scale', t('sec_branches'), '#/zan') + '<div class="tiles">' + DB.branches.map(function (b) { var c = DB.laws.filter(function (l) { return l.branches.indexOf(b.id) > -1; }).length; return '<a class="tile press" href="#/zan/b/' + b.id + '"><span class="tile__ic">' + ic(b.icon) + '</span><b>' + esc(L(b)) + '</b><small>' + c + ' ' + esc(t('acts')) + '</small></a>'; }).join('') + '</div></section>' +
			'<section class="sec t-laws">' + secHead('bookmark', t('sec_popular')) + '<div class="list">' + pop + '</div></section>' +
			'<section class="sec t-blog">' + secHead('news', t('sec_blog'), '#/blog') + '<div class="posts" id="home-posts"></div></section>' +
			'<section class="sec t-cyber"><div class="band"><span class="band__deco">' + ic('cyber') + '</span><p class="kicker">ALASH · CYBER</p><h2 class="lt" style="font-size:clamp(24px,4vw,32px);margin-top:8px">' + esc(t('sec_cyber')) + '</h2><p class="lead">' + esc(t('cy_lead')) + '</p><ul class="signs">' + signs.map(function (s) { return '<li>' + ic('alert', { anim: false }) + '<span>' + esc(s) + '</span></li>'; }).join('') + '</ul><div class="actions"><button type="button" class="btn" data-ai="cyber" data-ai-only>' + ic('cyber', { anim: false }) + esc(t('cy_check')) + '</button><a class="btn btn--glass" href="#/cyber">' + esc(t('more')) + '</a></div></div></section>' +
			'<section class="sec t-help">' + secHead('help', t('sec_help'), '#/help') + '<div class="list">' + t('help_items').slice(0, 4).map(function (h) { return row(h[3], h[1], h[2], { ic: h[0], ext: /^http/.test(h[3]) }); }).join('') + '</div></section>' +
			(DB.news && DB.news.length ? '<section class="sec t-about">' + secHead('flag', lang === 'ru' ? 'Изменения в законодательстве' : 'Заңнамадағы өзгерістер') + '<div class="list">' + DB.news.map(function (n) { return row(n.law && byId[n.law] ? '#/zan/' + n.law : '#/zan', L(n), fmtDate(n.date), { ic: 'flag' }); }).join('') + '</div></section>' : '') +
			'<section class="sec t-about"><div class="band"><span class="band__deco">' + ic('star') + '</span><p class="kicker">ALASH</p><h2 class="lt" style="font-size:clamp(24px,4vw,32px);margin-top:8px">' + esc(t('sec_about')) + '</h2><p class="lead">' + esc(t('about_goal')) + '</p><div class="actions"><a class="btn btn--glass" href="#/about">' + esc(t('more')) + '</a></div></div></section>' +
			foot() + '</div>';
	};
	P.home.after = function () {
		var f = $('#hero-form'), q = $('#hero-q');
		bindField(q, { onEnter: goSearch, enter: lang === 'ru' ? 'Найти' : 'Іздеу' });
		f.addEventListener('submit', function (e) { e.preventDefault(); goSearch(); });
		function goSearch() { var v = q.value.trim(); if (KB) KB.hide(); go('#/zan' + (v ? '?q=' + encodeURIComponent(v) : '')); }
		loadBlog().then(function (b) { var h = $('#home-posts'); if (h) h.innerHTML = b.slice(0, 3).map(postCard).join(''); });
	};

	/* --- законы --- */
	var F = { q: '', b: '', ty: '' };
	P.zan = function (p, q) {
		if (q.q != null) F.q = q.q; if (q.b != null) F.b = q.b; if (q.ty != null) F.ty = q.ty;
		return '<div class="wrap page t-laws"><h1 class="lt">' + esc(t('laws')) + '</h1><p class="lead">' + esc(t('laws_p')) + '</p>' +
			'<div class="toolbar"><form class="al-field" id="zan-form" role="search"><span class="al-field__ic">' + ic('search', { anim: false }) + '</span><input type="search" id="zan-q" autocomplete="off" placeholder="' + esc(t('search_ph')) + '" value="' + esc(F.q) + '"></form>' +
			'<div style="margin-top:10px">' + seg([['', t('t_all')], ['constitution', t('t_constitution')], ['code', t('t_code')], ['law', t('t_law')]], F.ty, 'data-ty') + '</div>' +
			'<div class="chips" id="zan-br">' + [{ id: '', kz: t('all'), ru: t('all'), icon: 'scale' }].concat(DB.branches).map(function (b) { return '<button type="button" class="chip' + (F.b === b.id ? ' is-on' : '') + '" data-b="' + b.id + '">' + ic(b.icon, { anim: false }) + esc(L(b)) + '</button>'; }).join('') + '</div></div>' +
			'<div class="results" id="zan-res">' + zanResults() + '</div>' + foot() + '</div>';
	};
	function zanResults() {
		var ty = F.ty === 'law' ? '' : F.ty, r = search(F.q, { branch: F.b, type: ty });
		var laws = F.ty === 'law' ? r.laws.filter(function (l) { return l.type === 'law' || l.type === 'constitutional_law'; }) : r.laws;
		var h = '';
		if (F.q && r.arts.length) h += '<p class="sub">' + esc(t('arts_found')) + '</p><div class="list">' + r.arts.slice(0, 8).map(function (x) { return artRow(x.law, x.a, F.q); }).join('') + '</div>';
		if (laws.length) h += (F.q && r.arts.length ? '<p class="sub">' + esc(t('acts_found')) + '</p>' : '') + '<div class="list">' + laws.map(function (l) { return lawRow(l, F.q); }).join('') + '</div>';
		return h || '<p class="empty">' + esc(t('empty')) + '</p>';
	}
	/* Плавное обновление списка: без прыжков — высота держится, содержимое сменяется через короткое затухание */
	function swapResults() {
		var box = $('#zan-res'); if (!box) return;
		box.style.minHeight = box.offsetHeight + 'px'; box.classList.add('is-swap');
		clearTimeout(swapResults.t);
		swapResults.t = setTimeout(function () { box.innerHTML = zanResults(); ALI.fill(box); box.classList.remove('is-swap'); requestAnimationFrame(function () { box.style.minHeight = ''; }); }, 140);
		var hash = '#/zan' + qs({ q: F.q, b: F.b, ty: F.ty }); if (location.hash !== hash) history.replaceState(null, '', hash);
	}
	function qs(o) { var a = []; for (var k in o) if (o[k]) a.push(k + '=' + encodeURIComponent(o[k])); return a.length ? '?' + a.join('&') : ''; }
	P.zan.after = function () {
		var q = $('#zan-q'), tq = 0;
		bindField(q, { onEnter: function () { KB.hide(); } });
		q.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(function () { F.q = q.value.trim(); swapResults(); }, 160); });
		$('#zan-form').addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); });
		main.querySelector('.seg').addEventListener('click', function (e) { var b = e.target.closest('[data-ty]'); if (!b) return; $$('[data-ty]').forEach(function (x) { x.classList.toggle('is-on', x === b); }); segThumb(main); F.ty = b.getAttribute('data-ty'); swapResults(); });
		$('#zan-br').addEventListener('click', function (e) { var b = e.target.closest('[data-b]'); if (!b) return; $$('#zan-br .chip').forEach(function (x) { x.classList.toggle('is-on', x === b); }); F.b = b.getAttribute('data-b'); b.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' }); swapResults(); });
		segThumb(main, true);
	};

	/* --- отрасль --- */
	P.branch = function (p) {
		var b = brById[p[2]]; if (!b) return P.zan(p, {});
		var list = DB.laws.filter(function (l) { return l.branches.indexOf(b.id) > -1; });
		return '<div class="wrap page t-laws"><div class="sec__h" style="padding:0;margin-top:8px"><span class="sec__ic" style="width:52px;height:52px;border-radius:16px">' + ic(b.icon, { size: 28 }) + '</span></div><h1 class="lt" style="margin-top:12px">' + esc(L(b)) + '</h1><p class="lead">' + list.length + ' ' + esc(t('acts')) + '</p>' +
			'<div class="list" style="margin-top:20px">' + list.map(function (l) { return lawRow(l, ''); }).join('') + '</div>' + foot() + '</div>';
	};
	P.types = function (p) {
		var ty = p[2], list = DB.laws.filter(function (l) { return ty === 'law' ? l.type === 'law' : l.type === ty; });
		return '<div class="wrap page t-laws"><h1 class="lt">' + esc(t('t_' + ty)) + '</h1><p class="lead">' + list.length + ' ' + esc(t('acts')) + '</p><div class="list" style="margin-top:20px">' + list.map(function (l) { return lawRow(l, ''); }).join('') + '</div>' + foot() + '</div>';
	};

	/* --- закон: своя страница, полный текст (если загружен с adilet) или ключевые статьи --- */
	P.law = function (p) {
		var law = byId[p[1]]; if (!law) return P.zan(p, {});
		var off = law.articles.some(function (a) { return a.official; }), saved = ACC.user && (ACC.data.saved || []).indexOf(law.id) > -1;
		return '<div class="wrap wrap--narrow page t-laws"><section class="g g--tint law-head"><span class="badge">' + ic(lawIcon(law), { anim: false, size: 14 }) + esc(t('t_' + law.type)) + ' · ' + law.year + '</span><h1 class="lt">' + esc(L(law)) + '</h1><p class="lead">' + esc(L(law, 'sum')) + '</p>' +
			(L(law, 'note') ? '<p class="note">' + ic('alert', { anim: false }) + '<span>' + esc(L(law, 'note')) + '</span></p>' : '') +
			'<div class="actions"><button type="button" class="btn btn--sm" data-ask data-ai-only>' + ic('chat', { anim: false }) + esc(t('ask')) + '</button><a class="btn btn--sm btn--glass" href="' + esc(adilet(law, lang)) + '" target="_blank" rel="noopener">' + ic('ext', { anim: false }) + esc(law.doc ? t('official_' + lang) : t('find_adilet')) + '</a><button type="button" class="btn btn--sm btn--glass" data-save>' + ic(saved ? 'bookmarkf' : 'bookmark', { anim: false }) + esc(saved ? t('saved') : t('save')) + '</button></div>' +
			(law.doc ? '' : '<p class="fine" style="margin-top:12px">' + esc(t('link_search')) + '</p>') + '</section>' +
			(law.articles.length ? '<p class="sub">' + esc(off ? t('full_text') : t('key_arts')) + ' · ' + law.articles.length + '</p>' +
				(law.articles.length > 6 ? '<form class="al-field" id="in-law" style="margin-bottom:12px"><span class="al-field__ic">' + ic('search', { anim: false }) + '</span><input type="search" id="in-law-q" autocomplete="off" placeholder="' + esc(t('in_law_ph')) + '"></form><nav class="toc">' + law.articles.slice(0, 60).map(function (a) { return '<a href="#/zan/' + law.id + '/' + esc(a.n) + '">' + esc(a.n) + '</a>'; }).join('') + '</nav>' : '') +
				'<div class="list" id="arts">' + arts(law, p[2]) + '</div><p class="fine" style="margin:10px 4px">' + esc(off ? t('official_src') : t('summary_src')) + '</p>'
				: '<p class="note" style="background:rgba(var(--tint),.08)">' + ic('info', { anim: false }) + '<span>' + esc(t('no_arts')) + '</span></p>') + foot() + '</div>';
	};
	function arts(law, open, q) {
		var list = law.articles.filter(function (a) { if (!q) return true; var n = artNum(q) || (/^\d+$/.test(q.trim()) ? q.trim() : null); return n ? a.n === n || a.n.indexOf(n) === 0 : hay(a).indexOf(norm(q)) > -1; });
		return list.map(function (a) { var o = open === a.n; return '<div class="art' + (o ? ' is-open is-hl' : '') + '" id="art-' + esc(a.n) + '"><button type="button" class="art__h press" data-art="' + esc(a.n) + '"><span class="num">' + esc(a.n) + '<small>' + esc(t('art')) + '</small></span><b>' + hl(L(a), q) + '</b><span class="art__chev">' + ic('chev', { anim: false }) + '</span></button><div class="art__body"><div><p class="art__text">' + hl(L(a, 'sum'), q) + '</p><div class="actions art__act"><button type="button" class="btn btn--sm" data-ask-art="' + esc(a.n) + '" data-ai-only>' + esc(t('ask')) + '</button></div></div></div></div>'; }).join('') || '<p class="empty">' + esc(t('empty')) + '</p>';
	}
	P.law.after = function (p) {
		var law = byId[p[1]]; if (!law) return;
		main.onclick = function (e) {
			var h = e.target.closest('[data-art]'); if (h) { var a = h.parentNode; a.classList.toggle('is-open'); return; }
			if (e.target.closest('[data-save]')) { toggleSave(law.id); return; }
			var b = e.target.closest('[data-ask],[data-ask-art]'); if (!b) return;
			var art = b.hasAttribute('data-ask-art') ? law.articles.filter(function (x) { return x.n === b.getAttribute('data-ask-art'); })[0] : null;
			openAI('law', art ? (lang === 'ru' ? 'Объясните простым языком ' + artLabel(art.n) + ' «' + L(art) + '» (' + L(law) + '): когда применяется и что делать гражданину?' : L(law) + ', ' + artLabel(art.n) + ' «' + L(art) + '» — қарапайым тілмен түсіндіріңіз: қашан қолданылады және азаматқа не істеу керек?')
				: (lang === 'ru' ? 'Кратко: что регулирует «' + L(law) + '» и какие главные права и обязанности граждан там закреплены?' : 'Қысқаша: «' + L(law) + '» нені реттейді және азаматтардың негізгі құқықтары мен міндеттері қандай?'));
		};
		var iq = $('#in-law-q');
		if (iq) { bindField(iq, { onEnter: function () { KB.hide(); } }); var tt = 0; iq.addEventListener('input', function () { clearTimeout(tt); tt = setTimeout(function () { var box = $('#arts'); box.style.minHeight = box.offsetHeight + 'px'; box.innerHTML = arts(law, null, iq.value.trim()); ALI.fill(box); requestAnimationFrame(function () { box.style.minHeight = ''; }); }, 160); }); $('#in-law').addEventListener('submit', function (e) { e.preventDefault(); }); }
		if (p[2]) setTimeout(function () { var el = document.getElementById('art-' + p[2]); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 120);
	};

	/* --- блог --- */
	P.blog = function () { return '<div class="wrap page t-blog"><h1 class="lt">' + esc(t('blog')) + '</h1><div class="posts posts--grid" id="blog-list" style="margin-top:20px"></div>' + foot() + '</div>'; };
	P.blog.after = function () { loadBlog().then(function (b) { var el = $('#blog-list'); if (el) { el.innerHTML = b.map(postCard).join('') || '<p class="empty">' + esc(t('none')) + '</p>'; ALI.fill(el); } }); };
	P.post = function (p) { return '<div class="wrap wrap--narrow page" id="post-box"></div>'; };
	P.post.after = function (p) {
		loadBlog().then(function (b) {
			var post = b.filter(function (x) { return x.slug === p[1]; })[0], box = $('#post-box'); if (!box) return;
			if (!post) { box.innerHTML = '<p class="empty">' + esc(t('none')) + '</p>'; return; }
			var full = post.body_kz || post.body_ru ? Promise.resolve(post) : load(CFG.blogUrl ? CFG.blogUrl + '/' + post.slug : 'data/blog.json').catch(function () { return post; });
			full.then(function (fp) { var tg = postTag(fp); box.className += ' ' + tg[0]; box.innerHTML = '<article class="article"><div class="post__cover">' + (fp.cover ? '<img src="' + esc(fp.cover) + '" alt="">' : ic(tg[1])) + '</div><p class="kicker" style="margin-top:20px">' + esc(fmtDate(fp.date)) + '</p><h1 class="lt" style="margin-top:8px">' + esc(L(fp, 'title')) + '</h1><div class="prose">' + md(L(fp, 'body')) + '</div><div class="actions"><button type="button" class="btn" data-ai="law" data-ai-only>' + ic('chat', { anim: false }) + esc(t('ask')) + '</button></div></article>' + foot(); setCrumbs([[t('home'), '#/'], [t('blog'), '#/blog'], [L(fp, 'title')]]); });
		});
	};

	/* --- кибер, помощь, о проекте --- */
	P.cyber = function () {
		var c = CY || { topics: [], resources: [] };
		return '<div class="wrap wrap--narrow page t-cyber"><p class="kicker">ALASH · CYBER</p><h1 class="lt" style="margin-top:8px">' + esc(t('cyber')) + '</h1><p class="lead">' + esc(t('cy_lead')) + '</p><div class="actions"><button type="button" class="btn" data-ai="cyber" data-ai-only>' + ic('cyber', { anim: false }) + esc(t('cy_check')) + '</button></div>' +
			c.topics.map(function (tp) { return '<p class="sub">' + esc(L(tp)) + '</p><div class="g card-pad"><ul class="signs" style="margin:0">' + (L(tp, 'signs') || []).map(function (s) { return '<li>' + ic('alert', { anim: false }) + '<span>' + esc(s) + '</span></li>'; }).join('') + '</ul></div>'; }).join('') +
			'<p class="sub">' + esc(t('cy_alg')) + '</p><ol class="list steps">' + (L(c, 'algorithm') || []).map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ol>' +
			'<p class="sub">' + esc(t('resources')) + '</p><div class="list">' + c.resources.map(function (r) { return row(r.url, r.title, r.url.replace(/^https?:\/\//, ''), { ic: 'globe', ext: true }); }).join('') + '</div>' + foot() + '</div>';
	};
	P.help = function () {
		return '<div class="wrap wrap--narrow page t-help"><h1 class="lt">' + esc(t('help')) + '</h1><p class="lead">' + esc(t('help_lead')) + '</p><div class="list" style="margin-top:20px">' + t('help_items').map(function (h) { return row(h[3], h[1], h[2], { ic: h[0], ext: /^http/.test(h[3]) }); }).join('') + '</div>' +
			'<p class="sub">' + esc(t('help_how')) + '</p><ol class="list steps">' + t('help_steps').map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ol><div class="actions"><button type="button" class="btn" data-ai="law" data-ai-only>' + ic('chat', { anim: false }) + esc(t('ask')) + '</button></div>' + foot() + '</div>';
	};
	P.about = function () {
		return '<div class="wrap wrap--narrow page t-about"><p class="kicker">ALASH</p><h1 class="lt" style="margin-top:8px">' + esc(t('about')) + '</h1><p class="lead">' + esc(t('about_lead')) + '</p><div class="g card-pad" style="margin-top:20px"><p>' + esc(t('about_body')) + '</p><p style="margin-top:12px;font-weight:600">' + esc(t('about_goal')) + '</p><p class="fine" style="margin-top:12px">' + esc(t('about_tech')) + '</p></div>' +
			'<p class="kicker" style="margin-top:28px;text-align:center">KNOW YOUR RIGHTS. PROTECT YOUR FUTURE.</p>' + foot() + '</div>';
	};

	/* ============================================================ аккаунт и настройки (как в iPhone) */
	var ACC = { on: null, user: null, nonce: CFG.nonce || '', data: { saved: [] } }, accTab = 'login';
	function refreshNonce() { if (!CFG.ajax) return Promise.reject(); return fetch(CFG.ajax + '?action=alashlaw_nonce', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) { ACC.nonce = j.nonce; return j; }); }
	function api(path, body, method, retried) {
		var h = { 'Content-Type': 'application/json' }; if (ACC.nonce) h['X-WP-Nonce'] = ACC.nonce;
		return fetch(API + (API.indexOf('?') > -1 ? path.replace('?', '&') : path), { method: method || (body ? 'POST' : 'GET'), headers: h, credentials: 'include', body: body ? JSON.stringify(body) : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
				if (r.status === 403 && j.code === 'rest_cookie_invalid_nonce' && !retried) return refreshNonce().then(function () { return api(path, body, method, true); });
				if (!r.ok) { var e = new Error(j.message || r.status); e.status = r.status; throw e; } return j; }); });
	}
	function setUser(j) {
		ACC.user = j && j.user || null; if (j && j.nonce) ACC.nonce = j.nonce; ACC.data = (j && j.data) || { saved: [] };
		if (ACC.user && ACC.user.theme && ACC.user.theme !== themePref()) { ls('al_theme', ACC.user.theme); applyTheme(); }
		if (ACC.user && ACC.user.lang && ACC.user.lang !== lang) setLang(ACC.user.lang, true);
		dockAva(); fire('account', ACC);
	}
	function dockAva() { var el = $('#al-dock-ava'); if (!el) return; el.innerHTML = ACC.user && ACC.user.avatar ? '<img src="' + esc(ACC.user.avatar) + '" alt="">' : ic('user'); }
	function avaHTML(u, cam) { return '<span class="ava-wrap"><span class="ava">' + (u.avatar ? '<img src="' + esc(u.avatar) + '" alt="">' : esc((u.name || '?').charAt(0).toUpperCase())) + '</span>' + (cam ? '<span class="ava__cam">' + ic('camera', { anim: false }) + '</span>' : '') + '</span>'; }
	function toggleSave(id) {
		if (!ACC.user) { toast(t('login_need')); go('#/kabinet'); return; }
		var s = ACC.data.saved || [], i = s.indexOf(id); if (i > -1) s.splice(i, 1); else s.unshift(id);
		ACC.data.saved = s.slice(0, 200); api('account/data', { saved: ACC.data.saved }).catch(function () {});
		toast(i > -1 ? '—' : t('saved')); render(true);
	}
	function settingsGroups(u) {
		var tp = themePref();
		return '<p class="sub">' + esc(t('app')) + '</p><div class="list">' +
			'<div class="row has-ic row--seg"><span class="row__ic row__ic--solid" style="--tint:0,122,255">' + ic('globe', { anim: false }) + '</span><span class="row__main"><span class="row__t">' + esc(t('language')) + '</span></span>' + seg([['kz', 'Қазақша'], ['ru', 'Русский']], lang, 'data-lang') + '</div>' +
			'<div class="row has-ic row--seg"><span class="row__ic row__ic--solid" style="--tint:88,86,214">' + ic('moon', { anim: false }) + '</span><span class="row__main"><span class="row__t">' + esc(t('theme')) + '</span></span>' + seg([['light', t('light')], ['dark', t('dark')], ['auto', t('auto')]], tp, 'data-theme-set') + '</div></div>';
	}
	P.kabinet = function (p) {
		var sub = p[1];
		if (ACC.on === false) return '<div class="wrap wrap--narrow page t-acc"><h1 class="lt">' + esc(t('account')) + '</h1><p class="lead">' + esc(t('acc_off')) + '</p>' + settingsGroups() + foot() + '</div>';
		if (sub === 'forgot') return '<div class="wrap wrap--narrow page t-acc"><h1 class="lt">' + esc(t('forgot_t')) + '</h1><p class="lead">' + esc(t('forgot_p')) + '</p><form class="form g card-pad" id="f-forgot" style="margin-top:20px" novalidate><div class="al-field"><span class="al-field__ic">' + ic('mail', { anim: false }) + '</span><input name="email" type="email" placeholder="name@mail.kz" autocomplete="email"></div><p class="err" hidden></p><button class="btn btn--block">' + esc(t('forgot_btn')) + '</button></form></div>';
		var u = ACC.user;
		if (!u) {
			var reg = accTab === 'reg';
			return '<div class="wrap wrap--narrow page t-acc"><h1 class="lt">' + esc(t('account')) + '</h1><p class="lead">' + esc(t('acc_lead')) + '</p>' +
				'<div class="g card-pad" style="margin-top:20px">' + seg([['login', t('login')], ['reg', t('register')]], accTab, 'data-tab') +
				'<form class="form" id="f-acc" style="margin-top:16px" novalidate>' + (reg ? '<div class="al-field"><span class="al-field__ic">' + ic('user', { anim: false }) + '</span><input name="name" type="text" placeholder="' + esc(t('name')) + '" autocomplete="name" maxlength="60"></div>' : '') +
				'<div class="al-field"><span class="al-field__ic">' + ic('mail', { anim: false }) + '</span><input name="email" type="email" placeholder="Email" autocomplete="email"></div>' +
				'<div class="al-field"><span class="al-field__ic">' + ic('key', { anim: false }) + '</span><input name="password" type="password" placeholder="' + esc(reg ? t('pass_hint') : t('password')) + '" autocomplete="' + (reg ? 'new-password' : 'current-password') + '"></div>' +
				(reg ? '<label class="check"><input type="checkbox" name="consent"><span>' + esc(t('consent')) + '</span></label>' : '') + '<p class="err" hidden></p><button class="btn btn--block">' + esc(reg ? t('register') : t('login')) + '</button>' +
				(reg ? '' : '<a class="link" href="#/kabinet/forgot" style="text-align:center;font-size:15px">' + esc(t('forgot')) + '</a>') + '</form></div>' + settingsGroups() + foot() + '</div>';
		}
		if (sub === 'name' || sub === 'nick') return editPage(sub, sub === 'name' ? t('name') : t('nick'), sub === 'name' ? u.name : u.nick);
		if (sub === 'password') return '<div class="wrap wrap--narrow page t-acc"><h1 class="lt">' + esc(t('change_pw')) + '</h1><form class="form g card-pad" id="f-pw" style="margin-top:20px" novalidate><div class="al-field"><span class="al-field__ic">' + ic('key', { anim: false }) + '</span><input name="current" type="password" placeholder="' + esc(t('cur_pw')) + '" autocomplete="current-password"></div><div class="al-field"><span class="al-field__ic">' + ic('lock', { anim: false }) + '</span><input name="new" type="password" placeholder="' + esc(t('new_pw')) + ' · ' + esc(t('pass_hint')) + '" autocomplete="new-password"></div><p class="err" hidden></p><button class="btn btn--block">' + esc(t('save_btn')) + '</button></form></div>';
		if (sub === 'saved') { var sv = (ACC.data.saved || []).map(function (id) { return byId[id]; }).filter(Boolean); return '<div class="wrap wrap--narrow page t-laws"><h1 class="lt">' + esc(t('saved_laws')) + '</h1><div class="list" style="margin-top:20px">' + (sv.length ? sv.map(function (l) { return lawRow(l, ''); }).join('') : '<p class="empty">' + esc(t('none')) + '</p>') + '</div></div>'; }
		var nChats = 0; try { nChats = (JSON.parse(localStorage.getItem('al_chats3') || '[]') || []).length; } catch (e) {}
		return '<div class="wrap wrap--narrow page t-acc"><div class="g prof"><label class="press" style="cursor:pointer">' + avaHTML(u, true) + '<input type="file" accept="image/*" id="ava-file" hidden></label><b>' + esc(u.name) + '</b><span>' + (u.nick ? '@' + esc(u.nick) + ' · ' : '') + esc(u.email) + '</span></div>' +
			'<p class="sub">' + esc(t('profile')) + '</p><div class="list">' + row('#/kabinet/name', t('name'), '', { ic: 'user', v: u.name }) + row('#/kabinet/nick', t('nick'), '', { ic: 'pen', v: u.nick ? '@' + u.nick : '' }) +
			(u.avatar ? '<button type="button" class="row press has-ic" data-ava-rm><span class="row__ic">' + ic('trash', { anim: false }) + '</span><span class="row__main"><span class="row__t">' + esc(t('remove_photo')) + '</span></span></button>' : '') + '</div>' +
			settingsGroups(u) +
			'<p class="sub">' + esc(t('mine')) + '</p><div class="list">' + row('#/kabinet/saved', t('saved_laws'), '', { ic: 'bookmark', v: String((ACC.data.saved || []).length) }) + (CFG.ai ? '<button type="button" class="row press has-ic" data-ai="law"><span class="row__ic">' + ic('chat', { anim: false }) + '</span><span class="row__main"><span class="row__t">' + esc(t('chats')) + '</span></span><span class="row__v">' + nChats + '</span><span class="row__chev">' + ic('chev', { anim: false }) + '</span></button>' : '') + '</div>' +
			'<p class="sub">' + esc(t('security')) + '</p><div class="list">' + row('#/kabinet/password', t('change_pw'), '', { ic: 'lock' }) + '</div>' +
			'<div class="list" style="margin-top:20px"><button type="button" class="row press" data-logout><span class="row__main"><span class="row__t" style="color:var(--bad);text-align:center">' + esc(t('logout')) + '</span></span></button></div>' +
			'<p class="fine" style="text-align:center;margin-top:14px">' + esc(t('since')) + ' ' + esc(fmtDate(u.since)) + '</p>' + foot() + '</div>';
	};
	function editPage(key, label, val) { return '<div class="wrap wrap--narrow page t-acc"><h1 class="lt">' + esc(label) + '</h1><form class="form g card-pad" id="f-edit" style="margin-top:20px" data-key="' + key + '" novalidate><div class="al-field"><span class="al-field__ic">' + ic(key === 'name' ? 'user' : 'pen', { anim: false }) + '</span><input name="v" type="text" maxlength="' + (key === 'name' ? 60 : 40) + '" value="' + esc(val || '') + '" placeholder="' + esc(label) + '"></div><p class="err" hidden></p><button class="btn btn--block">' + esc(t('save_btn')) + '</button></form></div>'; }
	P.kabinet.after = function (p) {
		segThumb(main, true);
		$$('input[type=text],input[type=email],input[type=password]', main).forEach(function (inp) { bindField(inp, { enter: 'OK', onEnter: function () { KB.hide(); } }); });
		main.onclick = function (e) {
			var b;
			if ((b = e.target.closest('[data-tab]'))) { accTab = b.getAttribute('data-tab'); render(true); return; }
			if ((b = e.target.closest('[data-lang]'))) { setLang(b.getAttribute('data-lang')); if (ACC.user) api('account/profile', { lang: lang }).catch(function () {}); return; }
			if ((b = e.target.closest('[data-theme-set]'))) { var v = b.getAttribute('data-theme-set'); ls('al_theme', v); applyTheme(v); $$('[data-theme-set]').forEach(function (x) { x.classList.toggle('is-on', x === b); }); segThumb(main); if (ACC.user) api('account/profile', { theme: v }).catch(function () {}); return; }
			if (e.target.closest('[data-logout]')) { api('account/logout', {}).then(setUser).catch(function () { setUser(null); }).then(function () { render(true); }); return; }
			if (e.target.closest('[data-ava-rm]')) { api('account/profile', { removeAvatar: true }).then(function (j) { setUser(j); render(true); }); }
		};
		var f = $('#f-acc'), err = function (form, m) { var x = $('.err', form); x.textContent = m; x.hidden = !m; };
		if (f) f.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); var reg = accTab === 'reg', d = { email: f.email.value.trim(), password: f.password.value }; if (reg) { d.name = f.name.value.trim(); d.consent = f.consent.checked; } err(f, ''); api(reg ? 'account/register' : 'account/login', d).then(function (j) { setUser(j); if (!j.user.theme) api('account/profile', { theme: themePref(), lang: lang }).catch(function () {}); render(true); }).catch(function (x) { err(f, x.status ? x.message : t('err_net')); }); });
		var ff = $('#f-forgot'); if (ff) ff.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); api('account/forgot', { email: ff.email.value.trim() }).then(function () { var x = $('.err', ff); x.className = 'ok-msg'; x.textContent = t('forgot_ok'); x.hidden = false; }).catch(function (x) { err(ff, x.message); }); });
		var fe = $('#f-edit'); if (fe) fe.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); var d = {}; d[fe.getAttribute('data-key')] = fe.v.value.trim(); api('account/profile', d).then(function (j) { setUser(j); toast(t('done')); go('#/kabinet'); }).catch(function (x) { err(fe, x.message); }); });
		var fp = $('#f-pw'); if (fp) fp.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); api('account/password', { current: fp.current.value, new: fp['new'].value }).then(function (j) { setUser(j); toast(t('done')); go('#/kabinet'); }).catch(function (x) { err(fp, x.message); }); });
		var af = $('#ava-file'); if (af) af.addEventListener('change', function () { var file = af.files && af.files[0]; if (!file) return; shrink(file, 256).then(function (data) { return api('account/avatar', { image: data }); }).then(function (j) { setUser(j); render(true); toast(t('done')); }).catch(function (x) { toast(x.message || t('err_net')); }); });
	};
	/* картинка → квадрат 256 px JPEG (в браузере, до отправки) */
	function shrink(file, size) {
		return new Promise(function (ok, no) {
			var img = new Image(), url = URL.createObjectURL(file);
			img.onload = function () { var c = document.createElement('canvas'), s = Math.min(img.width, img.height); c.width = c.height = size; c.getContext('2d').drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 0, 0, size, size); URL.revokeObjectURL(url); ok(c.toDataURL('image/jpeg', .86)); };
			img.onerror = no; img.src = url;
		});
	}

	/* ============================================================ меню (бургер) */
	function menuHTML() {
		var br = DB.branches.map(function (b) { return row('#/zan/b/' + b.id, L(b), '', { ic: b.icon }); }).join('');
		var ty = [['constitution', 'landmark'], ['code', 'book'], ['constitutional_law', 'flag'], ['law', 'doc']].map(function (x) { return row('#/zan/t/' + x[0], t('t_' + x[0]), '', { ic: x[1] }); }).join('');
		function tree(id, icn, title, kids) { return '<div class="tree" data-tree="' + id + '"><button type="button" class="row press has-ic" data-tree-t><span class="row__ic">' + ic(icn) + '</span><span class="row__main"><span class="row__t">' + esc(title) + '</span></span><span class="row__chev">' + ic('chev', { anim: false }) + '</span></button><div class="tree__kids"><div>' + kids + '</div></div></div>'; }
		return '<div class="list t-laws">' + row('#/', t('home'), '', { ic: 'home' }) + row('#/zan', t('laws'), DB.laws.length + ' ' + t('acts'), { ic: 'scale' }) + tree('types', 'doc', t('types'), ty) + tree('br', 'gavel', t('branches'), br) + '</div>' +
			'<p class="sub">ALASH</p><div class="list">' + '<div class="t-blog">' + row('#/blog', t('blog'), '', { ic: 'news' }) + '</div><div class="t-cyber">' + row('#/cyber', t('cyber'), '', { ic: 'cyber' }) + '</div><div class="t-help">' + row('#/help', t('help'), '', { ic: 'help' }) + '</div><div class="t-about">' + row('#/about', t('about'), '', { ic: 'star' }) + '</div></div>' +
			'<p class="sub">' + esc(t('account')) + '</p><div class="list t-acc">' + row('#/kabinet', ACC.user ? ACC.user.name : t('login'), ACC.user ? ACC.user.email : '', { ic: 'user' }) + '</div>' + settingsGroups();
	}
	var menu = $('#al-menu');
	function openMenu() { $('#al-menu-body').innerHTML = menuHTML(); ALI.fill(menu); menu.classList.remove('is-out'); menu.hidden = false; document.body.classList.add('al-menu-open'); requestAnimationFrame(function () { segThumb(menu, true); }); }
	function closeMenu() { if (menu.hidden) return; menu.classList.add('is-out'); document.body.classList.remove('al-menu-open'); setTimeout(function () { menu.hidden = true; menu.classList.remove('is-out'); }, 300); }
	$('[data-menu]').addEventListener('click', openMenu);
	$('[data-menu-x]').addEventListener('click', closeMenu);
	menu.addEventListener('click', function (e) {
		if (e.target === menu) { closeMenu(); return; }
		var tr = e.target.closest('[data-tree-t]'); if (tr) { tr.parentNode.classList.toggle('is-open'); return; }
		var b;
		if ((b = e.target.closest('[data-lang]'))) { setLang(b.getAttribute('data-lang')); $('#al-menu-body').innerHTML = menuHTML(); ALI.fill(menu); segThumb(menu, true); return; }
		if ((b = e.target.closest('[data-theme-set]'))) { var v = b.getAttribute('data-theme-set'); ls('al_theme', v); applyTheme(v); $$('[data-theme-set]', menu).forEach(function (x) { x.classList.toggle('is-on', x === b); }); segThumb(menu); return; }
		if (e.target.closest('a')) closeMenu();
	});

	/* ============================================================ поиск поверх страницы */
	var sov = $('#al-search-ov'), sq = $('#al-sq');
	function openSearch() { sov.hidden = false; ALI.fill(sov); if (sq._vf) KB.show(sq._vf); else setTimeout(function () { sq.focus(); }, 60); runSearch(); }
	function closeSearch() { sov.hidden = true; if (KB) KB.hide(); }
	function runSearch() { var q = sq.value.trim(), r = search(q, {}); $('#al-sres').innerHTML = q ? (r.arts.length ? '<div class="list t-laws">' + r.arts.slice(0, 6).map(function (x) { return artRow(x.law, x.a, q); }).join('') + '</div>' : '') + (r.laws.length ? '<div class="list t-laws" style="margin-top:12px">' + r.laws.slice(0, 8).map(function (l) { return lawRow(l, q); }).join('') + '</div>' : '') || '<p class="empty">' + esc(t('empty')) + '</p>' : ''; ALI.fill($('#al-sres')); }
	$('[data-search]').addEventListener('click', openSearch);
	$('[data-search-x]').addEventListener('click', closeSearch);
	sov.addEventListener('click', function (e) { if (e.target === sov) closeSearch(); if (e.target.closest('a')) closeSearch(); });
	var sT = 0; sq.addEventListener('input', function () { clearTimeout(sT); sT = setTimeout(runSearch, 120); });
	$('#al-sform').addEventListener('submit', function (e) { e.preventDefault(); var v = sq.value.trim(); closeSearch(); go('#/zan' + (v ? '?q=' + encodeURIComponent(v) : '')); });

	/* ============================================================ клавиатура ALASH (телефон) */
	var KB = null;
	if (window.ALKB && ALKB.touch) KB = ALKB.Keyboard({ order: lang === 'ru' ? ['ru', 'kz', 'en'] : ['kz', 'ru', 'en'], context: function () { return ''; } });
	function bindField(inp, o) {
		o = o || {}; var box = inp.closest('.al-field') || inp.parentNode;
		if (KB) { inp._vf = KB.bind(ALKB.VField(inp, o)); box.addEventListener('click', function (e) { if (!e.target.closest('button')) KB.show(inp._vf); }); }
		else box.addEventListener('click', function (e) { if (!e.target.closest('button,a')) inp.focus(); });
		return inp;
	}
	function setField(el, v) { if (el._vf) el._vf.value = v; else { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); } }
	bindField(sq, { onEnter: function () { $('#al-sform').dispatchEvent(new Event('submit', { cancelable: true })); } });

	/* ============================================================ маршрутизация, хлебные крошки, переходы */
	var routes = {}, hooks = {}, silent = false, cur = { key: '' };
	function on(n, f) { (hooks[n] = hooks[n] || []).push(f); }
	function fire(n, d) { (hooks[n] || []).forEach(function (f) { try { f(d); } catch (e) { if (window.console) console.error(e); } }); }
	function parse() { var h = location.hash.replace(/^#/, '') || '/', qi = h.indexOf('?'), qstr = qi > -1 ? h.slice(qi + 1) : '', path = (qi > -1 ? h.slice(0, qi) : h).split('/').filter(Boolean).map(decodeURIComponent), q = {}; qstr.split('&').forEach(function (x) { var kv = x.split('='); if (kv[0]) q[kv[0]] = decodeURIComponent((kv[1] || '').replace(/\+/g, ' ')); }); return { path: path, q: q }; }
	function go(h) { location.hash = h; }
	function pick(p) {
		if (!p[0]) return ['home', [[t('home')]]];
		if (p[0] === 'zan') {
			if (!p[1]) return ['zan', [[t('home'), '#/'], [t('laws')]]];
			if (p[1] === 'b') return ['branch', [[t('home'), '#/'], [t('laws'), '#/zan'], [L(brById[p[2]]) || '']]];
			if (p[1] === 't') return ['types', [[t('home'), '#/'], [t('laws'), '#/zan'], [t('t_' + p[2])]]];
			var law = byId[p[1]], b = law && brById[law.branches[0]], c = [[t('home'), '#/'], [t('laws'), '#/zan']];
			if (b) c.push([L(b), '#/zan/b/' + b.id]);
			c.push(p[2] ? [law ? shortTitle(L(law)) : '', '#/zan/' + p[1]] : [law ? shortTitle(L(law)) : '']);
			if (p[2]) c.push([artLabel(p[2])]);
			return ['law', c];
		}
		if (p[0] === 'blog') return p[1] ? ['post', [[t('home'), '#/'], [t('blog'), '#/blog'], ['…']]] : ['blog', [[t('home'), '#/'], [t('blog')]]];
		if (P[p[0]]) { var c2 = [[t('home'), '#/'], [t(p[0] === 'kabinet' ? 'account' : p[0]), p[1] ? '#/' + p[0] : null]]; if (p[1]) c2.push([{ name: t('name'), nick: t('nick'), password: t('change_pw'), saved: t('saved_laws'), forgot: t('forgot_t') }[p[1]] || p[1]]); return [p[0], c2]; }
		return ['home', [[t('home')]]];
	}
	function shortTitle(s) { return s.replace(/^«(.+)»\s.*$/, '$1').replace(/ Қазақстан Республикасының| Республики Казахстан/g, '').slice(0, 48); }
	function setCrumbs(c) {
		var el = $('#al-crumbs');
		if (c.length < 2) { el.hidden = true; return; }
		el.hidden = false;
		el.innerHTML = c.map(function (x, i) { return (i ? '<svg viewBox="0 0 24 24"><path d="m9.5 6 6 6-6 6"/></svg>' : '') + (x[1] && i < c.length - 1 ? '<a href="' + x[1] + '">' + esc(x[0]) + '</a>' : '<span>' + esc(x[0]) + '</span>'); }).join('');
		requestAnimationFrame(function () { el.scrollLeft = el.scrollWidth; });
	}
	function render(keepScroll) {
		var r = parse(), p = r.path;
		if (p[0] && routes[p[0]]) { if (!main.firstChild) { main.innerHTML = P.home(); ALI.fill(main); P.home.after(); setCrumbs([[t('home')]]); cur.key = 'home'; } routes[p[0]](p, r.q); return; }
		fire('leave-overlay');
		var pr = pick(p), key = pr[0], fn = P[key] || P.home, html = fn(p, r.q);
		var swap = function () {
			main.innerHTML = html; ALI.fill(main); if (fn.after) fn.after(p, r.q);
			setCrumbs(pr[1]);
			if (!keepScroll) window.scrollTo(0, 0);
			$$('[data-tab]', $('#al-dock')).forEach(function (a) { var k = a.getAttribute('data-tab'); a.classList.toggle('is-on', k === (key === 'law' || key === 'branch' || key === 'types' ? 'zan' : key)); });
			document.title = (key === 'home' ? 'ALASH LAW — ' + t('hero_t') : (pr[1][pr[1].length - 1][0] + ' — ALASH LAW'));
			if (!window.CFG_NO_AI && !CFG.ai) $$('[data-ai-only]', main).forEach(function (x) { x.remove(); });
		};
		if (KB) KB.hide();
		closeMenu();
		if (document.startViewTransition && !keepScroll && cur.key && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.startViewTransition(swap); else swap();
		cur.key = key + (p[1] || '');
	}
	window.addEventListener('hashchange', function () { render(); });

	/* ============================================================ ИИ: кнопка в центре меню */
	function openAI(mode, q) { if (!CFG.ai) return; ALASH._pendingAsk = q || null; go(mode === 'cyber' ? '#/ai/cyber' : '#/ai'); }
	document.addEventListener('click', function (e) { var b = e.target.closest('[data-ai]'); if (b) { e.preventDefault(); hideIntro(true); closeMenu(); openAI(b.getAttribute('data-ai')); } });
	if (!CFG.ai) document.body.classList.add('al-no-ai');
	function showIntro() { if (!CFG.ai || ls('al_intro_done')) return; setTimeout(function () { if (/^#\/ai/.test(location.hash)) return; $('#al-intro').hidden = false; }, 1400); }
	function hideIntro(done) { var el = $('#al-intro'); if (!el.hidden) { el.style.transition = 'opacity .25s, transform .25s'; el.style.opacity = '0'; setTimeout(function () { el.hidden = true; el.style.opacity = ''; }, 250); } if (done) ls('al_intro_done', 1); }
	$('[data-intro-x]').addEventListener('click', function () { hideIntro(true); });

	/* ============================================================ прочее */
	function setLang(l, quiet) { lang = l; ls('al_lang', l); staticI18n(); if (!quiet) render(true); fire('lang', l); }
	var bar = $('#al-bar');
	window.addEventListener('scroll', function () { bar.classList.toggle('is-scrolled', window.scrollY > 4); }, { passive: true });
	var tT = 0;
	function toast(m) { var el = $('#al-toast'); el.textContent = m; el.hidden = false; el.style.animation = 'none'; void el.offsetWidth; el.style.animation = ''; clearTimeout(tT); tT = setTimeout(function () { el.hidden = true; }, 2200); }
	if ('serviceWorker' in navigator && (location.protocol === 'https:' || /^(localhost|127\.0\.0\.1)$/.test(location.hostname))) window.addEventListener('load', function () { navigator.serviceWorker.register(CFG.sw || 'sw.js', CFG.swScope ? { scope: CFG.swScope } : undefined).catch(function () {}); });

	window.ALASH = {
		cfg: CFG, t: t, L: L, esc: esc, lang: function () { return lang; }, on: on, route: function (n, f) { routes[n] = f; }, rerender: function () { render(); },
		search: search, adilet: adilet, artLabel: artLabel, db: function () { return DB; }, cyber: function () { return CY; }, kb: function () { return KB; }, bindField: bindField, setField: setField,
		account: ACC, api: api, toast: toast, icon: ic, md: md, _pendingAsk: null
	};

	applyTheme(); staticI18n(); ALI.fill(document);
	Promise.all([load(CFG.lawsUrl || 'data/laws.json'), load('data/cyber.json').catch(function () { return null; })]).then(function (r) {
		DB = r[0]; CY = r[1]; DB.laws.forEach(function (l) { byId[l.id] = l; }); DB.branches.forEach(function (b) { brById[b.id] = b; });
		render(); fire('ready'); showIntro();
	}).catch(function () { main.innerHTML = '<p class="empty">Data error</p>'; });
	api('account/me').then(function (j) { ACC.on = true; setUser(j); if (/^#\/kabinet|^#\/zan\//.test(location.hash)) render(true); }).catch(function (e) { ACC.on = e.status === 401 || e.status === 403; setUser(null); if (/^#\/kabinet/.test(location.hash)) render(true); });
})();
