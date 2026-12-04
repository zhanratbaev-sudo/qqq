/*!
 * ALASH LAW — фирменные иконки: линейные, 24×24, толщина 1.6, скругления (в духе SF Symbols).
 * У каждой иконки анимируется одна деталь (группа .an) — при наведении/нажатии на ссылку или кнопку.
 * «sparkle» — две звезды, знак ИИ Alash.ai. «logo» — шаңырақ (вид сверху), знак ALASH LAW.
 */
(function () {
	'use strict';
	var I = {
		logo: { p: '<circle cx="12" cy="12" r="7.6"/><path d="M12 1.6v2.2M12 20.2v2.2M1.6 12h2.2M20.2 12h2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6"/>', a: '<path d="M10.1 4.6Q9.2 12 10.1 19.4M13.9 4.6Q14.8 12 13.9 19.4M4.6 10.1Q12 9.2 19.4 10.1M4.6 13.9Q12 14.8 19.4 13.9"/>', k: 'spin' },
		/* знак Alash.ai — как логотип ALASH LAW: буква «А», золотая волна и большая звезда (анимируются) */
		alash: { p: '', a: '', k: '', img: 'img/logo-mark.png' },
		sparkle: { p: '', a: '<path class="s1" d="M9.5 1.8c.8 4.8 3 7 7.8 7.8-4.8.8-7 3-7.8 7.8-.8-4.8-3-7-7.8-7.8 4.8-.8 7-3 7.8-7.8z" fill="currentColor" stroke="none"/><path class="s2" d="M18 13.2c.4 2.6 1.4 3.6 4 4-2.6.4-3.6 1.4-4 4-.4-2.6-1.4-3.6-4-4 2.6-.4 3.6-1.4 4-4z" fill="currentColor" stroke="none"/>', k: 'twinkle' },
		columns: { p: '<path d="M3.5 20.5h17M5 17.5h14M6.5 17.5v-6.5M10 17.5v-6.5M14 17.5v-6.5M17.5 17.5v-6.5"/>', a: '<path d="M12 3.5 4 8.5v2.5h16V8.5z"/>', k: 'lift' },
		people: { p: '<path d="M2.8 19.5c.4-3 2.9-5 6.2-5s5.8 2 6.2 5M15.5 14.8c2.6.2 4.6 1.9 5 4.7"/>', a: '<circle cx="9" cy="8.5" r="3.2"/><path d="M15.2 5.6a3 3 0 1 1 0 5.8"/>', k: 'bob' },
		briefcase: { p: '<rect x="3" y="7.5" width="18" height="12.5" rx="3"/><path d="M3 12.8c5.6 2 12.4 2 18 0"/>', a: '<path d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5"/>', k: 'lift' },
		house: { p: '<path d="M4.5 10v9.5a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1V10"/><path d="M10 20.5v-5.5h4v5.5"/>', a: '<path d="M2.5 11.5 12 3.5l9.5 8"/>', k: 'lift' },
		wallet: { p: '<path d="M19.5 8V6.5a2 2 0 0 0-2-2h-12a2 2 0 0 0-2 2V17.5a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1V9a1 1 0 0 0-1-1h-15"/>', a: '<circle cx="16" cy="13.5" r="1.1" fill="currentColor" stroke="none"/>', k: 'pop' },
		scale: { p: '<path d="M12 5v15.5M8 20.5h8"/><circle cx="12" cy="4" r="1"/>', a: '<path d="M4.5 7.5h15M6.5 7.5l-3 6a3 3 0 0 0 6 0zM17.5 7.5l-3 6a3 3 0 0 0 6 0z"/>', k: 'tilt' },
		shieldlock: { p: '<path d="M12 3 19.5 6v5.6c0 4.4-3.2 8.2-7.5 9.4-4.3-1.2-7.5-5-7.5-9.4V6z"/>', a: '<rect x="9" y="11" width="6" height="4.8" rx="1.2"/><path d="M10.2 11V9.8a1.8 1.8 0 0 1 3.6 0V11"/>', k: 'lift' },
		shield: { p: '<path d="M12 3 19.5 6v5.6c0 4.4-3.2 8.2-7.5 9.4-4.3-1.2-7.5-5-7.5-9.4V6z"/>', a: '<path d="m9 12 2.2 2.2L15.2 10"/>', k: 'pop' },
		stamp: { p: '<path d="M5 20.5h14M5.5 17.5h13v-2.8a1 1 0 0 0-1-1h-3.5v-3"/>', a: '<path d="M10 10.7V9a3 3 0 1 1 4 0v1.7"/>', k: 'lift' },
		book: { p: '<path d="M12 6.5c-2.5-1.6-5.2-1.9-8-1v13c2.8-.9 5.5-.6 8 1z"/>', a: '<path d="M12 6.5c2.5-1.6 5.2-1.9 8-1v13c-2.8-.9-5.5-.6-8 1z"/>', k: 'flip' },
		map: { p: '<path d="m9 4.5-5.5 2v13l5.5-2 6 2 5.5-2v-13l-5.5 2-6-2z"/>', a: '<path d="M9 4.5v13M15 6.5v13"/>', k: 'flip' },
		bag: { p: '<path d="M5 8.5h14l-1.2 11a1 1 0 0 1-1 .9H7.2a1 1 0 0 1-1-.9z"/>', a: '<path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/>', k: 'lift' },
		store: { p: '<path d="M4.5 10.5V20h15v-9.5M9.5 20v-5h5v5"/>', a: '<path d="M3.5 10 5.5 4.5h13l2 5.5a2.3 2.3 0 0 1-4.3.8 2.3 2.3 0 0 1-4.2 0 2.3 2.3 0 0 1-4.2 0 2.3 2.3 0 0 1-4.3-.8z"/>', k: 'lift' },
		heart: { p: '', a: '<path d="M12 19.5s-7.5-4.6-7.5-10A4.2 4.2 0 0 1 12 7a4.2 4.2 0 0 1 7.5 2.5c0 5.4-7.5 10-7.5 10z"/>', k: 'pop' },
		heartf: { p: '', a: '<path d="M12 19.5s-7.5-4.6-7.5-10A4.2 4.2 0 0 1 12 7a4.2 4.2 0 0 1 7.5 2.5c0 5.4-7.5 10-7.5 10z" fill="currentColor"/>', k: 'pop' },
		more: { p: '<circle cx="5.5" cy="12" r="1.3" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.3" fill="currentColor" stroke="none"/><circle cx="18.5" cy="12" r="1.3" fill="currentColor" stroke="none"/>', a: '', k: '' },
		send: { p: '', a: '<path d="M4 12 20 4l-4.5 16-3.5-6.5z"/><path d="m12 13.5 3.5-5"/>', k: 'slide' },
		lock: { p: '<rect x="5" y="10.5" width="14" height="10" rx="2.5"/>', a: '<path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>', k: 'lift' },
		flag: { p: '<path d="M5 21V4"/>', a: '<path d="M5 4.5c2.5-1.3 4.5-1.3 7 0s4.5 1.3 7 0v8.5c-2.5 1.3-4.5 1.3-7 0s-4.5-1.3-7 0"/>', k: 'wave' },
		user: { p: '<path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>', a: '<circle cx="12" cy="8.5" r="4"/>', k: 'bob' },
		search: { p: '', a: '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.3-4.3"/>', k: 'pop' },
		news: { p: '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/>', a: '<path d="M7 9h10M7 12.5h10M7 16h6"/>', k: 'slide' },
		help: { p: '<circle cx="12" cy="12" r="8.5"/>', a: '<path d="M9.6 9.6a2.5 2.5 0 1 1 3.3 2.3c-.6.3-.9.8-.9 1.4v.4M12 16.8v.1"/>', k: 'tilt' },
		info: { p: '<circle cx="12" cy="12" r="8.5"/>', a: '<path d="M12 11v5M12 8v.1"/>', k: 'bob' },
		gear: { p: '<circle cx="12" cy="12" r="3"/>', a: '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>', k: 'spin' },
		phone: { p: '', a: '<path d="M5.5 4h3.2l1.6 4.2-2.1 1.4a10.5 10.5 0 0 0 6.2 6.2l1.4-2.1 4.2 1.6v3.2a2 2 0 0 1-2.2 2A16 16 0 0 1 3.5 6.2 2 2 0 0 1 5.5 4z"/>', k: 'ring' },
		mobile: { p: '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/>', a: '<path d="M10.5 18.5h3"/>', k: 'bob' },
		mail: { p: '<rect x="3.5" y="5.5" width="17" height="13" rx="2.5"/>', a: '<path d="m4.5 7.5 7.5 5.5 7.5-5.5"/>', k: 'lift' },
		pin: { p: '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/>', a: '<circle cx="12" cy="10" r="2.3"/>', k: 'bob' },
		doc: { p: '<path d="M6.5 3.5h7l4 4v12a1 1 0 0 1-1 1h-10a1 1 0 0 1-1-1v-15a1 1 0 0 1 1-1z"/><path d="M13.5 3.5v4h4"/>', a: '<path d="M9 12h6M9 15.5h6"/>', k: 'slide' },
		globe: { p: '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17"/>', a: '<path d="M12 3.5c2.3 2.5 3.4 5.3 3.4 8.5s-1.1 6-3.4 8.5c-2.3-2.5-3.4-5.3-3.4-8.5S9.7 6 12 3.5z"/>', k: 'flip' },
		moon: { p: '', a: '<path d="M19.5 14.5A8 8 0 0 1 9.5 4.5a8 8 0 1 0 10 10z"/>', k: 'tilt' },
		sun: { p: '<circle cx="12" cy="12" r="4"/>', a: '<path d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4"/>', k: 'spin' },
		star: { p: '', a: '<path d="m12 4 2.4 5 5.4.7-4 3.7 1 5.4L12 16.2 7.2 18.8l1-5.4-4-3.7 5.4-.7z"/>', k: 'pop' },
		bell: { p: '<path d="M10 20.5a2.2 2.2 0 0 0 4 0"/>', a: '<path d="M6 16.5v-5.2a6 6 0 0 1 12 0v5.2l1.6 2H4.4z"/>', k: 'tilt' },
		chat: { p: '', a: '<path d="M4.5 6.5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H10l-4.5 3.5V16.5h-1z"/>', k: 'bob' },
		key: { p: '<circle cx="8" cy="14.5" r="3.5"/>', a: '<path d="m10.5 12 8-8M15.5 7l2 2M13.5 9l1.5 1.5"/>', k: 'tilt' },
		out: { p: '<path d="M14 4.5h4.5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H14"/>', a: '<path d="M9.5 8.5 6 12l3.5 3.5M6 12h9.5"/>', k: 'slide' },
		camera: { p: '<path d="M4 8.5h3l1.5-2.5h7l1.5 2.5h3v10.5H4z"/>', a: '<circle cx="12" cy="13.5" r="3.2"/>', k: 'pop' },
		img: { p: '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><path d="m4 17 5-5 4 4 2.5-2.5L20 18"/>', a: '<circle cx="15.5" cy="9" r="1.5"/>', k: 'pop' },
		pen: { p: '', a: '<path d="M4.5 19.5h4l10-10-4-4-10 10z"/>', k: 'tilt' },
		trash: { p: '<path d="M6.5 7l1 13h9l1-13"/>', a: '<path d="M5 7h14M9.5 7V4.5h5V7"/>', k: 'lift' },
		plus: { p: '', a: '<path d="M12 5v14M5 12h14"/>', k: 'spin' },
		chev: { p: '<path d="m9.5 6 6 6-6 6"/>', a: '', k: '' },
		back: { p: '<path d="m14.5 6-6 6 6 6"/>', a: '', k: '' },
		close: { p: '<path d="M6 6l12 12M18 6 6 18"/>', a: '', k: '' },
		ext: { p: '<path d="M17.5 14v5.5h-13v-13H10"/>', a: '<path d="M14 4.5h5.5V10M19.5 4.5l-8.5 8.5"/>', k: 'slide' },
		bookmark: { p: '', a: '<path d="M6.5 4.5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16l-5.5-4-5.5 4z"/>', k: 'lift' },
		bookmarkf: { p: '<path d="M6.5 4.5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16l-5.5-4-5.5 4z" fill="currentColor"/>', a: '', k: '' },
		check: { p: '<path d="m5 12.5 4.5 4.5L19 7.5"/>', a: '', k: '' },
		alert: { p: '<path d="M10.3 4.7 2.9 17.5A2 2 0 0 0 4.6 20.5h14.8a2 2 0 0 0 1.7-3L13.7 4.7a2 2 0 0 0-3.4 0z"/>', a: '<path d="M12 9.5v4M12 16.8v.1"/>', k: 'bob' },
		menu: { p: '<path d="M4 7h16M4 12h16M4 17h16"/>', a: '', k: '' },
		chart: { p: '<path d="M4 20.5h16"/>', a: '<path d="M7 17v-5M12 17V7M17 17v-8"/>', k: 'grow' },
		team: { p: '<path d="M2.8 19.5c.4-3 2.9-5 6.2-5s5.8 2 6.2 5M15.5 14.8c2.6.2 4.6 1.9 5 4.7"/>', a: '<circle cx="9" cy="8.5" r="3.2"/><path d="M15.2 5.6a3 3 0 1 1 0 5.8"/>', k: 'bob' },
		list: { p: '<path d="M9 6.5h11M9 12h11M9 17.5h11"/>', a: '<path d="M4.5 6.5h.01M4.5 12h.01M4.5 17.5h.01"/>', k: 'pop' },
		google: { p: '<path d="M20.5 12.2c0-.6-.1-1.2-.2-1.7H12v3.3h4.8a4.2 4.2 0 0 1-1.8 2.7v2.2h2.9c1.7-1.6 2.6-3.9 2.6-6.5z"/><path d="M12 21c2.4 0 4.4-.8 5.9-2.2L15 16.5c-.8.6-1.8.9-3 .9-2.3 0-4.3-1.6-5-3.7H4v2.3A9 9 0 0 0 12 21z"/><path d="M7 13.7a5.4 5.4 0 0 1 0-3.4V8H4a9 9 0 0 0 0 8z"/><path d="M12 6.6c1.3 0 2.5.5 3.4 1.3l2.6-2.6A9 9 0 0 0 4 8l3 2.3c.7-2.1 2.7-3.7 5-3.7z"/>', a: '', k: '' },
		egov: { p: '<path d="M3.5 20.5h17M4.5 17.5h15M5.5 8.5v8M9.5 8.5v8M14.5 8.5v8M18.5 8.5v8"/>', a: '<path d="M12 3 20 7v1.5H4V7z"/>', k: 'lift' }
	};
	/* псевдонимы: отрасли и старые названия */
	var A = { landmark: 'columns', family: 'people', coins: 'wallet', home: 'house', cyber: 'shieldlock', spark: 'sparkle', ornament: 'sparkle', gavel: 'scale', ai: 'alash', settings: 'gear', image: 'img' };
	function svg(name, o) {
		o = o || {};
		var d = I[A[name] || name] || I.doc, s = o.size || 24;
		if (d.img) {
			/* знак Alash.ai — графика логотипа ALASH LAW (без текста) */
			var base = (window.ALASH_CONFIG && window.ALASH_CONFIG.base) || (window.ALAD && window.ALAD.siteAssets ? window.ALAD.siteAssets.replace(/assets\/$/, '') : './');
			return '<svg class="ali ali--img' + (o.cls ? ' ' + o.cls : '') + '" viewBox="0 0 24 24" width="' + s + '" height="' + s + '" aria-hidden="true"><image href="' + base + 'assets/' + d.img + '" x="1" y="2.2" width="22" height="19.3" preserveAspectRatio="xMidYMid meet"/></svg>';
		}
		return '<svg class="ali' + (o.cls ? ' ' + o.cls : '') + '" viewBox="0 0 24 24" width="' + s + '" height="' + s + '" aria-hidden="true">' + d.p + (d.a ? '<g class="an' + (d.k ? ' an-' + d.k : '') + '">' + d.a + '</g>' : '') + '</svg>';
	}
	function fill(root) { Array.prototype.forEach.call((root || document).querySelectorAll('[data-icon]'), function (el) { if (!el.firstChild) el.innerHTML = svg(el.getAttribute('data-icon')); }); }
	window.ALI = { svg: svg, fill: fill, has: function (k) { return !!(I[k] || I[A[k]]); }, names: function () { return Object.keys(I); } };
})();
