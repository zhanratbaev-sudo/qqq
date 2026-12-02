/*!
 * ALASH LAW — фирменные иконки (линейные, 24×24, скругления), с тихой анимацией.
 * Анимируется только одна деталь (группа .an), долго и почти незаметно: весы покачиваются, щит «отмечается»,
 * книга листается, замок приоткрывается… Учитывается «Уменьшить движение».
 * ALI.svg(name, {anim:true, size:24})
 */
(function () {
	'use strict';
	var I = {
		landmark: { p: '<path d="M3 20.5h18M4.5 20.5v-2h15v2M5.5 18.5V10M18.5 18.5V10M10 18.5V10M14 18.5V10M3.5 10h17"/>', a: '<path d="M12 3.2 3.5 8.2v1.8h17V8.2z"/>', k: 'lift' },
		scale: { p: '<path d="M12 3.5v17M8 20.5h8"/>', a: '<path d="M5 7h14M5 7l-2.6 6.3a2.8 2.8 0 0 0 5.2 0zM19 7l-2.6 6.3a2.8 2.8 0 0 0 5.2 0zM12 4.5a1 1 0 1 0 0 .01"/>', k: 'tilt' },
		shield: { p: '<path d="M12 3.2 19.5 6v5.8c0 4.4-3.2 8-7.5 8.9-4.3-.9-7.5-4.5-7.5-8.9V6z"/>', a: '<path class="draw" d="m8.8 12.2 2.3 2.3 4.3-4.5"/>', k: 'draw' },
		stamp: { p: '<path d="M4.5 20.5h15M5.5 17.5h13v-2.5a1 1 0 0 0-1-1h-4v-3"/>', a: '<path d="M10.5 11V9a3 3 0 1 1 3 0v2M6.5 14h11"/>', k: 'stamp' },
		briefcase: { p: '<rect x="3.5" y="7.5" width="17" height="12" rx="2.5"/><path d="M3.5 12.5h17M10.5 12.5v1.5h3v-1.5"/>', a: '<path d="M8.5 7.5V6a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v1.5"/>', k: 'bob' },
		family: { p: '<path d="M2.5 20a5.5 5.5 0 0 1 11 0M13.5 20a4.5 4.5 0 0 1 8 0"/>', a: '<circle cx="8" cy="8" r="3"/><circle cx="17.5" cy="10" r="2.4"/>', k: 'bob' },
		coins: { p: '<ellipse cx="9" cy="15" rx="5.5" ry="2.5"/><path d="M3.5 15v2.5c0 1.4 2.5 2.5 5.5 2.5s5.5-1.1 5.5-2.5V15"/>', a: '<ellipse cx="15" cy="8" rx="5.5" ry="2.5"/><path d="M9.5 8v2.5c0 1.4 2.5 2.5 5.5 2.5s5.5-1.1 5.5-2.5V8"/>', k: 'float' },
		map: { p: '<path d="M9 4.5 3.5 6.5v13l5.5-2 6 2 5.5-2v-13l-5.5 2z"/>', a: '<path class="dash" d="M9 4.5v13M15 6.5v13"/>', k: 'dash' },
		home: { p: '<path d="M4 10.5 12 4l8 6.5V20H4z"/>', a: '<path d="M10 20v-5.5h4V20"/><path class="blink" d="M15.5 10.5h2"/>', k: 'blink' },
		bag: { p: '<path d="M5 8.5h14l-1 11.5H6z"/>', a: '<path d="M9 8.5V7a3 3 0 0 1 6 0v1.5"/>', k: 'bob' },
		book: { p: '<path d="M12 6.5c-2-1.4-4.6-2-8-2v13c3.4 0 6 .6 8 2 2-1.4 4.6-2 8-2v-13c-3.4 0-6 .6-8 2zM12 6.5v13"/>', a: '<path d="M12 6.5c1.6-1.1 3.7-1.7 6.3-1.9"/>', k: 'page' },
		heart: { p: '', a: '<path d="M12 19.5s-7.5-4.6-7.5-10.1A4.2 4.2 0 0 1 12 7a4.2 4.2 0 0 1 7.5 2.4c0 5.5-7.5 10.1-7.5 10.1z"/>', k: 'beat' },
		store: { p: '<path d="M4.5 10v10h15V10M9.5 20v-5.5h5V20"/>', a: '<path d="M3.5 10 5.5 4.5h13l2 5.5c0 1.4-1.1 2-2.2 2s-2.3-.6-2.3-2c0 1.4-1.1 2-2.2 2S11.5 11.4 11.5 10c0 1.4-1.1 2-2.2 2S7 11.4 7 10c0 1.4-1.1 2-2.2 2S3.5 11.4 3.5 10z"/>', k: 'bob' },
		lock: { p: '<rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M12 14.5v2"/>', a: '<path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>', k: 'lift' },
		gavel: { p: '<path d="M4 20.5h9M13 13.5l7 7"/>', a: '<path d="m7.5 9.5 6-6M10.5 12.5l6-6M8.5 6.5l5 5"/>', k: 'tap' },
		cyber: { p: '<path d="M12 3.2 19.5 6v5.8c0 4.4-3.2 8-7.5 8.9-4.3-.9-7.5-4.5-7.5-8.9V6z"/>', a: '<rect x="9" y="11" width="6" height="5" rx="1.2"/><path d="M10.2 11V9.6a1.8 1.8 0 0 1 3.6 0V11"/>', k: 'lift' },
		flag: { p: '<path d="M5 21V3.5"/>', a: '<path d="M5 4h12l-2.2 4L17 12H5"/>', k: 'wave' },
		user: { p: '<path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>', a: '<circle cx="12" cy="8.5" r="4"/>', k: '' },
		search: { p: '<path d="m20 20-4-4"/>', a: '<circle cx="11" cy="11" r="6.5"/>', k: '' },
		news: { p: '<path d="M4 5.5h12.5V19H6a2 2 0 0 1-2-2zM16.5 9H20v8a2 2 0 0 1-2 2"/>', a: '<path d="M7.5 9h5.5M7.5 12.5h5.5M7.5 16h3"/>', k: 'blink' },
		help: { p: '<circle cx="12" cy="12" r="8.5"/>', a: '<path d="M9.6 9.5a2.5 2.5 0 1 1 3.4 2.3c-.6.3-1 .8-1 1.5v.4M12 16.8v.2"/>', k: 'tilt' },
		info: { p: '<circle cx="12" cy="12" r="8.5"/>', a: '<path d="M12 11v5M12 8v.2"/>', k: '' },
		phone: { p: '', a: '<path d="M5.5 4h3.3l1.7 4.3-2.2 1.4a10.5 10.5 0 0 0 5 5l1.4-2.2 4.3 1.7v3.3a2 2 0 0 1-2 2A15.5 15.5 0 0 1 3.5 6a2 2 0 0 1 2-2z"/>', k: 'ring' },
		mail: { p: '<rect x="3.5" y="5.5" width="17" height="13" rx="2.5"/>', a: '<path d="m4.5 7 7.5 6 7.5-6"/>', k: '' },
		doc: { p: '<path d="M6 3.5h8l4 4v13H6z"/><path d="M14 3.5v4h4"/>', a: '<path d="M9 12h6M9 15.5h6"/>', k: '' },
		globe: { p: '<circle cx="12" cy="12" r="8.5"/>', a: '<path d="M3.5 12h17M12 3.5c2.3 2.5 3.4 5.3 3.4 8.5s-1.1 6-3.4 8.5c-2.3-2.5-3.4-5.3-3.4-8.5S9.7 6 12 3.5z"/>', k: '' },
		moon: { p: '', a: '<path d="M19.5 14.5A8 8 0 0 1 9.5 4.5a8 8 0 1 0 10 10z"/>', k: '' },
		star: { p: '', a: '<path d="m12 4 2.4 5 5.4.7-4 3.7 1 5.4L12 16.2 7.2 18.8l1-5.4-4-3.7 5.4-.7z"/>', k: '' },
		chat: { p: '<path d="M4.5 5.5h15v10.5h-9l-4.5 3.5V16h-1.5z"/>', a: '', k: '' },
		key: { p: '<circle cx="8" cy="14" r="3.5"/><path d="m10.5 11.5 8-8M15.5 6.5l2 2M13.5 8.5l1.5 1.5"/>', a: '', k: '' },
		out: { p: '<path d="M14 4.5h4.5v15H14M9.5 8.5 6 12l3.5 3.5M6 12h9.5"/>', a: '', k: '' },
		camera: { p: '<path d="M4 8.5h3l1.5-2.5h7l1.5 2.5h3v10H4z"/>', a: '<circle cx="12" cy="13" r="3.2"/>', k: '' },
		pen: { p: '<path d="M4.5 19.5h4l10-10-4-4-10 10z"/>', a: '', k: '' },
		trash: { p: '<path d="M5 7h14M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>', a: '', k: '' },
		chev: { p: '<path d="m9.5 6 6 6-6 6"/>', a: '', k: '' },
		back: { p: '<path d="m14.5 6-6 6 6 6"/>', a: '', k: '' },
		ext: { p: '<path d="M14 4.5h5.5V10M19.5 4.5l-8.5 8.5M17.5 14v5.5h-13v-13H10"/>', a: '', k: '' },
		bookmark: { p: '<path d="M6.5 3.5h11v17l-5.5-4-5.5 4z"/>', a: '', k: '' },
		bookmarkf: { p: '<path d="M6.5 3.5h11v17l-5.5-4-5.5 4z" fill="currentColor"/>', a: '', k: '' },
		check: { p: '<path d="m5 12.5 4.5 4.5L19 7.5"/>', a: '', k: '' },
		alert: { p: '<path d="M12 4 21 19.5H3z"/><path d="M12 10v4.5M12 17v.2"/>', a: '', k: '' }
	};
	var n = 0;
	function svg(name, o) {
		o = o || {};
		var d = I[name] || I.doc, s = o.size || 24, anim = o.anim !== false && d.k;
		var delay = anim ? ' style="animation-delay:' + (-((n++ * 1.37) % 7)).toFixed(2) + 's"' : '';
		return '<svg class="ali' + (o.cls ? ' ' + o.cls : '') + '" viewBox="0 0 24 24" width="' + s + '" height="' + s + '" aria-hidden="true">' + d.p + (d.a ? '<g class="an' + (anim ? ' an-' + d.k : '') + '"' + delay + '>' + d.a + '</g>' : '') + '</svg>';
	}
	/* Заполнить все [data-icon] на странице */
	function fill(root) { Array.prototype.forEach.call((root || document).querySelectorAll('[data-icon]'), function (el) { if (!el.firstChild) el.innerHTML = svg(el.getAttribute('data-icon'), { anim: el.hasAttribute('data-anim') }); }); }
	window.ALI = { svg: svg, fill: fill, has: function (k) { return !!I[k]; } };
})();
