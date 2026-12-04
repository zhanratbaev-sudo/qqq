/*!
 * ALASH LAW — экранная клавиатура ҚАЗ / РУС / ENG (телефоны и планшеты).
 *
 * Почему своя клавиатура: на Android ранее открывались ДВЕ клавиатуры (своя + системная), потому что
 * под своей клавиатурой оставался настоящий <textarea> (readonly + inputmode=none не везде срабатывает:
 * Samsung Internet, часть сборок Chrome, WebView). Здесь на сенсорных устройствах настоящих полей ввода
 * нет вообще: поле — это <div> («виртуальное поле»), поэтому системной клавиатуре просто нечего открывать.
 * Дополнительно стоит страховка: любой фокус на текстовом поле на телефоне сразу снимается.
 *
 * Возможности (как в клавиатуре Oscar Clinic): подсказки слов (юридический словарь + слова пользователя
 * + слова из ответов ИИ), «умное» попадание по клавишам, исправление опечаток, двойной пробел = точка,
 * «?» сам появляется в вопросах, голосовой ввод (если браузер поддерживает), всё хранится только на устройстве.
 */
(function () {
	'use strict';
	var LAY = {
		kz: ['әіңғүұқөһ', 'йцукенгшщзх', 'фывапролджэ', '⇧ячсмитьбю⌫'],
		ru: ['йцукенгшщзх', 'фывапролджэ', '⇧ячсмитьбю⌫'],
		en: ['qwertyuiop', 'asdfghjkl', '⇧zxcvbnm⌫'],
		num: ['1234567890', '-/:;()₸@"+', '#=.,?!\'%⌫']
	};
	var NAMES = { kz: 'ҚАЗ', ru: 'РУС', en: 'ENG' };
	/* Словари: чем раньше слово — тем чаще (юридическая тематика + общие слова) */
	var W = {
		kz: 'және мен сіз бе сәлеметсіз сәлем рахмет иә жоқ қалай не неге қашан қайда қанша бар болады бола ма ме ба бе па пе керек мүмкін менің маған мені сізге біз бізге олар ол бұл осы сол үшін бойынша туралы кейін дейін бұрын заң заңы заңға заңды заңсыз бап бабы баптың баптары тармақ кодекс кодексі кодексінің конституция құқық құқығы құқықтарым құқықтары құқықтық міндет міндеті жауаптылық жаза айыппұл сот сотқа соттың шешім шешімі талап арыз арызы өтініш өтінішті шағым шағымы шағымдану прокуратура прокурорға полиция полицияға адвокат адвокатқа нотариус келісімшарт шарт шартты жұмыс жұмыстан жұмыс беруші жалақы демалыс еңбек кодексі шығарды шығарып тастады алимент ажырасу неке бала баланың балаға ата-ана мұра мұрагерлік мүлік пәтер үй жер учаске жалға алу қарыз несие банк карта ақша аударым алаяқ алаяқтар алаяқтық ұрлық ұрлады тонау қорқыту зорлық зомбылық тұрмыстық салық салықтық декларация ЖСН кәсіпкер ЖК бизнес тауар қайтару сапасыз дүкен тұтынушы білім мектеп университет грант зейнетақы жәрдемақы мүгедектік дербес деректер деректерім фишинг сілтеме хабарлама SMS код құпиясөз аккаунт бұзылды вирус қауіпсіздік қауіпсіз әкімдік мемлекеттік орган ХҚКО eGov ақпарат мерзім мерзімі күн ай жыл тегін ақылы дұрыс бұрыс түсіндіріңіз көмектесіңіз айтыңызшы білгім келеді қандай қай не істеу керек жазып беріңіз жобасы үлгі',
		ru: 'и в не на я что с а как это по но у вы мне можно да нет здравствуйте спасибо пожалуйста хочу если есть ли нужно меня вас вам уже когда где после до или так только очень закон закона законе законы статья статью статьи статье пункт кодекс кодекса конституция право права прав правомерно незаконно обязан обязанность ответственность наказание штраф суд суда суде судебный иск исковое заявление заявление жалоба жалобу претензия претензию обращение прокуратура прокуратуру полиция полицию адвокат адвоката нотариус договор договора работа работы работодатель работодателя уволили увольнение зарплата зарплату отпуск трудовой трудовому алименты развод брак ребёнок ребёнка дети родители наследство наследство имущество квартира квартиру дом земля участок аренда аренду долг кредит банк карта карты деньги перевод мошенник мошенники мошенничество кража украли грабёж угрозы насилие бытовое налог налоги налоговый декларация ИИН ИП бизнес товар вернуть возврат некачественный магазин потребитель образование школа университет грант пенсия пособие инвалидность персональные данные фишинг ссылка сообщение SMS код пароль аккаунт взломали вирус безопасность безопасно акимат госорган ЦОН eGov справка срок сроки дней месяц год бесплатно платно прав неправ объясните помогите подскажите скажите хотел бы узнать какой какая какие что делать составьте напишите образец проект',
		en: 'the i you to a and is it how what can do in for my of have hello hi thanks please yes no law article code constitution right rights court claim complaint lawyer police contract work salary fired leave divorce child property rent debt bank card fraud phishing link message password account hacked tax data help explain what should'
	};
	var NX = {
		ru: { 'что': ['делать'], 'хочу': ['узнать', 'подать', 'вернуть'], 'подать': ['жалобу', 'иск', 'заявление'], 'исковое': ['заявление'], 'трудовой': ['кодекс', 'договор'], 'меня': ['уволили', 'обманули'], 'какая': ['статья'], 'какой': ['закон', 'штраф'], 'персональные': ['данные'], 'здравствуйте': ['подскажите', 'у', 'меня'], 'подскажите': ['пожалуйста'], 'составьте': ['заявление', 'жалобу', 'претензию'], 'по': ['статье', 'закону'], 'в': ['суд', 'полицию', 'прокуратуру'], 'имею': ['ли', 'право'] },
		kz: { 'сәлеметсіз': ['бе'], 'не': ['істеу', 'керек'], 'істеу': ['керек'], 'еңбек': ['кодексі'], 'дербес': ['деректер'], 'талап': ['арыз'], 'жұмыстан': ['шығарды'], 'білгім': ['келеді'], 'қай': ['бап', 'заң'], 'сотқа': ['жүгіну', 'арыз'], 'жазып': ['беріңіз'], 'құқығым': ['бар', 'ма'] },
		en: { 'what': ['should', 'is'], 'should': ['i'], 'i': ['want', 'need', 'was'] }
	};
	var START = { ru: ['Здравствуйте', 'Что', 'Как'], kz: ['Сәлеметсіз бе', 'Қандай', 'Қалай'], en: ['Hello', 'What', 'How'] };
	var QW = {
		ru: /^(сколько|как|где|когда|можно|какой|какая|какое|какие|каких|какую|почему|зачем|что|кто|чем|куда|есть|нужно|надо|имею|могу|правда|разве|должен|обязан)$/,
		kz: /^(қанша|қалай|қайда|қашан|неше|қандай|неге|не|кім|нені|қай|кімге)$/,
		en: /^(how|what|where|when|can|could|is|are|do|does|did|why|which|who|will|should)$/
	};
	var KZL = /[әіңғүұқөһ]/;
	var WORD = /[a-zа-яёәіңғүұқөһ][a-zа-яёәіңғүұқөһ\-]+/gi;
	function norm(s) { return String(s).toLowerCase().replace(/ё/g, 'е').replace(/ъ/g, 'ь'); }
	function ls(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
	var MEM = ls('al_kbd_mem'); if (!MEM || typeof MEM.w !== 'object' || typeof MEM.b !== 'object') MEM = { w: {}, b: {} };
	var models = {}, NB = {};
	function add(m, w, base, cnt) {
		var k = norm(w), it = m.idx[k], j, p = '^';
		if (!it) { it = m.idx[k] = { w: w, k: k, b: 0, n: 0 }; m.items.push(it); }
		if (base > it.b) it.b = base; if (cnt) it.n = cnt;
		var wt = base + (cnt ? Math.log(1 + cnt) : 0);
		for (j = 0; j <= k.length; j++) { var s = k.slice(0, j); m.pre[s] = (m.pre[s] || 0) + wt; }
		for (j = 0; j < k.length; j++) { m.cb[p + k[j]] = (m.cb[p + k[j]] || 0) + wt; m.cb[p] = (m.cb[p] || 0) + wt; p = k[j]; }
	}
	function fits(k, lang) { var lat = /[a-z]/.test(k); return lang === 'en' ? lat : !lat && (lang === 'kz' || !KZL.test(k)); }
	function model(lang) {
		if (models[lang]) return models[lang];
		var m = { items: [], idx: Object.create(null), pre: Object.create(null), cb: Object.create(null) }, list = W[lang].split(' '), i;
		for (i = 0; i < list.length; i++) add(m, list[i], 4 / Math.sqrt(i + 4));
		if (lang === 'kz') { list = W.ru.split(' '); for (i = 0; i < list.length; i++) add(m, list[i], 1.4 / Math.sqrt(i + 4)); }
		for (var k in MEM.w) { if (!fits(k, lang)) continue; var e = MEM.w[k]; if (m.idx[k]) add(m, m.idx[k].w, 0, e[0]); else if (e[0] >= 2) add(m, e[1] || k, 0.5, e[0]); }
		return (models[lang] = m);
	}
	function near(lang) {
		if (NB[lang]) return NB[lang];
		var rows = LAY[lang].map(function (r) { return Array.from(r.replace(/[⇧⌫]/g, '')); }), out = {};
		rows.forEach(function (r, y) { var o = (11 - r.length) / 2; r.forEach(function (c, x) { var s = ''; rows.forEach(function (r2, y2) { if (Math.abs(y2 - y) > 1) return; var o2 = (11 - r2.length) / 2; r2.forEach(function (c2, x2) { if (c2 !== c && Math.abs(x2 + o2 - x - o) <= 1.01) s += c2; }); }); out[c] = s; }); });
		return (NB[lang] = out);
	}
	function prior(lang, cur, ch) {
		var m = model(lang), k = norm(cur), c = norm(ch), last = k ? k[k.length - 1] : '^';
		var pb = ((m.cb[last + c] || 0) + 0.3) / ((m.cb[last] || 0) + 12), t = m.pre[k];
		return (t ? 0.7 * (m.pre[k + c] || 0) / t + 0.3 * pb : pb) + 0.004;
	}
	function parse(v) {
		var cur = /[^\s.,!?;:()"«»]*$/.exec(v)[0], before = v.slice(0, v.length - cur.length);
		var pm = /([^\s.,!?;:()"«»]+)\s+$/.exec(before);
		return { cur: cur, before: before, prev: pm ? norm(pm[1]) : '', start: !before.trim() || /[.!?\n]\s*$/.test(before) };
	}
	function cap(w, cur, start) {
		if (cur && cur.length > 1 && cur === cur.toUpperCase() && cur !== cur.toLowerCase()) return w.toUpperCase();
		if ((cur && cur[0] !== cur[0].toLowerCase()) || (!cur && start)) return w.charAt(0).toUpperCase() + w.slice(1);
		return w;
	}
	var ctxC = { s: null, set: {} };
	function ctxSet(txt) {
		if (txt === ctxC.s) return ctxC.set;
		var set = {}; (String(txt).slice(-3000).match(WORD) || []).forEach(function (w) { if (w.length >= 4) set[norm(w)] = w.toLowerCase(); });
		ctxC = { s: txt, set: set }; return set;
	}
	function fuzzy(m, k, lang, sc) {
		var nb = near(lang), n = k.length;
		m.items.forEach(function (it) {
			var w = it.k, ok = 0, j;
			if (w.length >= n) {
				var d = []; for (j = 0; j < n && d.length < 3; j++) if (w[j] !== k[j]) d.push(j);
				if (d.length === 1 && d[0] > 0 && (nb[k[d[0]]] || '').indexOf(w[d[0]]) > -1) ok = 0.6;
				else if (d.length === 2 && d[1] === d[0] + 1 && w[d[0]] === k[d[1]] && w[d[1]] === k[d[0]]) ok = 0.5;
			}
			if (!ok && w.length > n) for (j = 1; j <= n; j++) if (w.slice(0, j) + w.slice(j + 1, n + 1) === k) { ok = 0.45; break; }
			if (ok) sc.push([(it.b + Math.log(1 + it.n)) * ok, it.w]);
		});
	}
	function suggest(v, lang, ctx) {
		var P = parse(v), cur = P.cur, k = norm(cur), out = [], seen = {}, bk, m = model(lang);
		var push = function (w) { var key = norm(w); if (!seen[key] && out.length < 3) { seen[key] = 1; out.push(w); } };
		if (/\d/.test(cur)) return [];
		var nextB = {};
		if (P.prev && !P.start) {
			for (bk in MEM.b) if (bk.indexOf(P.prev + ' ') === 0) nextB[bk.slice(P.prev.length + 1)] = 1.5 * Math.log(1 + MEM.b[bk]);
			(NX[lang][P.prev] || []).forEach(function (w, i) { var key = norm(w); nextB[key] = (nextB[key] || 0) + 1.6 - i * 0.25; });
		}
		if (!k) {
			Object.keys(nextB).sort(function (a, b) { return nextB[b] - nextB[a]; }).forEach(function (key) { var it = m.idx[key], f = MEM.w[key]; push(cap(it ? it.w : (f && f[1]) || key, '', P.start)); });
			if (P.start && !v.trim()) START[lang].forEach(push);
			return out;
		}
		var sc = [], cs = ctxSet(ctx || ''), i, it;
		for (i = 0; i < m.items.length; i++) { it = m.items[i]; if (it.k.lastIndexOf(k, 0) === 0) sc.push([it.b + Math.log(1 + it.n) + (cs[it.k] ? 1.2 : 0) + (nextB[it.k] || 0) + (it.k === k ? 0.25 : 0), it.w]); }
		for (var ck in cs) if (!m.idx[ck] && ck.length > k.length && ck.lastIndexOf(k, 0) === 0 && fits(ck, lang)) sc.push([1 + (nextB[ck] || 0), cs[ck]]);
		if (sc.length < 3 && k.length >= 3) fuzzy(m, k, lang, sc);
		sc.sort(function (a, b) { return b[0] - a[0]; });
		for (i = 0; i < sc.length && out.length < 3; i++) push(cap(sc[i][1], cur, P.start));
		return out;
	}
	function learn(text) {
		var changed = false;
		String(text || '').split(/[.!?\n]+/).forEach(function (sent) {
			var prev = '';
			(sent.match(WORD) || []).forEach(function (w, i) {
				if (w.length > 24) return;
				var k = norm(w), e = MEM.w[k] || [0, '']; e[0]++;
				if (i > 0) e[1] = w[0] !== w[0].toLowerCase() && w !== w.toUpperCase() ? w : '';
				MEM.w[k] = e; if (prev) MEM.b[prev + ' ' + k] = (MEM.b[prev + ' ' + k] || 0) + 1; prev = k; changed = true;
			});
		});
		if (!changed) return;
		trim(MEM.w, 600, function (e) { return e[0]; }); trim(MEM.b, 400, function (n) { return n; });
		ls('al_kbd_mem', MEM); models = {};
	}
	function trim(o, max, val) { var ks = Object.keys(o); if (ks.length <= max) return; ks.sort(function (a, b) { return val(o[a]) - val(o[b]); }).slice(0, ks.length - max + 50).forEach(function (k) { delete o[k]; }); }
	function isQ(v) {
		var s = norm(v.split(/[.!?\n]/).pop()).trim(); if (!s) return false;
		var ws = s.replace(/[,;:]/g, ' ').split(/\s+/), q = function (w) { return !!w && (QW.ru.test(w) || QW.kz.test(w) || QW.en.test(w)); };
		if (q(ws[0]) || q(ws[1])) return true;
		return /(^|\s)(ли|ма|ме|ба|бе|па|пе)(\s|$)/.test(s);
	}

	/* ---------------- Долгое нажатие на поле: «Вставить · Копировать · Очистить» (как у системной клавиатуры) ---------------- */
	var LP_T = { kz: ['Қою', 'Көшіру', 'Тазалау', 'Буфер бос'], ru: ['Вставить', 'Копировать', 'Очистить', 'Буфер пуст'], en: ['Paste', 'Copy', 'Clear', 'Clipboard is empty'] }, lpMenu = null;
	function lpText() { var l = (document.documentElement.lang || 'kk').slice(0, 2); return LP_T[l === 'ru' ? 'ru' : l === 'en' ? 'en' : 'kz']; }
	function lpClose() { if (lpMenu) { lpMenu.remove(); lpMenu = null; } }
	function lpOpen(f) {
		lpClose();
		var T = lpText(), r = f.el.getBoundingClientRect(), m = document.createElement('div');
		m.className = 'al-lp'; m.setAttribute('data-kb-keep', ''); m.setAttribute('role', 'menu');
		m.innerHTML = '<button type="button" data-lp="paste">' + T[0] + '</button>' + (f.value && !f.mask ? '<button type="button" data-lp="copy">' + T[1] + '</button>' : '') + (f.value ? '<button type="button" data-lp="clear">' + T[2] + '</button>' : '');
		document.body.appendChild(m);
		var w = m.offsetWidth, x = Math.max(8, Math.min(innerWidth - w - 8, r.left + Math.min(r.width, 220) / 2 - w / 2)), y = r.top - m.offsetHeight - 8;
		if (y < 8) y = r.bottom + 8;
		m.style.left = x + 'px'; m.style.top = y + 'px';
		m.addEventListener('pointerdown', function (e) { e.preventDefault(); e.stopPropagation(); });
		m.addEventListener('click', function (e) {
			var b = e.target.closest('[data-lp]'); if (!b) return; var k = b.getAttribute('data-lp');
			if (k === 'paste') {
				var put = function (t) { t = String(t || ''); if (!t) { toastLp(T[3]); return; } if (!f.multi) t = t.replace(/\s*\n+\s*/g, ' '); var max = +f.native.getAttribute('maxlength') || 1e5; f.value = (f.value + t).slice(0, max); if (f.onChange) f.onChange(); };
				if (navigator.clipboard && navigator.clipboard.readText) navigator.clipboard.readText().then(put, function () { toastLp(T[3]); });
				else toastLp(T[3]);
			} else if (k === 'copy') { if (navigator.clipboard) navigator.clipboard.writeText(f.value).catch(function () {}); }
			else if (k === 'clear') { f.value = ''; if (f.onChange) f.onChange(); }
			lpClose();
		});
		setTimeout(function () { document.addEventListener('pointerdown', lpClose, { once: true, capture: true }); }, 0);
		if (navigator.vibrate) { try { navigator.vibrate(8); } catch (er) {} }
	}
	function toastLp(t) { if (window.ALASH && ALASH.toast) ALASH.toast(t); }
	function longPress(el, get) {
		var t = 0, x = 0, y = 0;
		el.addEventListener('pointerdown', function (e) { x = e.clientX; y = e.clientY; clearTimeout(t); t = setTimeout(function () { t = 0; el._lp = Date.now(); lpOpen(get()); }, 480); });
		el.addEventListener('pointermove', function (e) { if (t && (Math.abs(e.clientX - x) > 10 || Math.abs(e.clientY - y) > 10)) { clearTimeout(t); t = 0; } });
		['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) { el.addEventListener(n, function () { clearTimeout(t); t = 0; }); });
		/* после долгого нажатия не открывать клавиатуру повторным «кликом» */
		el.addEventListener('click', function (e) { if (el._lp && Date.now() - el._lp < 700) { e.stopImmediatePropagation(); e.preventDefault(); } }, true);
	}

	/* ---------------- Виртуальное поле ----------------
	 * Заменяет <input>/<textarea> на <div>. API как у поля: .value, .placeholder, .el, onEnter */
	function VField(native, opts) {
		if (HYB) return HField(native, opts);
		var el = document.createElement('div');
		el.className = 'al-vfield ' + (native.tagName === 'TEXTAREA' ? '' : 'al-vfield--one ') + (opts.cls || '');
		el.setAttribute('role', 'textbox');
		el.setAttribute('aria-label', native.getAttribute('placeholder') || '');
		el.setAttribute('aria-multiline', native.tagName === 'TEXTAREA' ? 'true' : 'false');
		el.tabIndex = -1;
		el.addEventListener('pointerdown', function (e) { e.preventDefault(); }); // без фокуса → браузер не прокручивает страницу
		el.addEventListener('contextmenu', function (e) { e.preventDefault(); });
		longPress(el, function () { return self; });
		native.parentNode.insertBefore(el, native);
		native.hidden = true; native.tabIndex = -1; native.setAttribute('aria-hidden', 'true');
		native.setAttribute('readonly', 'readonly'); native.setAttribute('inputmode', 'none');
		var self = {
			el: el, native: native, multi: native.tagName === 'TEXTAREA', onEnter: opts.onEnter || null, onMic: opts.onMic || null, kbLang: opts.lang || (/^(email|password|url)$/.test(native.type) ? 'en' : null), mask: native.type === 'password', num: native.type === 'tel' || native.hasAttribute('data-num'), enter: opts.enter || null,
			get value() { return native.value; },
			set value(v) { native.value = v; render(); native.dispatchEvent(new Event('input', { bubbles: true })); },
			get placeholder() { return native.getAttribute('placeholder') || ''; },
			render: render
		};
		function render() {
			var v = native.value; el.textContent = '';
			if (!v) { el.appendChild(document.createElement('i')); var ph = document.createElement('span'); ph.className = 'al-ph'; ph.textContent = native.getAttribute('placeholder') || ''; el.appendChild(ph); }
			else { el.appendChild(document.createTextNode(self.mask ? v.replace(/./g, '•') : v)); el.appendChild(document.createElement('i')); }
			el.scrollTop = el.scrollHeight;
			if (!self.multi) el.scrollLeft = v ? el.scrollWidth : 0;
		}
		render();
		return self;
	}

	/* ---------------- Гибридное поле (4.2.1, по умолчанию) ----------------
	 * Поле остаётся настоящим <input>/<textarea>, но с inputmode="none": системная клавиатура не открывается,
	 * печатает клавиатура сайта — а курсор, выделение и родное меню телефона «Вставить · Скопировать · Выбрать всё»
	 * работают как обычно. Буквы вставляются туда, где стоит курсор. */
	function HField(native, opts) {
		native.setAttribute('inputmode', 'none'); native.removeAttribute('readonly'); native.setAttribute('data-kbh', '');
		if (!native.hasAttribute('autocomplete')) native.setAttribute('autocomplete', 'off');
		native.setAttribute('autocorrect', 'off'); native.setAttribute('autocapitalize', 'off'); native.setAttribute('spellcheck', 'false');
		var self = {
			hybrid: true, el: native, native: native, multi: native.tagName === 'TEXTAREA', onEnter: opts.onEnter || null, onMic: opts.onMic || null, kbLang: opts.lang || (/^(email|password|url)$/.test(native.type) ? 'en' : null), mask: native.type === 'password', num: native.type === 'tel' || native.hasAttribute('data-num'), enter: opts.enter || null,
			get value() { return native.value; },
			set value(v) { native.value = v; try { native.setSelectionRange(v.length, v.length); } catch (e) {} native.dispatchEvent(new Event('input', { bubbles: true })); },
			get placeholder() { return native.getAttribute('placeholder') || ''; },
			render: function () {}
		};
		return self;
	}
	function caret(n) { var s = null, e = null; try { s = n.selectionStart; e = n.selectionEnd; } catch (x) {} if (s == null) { s = e = n.value.length; } return [s, e]; }

	/* ---------------- Сама клавиатура (одна на всю страницу) ---------------- */
	function Keyboard(o) {
		var p = 'al-kb', ORDER = o.order, field = null;
		var lang = (function () { var v = ls('al_kbd_lang'); return ORDER.indexOf(v) > -1 ? v : ORDER[0]; })();
		var mode = 'abc', shift = true, letters = [], shiftB = null, punctB = null, sendB = null, rects = null, lastSpace = 0, sugJust = false, raf = 0;
		var kb = document.createElement('div');
		kb.className = p; kb.hidden = true; kb.setAttribute('role', 'group'); kb.setAttribute('aria-label', 'Keyboard');
		var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
		kb.innerHTML = '<div class="' + p + '__bar">' + (true ? '<button type="button" tabindex="-1" class="' + p + '__mic" aria-label="Voice"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/></svg></button>' : '') +
			'<div class="' + p + '__sug"><button type="button" tabindex="-1"></button><button type="button" tabindex="-1" class="' + p + '__best"></button><button type="button" tabindex="-1"></button></div>' +
			'<button type="button" tabindex="-1" class="' + p + '__hide" aria-label="Hide"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 9 6 6 6-6"/></svg></button></div>' +
			'<div class="' + p + '__keys"></div><div class="' + p + '__pop" aria-hidden="true"></div>';
		document.body.appendChild(kb);
		var bar = kb.firstChild, sug = bar.querySelector('.' + p + '__sug'), sb = sug.children, keys = bar.nextSibling, pop = keys.nextSibling, mic = bar.querySelector('.' + p + '__mic');

		/* в гибридном поле «значение» для клавиатуры — текст до курсора; текст после курсора сохраняется */
		function val() { if (!field) return ''; if (field.hybrid) { var n = field.native; return n.value.slice(0, caret(n)[0]); } return field.value; }
		function setVal(v) {
			if (!field) return;
			if (!field.hybrid) { field.value = v; return; }
			var n = field.native, after = n.value.slice(caret(n)[1]), max = +n.getAttribute('maxlength') || 1e6;
			v = v.slice(0, Math.max(0, max - after.length)); n.value = v + after;
			try { n.setSelectionRange(v.length, v.length); } catch (e) {}
			n.dispatchEvent(new Event('input', { bubbles: true }));
			if (n.tagName === 'INPUT' && n.scrollWidth > n.clientWidth && !after) n.scrollLeft = n.scrollWidth;
		}
		function hasSel() { if (!field || !field.hybrid) return false; var c = caret(field.native); return c[1] > c[0]; }
		function btn(cls, attr, label) { return '<button type="button" tabindex="-1" class="' + p + '__k' + (cls ? ' ' + cls : '') + '" ' + attr + '>' + label + '</button>'; }
		function esc(c) { return c.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }
		function draw() {
			var rows = mode === 'num' ? LAY.num : LAY[lang], h = '';
			rows.forEach(function (r) {
				h += '<div class="' + p + '__row">';
				Array.from(r).forEach(function (ch) {
					if (ch === '⇧') h += btn(p + '__k--fn', 'data-k="shift" aria-label="Shift"', '⇧');
					else if (ch === '⌫') h += btn(p + '__k--fn', 'data-k="bksp" aria-label="Backspace"', '⌫');
					else h += btn('', 'data-c="' + esc(ch) + '"', esc(ch));
				});
				h += '</div>';
			});
			var multi = field && field.multi, enter = field && field.enter;
			h += '<div class="' + p + '__row">' +
				btn(p + '__k--fn ' + p + '__k--wide', 'data-k="mode"', mode === 'num' ? (lang === 'en' ? 'ABC' : 'АБВ') : '123') +
				btn(p + '__k--fn ' + p + '__k--wide', 'data-k="lang"', NAMES[lang]) +
				btn(p + '__k--space', 'data-k="space"', NAMES[lang].toLowerCase()) +
				btn(p + '__k--fn ' + p + '__k--punct', 'data-c=","', ',') +
				btn(p + '__k--fn ' + p + '__k--punct', 'data-k="punct"', '.') +
				(multi ? btn(p + '__k--fn ' + p + '__k--punct', 'data-k="nl" aria-label="New line"', '↵') : '') +
				btn(p + '__k--send', 'data-k="send" aria-label="Send"', enter ? enter : multi ? '↑' : '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>') + '</div>';
			keys.innerHTML = h;
			keys.className = p + '__keys' + (mode === 'abc' && lang !== 'en' ? ' ' + p + '__rows-11' : '');
			letters = mode === 'abc' ? Array.prototype.slice.call(keys.querySelectorAll('[data-c]')).filter(function (b) { return b.getAttribute('data-c') !== ','; }) : [];
			shiftB = keys.querySelector('[data-k="shift"]'); punctB = keys.querySelector('[data-k="punct"]'); sendB = keys.querySelector('[data-k="send"]');
			rects = null; setShift(shift, true); refresh();
		}
		function setShift(on, force) {
			if (on === shift && !force) return; shift = on;
			var up = on && mode === 'abc';
			letters.forEach(function (b) { var c = b.getAttribute('data-c'); b.textContent = up ? c.toUpperCase() : c; });
			if (shiftB) shiftB.classList.toggle('is-on', up);
		}
		function autoCap() { if (field && field.kbLang === 'en' && field.native.type !== 'text') return false; var v = val(); return !v.trim() || /[.!?\n]\s*$/.test(v); }
		function refresh() {
			if (punctB) { var q = mode === 'abc' && isQ(val()) ? '?' : '.'; if (punctB.textContent !== q) punctB.textContent = q; }
			if (raf) return;
			raf = requestAnimationFrame(function () {
				raf = 0;
				var list = mode === 'abc' && !(field && (field.mask || field.native.type === 'email')) ? suggest(val(), lang, o.context ? o.context() : '') : [], order = [list[1], list[0], list[2]];
				for (var i = 0; i < 3; i++) { var t = order[i] || ''; if (sb[i].textContent !== t) sb[i].textContent = t; sb[i].disabled = !t; }
			});
		}
		function changed() { refresh(); }
		function insert(c) {
			var v = val();
			if (/^[.,!?;:]$/.test(c) && /\S $/.test(v)) v = v.slice(0, -1);
			v += shift && mode === 'abc' ? c.toUpperCase() : c;
			if (mode === 'abc' && /^[.,!?]$/.test(c)) v += ' ';
			setVal(v); sugJust = false;
			if (mode === 'abc') setShift(/^[.!?]$/.test(c));
			changed();
		}
		function act(k) {
			var v = val();
			if (k === 'space') {
				var now = Date.now();
				if (sugJust) { sugJust = false; lastSpace = now; return; }
				if (mode === 'abc' && now - lastSpace < 450 && /[^\s.,!?] $/.test(v)) { setVal(v.slice(0, -1) + '. '); setShift(true); lastSpace = 0; }
				else { setVal(v + ' '); lastSpace = now; if (mode === 'num') { mode = 'abc'; draw(); } setShift(autoCap()); }
			} else if (k === 'punct') { insert(punctB ? punctB.textContent : '.'); return; }
			else if (k === 'nl') { setVal(v + '\n'); setShift(true); }
			else if (k === 'bksp' && hasSel()) { setVal(v); sugJust = false; }
			else if (k === 'bksp') { setVal(Array.from(v).slice(0, -1).join('')); sugJust = false; if (mode === 'abc') setShift(autoCap()); }
			else if (k === 'shift') { setShift(!shift); return; }
			else if (k === 'mode') { mode = mode === 'num' ? 'abc' : 'num'; draw(); return; }
			else if (k === 'lang') { lang = ORDER[(ORDER.indexOf(lang) + 1) % ORDER.length]; ls('al_kbd_lang', lang); mode = 'abc'; draw(); return; }
			else if (k === 'send') { var full = field ? field.value : v; learn(full); if (field && field.onEnter) field.onEnter(full); return; }
			changed();
		}
		function bkspWord() { setVal(val().replace(/\s+$/, '').replace(/[^\s]+$/, '')); if (mode === 'abc') setShift(autoCap()); changed(); }
		function pick(word) { var P = parse(val()); setVal(P.before + word + ' '); sugJust = true; setShift(false); changed(); }

		function measure() {
			var kr = keys.getBoundingClientRect();
			rects = Array.prototype.map.call(keys.querySelectorAll('button'), function (b) { var r = b.getBoundingClientRect(); return { b: b, x: r.left - kr.left, y: r.top - kr.top, w: r.width, h: r.height, c: b.getAttribute('data-c') }; });
		}
		function locate(e) {
			if (!rects || !rects.length || !rects[0].w) measure();
			var kr = keys.getBoundingClientRect(), x = e.clientX - kr.left, y = e.clientY - kr.top, best = null, bd = 1e9;
			rects.forEach(function (r) { var dx = Math.max(r.x - x, 0, x - r.x - r.w), dy = Math.max(r.y - y, 0, y - r.y - r.h), d = dx * dx + dy * dy; if (d < bd) { bd = d; best = r; } });
			if (!best || bd > 900) return null;
			if (!best.c || mode !== 'abc' || letters.indexOf(best.b) < 0) return best.b;
			if (!bd && Math.abs(x - best.x - best.w / 2) < best.w * 0.26 && Math.abs(y - best.y - best.h / 2) < best.h * 0.28) return best.b;
			var cur = parse(val()).cur, top = best.b, ts = -1;
			rects.forEach(function (r) {
				if (!r.c || letters.indexOf(r.b) < 0) return;
				var dx = (r.x + r.w / 2 - x) / (r.w * 0.5), dy = (r.y + r.h / 2 - y) / (r.h * 0.55), d2 = dx * dx + dy * dy;
				if (d2 > 7) return;
				var s = Math.exp(-d2 / 2) * Math.pow(prior(lang, cur, r.c), 0.6);
				if (s > ts) { ts = s; top = r.b; }
			});
			return top;
		}
		var popT = 0;
		function popShow(b, label) {
			clearTimeout(popT); var r = null;
			for (var i = 0; i < rects.length; i++) if (rects[i].b === b) { r = rects[i]; break; }
			if (!r) return;
			pop.textContent = label; pop.style.left = (keys.offsetLeft + r.x + r.w / 2) + 'px'; pop.style.top = (keys.offsetTop + r.y - 6) + 'px';
			pop.classList.add('is-on');
		}
		function popHide() { clearTimeout(popT); popT = setTimeout(function () { pop.classList.remove('is-on'); }, 90); }
		var downs = {}, rt = 0, ri = 0;
		function stopRepeat() { clearTimeout(rt); clearInterval(ri); rt = ri = 0; }
		kb.addEventListener('pointerdown', function (e) {
			e.preventDefault();
			if (e.target.closest('.' + p + '__hide')) { hide(); return; }
			if (e.target.closest('.' + p + '__mic')) { if (field && field.onMic) field.onMic(); else voice(); return; }
			var s = e.target.closest('.' + p + '__sug button');
			if (s) { if (s.textContent) { s.classList.add('is-down'); downs[e.pointerId] = s; pick(s.textContent); } return; }
			if (!e.target.closest('.' + p + '__keys')) return;
			var b = locate(e); if (!b) return;
			b.classList.add('is-down'); downs[e.pointerId] = b;
			var c = b.getAttribute('data-c'), k = b.getAttribute('data-k');
			if (c) { insert(c); popShow(b, b.textContent); } else act(k);
			if (navigator.vibrate) { try { navigator.vibrate(3); } catch (er) {} }
			if (k === 'bksp') { var n = 0; stopRepeat(); rt = setTimeout(function () { ri = setInterval(function () { if (++n > 12) bkspWord(); else act('bksp'); }, 75); }, 400); }
		});
		var up = function (e) { var b = downs[e.pointerId]; if (b) { b.classList.remove('is-down'); delete downs[e.pointerId]; } stopRepeat(); popHide(); };
		kb.addEventListener('pointerup', up); kb.addEventListener('pointercancel', up);
		kb.addEventListener('contextmenu', function (e) { e.preventDefault(); });
		window.addEventListener('resize', function () { rects = null; });

		/* Голосовой ввод (Web Speech API), если есть в браузере */
		var rec = null;
		function voice() {
			if (!SR) return;
			if (rec) { rec.stop(); return; }
			rec = new SR(); rec.lang = lang === 'kz' ? 'kk-KZ' : lang === 'ru' ? 'ru-RU' : 'en-US'; rec.interimResults = false; rec.maxAlternatives = 1;
			var base = val();
			mic.classList.add('is-rec');
			rec.onresult = function (ev) { var t = ev.results[0][0].transcript; setVal((base && !/\s$/.test(base) ? base + ' ' : base) + t); changed(); };
			rec.onend = rec.onerror = function () { mic.classList.remove('is-rec'); rec = null; };
			try { rec.start(); } catch (er) { mic.classList.remove('is-rec'); rec = null; }
		}

		function setH() { var h = kb.hidden ? 0 : kb.offsetHeight; document.documentElement.style.setProperty('--kb-h', h + 'px'); document.body.classList.toggle('al-kb-open', !kb.hidden); }
		function show(f) {
			if (field && field !== f) field.el.classList.remove('is-active');
			field = f; f.el.classList.add('is-active');
			if (f.hybrid && document.activeElement !== f.native) { try { f.native.focus({ preventScroll: true }); } catch (e) { f.native.focus(); } }
			if (f.kbLang && ORDER.indexOf(f.kbLang) > -1 && f.kbLang !== lang) { lang = f.kbLang; mode = 'abc'; }
			if (f.num) mode = 'num'; else if (mode === 'num' && f.kbLang) mode = 'abc';
			var wasHidden = kb.hidden || !!hT; clearTimeout(hT); hT = 0; kb.hidden = false; draw(); setShift(autoCap(), true);
			if (wasHidden) { kb.classList.add('is-enter'); void kb.offsetHeight; requestAnimationFrame(function () { kb.classList.remove('is-enter'); }); }
			setH();
			if (wasHidden && o.onShow) o.onShow(f);
			reveal(f);
		}
		/* Поле над клавиатурой: прокрутить так, чтобы оно было видно с отступом */
		var guard = 0;
		function scroller(el) { for (var n = el.parentElement; n && n !== document.body; n = n.parentElement) { var cs = getComputedStyle(n); if (/(auto|scroll)/.test(cs.overflowY) && n.scrollHeight > n.clientHeight + 4) return n; } return null; }
		function reveal(f) {
			setTimeout(function () {
				if (!field || field !== f || kb.hidden) return;
				var r = f.el.getBoundingClientRect(), kh = kb.offsetHeight, vh = window.visualViewport ? visualViewport.height : innerHeight, top = 76, bot = vh - kh - 24, d = 0;
				if (r.bottom > bot) d = r.bottom - bot; else if (r.top < top) d = r.top - top;
				if (!d || f.el.closest('.alc-bottom')) return; // чат сам держит поле над клавиатурой
				guard = Date.now(); var sc = scroller(f.el);
				if (sc) sc.scrollBy({ top: d, behavior: 'smooth' }); else window.scrollBy({ top: d, behavior: 'smooth' });
			}, 60);
		}
		/* поле ушло из виду (человек прокрутил страницу) — клавиатура закрывается */
		document.addEventListener('scroll', function () {
			if (kb.hidden || !field || Date.now() - guard < 900 || field.el.closest('.alc-bottom')) return;
			var r = field.el.getBoundingClientRect(), vh = window.visualViewport ? visualViewport.height : innerHeight;
			if (r.bottom < 0 || r.top > vh - kb.offsetHeight) hide();
		}, true);
		var hT = 0;
		function hide() {
			if (kb.hidden) return;
			if (field) field.el.classList.remove('is-active');
			kb.classList.add('is-enter');
			document.documentElement.style.setProperty('--kb-h', '0px'); document.body.classList.remove('al-kb-open');
			hT = setTimeout(function () { kb.hidden = true; kb.classList.remove('is-enter'); hT = 0; }, 320);
			if (o.onHide) o.onHide();
		}
		/* тап вне клавиатуры и поля — спрятать */
		document.addEventListener('pointerdown', function (e) {
			if (kb.hidden) return;
			if (kb.contains(e.target) || (field && field.el.contains(e.target)) || e.target.closest('[data-kb-keep]')) return;
			hide();
		}, true);
		return {
			el: kb, show: show, hide: hide, isOpen: function () { return !kb.hidden && !hT; }, setVal: function (v) { setVal(v); changed(); }, current: function () { return field; },
			bind: function (f) {
				if (f.hybrid) {
					f.el.addEventListener('focus', function () { if (field !== f || kb.hidden || hT) show(f); });
					f.el.addEventListener('click', function () { if (field !== f || kb.hidden || hT) show(f); });
					f.el.addEventListener('input', function () { if (field === f) changed(); });
					return f;
				}
				f.el.addEventListener('click', function () { show(f); }); f.el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); show(f); } }); return f; },
			learn: learn
		};
	}

	/* На телефоне — клавиатура сайта (казахские буквы, подсказки) в гибридном поле: курсор, выделение и родное меню
	   «Вставить · Скопировать» — как у системной. ui.vkb = false (или ?nokb=1) — системная клавиатура телефона,
	   ui.vkb = 'classic' — старое поле без курсора. */
	var CF = window.ALASH_CONFIG || {}, UIV = CF.ui ? CF.ui.vkb : undefined, vkb = UIV !== false && UIV !== 0 && UIV !== '0';
	var HYB = UIV !== 'classic';
	var touch = vkb && window.matchMedia('(pointer: coarse)').matches && !window.matchMedia('(any-pointer: fine)').matches && !/[?&]nokb=1/.test(location.search);

	/* Страховка: на телефоне ни одно текстовое поле не должно получать фокус (иначе откроется системная клавиатура) */
	if (touch) {
		document.addEventListener('focusin', function (e) {
			var t = e.target;
			if (t && t.hasAttribute && (t.hasAttribute('data-native') || t.hasAttribute('data-kbh'))) return; // логин и пароль — системная клавиатура (автозаполнение паролей)
			if (t && (t.tagName === 'TEXTAREA' || (t.tagName === 'INPUT' && /^(text|search|email|tel|url|number|password|)$/.test(t.type || '')) || t.isContentEditable)) { t.blur(); }
		}, true);
	}

	window.ALKB = { touch: touch, VField: VField, Keyboard: Keyboard, suggest: suggest, learn: learn, isQ: isQ };
})();
