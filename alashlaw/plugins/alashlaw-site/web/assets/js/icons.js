/*!
 * ALASH LAW — фирменные иконки: линейные, 24×24, толщина 1.6, скругления (в духе SF Symbols).
 * Анимируется одна деталь (группа .an) — только при наведении/нажатии, чтобы не нагружать телефон.
 * «ornament» — казахский орнамент‑жұлдыз (восьмиконечная звезда), знак ИИ «Алаш».
 */
(function () {
	'use strict';
	var I = {
		columns: { p: '<path d="M3.5 20.5h17M5 17.5h14M6.5 17.5v-6.5M10 17.5v-6.5M14 17.5v-6.5M17.5 17.5v-6.5"/>', a: '<path d="M12 3.5 4 8.5v2.5h16V8.5z"/>', k: 'lift' },
		people: { p: '<path d="M2.8 19.5c.4-3 2.9-5 6.2-5s5.8 2 6.2 5M15.5 14.8c2.6.2 4.6 1.9 5 4.7"/>', a: '<circle cx="9" cy="8.5" r="3.2"/><path d="M15.2 5.6a3 3 0 1 1 0 5.8"/>', k: 'bob' },
		briefcase: { p: '<rect x="3" y="7.5" width="18" height="12.5" rx="3"/><path d="M3 12.8c5.6 2 12.4 2 18 0"/>', a: '<path d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5"/>', k: 'bob' },
		house: { p: '<path d="M4.5 10v9.5a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1V10"/><path d="M10 20.5v-5.5h4v5.5"/>', a: '<path d="M2.5 11.5 12 3.5l9.5 8"/>', k: 'lift' },
		wallet: { p: '<path d="M19.5 8V6.5a2 2 0 0 0-2-2h-12a2 2 0 0 0-2 2V17.5a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1V9a1 1 0 0 0-1-1h-15"/>', a: '<path d="M16 13.5h.01"/>', k: 'blink' },
		gavel: { p: '<path d="M4 20.5h9"/><path d="m11.5 11 7.5 7.5"/>', a: '<path d="m6.6 9.8 5.7-5.7M10.2 13.4l5.7-5.7M8.4 7.5l5.7 5.7"/>', k: 'tap' },
		shieldlock: { p: '<path d="M12 3 19.5 6v5.6c0 4.4-3.2 8.2-7.5 9.4-4.3-1.2-7.5-5-7.5-9.4V6z"/>', a: '<rect x="9" y="11" width="6" height="4.8" rx="1.2"/><path d="M10.2 11V9.8a1.8 1.8 0 0 1 3.6 0V11"/>', k: 'lift' },
		shield: { p: '<path d="M12 3 19.5 6v5.6c0 4.4-3.2 8.2-7.5 9.4-4.3-1.2-7.5-5-7.5-9.4V6z"/>', a: '<path d="m9 12 2.2 2.2L15.2 10"/>', k: 'lift' },
		scale: { p: '<path d="M12 4v16.5M8 20.5h8"/>', a: '<path d="M5.5 7.5h13M5.5 7.5 3 13a2.6 2.6 0 0 0 5 0zM18.5 7.5 16 13a2.6 2.6 0 0 0 5 0z"/>', k: 'tilt' },
		stamp: { p: '<path d="M5 20.5h14M5.5 17.5h13v-2.8a1 1 0 0 0-1-1h-3.5v-3"/>', a: '<path d="M10 10.7V9a3 3 0 1 1 4 0v1.7"/>', k: 'lift' },
		map: { p: '<path d="m9 4.5-5.5 2v13l5.5-2 6 2 5.5-2v-13l-5.5 2-6-2z"/>', a: '<path d="M9 4.5v13M15 6.5v13"/>', k: '' },
		bag: { p: '<path d="M5 8.5h14l-1.2 11a1 1 0 0 1-1 .9H7.2a1 1 0 0 1-1-.9z"/>', a: '<path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/>', k: 'bob' },
		book: { p: '<path d="M4 5.5c2.8-.9 5.5-.6 8 1 2.5-1.6 5.2-1.9 8-1v13c-2.8-.9-5.5-.6-8 1-2.5-1.6-5.2-1.9-8-1z"/><path d="M12 6.5v13"/>', a: '', k: '' },
		heart: { p: '', a: '<path d="M12 19.5s-7.5-4.6-7.5-10A4.2 4.2 0 0 1 12 7a4.2 4.2 0 0 1 7.5 2.5c0 5.4-7.5 10-7.5 10z"/>', k: 'beat' },
		store: { p: '<path d="M4.5 10.5V20h15v-9.5M9.5 20v-5h5v5"/>', a: '<path d="M3.5 10 5.5 4.5h13l2 5.5a2.3 2.3 0 0 1-4.3.8 2.3 2.3 0 0 1-4.2 0 2.3 2.3 0 0 1-4.2 0 2.3 2.3 0 0 1-4.3-.8z"/>', k: '' },
		lock: { p: '<rect x="5" y="10.5" width="14" height="10" rx="2.5"/>', a: '<path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>', k: 'lift' },
		flag: { p: '<path d="M5 21V4"/>', a: '<path d="M5 4.5c2.5-1.3 4.5-1.3 7 0s4.5 1.3 7 0v8.5c-2.5 1.3-4.5 1.3-7 0s-4.5-1.3-7 0"/>', k: '' },
		user: { p: '<path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>', a: '<circle cx="12" cy="8.5" r="4"/>', k: '' },
		search: { p: '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.3-4.3"/>', a: '', k: '' },
		news: { p: '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><path d="M7 9h10M7 12.5h10M7 16h6"/>', a: '', k: '' },
		help: { p: '<path d="M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17z"/>', a: '<path d="M9.6 9.6a2.5 2.5 0 1 1 3.3 2.3c-.6.3-.9.8-.9 1.4v.4M12 16.8v.1"/>', k: '' },
		info: { p: '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8v.1"/>', a: '', k: '' },
		phone: { p: '<path d="M5.5 4h3.2l1.6 4.2-2.1 1.4a10.5 10.5 0 0 0 6.2 6.2l1.4-2.1 4.2 1.6v3.2a2 2 0 0 1-2.2 2A16 16 0 0 1 3.5 6.2 2 2 0 0 1 5.5 4z"/>', a: '', k: '' },
		mail: { p: '<rect x="3.5" y="5.5" width="17" height="13" rx="2.5"/><path d="m4.5 7.5 7.5 5.5 7.5-5.5"/>', a: '', k: '' },
		doc: { p: '<path d="M6.5 3.5h7l4 4v12a1 1 0 0 1-1 1h-10a1 1 0 0 1-1-1v-15a1 1 0 0 1 1-1z"/><path d="M13.5 3.5v4h4M9 12h6M9 15.5h6"/>', a: '', k: '' },
		globe: { p: '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.3 2.5 3.4 5.3 3.4 8.5s-1.1 6-3.4 8.5c-2.3-2.5-3.4-5.3-3.4-8.5S9.7 6 12 3.5z"/>', a: '', k: '' },
		moon: { p: '<path d="M19.5 14.5A8 8 0 0 1 9.5 4.5a8 8 0 1 0 10 10z"/>', a: '', k: '' },
		star: { p: '<path d="m12 4 2.4 5 5.4.7-4 3.7 1 5.4L12 16.2 7.2 18.8l1-5.4-4-3.7 5.4-.7z"/>', a: '', k: '' },
		chat: { p: '<path d="M4.5 6.5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H10l-4.5 3.5V16.5h-1z"/>', a: '', k: '' },
		key: { p: '<circle cx="8" cy="14.5" r="3.5"/><path d="m10.5 12 8-8M15.5 7l2 2M13.5 9l1.5 1.5"/>', a: '', k: '' },
		out: { p: '<path d="M14 4.5h4.5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H14M9.5 8.5 6 12l3.5 3.5M6 12h9.5"/>', a: '', k: '' },
		camera: { p: '<path d="M4 8.5h3l1.5-2.5h7l1.5 2.5h3v10.5H4z"/><circle cx="12" cy="13.5" r="3.2"/>', a: '', k: '' },
		pen: { p: '<path d="M4.5 19.5h4l10-10-4-4-10 10z"/>', a: '', k: '' },
		trash: { p: '<path d="M5 7h14M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>', a: '', k: '' },
		chev: { p: '<path d="m9.5 6 6 6-6 6"/>', a: '', k: '' },
		back: { p: '<path d="m14.5 6-6 6 6 6"/>', a: '', k: '' },
		ext: { p: '<path d="M14 4.5h5.5V10M19.5 4.5l-8.5 8.5M17.5 14v5.5h-13v-13H10"/>', a: '', k: '' },
		bookmark: { p: '<path d="M6.5 4.5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16l-5.5-4-5.5 4z"/>', a: '', k: '' },
		bookmarkf: { p: '<path d="M6.5 4.5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16l-5.5-4-5.5 4z" fill="currentColor"/>', a: '', k: '' },
		check: { p: '<path d="m5 12.5 4.5 4.5L19 7.5"/>', a: '', k: '' },
		alert: { p: '<path d="M10.3 4.7 2.9 17.5A2 2 0 0 0 4.6 20.5h14.8a2 2 0 0 0 1.7-3L13.7 4.7a2 2 0 0 0-3.4 0z"/><path d="M12 9.5v4M12 16.8v.1"/>', a: '', k: '' },
		menu: { p: '<path d="M4 7h16M4 12h16M4 17h16"/>', a: '', k: '' },
		sun: { p: '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4"/>', a: '', k: '' },
		egov: { p: '<path d="M12 3 20 7v1.5H4V7z"/><path d="M5.5 8.5v8M9.5 8.5v8M14.5 8.5v8M18.5 8.5v8M3.5 20.5h17M4.5 17.5h15"/>', a: '', k: '' },
		/* Казахский орнамент «жұлдыз» — восьмиконечная звезда из двух скруглённых квадратов */
		ornament: { p: '<rect x="6.2" y="6.2" width="11.6" height="11.6" rx="2.4"/><rect x="6.2" y="6.2" width="11.6" height="11.6" rx="2.4" transform="rotate(45 12 12)"/>', a: '<path d="M12 9.2c.4 1.5 1.3 2.4 2.8 2.8-1.5.4-2.4 1.3-2.8 2.8-.4-1.5-1.3-2.4-2.8-2.8 1.5-.4 2.4-1.3 2.8-2.8z" fill="currentColor"/>', k: 'twinkle' }
	};
	var A = { landmark: 'columns', family: 'people', coins: 'wallet', home: 'house', cyber: 'shieldlock', spark: 'ornament' };
	function svg(name, o) {
		o = o || {};
		var d = I[A[name] || name] || I.doc, s = o.size || 24;
		return '<svg class="ali' + (o.cls ? ' ' + o.cls : '') + '" viewBox="0 0 24 24" width="' + s + '" height="' + s + '" aria-hidden="true">' + d.p + (d.a ? '<g class="an' + (d.k ? ' an-' + d.k : '') + '">' + d.a + '</g>' : '') + '</svg>';
	}
	function fill(root) { Array.prototype.forEach.call((root || document).querySelectorAll('[data-icon]'), function (el) { if (!el.firstChild) el.innerHTML = svg(el.getAttribute('data-icon')); }); }
	window.ALI = { svg: svg, fill: fill, has: function (k) { return !!(I[k] || I[A[k]]); } };
})();
