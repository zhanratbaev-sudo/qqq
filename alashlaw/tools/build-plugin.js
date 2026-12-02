#!/usr/bin/env node
/*!
 * Сборка WordPress‑плагина: wordpress/alashlaw + app/ + prompts/ → dist/alashlaw.zip
 *   node tools/build-plugin.js
 * Без зависимостей: zip пишется вручную (deflate из встроенного zlib).
 */
'use strict';
const fs = require('fs'), path = require('path'), zlib = require('zlib');
const ROOT = path.resolve(__dirname, '..'), OUT = path.join(ROOT, 'dist');
const SKIP = /(^|\/)(\.DS_Store|logs|node_modules)(\/|$)/;
function walk(dir, base, list) {
	for (const f of fs.readdirSync(dir)) {
		const abs = path.join(dir, f), rel = base + '/' + f;
		if (SKIP.test(rel)) continue;
		if (fs.statSync(abs).isDirectory()) walk(abs, rel, list); else list.push([rel, abs]);
	}
	return list;
}
const files = [
	...walk(path.join(ROOT, 'wordpress/alashlaw'), 'alashlaw', []),
	...walk(path.join(ROOT, 'app'), 'alashlaw/app', []),
	...walk(path.join(ROOT, 'prompts'), 'alashlaw/prompts', []),
];
const T = new Int32Array(256).map((_, n) => { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; return c; });
const crc32 = (b) => { let c = -1; for (let i = 0; i < b.length; i++) c = T[(c ^ b[i]) & 255] ^ (c >>> 8); return (c ^ -1) >>> 0; };
const chunks = [], central = []; let off = 0;
const d = new Date(), dt = ((d.getHours() << 11) | (d.getMinutes() << 5) | (d.getSeconds() >> 1)), dd = (((d.getFullYear() - 1980) << 9) | ((d.getMonth() + 1) << 5) | d.getDate());
for (const [rel, abs] of files) {
	const raw = fs.readFileSync(abs), comp = zlib.deflateRawSync(raw, { level: 9 }), name = Buffer.from(rel, 'utf8'), crc = crc32(raw);
	const h = Buffer.alloc(30); h.writeUInt32LE(0x04034b50, 0); h.writeUInt16LE(20, 4); h.writeUInt16LE(0x0800, 6); h.writeUInt16LE(8, 8); h.writeUInt16LE(dt, 10); h.writeUInt16LE(dd, 12); h.writeUInt32LE(crc, 14); h.writeUInt32LE(comp.length, 18); h.writeUInt32LE(raw.length, 22); h.writeUInt16LE(name.length, 26);
	chunks.push(h, name, comp);
	const c = Buffer.alloc(46); c.writeUInt32LE(0x02014b50, 0); c.writeUInt16LE(20, 4); c.writeUInt16LE(20, 6); c.writeUInt16LE(0x0800, 8); c.writeUInt16LE(8, 10); c.writeUInt16LE(dt, 12); c.writeUInt16LE(dd, 14); c.writeUInt32LE(crc, 16); c.writeUInt32LE(comp.length, 20); c.writeUInt32LE(raw.length, 24); c.writeUInt16LE(name.length, 28); c.writeUInt32LE(off, 42);
	central.push(c, name);
	off += 30 + name.length + comp.length;
}
const cd = Buffer.concat(central), e = Buffer.alloc(22);
e.writeUInt32LE(0x06054b50, 0); e.writeUInt16LE(files.length, 8); e.writeUInt16LE(files.length, 10); e.writeUInt32LE(cd.length, 12); e.writeUInt32LE(off, 16);
fs.mkdirSync(OUT, { recursive: true });
const zip = Buffer.concat([...chunks, cd, e]);
fs.writeFileSync(path.join(OUT, 'alashlaw.zip'), zip);
console.log(`dist/alashlaw.zip — ${files.length} файлов, ${(zip.length / 1024).toFixed(0)} КБ`);
