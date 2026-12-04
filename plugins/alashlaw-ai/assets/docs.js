/*!
 * ALASH LAW — чтение документов в браузере (без библиотек).
 *  • DOCX: zip читается вручную, word/document.xml распаковывается через DecompressionStream('deflate-raw').
 *  • TXT: как есть.
 *  • PDF: отправляется ИИ целиком (base64) — модель читает PDF сама.
 * Файл не сохраняется на сервере, текст уходит только в запрос к ИИ.
 */
(function () {
	'use strict';
	var MAX = 8 * 1024 * 1024;
	function u16(v, o) { return v.getUint16(o, true); }
	function u32(v, o) { return v.getUint32(o, true); }
	async function unzipEntry(buf, name) {
		var v = new DataView(buf), i = buf.byteLength - 22;
		while (i >= 0 && u32(v, i) !== 0x06054b50) i--;
		if (i < 0) throw new Error('zip');
		var n = u16(v, i + 10), p = u32(v, i + 16), dec = new TextDecoder();
		for (var k = 0; k < n; k++) {
			if (u32(v, p) !== 0x02014b50) break;
			var method = u16(v, p + 10), csize = u32(v, p + 20), nlen = u16(v, p + 28), elen = u16(v, p + 30), clen = u16(v, p + 32), loc = u32(v, p + 42);
			var fname = dec.decode(new Uint8Array(buf, p + 46, nlen));
			if (fname === name) {
				var start = loc + 30 + u16(v, loc + 26) + u16(v, loc + 28), data = new Uint8Array(buf, start, csize);
				if (method === 0) return dec.decode(data);
				if (typeof DecompressionStream === 'undefined') throw new Error('nodecomp');
				var s = new Blob([data]).stream().pipeThrough(new DecompressionStream('deflate-raw'));
				return await new Response(s).text();
			}
			p += 46 + nlen + elen + clen;
		}
		throw new Error('nofile');
	}
	function docxText(xml) {
		return xml.replace(/<w:tab\/>/g, '\t').replace(/<w:br[^>]*\/>/g, '\n').replace(/<\/w:p>/g, '\n').replace(/<[^>]+>/g, '')
			.replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&apos;/g, "'").replace(/&amp;/g, '&').replace(/\n{3,}/g, '\n\n').trim();
	}
	function b64(buf) { var s = '', a = new Uint8Array(buf), c = 0x8000; for (var i = 0; i < a.length; i += c) s += String.fromCharCode.apply(null, a.subarray(i, i + c)); return btoa(s); }
	/* Фото: уменьшаем в браузере до 1600 px и JPEG ~85 % — обычно 200–600 КБ, сервер не перегружается */
	function loadImg(file) { return new Promise(function (ok, no) { var u = URL.createObjectURL(file), im = new Image(); im.onload = function () { ok(im); setTimeout(function () { URL.revokeObjectURL(u); }, 1000); }; im.onerror = function () { URL.revokeObjectURL(u); no(new Error('type')); }; im.src = u; }); }
	function draw(im, side, q) {
		var k = Math.min(1, side / Math.max(im.naturalWidth, im.naturalHeight)), w = Math.max(1, Math.round(im.naturalWidth * k)), h = Math.max(1, Math.round(im.naturalHeight * k)), c = document.createElement('canvas');
		c.width = w; c.height = h; var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, w, h); x.drawImage(im, 0, 0, w, h);
		return c.toDataURL('image/jpeg', q);
	}
	async function readImage(file) {
		if (file.size > 25 * 1024 * 1024) throw new Error('size');
		var im = await loadImg(file), side = 1600, q = 0.85, url = draw(im, side, q);
		while (url.length > 3800000 && side > 700) { side -= 300; q -= 0.07; url = draw(im, side, q); }
		return { name: file.name || 'photo.jpg', kind: 'image', mime: 'image/jpeg', data: url.split(',')[1], thumb: draw(im, 160, 0.7) };
	}
	/** → { name, kind:'text'|'pdf'|'image', text?, mime?, data?, thumb? } */
	async function read(file) {
		if (/^image\//.test(file.type) || /\.(jpe?g|png|webp|heic|heif|gif)$/i.test(file.name || '')) return readImage(file);
		if (file.size > MAX) throw new Error('size');
		var name = file.name || 'file', lower = name.toLowerCase(), buf = await file.arrayBuffer();
		if (lower.endsWith('.docx')) return { name: name, kind: 'text', text: docxText(await unzipEntry(buf, 'word/document.xml')).slice(0, 60000) };
		if (lower.endsWith('.pdf') || file.type === 'application/pdf') return { name: name, kind: 'pdf', mime: 'application/pdf', data: b64(buf) };
		if (lower.endsWith('.txt') || /^text\//.test(file.type)) return { name: name, kind: 'text', text: new TextDecoder().decode(buf).slice(0, 60000) };
		throw new Error('type');
	}
	window.ALDOCS = { read: read, _unzip: unzipEntry, _docxText: docxText };
})();
