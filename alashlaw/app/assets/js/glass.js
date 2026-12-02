/*!
 * ALASH LAW — «жидкое стекло».
 * Принцип тот же, что в liquid-glass-js (github.com/dashersw/liquid-glass-js): преломление по краям «линзы».
 * Реализация — через SVG feDisplacementMap + backdrop-filter, без WebGL и без снимков страницы (html2canvas),
 * поэтому быстро и без лишних библиотек. Карта смещения строится один раз на <canvas>.
 * Преломление включается только в Chromium на компьютере; в Safari/Firefox и на телефонах — матовое стекло (blur).
 */
(function () {
	'use strict';
	var app = document.getElementById('al-app');
	if (!app) return;
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	(function refraction() {
		var ua = navigator.userAgent;
		var chromium = /Chrome\/\d+/.test(ua) && !/CriOS|FxiOS|EdgiOS|Firefox/.test(ua);
		if (!chromium || reduce) return;
		if (!window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 1024px)').matches) return;
		if (window.matchMedia('(prefers-reduced-transparency: reduce)').matches) return;
		var size = 192, cv = document.createElement('canvas'); cv.width = cv.height = size;
		var ctx = cv.getContext('2d'); if (!ctx) return;
		var img = ctx.createImageData(size, size), d = img.data, edge = 0.24;
		for (var y = 0; y < size; y++) for (var x = 0; x < size; x++) {
			var nx = (x + 0.5) / size * 2 - 1, ny = (y + 0.5) / size * 2 - 1;
			var r = Math.pow(Math.pow(Math.abs(nx), 4) + Math.pow(Math.abs(ny), 4), 0.25); // суперэллипс ≈ капсула
			var dist = 1 - r, k = dist < 0 || dist > edge ? 0 : Math.pow(1 - dist / edge, 2);
			var len = Math.sqrt(nx * nx + ny * ny) || 1, i = (y * size + x) * 4;
			d[i] = 128 - (nx / len) * k * 127; d[i + 1] = 128 - (ny / len) * k * 127; d[i + 2] = 128; d[i + 3] = 255;
		}
		ctx.putImageData(img, 0, 0);
		var map = document.getElementById('al-lg-map'); if (!map) return;
		map.setAttribute('href', cv.toDataURL());
		app.classList.add('al-lg-on');
	})();
	/* Блик, следующий за курсором */
	(function glow() {
		if (reduce || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
		var raf = 0, last = null, ev = null;
		document.addEventListener('pointermove', function (e) {
			ev = e; if (raf) return;
			raf = requestAnimationFrame(function () {
				raf = 0;
				var el = ev.target && ev.target.closest ? ev.target.closest('.al-glass') : null;
				if (last && last !== el) last.style.removeProperty('--glow');
				if (!el) { last = null; return; }
				var b = el.getBoundingClientRect();
				el.style.setProperty('--mx', (ev.clientX - b.left) + 'px'); el.style.setProperty('--my', (ev.clientY - b.top) + 'px'); el.style.setProperty('--glow', '1');
				last = el;
			});
		}, { passive: true });
	})();
})();
