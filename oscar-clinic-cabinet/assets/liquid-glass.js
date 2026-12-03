/*
 * Liquid Glass — лёгкая версия эффекта «жидкого стекла» для панелей и кнопок.
 *
 * Идея преломления по краям (сильнее у кромки и в углах, центр — без искажений)
 * взята из dashersw/liquid-glass-js (MIT, © 2025 Armagan Amcalar). Там WebGL
 * и снимок страницы через html2canvas. Здесь — SVG‑карта смещения,
 * которую браузер применяет к живому фону через backdrop-filter: без снимков,
 * без WebGL, фон всегда актуален при прокрутке.
 *
 * Работает в Chromium (Chrome, Edge, Samsung Internet, Android WebView).
 * В Safari и Firefox остаётся обычное матовое стекло из CSS. При «Уменьшить
 * прозрачность» в системе эффект не включается.
 *
 * Использование: <nav data-lg="22" data-lg-edge="18" data-lg-scale="34">…</nav>
 *   data-lg        — радиус скругления (px), "pill" или "circle";
 *   data-lg-edge   — ширина преломляющей кромки (px);
 *   data-lg-scale  — сила преломления.
 */
(function () {
	'use strict';
	// Только движок Blink: Safari и Firefox пока не применяют SVG‑фильтр к фону
	var blink = !!window.chrome || !!(navigator.userAgentData && navigator.userAgentData.brands && navigator.userAgentData.brands.some(function (b) { return /Chromium/.test(b.brand); }));
	var ok = blink && !!window.ResizeObserver && CSS.supports('backdrop-filter', 'url(#a)')
		&& !matchMedia('(prefers-reduced-transparency: reduce)').matches;
	var root = document.documentElement;
	if (!ok) { root.classList.add('lg-off'); window.LiquidGlass = { scan: function () {} }; return; }
	root.classList.add('lg-on');

	var NS = 'http://www.w3.org/2000/svg';
	var defs = null, seq = 0, cache = {};
	function svgDefs() {
		if (defs) return defs;
		var svg = document.createElementNS(NS, 'svg');
		svg.setAttribute('width', '0'); svg.setAttribute('height', '0'); svg.setAttribute('aria-hidden', 'true');
		svg.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden;pointer-events:none';
		defs = document.createElementNS(NS, 'defs');
		svg.appendChild(defs);
		document.body.appendChild(svg);
		return defs;
	}

	/* Карта смещения: R/G = направление к центру, сила растёт к кромке (как в шейдере: edge → rim → base). */
	function mapUrl(w, h, r, edge) {
		var key = w + 'x' + h + 'r' + r + 'e' + edge;
		if (cache[key]) return cache[key];
		var c = document.createElement('canvas'); c.width = w; c.height = h;
		var ctx = c.getContext('2d'), img = ctx.createImageData(w, h), px = img.data;
		r = Math.min(r, w / 2, h / 2);
		for (var y = 0; y < h; y++) {
			for (var x = 0; x < w; x++) {
				// Расстояние до края скруглённого прямоугольника (SDF) и нормаль
				var cx = x + 0.5 - w / 2, cy = y + 0.5 - h / 2;
				var qx = Math.abs(cx) - (w / 2 - r), qy = Math.abs(cy) - (h / 2 - r);
				var ox = Math.max(qx, 0), oy = Math.max(qy, 0);
				var dist = r - (Math.sqrt(ox * ox + oy * oy) + Math.min(Math.max(qx, qy), 0)); // > 0 внутри
				var nx = 0, ny = 0;
				if (qx > 0 && qy > 0) { var l = Math.sqrt(ox * ox + oy * oy) || 1; nx = ox / l; ny = oy / l; }
				else if (qx > qy) nx = 1; else ny = 1;
				nx *= cx < 0 ? -1 : 1; ny *= cy < 0 ? -1 : 1;
				var k = 0;
				if (dist < edge) { var tt = 1 - Math.max(dist, 0) / edge; k = tt * tt * (3 - 2 * tt); } // плавная кромка
				var i = (y * w + x) * 4;
				px[i] = 128 - nx * k * 127;     // смещение внутрь — «линза» у края
				px[i + 1] = 128 - ny * k * 127;
				px[i + 2] = 128; px[i + 3] = 255;
			}
		}
		ctx.putImageData(img, 0, 0);
		return (cache[key] = c.toDataURL());
	}

	function build(el) {
		var b = el.getBoundingClientRect();
		var w = Math.round(b.width), h = Math.round(b.height);
		if (w < 8 || h < 8) return;
		var rr = el.dataset.lg, r = rr === 'pill' || rr === 'circle' ? h / 2 : (+rr || 20);
		var edge = +el.dataset.lgEdge || Math.min(18, h / 3), scale = +el.dataset.lgScale || 30;
		var blur = +el.dataset.lgBlur || 1.2;
		var sig = w + '_' + h + '_' + Math.round(r) + '_' + Math.round(edge) + '_' + scale + '_' + blur;
		if (el._lgSig === sig) return;
		el._lgSig = sig;
		// Одинаковые по размеру элементы делят один фильтр — при перерисовке экранов фильтры не копятся
		var id = 'lg_' + sig.replace(/\./g, 'd');
		el.style.setProperty('--lg-filter', 'url(#' + id + ')');
		el.classList.add('lg');
		if (document.getElementById(id)) return;
		var f = document.createElementNS(NS, 'filter');
		f.setAttribute('id', id);
		f.setAttribute('x', '0'); f.setAttribute('y', '0'); f.setAttribute('width', '100%'); f.setAttribute('height', '100%');
		f.setAttribute('color-interpolation-filters', 'sRGB');
		f.innerHTML = '<feImage href="' + mapUrl(w, h, r, edge) + '" x="0" y="0" width="' + w + '" height="' + h + '" result="m" preserveAspectRatio="none"/>'
			+ '<feGaussianBlur in="SourceGraphic" stdDeviation="' + blur + '" result="b"/>'
			+ '<feDisplacementMap in="b" in2="m" scale="' + scale + '" xChannelSelector="R" yChannelSelector="G"/>';
		svgDefs().appendChild(f);
	}

	var ro = new ResizeObserver(function (list) { list.forEach(function (e) { build(e.target); }); });
	function scan(scope) {
		(scope || document).querySelectorAll('[data-lg]').forEach(function (el) {
			if (el._lgSeen) return;
			el._lgSeen = true;
			build(el);
			ro.observe(el);
		});
	}
	// Новые элементы (SPA перерисовывает экраны) подхватываются автоматически
	new MutationObserver(function () { scan(); }).observe(document.documentElement, { childList: true, subtree: true });
	window.LiquidGlass = { scan: scan };
	if (document.readyState !== 'loading') scan(); else document.addEventListener('DOMContentLoaded', function () { scan(); });
})();
