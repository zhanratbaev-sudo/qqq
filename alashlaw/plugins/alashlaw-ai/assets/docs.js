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
	/** → { name, kind:'text'|'pdf', text?, mime?, data? } */
	async function read(file) {
		if (file.size > MAX) throw new Error('size');
		var name = file.name || 'file', lower = name.toLowerCase(), buf = await file.arrayBuffer();
		if (lower.endsWith('.docx')) return { name: name, kind: 'text', text: docxText(await unzipEntry(buf, 'word/document.xml')).slice(0, 60000) };
		if (lower.endsWith('.pdf') || file.type === 'application/pdf') return { name: name, kind: 'pdf', mime: 'application/pdf', data: b64(buf) };
		if (lower.endsWith('.txt') || /^text\//.test(file.type)) return { name: name, kind: 'text', text: new TextDecoder().decode(buf).slice(0, 60000) };
		throw new Error('type');
	}
	window.ALDOCS = { read: read, _unzip: unzipEntry, _docxText: docxText };
})();
