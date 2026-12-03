/* OSCAR CLINIC — приложение врача и регистратуры (без библиотек; jsQR подгружается для сканера). */
(function () {
	'use strict';
	var B = window.OCD || {};
	var app = document.getElementById('app');
	var S = null;           // boot: me, doctors, schema…
	var dayDate = today(), dayDoctor = '';
	var timers = [];

	/* ---------------- утилиты ---------------- */
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function $(s, r) { return (r || document).querySelector(s); }
	function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
	function today(off) { var d = new Date(); d.setDate(d.getDate() + (off || 0)); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
	function d(s) { return s ? new Date(String(s).replace(' ', 'T')) : null; }
	var MON = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'], WD = ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'];
	function dd(s) { var x = d(s); return x ? x.getDate() + ' ' + MON[x.getMonth()] + (x.getFullYear() !== new Date().getFullYear() ? ' ' + x.getFullYear() : '') : ''; }
	function hm(s) { var x = d(s); return x ? ('0' + x.getHours()).slice(-2) + ':' + ('0' + x.getMinutes()).slice(-2) : ''; }
	function initials(n) { n = String(n || '').trim().split(/\s+/); return (((n[0] || '')[0] || '') + ((n[1] || '')[0] || '')).toUpperCase(); }
	function ava(n, photo, cls) { return '<span class="ava ' + (cls || '') + '">' + (photo ? '<img src="' + esc(photo) + '" alt="">' : esc(initials(n))) + '</span>'; }
	function toast(m) { var e = document.createElement('div'); e.className = 'toast'; e.textContent = m; document.body.appendChild(e); setTimeout(function () { e.remove(); }, 2600); }
	var P = {
		cal: '<rect x="3" y="4.5" width="18" height="16.5" rx="3"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
		users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.6-5.5 6.5-5.5s5.5 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5c2 .6 3.2 2.5 3.5 5.5"/>',
		qr: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>',
		chat: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-5 4v-4.2A2.5 2.5 0 0 1 4 13.5z"/>',
		more: '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
		back: '<path d="m15 5-7 7 7 7"/>', l: '<path d="m15 5-7 7 7 7"/>', r: '<path d="m9 5 7 7-7 7"/>', x: '<path d="M6 6l12 12M18 6 6 18"/>', plus: '<path d="M12 5v14M5 12h14"/>',
		search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>', send: '<path d="M5 12h13M13 6l6 6-6 6"/>', phone: '<path d="M5 3.5h3.5l1.5 4.5-2.2 1.5a12 12 0 0 0 6.7 6.7l1.5-2.2 4.5 1.5V19a1.5 1.5 0 0 1-1.6 1.5A17 17 0 0 1 3.5 5.1 1.5 1.5 0 0 1 5 3.5z"/>',
		star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>', chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', sms: '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 10h8"/>', id: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2.2"/><path d="M14 10h4M14 14h4M6 16c.6-1.5 1.7-2.2 3-2.2s2.4.7 3 2.2"/>'
	};
	function ic(n, s) { return '<svg width="' + (s || 22) + '" height="' + (s || 22) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (P[n] || '') + '</svg>'; }
	var ST = { planned: ['Записан', 'pill--gold'], confirmed: ['Подтверждён', 'pill--blue'], arrived: ['Пришёл', 'pill--green'], done: ['Принят', ''], canceled: ['Отменён', 'pill--red'], noshow: ['Не пришёл', 'pill--red'] };
	function st(s) { var x = ST[s] || [s, '']; return '<span class="pill ' + x[1] + '">' + esc(x[0]) + '</span>'; }

	function api(path, opt) {
		opt = opt || {};
		var url = (opt.wp ? B.wp : B.rest) + path;
		if (opt.query) { var q = Object.keys(opt.query).filter(function (k) { return opt.query[k] !== '' && opt.query[k] != null; }).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(opt.query[k]); }).join('&'); if (q) url += (url.indexOf('?') === -1 ? '?' : '&') + q; }
		return fetch(url, { method: opt.body ? 'POST' : 'GET', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': B.nonce }, body: opt.body ? JSON.stringify(opt.body) : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { if (r.status === 401) location.reload(); throw new Error((j && j.message) || 'Ошибка ' + r.status); } return j; }); });
	}
	function clearTimers() { timers.forEach(clearInterval); timers = []; stopCam(); }

	function sheet(title, body, mount) {
		closeSheet();
		var el = document.createElement('div'); el.className = 'sheet'; el.id = 'sheet';
		el.innerHTML = '<div class="sheet__scrim" data-x></div><div class="sheet__panel"><div class="sheet__head"><h3>' + esc(title) + '</h3><button class="ib" data-x>' + ic('x', 18) + '</button></div>' + body + '</div>';
		document.body.appendChild(el);
		el.addEventListener('click', function (e) { if (e.target.closest('[data-x]')) closeSheet(); });
		if (mount) mount(el);
	}
	function closeSheet() { var s = $('#sheet'); if (s) s.remove(); }

	/* ---------------- каркас ---------------- */
	function route() { var h = (location.hash || '#/day').slice(2).split('/'); return { name: h[0] || 'day', a: h[1] || '', b: h[2] || '' }; }
	function shell(title, inner, opt) {
		opt = opt || {};
		var r = route().name;
		var nav = [['day', 'cal', 'День'], ['patients', 'users', 'Пациенты'], ['scan', 'qr', 'Сканер'], ['inbox', 'chat', 'Сообщения', S.unread], ['more', 'more', 'Ещё', S.alerts]];
		var side = '<aside class="side"><div class="side__brand"><img src="' + esc(B.mark) + '" width="28" alt="">Oscar Clinic</div>' + nav.map(function (n) { return '<a href="#/' + n[0] + '" class="' + (r === n[0] ? 'on' : '') + '">' + ic(n[1], 20) + n[2] + (n[3] ? '<span class="badge">' + n[3] + '</span>' : '') + '</a>'; }).join('') + '</aside>';
		var tabs = '<nav class="tabs" data-lg="1" data-lg-edge="14" data-lg-scale="24">' + nav.map(function (n) { return n[0] === 'scan' ? '<a href="#/scan" aria-label="Сканер"><span class="scan">' + ic('qr', 24) + '</span></a>' : '<a href="#/' + n[0] + '" class="' + (r === n[0] ? 'on' : '') + '">' + ic(n[1], 23) + '<span>' + n[2] + '</span>' + (n[3] ? '<span class="badge">' + n[3] + '</span>' : '') + '</a>'; }).join('') + '</nav>';
		var top = '<header class="top"><div class="top__row">' + (opt.back ? '<button class="ib" data-act="back">' + ic('back', 20) + '</button>' : '') + '<h1>' + esc(title) + (opt.sub ? '<small>' + esc(opt.sub) + '</small>' : '') + '</h1>' + (opt.right || '') + '</div></header>';
		app.innerHTML = '<div class="layout">' + side + '<div class="main">' + top + '<div class="wrap view">' + inner + '</div></div></div>' + tabs;
	}

	function render() {
		clearTimers(); closeSheet();
		var r = route();
		var v = { day: vDay, patients: vPatients, p: vPatient, scan: vScan, inbox: vInbox, t: vThread, more: vMore, feedback: vFeedback, stats: vStats, campaign: vCampaign, mycard: vMyCard };
		(v[r.name] || vDay)(r.a, r.b);
		window.scrollTo(0, 0);
	}

	/* ---------------- День ---------------- */
	function vDay() {
		var me = S.me, x = d(dayDate + ' 00:00');
		var title = dayDate === today() ? 'Сегодня' : dayDate === today(1) ? 'Завтра' : dayDate === today(-1) ? 'Вчера' : WD[x.getDay()] + ', ' + dd(dayDate);
		var right = '<button class="ib" data-act="dd" data-v="-1">' + ic('l', 18) + '</button><button class="ib" data-act="dd" data-v="1">' + ic('r', 18) + '</button>';
		var html = '';
		if (S.alerts) html += '<a class="banner" href="#/feedback">⚠️ Требуют внимания: ' + S.alerts + ' (жалоба или плохое самочувствие)</a>';
		if (me.reception) {
			html += '<select class="in" id="dayDoc" style="margin-bottom:12px"><option value="">Все врачи</option>' + S.doctors.map(function (x) { return '<option value="' + esc(x.id) + '"' + (dayDoctor === x.id ? ' selected' : '') + '>' + esc(x.name) + '</option>'; }).join('') + '</select>';
		} else if (!me.doctor) {
			html += '<div class="banner banner--gold">Ваш аккаунт не привязан к карточке врача. Попросите администратора: приложение → Ещё → Пользователи → выбрать врача.</div>';
		}
		html += '<div id="dayList"><div class="empty">Загрузка…</div></div>';
		shell(title, html, { right: right, sub: dayDate !== today() ? '' : WD[x.getDay()] + ', ' + dd(dayDate) });
		var dsel = $('#dayDoc'); if (dsel) dsel.addEventListener('change', function () { dayDoctor = dsel.value; loadDay(); });
		loadDay();
		timers.push(setInterval(function () { if (!document.hidden) loadDay(true); }, 60000));
	}
	function loadDay(quiet) {
		api('staff/day', { query: { date: dayDate, doctor: dayDoctor } }).then(function (r) {
			var box = $('#dayList'); if (!box) return;
			var now = new Date(), html = '';
			if (r.items.length) {
				html += '<div class="box">' + r.items.map(function (v) {
					var late = d(v.starts) < now && (v.status === 'planned' || v.status === 'confirmed');
					return '<a class="row" href="#/p/' + v.patient_id + '"><span class="time">' + hm(v.starts) + '</span><span class="row__g"><span class="row__t" style="display:block">' + esc(v.patient.name) + (v.patient.age ? ', ' + v.patient.age : '') + '</span><span class="row__s" style="display:block">' + esc(v.service || '') + (S.me.reception && v.doctor_name ? ' · ' + esc(v.doctor_name) : '') + '</span></span>' + (late ? '<span class="pill pill--orange">Ожидаем</span>' : st(v.status)) + (v.surgery ? ' <span class="pill pill--blue">Опер.</span>' : '') + '</a>';
				}).join('') + '</div>';
				var cnt = { arrived: 0, done: 0 }; r.items.forEach(function (v) { if (cnt[v.status] !== undefined) cnt[v.status]++; });
				html = '<p class="muted small" style="margin:0 4px 8px">Записей: ' + r.items.length + ' · пришли: ' + cnt.arrived + ' · приняты: ' + cnt.done + '</p>' + html;
			} else {
				html += '<div class="box empty">На этот день записей нет' + (S.amo ? '' : '<br><small>amoCRM не подключена — записи добавляются вручную в карте пациента.</small>') + '</div>';
			}
			if (r.pending && r.pending.length) {
				html += '<div class="sec">Заявки из кабинета · без даты</div><div class="box">' + r.pending.map(function (v) {
					return '<a class="row" href="#/p/' + v.patient_id + '"><span class="row__g"><span class="row__t" style="display:block">' + esc(v.patient.name) + ' · ' + esc(v.patient.phone) + '</span><span class="row__s" style="display:block">' + esc(v.service || '') + (v.doctor_name ? ' → ' + esc(v.doctor_name) : '') + (v.wish ? ' · ' + esc(v.wish) : '') + '</span></span><span class="pill pill--gold">Новая</span></a>';
				}).join('') + '</div>';
			}
			box.innerHTML = html;
		}).catch(function (e) { if (!quiet) toast(e.message); });
	}

	/* ---------------- Пациенты ---------------- */
	var lastQ = '';
	function vPatients() {
		shell('Пациенты', '<div class="search">' + ic('search', 20) + '<input class="in" id="q" type="search" placeholder="ФИО или телефон" value="' + esc(lastQ) + '"></div>'
			+ (S.me.reception ? '<button class="btn btn--block" data-act="newp" style="margin-bottom:12px">' + ic('plus', 18) + 'Новый пациент</button>' : '')
			+ '<div id="plist"><div class="box empty">Загрузка…</div></div>', { sub: S.me.reception ? 'Все пациенты клиники' : 'Мои пациенты' });
		var q = $('#q'), tm;
		var go = function () {
			lastQ = q.value;
			api('staff/patients', { query: { q: q.value } }).then(function (r) {
				var b = $('#plist'); if (!b) return;
				b.innerHTML = r.items.length ? '<div class="box">' + r.items.map(function (p) {
					return '<a class="row" href="#/p/' + p.id + '">' + ava(p.name) + '<span class="row__g"><span class="row__t" style="display:block">' + esc(p.name) + (p.age ? ', ' + p.age : '') + '</span><span class="row__s" style="display:block">' + esc(p.phone) + (p.last_visit ? ' · был ' + esc(dd(p.last_visit)) : '') + '</span></span>' + (p.registered ? '<span class="pill pill--green">Кабинет</span>' : '') + '</a>';
				}).join('') + '</div>' : '<div class="box empty">' + (q.value ? 'Никого не нашли' : 'Пока нет пациентов. Пациенты появляются, когда регистрируются в кабинете, записываются к вам или показывают QR.') + '</div>';
			}).catch(function (e) { toast(e.message); });
		};
		q.addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(go, 300); });
		go();
	}
	function newPatient() {
		sheet('Новый пациент', '<form id="f-np"><label class="f"><span>ФИО</span><input class="in" name="name" required></label><label class="f"><span>Телефон</span><input class="in" name="phone" type="tel" placeholder="+7 7__ ___ __ __" required></label><label class="f"><span>Дата рождения</span><input class="in" type="date" name="birth"></label><label class="f"><span>Филиал</span><select class="in" name="city"><option value="almaty">Алматы</option><option value="shymkent">Шымкент</option></select></label><p class="muted small" style="margin-bottom:12px">Пациент потом войдёт в кабинет по SMS на этот номер и увидит свои записи и заключения.</p><button class="btn btn--gold btn--block">Создать</button></form>', function (el) {
			$('#f-np', el).addEventListener('submit', function (e) {
				e.preventDefault(); var f = e.target;
				api('staff/patients', { body: { name: f.name.value, phone: f.phone.value, birth: f.birth.value, city: f.city.value } }).then(function (r) { closeSheet(); if (r.exists) toast('Пациент с таким номером уже есть'); location.hash = '#/p/' + r.id; }).catch(function (er) { toast(er.message); });
			});
		});
	}

	/* ---------------- Карта пациента ---------------- */
	var pTab = 'main', PC = null;
	function vPatient(id, tab) {
		if (tab) pTab = tab;
		shell('Пациент', '<div class="empty">Загрузка…</div>', { back: true });
		api('staff/patient/' + id).then(function (r) { PC = r; drawPatient(); }).catch(function (e) { $('.view').innerHTML = '<div class="box empty">' + esc(e.message) + '</div>'; });
	}
	function drawPatient() {
		var p = PC.patient;
		var tabs = [['main', 'Обзор'], ['rec', 'Осмотры'], ['chat', 'Переписка'], ['fb', 'Отзывы']];
		var html = '<div class="box pad" style="display:flex;gap:14px;align-items:center">' + ava(p.name, '', 'ava--lg') + '<div class="row__g"><b style="font-size:18px">' + esc(p.name) + '</b><div class="muted small">' + (p.age !== null ? p.age + ' лет · ' : '') + (p.gender === 'f' ? 'жен. · ' : p.gender === 'm' ? 'муж. · ' : '') + (p.city === 'shymkent' ? 'Шымкент' : 'Алматы') + '</div><div class="small" style="margin-top:4px">' + (p.registered ? '<span class="pill pill--green">Кабинет</span> ' : '<span class="pill">Без кабинета</span> ') + '</div></div><a class="ib" href="tel:+' + esc(p.phone_raw) + '" aria-label="Позвонить">' + ic('phone', 18) + '</a></div>'
			+ '<div class="seg" style="margin:12px 0">' + tabs.map(function (t) { return '<button data-act="ptab" data-v="' + t[0] + '" class="' + (pTab === t[0] ? 'on' : '') + '">' + t[1] + '</button>'; }).join('') + '</div><div id="ptab"></div>';
		shell(p.name, html, { back: true, sub: p.phone });
		({ main: pMain, rec: pRec, chat: pChat, fb: pFb }[pTab] || pMain)();
	}
	function pMain() {
		var p = PC.patient, mc = PC.medcard || {}, html = '';
		var alerts = [];
		if (mc.allergy) alerts.push('Аллергия: ' + mc.allergy);
		if (mc.thinners) alerts.push('Принимает антикоагулянты');
		if (mc.pregnancy) alerts.push('Беременность / ГВ');
		if ((mc.chronic || []).indexOf('diabetes') !== -1) alerts.push('Диабет');
		if (alerts.length) html += '<div class="banner">⚠️ ' + esc(alerts.join(' · ')) + '</div>';
		html += adherence();
		var am = (PC.feedback || []).filter(function (f) { return f.kind === 'amsler'; })[0];
		if (am) html += '<div class="box pad" style="margin-bottom:12px;display:flex;gap:10px;align-items:center">' + ic('qr', 18) + '<span class="row__g"><b>Тест Амслера дома</b><span class="muted small" style="display:block">' + esc(dd(am.created)) + ' · ' + amslerTxt(am.data || {}) + '</span></span>' + (am.alert ? '<span class="pill pill--red">Искажения</span>' : '<span class="pill pill--green">Норма</span>') + '</div>';
		html += '<div class="sec">Записи<button data-act="addvisit">+ Запись</button></div>';
		html += PC.visits.length ? '<div class="box">' + PC.visits.map(function (v) {
			return '<button class="row" data-act="visit" data-id="' + v.id + '"><span class="row__g"><span class="row__t" style="display:block">' + (v.starts ? esc(dd(v.starts)) + ', ' + hm(v.starts) : 'Без даты (заявка)') + '</span><span class="row__s" style="display:block">' + esc(v.service || '') + (v.doctor_name ? ' · ' + esc(v.doctor_name) : '') + (v.wish ? ' · ' + esc(v.wish) : '') + '</span></span>' + st(v.status) + '</button>';
		}).join('') + '</div>' : '<div class="box empty">Записей нет</div>';
		html += '<div class="sec">Анкета здоровья (заполняет пациент)</div><div class="box pad">';
		var filled = S.schema.filter(function (s) { var v = mc[s.k]; return v && (!Array.isArray(v) || v.length); });
		html += filled.length ? '<dl class="kv">' + filled.map(function (s) {
			var v = mc[s.k];
			if (s.t === 'bool') v = 'Да';
			else if (s.o) v = (Array.isArray(v) ? v : [v]).map(function (x) { var o = s.o.filter(function (oo) { return oo.v === x; })[0]; return o ? o.ru : x; }).join(', ');
			return '<dt>' + esc(s.ru) + '</dt><dd>' + esc(v) + '</dd>';
		}).join('') + '</dl>' : '<p class="muted small">Пациент ещё не заполнил анкету' + (p.registered ? '' : ' (у него нет кабинета)') + '.</p>';
		html += '</div><div class="sec">Заметка для коллег (пациент не видит)</div><div class="box pad"><textarea class="in" id="note" placeholder="Например: боится уколов, приходит с дочерью">' + esc(p.staff_note || '') + '</textarea><button class="btn btn--sm" style="margin-top:8px" data-act="savenote">Сохранить</button></div>';
		$('#ptab').innerHTML = html;
	}
	/* Соблюдение назначений: отметки пациента в дневнике капель за 7 дней */
	function addD(day, n) { var x = new Date(day + 'T12:00:00'); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); }
	function adherence() {
		var r = (PC.records || []).filter(function (x) { return x.visible && x.data && x.data.drops && x.data.drops.length; })[0];
		if (!r || !PC.patient.registered) return '';
		var start = String(r.created).slice(0, 10), today = PC.today, log = PC.drops || {}, need = 0, got = 0, cells = '';
		for (var k = 6; k >= 0; k--) {
			var day = addD(today, -k), dn = 0, dd2 = 0;
			r.data.drops.forEach(function (x, i) {
				var end = addD(start, (+x.days || 14) - 1);
				if (day < start || day > end) return;
				var t = Math.max(1, +x.times || 1), m = Math.min(t, +((log[day] || {})['r' + r.id + '-' + i] || 0));
				dn += t; dd2 += m;
			});
			need += dn; got += dd2;
			cells += '<i title="' + day + ': ' + dd2 + '/' + dn + '" class="adh__d ' + (!dn ? '' : dd2 >= dn ? 'ok' : dd2 ? 'part' : 'miss') + '"></i>';
		}
		if (!need) return '';
		var pct = Math.round(got / need * 100);
		return '<div class="box pad adh"><div class="row__g"><b>Капли по назначению: ' + pct + '%</b><span class="muted small" style="display:block">Отметки пациента в кабинете за 7 дней (' + got + ' из ' + need + ')</span></div><div class="adh__w">' + cells + '</div></div>';
	}
	function amslerTxt(x) {
		var e = function (k) { return (x[k + '_wavy'] ? 'искривление' : '') + (x[k + '_wavy'] && x[k + '_missing'] ? ', ' : '') + (x[k + '_missing'] ? 'пятна' : '') || 'норма'; };
		return 'OD: ' + e('od') + ' · OS: ' + e('os');
	}
	function recHtml(r) {
		var x = r.data || {}, h = '<div class="rec"><div style="display:flex;justify-content:space-between;gap:8px;align-items:center"><b>' + esc(dd(r.created)) + ' · ' + esc(r.doctor_name || '') + '</b><span>' + (r.visible ? '' : '<span class="pill">Скрыто от пациента</span> ') + (r.control_date ? '<span class="pill pill--gold">Контроль ' + esc(dd(r.control_date)) + '</span>' : '') + '</span></div>';
		if (x.va_od || x.va_os || x.iop_od || x.iop_os || x.ref_od || x.vacc_od) {
			h += '<div class="va"><span></span><span>OD</span><span>OS</span>';
			[['va', 'Visus'], ['vacc', 'Visus c корр.'], ['ref', 'Рефракция'], ['iop', 'ВГД']].forEach(function (k) { if (x[k[0] + '_od'] || x[k[0] + '_os']) h += '<span>' + k[1] + '</span><b>' + esc(x[k[0] + '_od'] || '—') + '</b><b>' + esc(x[k[0] + '_os'] || '—') + '</b>'; });
			h += '</div>';
		}
		[['complaints', 'Жалобы'], ['diagnosis', 'Диагноз'], ['conclusion', 'Заключение'], ['recommend', 'Рекомендации']].forEach(function (k) { if (x[k[0]]) h += '<p><b>' + k[1] + '</b>' + esc(x[k[0]]) + '</p>'; });
		if (x.drops && x.drops.length) h += '<p><b>Назначения</b>' + x.drops.map(function (dr) { return esc(dr.name) + ' — ' + esc(dr.eye) + (dr.times ? ', ' + dr.times + ' р/д' : '') + (dr.days ? ', ' + dr.days + ' дн.' : '') + (dr.note ? ' (' + esc(dr.note) + ')' : ''); }).join('\n') + '</p>';
		var mine = !S.me.doctor || r.doctor_id === S.me.doctor || S.me.reception;
		if (mine) h += '<div class="btns" style="margin-top:8px"><button class="btn btn--sm" data-act="editrec" data-id="' + r.id + '">Изменить</button><button class="btn btn--sm" data-act="copyrec" data-id="' + r.id + '">Повторить назначения</button></div>';
		return h + '</div>';
	}
	function pRec() {
		$('#ptab').innerHTML = '<button class="btn btn--gold btn--block" data-act="newrec">' + ic('plus', 18) + 'Новый осмотр</button><div class="sec">История</div>' + (PC.records.length ? '<div class="box">' + PC.records.map(recHtml).join('') + '</div>' : '<div class="box empty">Осмотров пока нет</div>');
	}

	function recForm(r, copy) {
		r = r || { data: {}, visible: true };
		var x = r.data || {};
		var eye = function (k, label, ph) { return '<span>' + label + '</span><input class="in" name="' + k + '_od" value="' + esc(copy ? '' : x[k + '_od'] || '') + '" placeholder="' + (ph || '') + '"><input class="in" name="' + k + '_os" value="' + esc(copy ? '' : x[k + '_os'] || '') + '" placeholder="' + (ph || '') + '">'; };
		var visits = PC.visits.filter(function (v) { return v.status !== 'canceled'; });
		var todayV = visits.filter(function (v) { return v.starts && v.starts.slice(0, 10) === today(); })[0];
		var vSel = '<select class="in" name="visit_id"><option value="0">Без привязки к записи</option>' + visits.map(function (v) { return '<option value="' + v.id + '"' + ((r.visit_id ? r.visit_id === v.id : todayV && todayV.id === v.id) ? ' selected' : '') + '>' + (v.starts ? esc(dd(v.starts)) + ' ' + hm(v.starts) : 'без даты') + ' · ' + esc(v.service || '') + '</option>'; }).join('') + '</select>';
		var dropRow = function (dr) { dr = dr || {}; return '<div class="dr"><input class="in" name="dn" placeholder="Препарат" value="' + esc(dr.name || '') + '" list="dl-drops"><select class="in" name="de">' + ['OU', 'OD', 'OS'].map(function (e) { return '<option' + (dr.eye === e ? ' selected' : '') + '>' + e + '</option>'; }).join('') + '</select><input class="in" name="dt" type="number" min="0" max="12" placeholder="р/д" value="' + esc(dr.times || '') + '"><input class="in" name="dd" type="number" min="0" max="365" placeholder="дн" value="' + esc(dr.days || '') + '"><button type="button" class="ib" data-act="deldrop">' + ic('x', 14) + '</button></div>'; };
		var drops = (x.drops && x.drops.length ? x.drops : [null]).map(dropRow).join('');
		var vsel = visits.filter(function (v) { return v.id === (r.visit_id || (todayV && todayV.id)); })[0];
		sheet(r.id && !copy ? 'Изменить осмотр' : 'Новый осмотр', '<form id="f-rec">'
			+ '<label class="f"><span>Приём</span>' + vSel + '</label>'
			+ '<div class="eyes"><span></span><b>OD (прав.)</b><b>OS (лев.)</b>' + eye('va', 'Visus', '0.8') + eye('vacc', 'С коррекцией', '1.0') + eye('ref', 'Рефракция', '-2.0') + eye('iop', 'ВГД', '18') + '</div>'
			+ '<label class="f"><span>Жалобы</span><textarea class="in" name="complaints">' + esc(copy ? '' : x.complaints || '') + '</textarea></label>'
			+ '<label class="f"><span>Диагноз</span><textarea class="in" name="diagnosis">' + esc(x.diagnosis || '') + '</textarea></label>'
			+ '<label class="f"><span>Заключение</span><textarea class="in" name="conclusion">' + esc(copy ? '' : x.conclusion || '') + '</textarea></label>'
			+ '<label class="f"><span>Рекомендации (пациент увидит)</span><textarea class="in" name="recommend">' + esc(x.recommend || '') + '</textarea></label>'
			+ '<div class="f"><span>Капли и препараты</span><div class="drops" id="drops">' + drops + '</div><button type="button" class="btn btn--sm" data-act="adddrop">+ Препарат</button>'
			+ '<datalist id="dl-drops"><option>Вигамокс</option><option>Офтаквикс</option><option>Тобрадекс</option><option>Максидекс</option><option>Дексаметазон</option><option>Индоколлир</option><option>Неванак</option><option>Хило‑комод</option><option>Систейн Ультра</option><option>Корнерегель</option><option>Тимолол</option><option>Ксалатан</option><option>Азарга</option><option>Мидриацил</option></datalist></div>'
			+ '<label class="f"><span>Контрольный осмотр</span><input class="in" type="date" name="control_date" value="' + esc(copy ? '' : r.control_date || '') + '"></label>'
			+ '<label class="chk"><input type="checkbox" name="surgery"' + (vsel && vsel.surgery ? ' checked' : '') + '>Была операция — спрашивать пациента о самочувствии (1, 7, 30 день)</label>'
			+ '<label class="chk"><input type="checkbox" name="visible"' + (r.visible ? ' checked' : '') + '>Показать пациенту в кабинете</label>'
			+ '<button class="btn btn--gold btn--block">Сохранить</button>' + (r.id && !copy ? '<button type="button" class="btn btn--red btn--block" style="margin-top:8px" data-act="delrec" data-id="' + r.id + '">Удалить</button>' : '') + '</form>', function (el) {
			el.addEventListener('click', function (e) {
				var a = e.target.closest('[data-act]'); if (!a) return;
				if (a.dataset.act === 'adddrop') $('#drops', el).insertAdjacentHTML('beforeend', dropRow());
				if (a.dataset.act === 'deldrop') a.closest('.dr').remove();
				if (a.dataset.act === 'delrec' && confirm('Удалить осмотр?')) api('staff/record/' + a.dataset.id + '/delete', { body: {} }).then(function (res) { PC.records = res.records; closeSheet(); pRec(); });
			});
			$('#f-rec', el).addEventListener('submit', function (e) {
				e.preventDefault(); var f = e.target, data = {};
				['va', 'vacc', 'ref', 'iop'].forEach(function (k) { data[k + '_od'] = f[k + '_od'].value; data[k + '_os'] = f[k + '_os'].value; });
				['complaints', 'diagnosis', 'conclusion', 'recommend'].forEach(function (k) { data[k] = f[k].value; });
				data.drops = $$('.dr', f).map(function (row) { return { name: $('[name=dn]', row).value, eye: $('[name=de]', row).value, times: $('[name=dt]', row).value, days: $('[name=dd]', row).value }; }).filter(function (x) { return x.name.trim(); });
				var btn = f.querySelector('button.btn--gold'); btn.disabled = true;
				api('staff/patient/' + PC.patient.id + '/record', { body: { rid: r.id && !copy ? r.id : 0, visit_id: +f.visit_id.value, data: data, control_date: f.control_date.value, visible: f.visible.checked, surgery: +f.visit_id.value ? f.surgery.checked : null } })
					.then(function (res) { PC.records = res.records; PC.visits = res.visits; closeSheet(); pTab = 'rec'; drawPatient(); toast('Осмотр сохранён'); })
					.catch(function (er) { btn.disabled = false; toast(er.message); });
			});
		});
	}

	function visitForm(v) {
		v = v || {};
		var dt = v.starts ? v.starts.replace(' ', 'T').slice(0, 16) : '';
		var docs = S.me.reception ? '<label class="f"><span>Врач</span><select class="in" name="doctor"><option value="">—</option>' + S.doctors.map(function (x) { return '<option value="' + esc(x.id) + '"' + (v.doctor_id === x.id || (!v.id && S.me.doctor === x.id) ? ' selected' : '') + '>' + esc(x.name) + '</option>'; }).join('') + '</select></label>' : '';
		sheet(v.id ? 'Запись' : 'Новая запись', '<form id="f-v">'
			+ (v.amo_lead ? '<p class="muted small" style="margin-bottom:10px">Из amoCRM (сделка ' + v.amo_lead + (v.amo_status ? ', этап «' + esc(v.amo_status) + '»' : '') + '). Время и врача лучше менять в amoCRM.</p>' : '')
			+ (v.wish ? '<div class="banner banner--gold">' + esc(v.wish) + '</div>' : '')
			+ '<label class="f"><span>Дата и время</span><input class="in" type="datetime-local" name="starts" value="' + esc(dt) + '"></label>' + docs
			+ '<label class="f"><span>Услуга</span><input class="in" name="service" list="dl-svc" value="' + esc(v.service || '') + '"><datalist id="dl-svc">' + S.services.map(function (s) { return '<option>' + esc(s) + '</option>'; }).join('') + '</datalist></label>'
			+ '<label class="f"><span>Статус</span><select class="in" name="status">' + Object.keys(ST).map(function (k) { return '<option value="' + k + '"' + ((v.status || 'confirmed') === k ? ' selected' : '') + '>' + ST[k][0] + '</option>'; }).join('') + '</select></label>'
			+ '<label class="chk"><input type="checkbox" name="surgery"' + (v.surgery ? ' checked' : '') + '>Операция</label>'
			+ '<button class="btn btn--gold btn--block">Сохранить</button>'
			+ (v.id && v.status !== 'arrived' && v.status !== 'done' ? '<button type="button" class="btn btn--block" style="margin-top:8px" data-act="arrive">✅ Отметить: пришёл</button>' : '')
			+ (v.id ? '<button type="button" class="btn btn--block" style="margin-top:8px" data-act="recfor">Осмотр по этой записи</button>' : '') + '</form>', function (el) {
			var f = $('#f-v', el);
			var save = function (extra) {
				var body = { visit_id: v.id || 0, starts: f.starts.value, service: f.service.value, status: f.status.value, surgery: f.surgery.checked };
				if (f.doctor) body.doctor = f.doctor.value;
				Object.assign(body, extra || {});
				return api('staff/patient/' + PC.patient.id + '/visit', { body: body }).then(function (r) { PC.visits = r.visits; closeSheet(); drawPatient(); });
			};
			f.addEventListener('submit', function (e) { e.preventDefault(); save().catch(function (er) { toast(er.message); }); });
			el.addEventListener('click', function (e) {
				var a = e.target.closest('[data-act]'); if (!a) return;
				if (a.dataset.act === 'arrive') save({ status: 'arrived' }).then(function () { toast('Отмечено: пациент пришёл'); });
				if (a.dataset.act === 'recfor') { closeSheet(); recForm({ data: {}, visible: true, visit_id: v.id }); }
			});
		});
	}

	function pChat() {
		var th = PC.threads;
		if (!th.length) { $('#ptab').innerHTML = '<div class="box empty">Переписка доступна врачу (по своей карточке) и регистратуре.</div>'; return; }
		$('#ptab').innerHTML = '<div class="box">' + th.map(function (x) { return '<a class="row" href="#/t/' + PC.patient.id + '/' + esc(x.id) + '">' + ic('chat', 20) + '<span class="row__g row__t">' + esc(x.name) + '</span>' + ic('r', 16) + '</a>'; }).join('') + '</div>';
	}
	function fbHtml(f, withName) {
		var x = f.data || {};
		if (f.kind === 'amsler') {
			return '<div class="rec"><b>' + (withName ? esc(f.patient_name) + ' · ' : '') + 'Тест Амслера · ' + esc(dd(f.created)) + '</b> ' + (f.alert ? '<span class="pill pill--red">Искажения</span>' : '<span class="pill pill--green">Норма</span>') + '<p>' + amslerTxt(x) + '</p>' + fbActs(f) + '</div>';
		}
		if (f.kind === 'wellbeing') {
			return '<div class="rec"><b>' + (withName ? esc(f.patient_name) + ' · ' : '') + 'Самочувствие · ' + esc(dd(f.created)) + '</b> ' + (f.alert ? '<span class="pill pill--red">Внимание</span>' : '<span class="pill pill--green">Норма</span>')
				+ '<p>Боль ' + (x.pain || 0) + '/10 · зрение: ' + ({ better: 'лучше', same: 'так же', worse: 'хуже' }[x.vision] || '—') + (x.redness ? ' · покраснение' : '') + (x.tearing ? ' · слезотечение' : '') + (x.flashes ? ' · вспышки/пелена' : '') + '</p>' + (x.comment ? '<p>«' + esc(x.comment) + '»</p>' : '') + fbActs(f) + '</div>';
		}
		return '<div class="rec"><b>' + (withName ? esc(f.patient_name) + ' · ' : '') + '<span class="stars">' + '★★★★★'.slice(0, f.rating) + '</span><span class="muted">' + '★★★★★'.slice(f.rating) + '</span> · ' + esc(dd(f.created)) + '</b>' + (f.doctor_name ? '<div class="muted small">' + esc(f.doctor_name) + '</div>' : '')
			+ (x.liked ? '<p><b>Понравилось</b>' + esc(x.liked) + '</p>' : '') + (x.improve ? '<p><b>Улучшить</b>' + esc(x.improve) + '</p>' : '') + fbActs(f) + '</div>';
	}
	function fbActs(f) { return '<div class="btns">' + (f.status === 'new' && f.alert ? '<button class="btn btn--sm" data-act="seen" data-id="' + f.id + '">Обработано</button>' : '') + (location.hash.indexOf('#/p/') === 0 ? '' : '<a class="btn btn--sm" href="#/p/' + f.patient_id + '">Карта пациента</a>') + '</div>'; }
	function pFb() { $('#ptab').innerHTML = PC.feedback.length ? '<div class="box">' + PC.feedback.map(function (f) { return fbHtml(f); }).join('') + '</div>' : '<div class="box empty">Отзывов пока нет</div>'; }

	/* ---------------- Сканер QR ---------------- */
	var cam = null, raf = 0;
	function stopCam() { cancelAnimationFrame(raf); if (cam) { cam.getTracks().forEach(function (t) { t.stop(); }); cam = null; } }
	function loadJsQR() {
		if (window.jsQR) return Promise.resolve();
		return new Promise(function (ok, no) { var s = document.createElement('script'); s.src = B.jsqr; s.onload = ok; s.onerror = no; document.head.appendChild(s); });
	}
	function vScan() {
		shell('Сканер QR', '<div class="scanner"><video id="cam" playsinline muted></video><div class="scanner__msg" id="smsg">Наведите камеру на QR из кабинета пациента</div></div>'
			+ '<p class="muted small" style="text-align:center;margin:12px 0">Пациент открывает кабинет → «Я в клинике». Карта откроется сама, запись отметится «пришёл», врач получит уведомление.</p>'
			+ '<form id="f-code" class="btns"><input class="in" name="code" placeholder="Или вставьте код OCC1-…" style="flex:1"><button class="btn">Открыть</button></form>');
		var done = false;
		var handle = function (code) {
			if (done) return; done = true; stopCam();
			$('#smsg').textContent = 'Проверяю…';
			api('staff/scan', { body: { code: code } }).then(function (r) {
				toast(r.arrived ? '✅ ' + r.name + ' — отмечен приход' : r.name + ' — записи на сегодня нет');
				location.hash = '#/p/' + r.id;
			}).catch(function (e) { toast(e.message); done = false; setTimeout(vScan, 1500); });
		};
		$('#f-code').addEventListener('submit', function (e) { e.preventDefault(); if (e.target.code.value.trim()) handle(e.target.code.value.trim()); });
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { $('#smsg').textContent = 'Камера недоступна в этом браузере'; return; }
		navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false }).then(function (stream) {
			cam = stream; var v = $('#cam'); if (!v) return stopCam();
			v.srcObject = stream; v.play();
			var useBD = 'BarcodeDetector' in window, bd = null;
			if (useBD) { try { bd = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { useBD = false; } }
			var cv = document.createElement('canvas'), cx = cv.getContext('2d', { willReadFrequently: true });
			var tick = function () {
				if (!cam || done) return;
				if (v.readyState === v.HAVE_ENOUGH_DATA) {
					if (useBD) {
						bd.detect(v).then(function (c) { if (c.length) handle(c[0].rawValue); else raf = requestAnimationFrame(tick); }).catch(function () { useBD = false; raf = requestAnimationFrame(tick); });
						return;
					}
					if (window.jsQR) {
						cv.width = v.videoWidth; cv.height = v.videoHeight; cx.drawImage(v, 0, 0);
						var res = window.jsQR(cx.getImageData(0, 0, cv.width, cv.height).data, cv.width, cv.height, { inversionAttempts: 'dontInvert' });
						if (res && res.data) return handle(res.data);
					}
				}
				raf = requestAnimationFrame(tick);
			};
			(useBD ? Promise.resolve() : loadJsQR()).then(tick);
		}).catch(function () { $('#smsg').textContent = 'Нет доступа к камере. Разрешите камеру в настройках браузера.'; });
	}

	/* ---------------- Сообщения ---------------- */
	function vInbox() {
		shell('Сообщения', '<div id="ilist"><div class="box empty">Загрузка…</div></div>', { sub: S.me.reception ? (S.me.doctor ? 'Мои пациенты и регистратура' : 'Регистратура') : 'Мои пациенты' });
		var load = function () {
			api('staff/inbox').then(function (r) {
				var b = $('#ilist'); if (!b) return;
				b.innerHTML = r.items.length ? '<div class="box">' + r.items.map(function (x) {
					return '<a class="row" href="#/t/' + x.patient_id + '/' + esc(x.doctor_id) + '">' + ava(x.name) + '<span class="row__g"><span class="row__t" style="display:block">' + esc(x.name) + ' <span class="pill" style="font-size:10px">' + esc(x.channel) + '</span></span><span class="row__s" style="display:block">' + (x.last && x.last.sender !== 'p' ? 'Вы: ' : '') + esc(x.last ? x.last.body : '') + '</span></span>' + (x.unread ? '<span class="badge">' + x.unread + '</span>' : '<span class="muted small">' + esc(x.last ? hm(x.last.created) : '') + '</span>') + '</a>';
				}).join('') + '</div>' : '<div class="box empty">Сообщений пока нет</div>';
			}).catch(function (e) { toast(e.message); });
		};
		load(); timers.push(setInterval(function () { if (!document.hidden) load(); }, 20000));
	}
	var QUICK = ['Здравствуйте! Получил(а) ваше сообщение, посмотрю и отвечу.', 'Продолжайте закапывать по схеме.', 'Пожалуйста, приходите на осмотр — запишитесь в кабинете или позвоните.', 'Это нормально в первые дни после операции.', 'Срочно приезжайте в клинику или позвоните.'];
	function vThread(pid, doc) {
		shell('Переписка', '<div class="chat" id="chat"><div class="empty">Загрузка…</div></div><form class="composer" id="f-m"><div class="tpl">' + QUICK.map(function (q) { return '<button type="button" data-q="' + esc(q) + '">' + esc(q.length > 38 ? q.slice(0, 36) + '…' : q) + '</button>'; }).join('') + '</div><div class="composer__box"><textarea name="body" rows="1" placeholder="Ответ пациенту…"></textarea><button class="send">' + ic('send', 20) + '</button></div></form>',
			{ back: true, sub: doc === 'clinic' ? 'Регистратура' : 'Врач', right: '<a class="ib" href="#/p/' + pid + '" aria-label="Карта">' + ic('id', 18) + '</a>' });
		api('staff/patient/' + pid).then(function (r) { var h = $('.top h1'); if (h) h.firstChild.textContent = r.patient.name; }).catch(function () {});
		var box = $('#chat'), last = 0, f = $('#f-m');
		var paint = function (list, first) {
			if (first) box.innerHTML = list.length ? '' : '<div class="empty">Сообщений нет. Напишите пациенту — он получит SMS.</div>';
			list.forEach(function (m) {
				if (m.id <= last) return; last = m.id;
				var sys = m.sender === 's' && /^✅/.test(m.body), me = m.sender !== 'p';
				box.insertAdjacentHTML('beforeend', '<div class="msg ' + (sys ? 'msg--sys' : me ? 'msg--me' : 'msg--them') + '">' + (me && m.author && !sys ? '<small style="margin:0 0 2px">' + esc(m.author) + '</small>' : '') + esc(m.body) + '<small>' + esc(dd(m.created)) + ' ' + hm(m.created) + (me && !sys ? (m.read_at ? ' · прочитано' : '') : '') + '</small></div>');
			});
			if (list.length) window.scrollTo(0, document.body.scrollHeight);
		};
		var pull = function (first) { return api('staff/messages/' + pid + '/' + doc, { query: { after: first ? 0 : last } }).then(function (r) { paint(r.messages, first); }); };
		pull(true).catch(function (e) { box.innerHTML = '<div class="box empty">' + esc(e.message) + '</div>'; });
		timers.push(setInterval(function () { if (!document.hidden) pull(false).catch(function () {}); }, 7000));
		var ta = f.body; ta.addEventListener('input', function () { ta.style.height = 'auto'; ta.style.height = Math.min(140, ta.scrollHeight) + 'px'; });
		f.addEventListener('click', function (e) { var q = e.target.closest('[data-q]'); if (q) { ta.value = q.dataset.q; ta.focus(); } });
		f.addEventListener('submit', function (e) {
			e.preventDefault(); var body = ta.value.trim(); if (!body) return; ta.value = ''; ta.style.height = '';
			api('staff/messages/' + pid + '/' + doc, { body: { body: body, after: last } }).then(function (r) { paint(r.messages, false); refreshBoot(); }).catch(function (er) { toast(er.message); ta.value = body; });
		});
		ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.matchMedia('(pointer:fine)').matches) { e.preventDefault(); f.requestSubmit(); } });
	}

	/* ---------------- Ещё ---------------- */
	function vMore() {
		var me = S.me, rows = [];
		rows.push(['#/feedback', 'star', 'Отзывы и самочувствие', S.alerts ? '<span class="badge">' + S.alerts + '</span>' : '']);
		if (me.reception) rows.push(['#/stats', 'chart', 'Показатели клиники', '']);
		if (me.senior) rows.push(['#/campaign', 'sms', 'SMS‑рассылка', '']);
		if (me.doctor) rows.push(['#/mycard', 'id', 'Моя карточка на сайте', '']);
		var html = '<div class="box pad" style="display:flex;gap:14px;align-items:center">' + ava(me.name, me.avatar, 'ava--lg') + '<div><b style="font-size:17px">' + esc(me.name) + '</b><div class="muted small">' + (me.admin ? 'Администратор' : me.senior ? 'Старший менеджер' : me.reception ? 'Регистратура' : 'Врач') + (me.card ? ' · ' + esc(me.card.name.ru || '') : '') + '</div></div></div>'
			+ '<div class="box" style="margin-top:12px">' + rows.map(function (r) { return '<a class="row" href="' + r[0] + '">' + ic(r[1], 20) + '<span class="row__g row__t">' + r[2] + '</span>' + r[3] + ic('r', 16) + '</a>'; }).join('') + '</div>'
			+ '<div class="box" style="margin-top:12px">' + (S.adminUrl && (me.reception || me.senior || me.admin) ? '<a class="row" href="' + esc(S.adminUrl) + '"><span class="row__g row__t">Админка сайта</span>' + ic('r', 16) + '</a>' : '') + '<a class="row" href="' + esc(S.cabinet) + '" target="_blank" rel="noopener"><span class="row__g row__t">Кабинет пациента (как видят пациенты)</span>' + ic('r', 16) + '</a><a class="row" href="' + esc(B.logout) + '" style="color:var(--red)"><span class="row__g row__t">Выйти</span></a></div>'
			+ '<p class="muted small" style="text-align:center;margin-top:16px">Установить на телефон: iPhone — «Поделиться» → «На экран „Домой“»; Android — ⋮ → «Установить приложение».</p>';
		shell('Ещё', html);
	}
	function vFeedback() {
		shell('Отзывы и самочувствие', '<div class="seg" style="margin-bottom:12px"><button data-act="fbf" data-v="" class="on">Все</button><button data-act="fbf" data-v="1">Требуют внимания</button></div><div id="fb"><div class="empty">Загрузка…</div></div>', { back: true });
		loadFb('');
	}
	function loadFb(alert) {
		api('staff/feedback', { query: { alert: alert } }).then(function (r) {
			var b = $('#fb'); if (!b) return;
			var avg = r.avg.length ? '<div class="box" style="margin-bottom:12px">' + r.avg.map(function (a) { return '<div class="row"><span class="row__g row__t">' + esc(a.name) + '</span><b class="stars">★ ' + esc(a.avg) + '</b><span class="muted small">' + a.n + ' отз.</span></div>'; }).join('') + '</div>' : '';
			b.innerHTML = avg + (r.items.length ? '<div class="box">' + r.items.map(function (f) { return fbHtml(f, true); }).join('') + '</div>' : '<div class="box empty">Пока пусто. Пациенты получают SMS с просьбой оценить приём после визита.</div>');
		}).catch(function (e) { toast(e.message); });
	}
	function vStats() {
		shell('Показатели', '<div id="st"><div class="empty">Загрузка…</div></div>', { back: true });
		api('staff/stats').then(function (s) {
			var k = function (v, l) { return '<div class="kpi"><b>' + esc(v) + '</b><span>' + l + '</span></div>'; };
			$('#st').innerHTML = '<div class="grid">' + k(s.patients, 'пациентов в базе') + k(s.registered, 'с личным кабинетом') + k(s.new_month, 'новых за месяц') + k(s.active_week, 'заходили за неделю')
				+ k(s.upcoming, 'предстоящих записей') + k(s.cab_bookings, 'заявок из кабинета (мес.)') + k(s.returning_pct + '%', 'вернулись повторно') + k(s.rating ? '★ ' + s.rating : '—', 'средняя оценка')
				+ k(s.noshow_month, 'не пришли (мес.)') + k(s.lost_year, 'не были больше года') + k(s.sms_month, 'SMS за месяц') + k(s.referrals, 'пришли по коду друга') + '</div>'
				+ '<p class="muted small" style="margin-top:14px">«Не были больше года» — кого вернуть рассылкой: Ещё → SMS‑рассылка.</p>';
		}).catch(function (e) { toast(e.message); });
	}
	function vCampaign() {
		shell('SMS‑рассылка', '<form id="f-c" class="box pad"><label class="f"><span>Кому</span><select class="in" name="months"><option value="0">Всем, кто согласился на SMS</option><option value="6">Не были больше 6 месяцев</option><option value="12" selected>Не были больше года</option><option value="24">Не были больше 2 лет</option></select></label>'
			+ '<label class="f"><span>Филиал</span><select class="in" name="city"><option value="">Оба</option><option value="almaty">Алматы</option><option value="shymkent">Шымкент</option></select></label>'
			+ '<label class="chk"><input type="checkbox" name="registered">Только с личным кабинетом</label>'
			+ '<label class="f"><span>Текст ({name} — имя, {link} — кабинет)</span><textarea class="in" name="text" maxlength="480">{name}, OSCAR CLINIC приглашает на проверку зрения. Запись: {link}</textarea></label>'
			+ '<p class="muted small" id="cnt" style="margin-bottom:12px"></p><button class="btn btn--gold btn--block">Отправить</button></form>'
			+ '<p class="muted small" style="margin-top:12px">Сообщения уходят очередью (≈40 в минуту), ночью (22:00–09:00) не отправляются. Отказавшиеся от SMS в кабинете не получат рассылку.</p>', { back: true });
		var f = $('#f-c');
		var count = function () { api('staff/campaign', { body: { months: f.months.value, city: f.city.value, registered: f.registered.checked } }).then(function (r) { $('#cnt').textContent = 'Получателей: ' + r.count + ' · символов: ' + f.text.value.length + ' (' + Math.max(1, Math.ceil(f.text.value.length / 67)) + ' SMS на человека)'; }); };
		f.addEventListener('change', count); f.text.addEventListener('input', count); count();
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			if (!confirm('Отправить рассылку?')) return;
			api('staff/campaign', { body: { months: f.months.value, city: f.city.value, registered: f.registered.checked, text: f.text.value, send: true } }).then(function (r) { toast('В очереди: ' + r.count); }).catch(function (er) { toast(er.message); });
		});
	}
	function vMyCard() {
		var c = S.me.card;
		if (!c) { shell('Моя карточка', '<div class="box empty">Аккаунт не привязан к врачу</div>', { back: true }); return; }
		shell('Моя карточка', '<div class="box pad" style="display:flex;gap:14px;align-items:center">' + ava(c.name.ru, c.photo, 'ava--lg') + '<div><b>' + esc(c.name.ru) + '</b><div class="muted small">Фото и ФИО меняет администратор</div></div></div>'
			+ '<form id="f-card" class="box pad" style="margin-top:12px"><label class="f"><span>Должность (рус)</span><input class="in" name="role_ru" value="' + esc((c.role || {}).ru || '') + '"></label><label class="f"><span>Лауазымы (қаз)</span><input class="in" name="role_kz" value="' + esc((c.role || {}).kz || '') + '"></label>'
			+ '<label class="f"><span>Практика с</span><input class="in" type="date" name="exp_since" value="' + esc(c.exp_since || '') + '"></label>'
			+ '<label class="f"><span>Образование и опыт (рус)</span><textarea class="in" name="bio_ru" rows="6">' + esc((c.bio || {}).ru || '') + '</textarea></label><label class="f"><span>Білімі мен тәжірибесі (қаз)</span><textarea class="in" name="bio_kz" rows="6">' + esc((c.bio || {}).kz || '') + '</textarea></label>'
			+ '<button class="btn btn--gold btn--block">Сохранить на сайте</button></form>', { back: true });
		$('#f-card').addEventListener('submit', function (e) {
			e.preventDefault(); var f = e.target;
			api('staff/my-card', { body: { item: { role: { ru: f.role_ru.value, kz: f.role_kz.value }, bio: { ru: f.bio_ru.value, kz: f.bio_kz.value }, exp_since: f.exp_since.value } } }).then(function (r) { S = r; toast('Сохранено — карточка на сайте обновлена'); }).catch(function (er) { toast(er.message); });
		});
	}

	/* ---------------- события ---------------- */
	document.addEventListener('click', function (e) {
		var a = e.target.closest('[data-act]'); if (!a || a.closest('#sheet')) return;
		var act = a.dataset.act;
		if (act === 'back') { history.length > 1 ? history.back() : (location.hash = '#/day'); }
		else if (act === 'dd') { var x = d(dayDate + ' 12:00'); x.setDate(x.getDate() + (+a.dataset.v)); dayDate = x.getFullYear() + '-' + ('0' + (x.getMonth() + 1)).slice(-2) + '-' + ('0' + x.getDate()).slice(-2); vDay(); }
		else if (act === 'newp') newPatient();
		else if (act === 'ptab') { pTab = a.dataset.v; drawPatient(); }
		else if (act === 'newrec') recForm();
		else if (act === 'editrec' || act === 'copyrec') { var r = PC.records.filter(function (x) { return x.id === +a.dataset.id; })[0]; recForm(r, act === 'copyrec'); }
		else if (act === 'addvisit') visitForm();
		else if (act === 'visit') visitForm(PC.visits.filter(function (x) { return x.id === +a.dataset.id; })[0]);
		else if (act === 'savenote') api('staff/patient/' + PC.patient.id + '/note', { body: { note: $('#note').value } }).then(function () { toast('Сохранено'); });
		else if (act === 'seen') api('staff/feedback/' + a.dataset.id + '/seen', { body: {} }).then(function () { a.remove(); refreshBoot(); });
		else if (act === 'fbf') { $$('[data-act=fbf]').forEach(function (b) { b.classList.toggle('on', b === a); }); loadFb(a.dataset.v); }
	});
	window.addEventListener('hashchange', render);

	function refreshBoot() {
		return api('staff/boot').then(function (r) {
			var changed = !S || r.unread !== S.unread || r.alerts !== S.alerts; S = r;
			if (changed) $$('.tabs a, .side a').forEach(function (el) {
				var h = el.getAttribute('href'), n = h === '#/inbox' ? S.unread : h === '#/more' ? S.alerts : 0, b = el.querySelector('.badge');
				if (b) b.remove(); if (n) el.insertAdjacentHTML('beforeend', '<span class="badge">' + n + '</span>');
			});
		});
	}
	if ('serviceWorker' in navigator && B.sw) navigator.serviceWorker.register(B.sw, { scope: B.scope }).catch(function () {});
	api('staff/boot').then(function (r) { S = r; render(); setInterval(function () { if (!document.hidden) refreshBoot().catch(function () {}); }, 30000); })
		.catch(function (e) { app.innerHTML = '<div class="login"><div class="login__card"><p>' + esc(e.message) + '</p><a class="btn btn--gold" style="margin-top:14px" href="' + esc(B.logout) + '">Войти заново</a></div></div>'; });
})();
