#!/usr/bin/env node
/*!
 * ALASH LAW — локальный сервер (без зависимостей, Node.js 18+).
 *   node server/server.js            → http://localhost:8080
 * Отдаёт приложение из ../app и API ИИ:
 *   GET  /api/health     — проверка (есть ли ключ ИИ)
 *   POST /api/chat       — {mode:'law'|'cyber', lang, messages:[{role,text}], file?} → {reply, sources, id}
 *   POST /api/feedback   — {id, rating}
 * Переменные окружения: GEMINI_API_KEY (обязательно для ИИ; можно несколько через запятую),
 *   GEMINI_MODEL (по умолчанию gemini-3.1-flash-lite), PORT (8080), ALASH_GROUNDING=0 — отключить поиск Google.
 * Ключ хранится только на сервере и никогда не уходит в браузер.
 */
'use strict';
const http = require('http');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const ROOT = path.resolve(__dirname, '..');
const APP = path.join(ROOT, 'app');
const PORT = +process.env.PORT || 8080;
loadEnv(path.join(ROOT, '.env'));
const KEYS = String(process.env.GEMINI_API_KEY || '').split(/[\s,]+/).filter(Boolean);
const GROUNDING = process.env.ALASH_GROUNDING !== '0';
const MODELS = [...new Set([process.env.GEMINI_MODEL, 'gemini-3.1-flash-lite', 'gemini-3-flash-preview', 'gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-flash-latest'].filter(Boolean))];
const LAWS = JSON.parse(fs.readFileSync(path.join(APP, 'data/laws.json'), 'utf8'));
const CYBER = JSON.parse(fs.readFileSync(path.join(APP, 'data/cyber.json'), 'utf8'));
const PROMPT = { law: fs.readFileSync(path.join(ROOT, 'prompts/law.md'), 'utf8'), cyber: fs.readFileSync(path.join(ROOT, 'prompts/cyber.md'), 'utf8') };
const LOG = path.join(ROOT, 'server', 'logs');
const TYPES = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8', '.css': 'text/css; charset=utf-8', '.json': 'application/json; charset=utf-8', '.svg': 'image/svg+xml', '.png': 'image/png', '.webmanifest': 'application/manifest+json', '.ico': 'image/x-icon', '.txt': 'text/plain; charset=utf-8' };

function loadEnv(f) { try { fs.readFileSync(f, 'utf8').split(/\r?\n/).forEach((l) => { const m = /^\s*([A-Z_]+)\s*=\s*(.*)\s*$/.exec(l); if (m && !process.env[m[1]]) process.env[m[1]] = m[2].replace(/^["']|["']$/g, ''); }); } catch (e) { /* нет .env — ок */ } }

/* ---------- RAG: поиск по базе ALASHLAW (каталог законов + статьи) ---------- */
const STOP = /^(и|в|на|по|о|об|с|к|за|из|у|не|ли|ма|ме|бе|ба|және|мен|туралы|бойынша|үшін|что|как|мне|меня|я|менің|қалай|не|это|мой|моя)$/;
const norm = (s) => String(s || '').toLowerCase().replace(/ё/g, 'е');
function terms(q) { return norm(q).replace(/[«»"'.,;:!?()]/g, ' ').split(/\s+/).filter((w) => w && w.length > 1 && !STOP.test(w)).map((w) => (/^\d/.test(w) ? w : w.length > 5 ? w.slice(0, Math.max(4, w.length - 3)) : w)); }
function retrieve(q, mode) {
	const ts = terms(q), nums = (q.match(/\b\d{1,4}\b/g) || []);
	const hits = [];
	for (const law of LAWS.laws) {
		if (mode === 'cyber' && !law.branches.some((b) => ['digital', 'data', 'criminal'].includes(b))) continue;
		const lh = norm([law.kz, law.ru, law.sum_kz, law.sum_ru, law.tags].join(' '));
		let ls = 0; ts.forEach((w) => { if (!/^\d/.test(w) && lh.includes(w)) ls += 1; });
		for (const a of law.articles) {
			const ah = norm([a.kz, a.ru, a.sum_kz, a.sum_ru].join(' '));
			let s = 0; ts.forEach((w) => { if (!/^\d/.test(w) && ah.includes(w)) s += 1.5; });
			if (nums.includes(a.n)) s += ls > 0 ? 4 : 1;
			if (s > 0) hits.push({ s: s + ls * 0.5, law, a });
		}
		if (ls >= 2) hits.push({ s: ls, law, a: null });
	}
	hits.sort((x, y) => y.s - x.s);
	return hits.slice(0, 8);
}
function adilet(law, lang) { return law.doc ? `https://adilet.zan.kz/${lang === 'ru' ? 'rus' : 'kaz'}/docs/${law.doc}` : `https://adilet.zan.kz/ (${lang === 'ru' ? 'поиск: ' + law.ru : 'іздеу: ' + law.kz})`; }
function contextBlock(hits, mode, lang) {
	const out = hits.map((h) => h.a
		? `- ${h.law.ru} / ${h.law.kz} — ст. ${h.a.n} «${h.a.ru}»: ${h.a.sum_ru} [${adilet(h.law, lang)}]`
		: `- ${h.law.ru} / ${h.law.kz}: ${h.law.sum_ru}${h.law.note_ru ? ' ВНИМАНИЕ: ' + h.law.note_ru : ''} [${adilet(h.law, lang)}]`);
	if (mode === 'cyber') out.push('Алгоритм при мошенничестве: ' + CYBER.algorithm_ru.join(' → '), 'Официальные ресурсы: ' + CYBER.resources.map((r) => r.url).join(', '));
	return out.length ? out.join('\n') : '(в базе ALASHLAW нет точных совпадений — опирайся на общие знания законодательства РК и обязательно отсылай к adilet.zan.kz)';
}

/* ---------- Gemini ---------- */
async function gemini(body) {
	if (!KEYS.length) throw Object.assign(new Error('no key'), { code: 503 });
	let lastErr = null;
	for (const key of KEYS) {
		for (const model of MODELS) {
			const b = JSON.parse(JSON.stringify(body));
			if (model.startsWith('gemini-2.5-flash')) b.generationConfig.thinkingConfig = { thinkingBudget: 0 };
			else if (model.startsWith('gemini-3')) b.generationConfig.thinkingConfig = { thinkingLevel: 'low' };
			for (let attempt = 0; attempt < 2; attempt++) {
				let res;
				try {
					res = await fetch(`https://generativelanguage.googleapis.com/v1beta/models/${encodeURIComponent(model)}:generateContent`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'x-goog-api-key': key }, body: JSON.stringify(b), signal: AbortSignal.timeout(60000) });
				} catch (e) { lastErr = e; break; }
				const j = await res.json().catch(() => ({}));
				if (res.ok) { const text = (j.candidates?.[0]?.content?.parts || []).filter((p) => p.text && !p.thought).map((p) => p.text).join(''); if (text) return { text, json: j, model }; lastErr = new Error('empty: ' + (j.candidates?.[0]?.finishReason || '')); break; }
				const msg = j.error?.message || '';
				lastErr = new Error(`${model}: HTTP ${res.status} ${msg.slice(0, 160)}`);
				if (res.status === 400 && /thinking/i.test(msg)) { delete b.generationConfig.thinkingConfig; continue; }
				if (res.status === 400 && /tool|search|grounding/i.test(msg) && b.tools) { delete b.tools; continue; } // модель не поддерживает поиск — без него
				break;
			}
		}
	}
	throw lastErr || new Error('AI error');
}
function sourcesOf(j, hits, lang) {
	const out = [], seen = new Set();
	const add = (title, url) => { if (url && !seen.has(url) && /^https?:\/\//.test(url)) { seen.add(url); out.push({ title, url }); } };
	for (const c of j?.candidates?.[0]?.groundingMetadata?.groundingChunks || []) if (c.web) add(c.web.title || c.web.uri, c.web.uri);
	for (const h of hits.slice(0, 3)) if (h.law.doc) add((lang === 'ru' ? h.law.ru : h.law.kz).slice(0, 60), adilet(h.law, lang));
	return out.slice(0, 6);
}
async function chat(req) {
	const mode = req.mode === 'cyber' ? 'cyber' : 'law', lang = req.lang === 'ru' ? 'ru' : 'kz';
	const msgs = (Array.isArray(req.messages) ? req.messages : []).slice(-12).map((m) => ({ role: m.role === 'model' ? 'model' : 'user', text: String(m.text || '').slice(0, 6000) })).filter((m) => m.text);
	if (!msgs.length || msgs[msgs.length - 1].role !== 'user') throw Object.assign(new Error('empty'), { code: 400 });
	const q = msgs[msgs.length - 1].text, hits = retrieve(q + ' ' + (req.file?.text || '').slice(0, 2000), mode);
	const contents = msgs.map((m) => ({ role: m.role, parts: [{ text: m.text }] }));
	const last = contents[contents.length - 1];
	if (req.file?.text) last.parts.push({ text: `\n\n=== Документ пользователя «${String(req.file.name || '').slice(0, 80)}» ===\n${String(req.file.text).slice(0, 60000)}` });
	if (req.file?.data && req.file?.mime === 'application/pdf') last.parts.push({ inlineData: { mimeType: 'application/pdf', data: String(req.file.data) } });
	const sys = PROMPT[mode].replace('{{LANG}}', lang === 'ru' ? 'русский' : 'қазақ тілі').replace('{{CONTEXT}}', contextBlock(hits, mode, lang));
	const body = { systemInstruction: { parts: [{ text: sys }] }, contents, generationConfig: { temperature: 0.25, maxOutputTokens: 3072 } };
	if (GROUNDING) body.tools = [{ google_search: {} }];
	const r = await gemini(body);
	const id = crypto.randomUUID();
	log({ id, ts: new Date().toISOString(), mode, lang, q: q.slice(0, 500), model: r.model, reply: r.text.slice(0, 4000) });
	return { reply: r.text.trim(), sources: sourcesOf(r.json, hits, lang), id };
}
function log(row) { try { fs.mkdirSync(LOG, { recursive: true }); fs.appendFileSync(path.join(LOG, 'dialogs.jsonl'), JSON.stringify(row) + '\n'); } catch (e) { /* журнал не обязателен */ } }

/* ---------- лимит запросов: 20 сообщений за 10 минут с IP ---------- */
const hitsByIp = new Map();
function limited(ip) { const now = Date.now(), arr = (hitsByIp.get(ip) || []).filter((t) => now - t < 600000); arr.push(now); hitsByIp.set(ip, arr); return arr.length > 20; }

/* ---------- HTTP ---------- */
function send(res, code, obj, type) { res.writeHead(code, { 'Content-Type': type || 'application/json; charset=utf-8', 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' }); res.end(typeof obj === 'string' || Buffer.isBuffer(obj) ? obj : JSON.stringify(obj)); }
function body(req) { return new Promise((ok, no) => { let n = 0; const ch = []; req.on('data', (d) => { n += d.length; if (n > 12e6) { no(new Error('too big')); req.destroy(); } else ch.push(d); }); req.on('end', () => { try { ok(JSON.parse(Buffer.concat(ch).toString('utf8') || '{}')); } catch (e) { no(e); } }); }); }
const server = http.createServer(async (req, res) => {
	const u = new URL(req.url, 'http://x');
	try {
		if (u.pathname === '/api/health') return send(res, 200, { ok: true, ai: KEYS.length > 0, grounding: GROUNDING, laws: LAWS.laws.length });
		if (u.pathname === '/api/chat' && req.method === 'POST') {
			const ip = req.socket.remoteAddress || '';
			if (limited(ip)) return send(res, 429, { message: 'rate limit' });
			try { return send(res, 200, await chat(await body(req))); } catch (e) { return send(res, e.code || 502, { message: String(e.message || e) }); }
		}
		if (u.pathname === '/api/feedback' && req.method === 'POST') { const b = await body(req); log({ feedback: String(b.id || '').slice(0, 64), rating: +b.rating || 0, ts: new Date().toISOString() }); return send(res, 200, { ok: true }); }
		// статика
		let p = decodeURIComponent(u.pathname); if (p.endsWith('/')) p += 'index.html';
		const f = path.join(APP, path.normalize(p).replace(/^(\.\.[/\\])+/, ''));
		if (!f.startsWith(APP)) return send(res, 403, 'forbidden', 'text/plain');
		fs.readFile(f, (err, data) => { if (err) return send(res, 404, 'not found', 'text/plain'); res.writeHead(200, { 'Content-Type': TYPES[path.extname(f)] || 'application/octet-stream', 'Cache-Control': /\.(html|webmanifest)$|sw\.js$/.test(f) ? 'no-cache' : 'public, max-age=3600' }); res.end(data); });
	} catch (e) { send(res, 500, { message: 'server error' }); }
});
if (require.main === module) server.listen(PORT, () => console.log(`ALASH LAW → http://localhost:${PORT}  (ИИ: ${KEYS.length ? 'включён, ключей: ' + KEYS.length : 'нет GEMINI_API_KEY — офлайн-режим'})`));
module.exports = { retrieve, contextBlock, server };
