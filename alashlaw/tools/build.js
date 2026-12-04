#!/usr/bin/env node
/*!
 * Сборка:  node tools/build.js
 *   dist/alashlaw-site.zip   — плагин «ALASHLAW — Сайт»
 *   dist/alashlaw-ai.zip     — плагин «ALASHLAW — AI»
 *   dist/alashlaw-admin.zip  — плагин «ALASHLAW — Админ»
 *   dist/alashlaw-community.zip — плагин «ALASHLAW — Қауым» (лента, модерация)
 *   dist/alashlaw-seo.zip    — плагин «ALASHLAW — SEO» (поисковики, robots.txt, sitemap.xml)
 *   dist/alashlaw-presentation.zip — плагин «ALASHLAW — Презентация» (/presentation/)
 *   dist/static/             — статическая версия сайта с чатом (GitHub Pages)
 * Без зависимостей: zip пишется вручную (deflate из встроенного zlib).
 */
'use strict';
const fs = require('fs'), path = require('path'), zlib = require('zlib');
const ROOT = path.resolve(__dirname, '..'), OUT = path.join(ROOT, 'dist');
const SKIP = /(^|\/)(\.DS_Store|logs|data\/users\.json|node_modules)(\/|$)/;
function walk(dir, base, list) { for (const f of fs.readdirSync(dir)) { const a = path.join(dir, f), r = base + '/' + f; if (SKIP.test(r)) continue; if (fs.statSync(a).isDirectory()) walk(a, r, list); else list.push([r, a]); } return list; }
const T = new Int32Array(256).map((_, n) => { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; return c; });
const crc32 = (b) => { let c = -1; for (let i = 0; i < b.length; i++) c = T[(c ^ b[i]) & 255] ^ (c >>> 8); return (c ^ -1) >>> 0; };
function zip(files, out) {
	const parts = [], cen = []; let off = 0;
	const d = new Date(), dt = (d.getHours() << 11) | (d.getMinutes() << 5) | (d.getSeconds() >> 1), dd = ((d.getFullYear() - 1980) << 9) | ((d.getMonth() + 1) << 5) | d.getDate();
	for (const [rel, abs] of files) {
		const raw = fs.readFileSync(abs), comp = zlib.deflateRawSync(raw, { level: 9 }), name = Buffer.from(rel, 'utf8'), crc = crc32(raw);
		const h = Buffer.alloc(30); h.writeUInt32LE(0x04034b50, 0); h.writeUInt16LE(20, 4); h.writeUInt16LE(0x0800, 6); h.writeUInt16LE(8, 8); h.writeUInt16LE(dt, 10); h.writeUInt16LE(dd, 12); h.writeUInt32LE(crc, 14); h.writeUInt32LE(comp.length, 18); h.writeUInt32LE(raw.length, 22); h.writeUInt16LE(name.length, 26);
		parts.push(h, name, comp);
		const c = Buffer.alloc(46); c.writeUInt32LE(0x02014b50, 0); c.writeUInt16LE(20, 4); c.writeUInt16LE(20, 6); c.writeUInt16LE(0x0800, 8); c.writeUInt16LE(8, 10); c.writeUInt16LE(dt, 12); c.writeUInt16LE(dd, 14); c.writeUInt32LE(crc, 16); c.writeUInt32LE(comp.length, 20); c.writeUInt32LE(raw.length, 24); c.writeUInt16LE(name.length, 28); c.writeUInt32LE(off, 42);
		cen.push(c, name); off += 30 + name.length + comp.length;
	}
	const cd = Buffer.concat(cen), e = Buffer.alloc(22);
	e.writeUInt32LE(0x06054b50, 0); e.writeUInt16LE(files.length, 8); e.writeUInt16LE(files.length, 10); e.writeUInt32LE(cd.length, 12); e.writeUInt32LE(off, 16);
	const buf = Buffer.concat([...parts, cd, e]); fs.writeFileSync(out, buf);
	console.log(`${path.relative(ROOT, out)} — ${files.length} файлов, ${(buf.length / 1024).toFixed(0)} КБ`);
}
fs.rmSync(OUT, { recursive: true, force: true }); fs.mkdirSync(OUT, { recursive: true });
for (const p of ['alashlaw-site', 'alashlaw-ai', 'alashlaw-admin', 'alashlaw-community', 'alashlaw-seo', 'alashlaw-presentation']) zip(walk(path.join(ROOT, 'plugins', p), p, []), path.join(OUT, p + '.zip'));
// Статическая версия (GitHub Pages): сайт + чат; ИИ — через API alashlaw.com (см. config.js), без него — офлайн‑ответы
const ST = path.join(OUT, 'static');
fs.cpSync(path.join(ROOT, 'plugins/alashlaw-site/web'), ST, { recursive: true });
fs.cpSync(path.join(ROOT, 'plugins/alashlaw-ai/assets'), path.join(ST, 'ai'), { recursive: true });
fs.writeFileSync(path.join(ST, 'index.html'), require(path.join(ROOT, 'server/server.js')).sitePage());
fs.writeFileSync(path.join(ST, '.nojekyll'), '');
console.log('dist/static — статический сайт для GitHub Pages');
