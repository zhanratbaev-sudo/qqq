#!/usr/bin/env node
/*!
 * ALASH LAW — локальный сервер для запуска из GitHub (Node.js 18+, без зависимостей).
 *   npm start   →  http://localhost:8080
 * Собирает то же, что WordPress: сайт (plugins/alashlaw-site/web) + чат (plugins/alashlaw-ai/assets) и API:
 *   GET  /api/health · /api/laws
 *   POST /api/account/register|login|logout · GET /api/account/me · POST /api/account/data
 *   POST /api/chat · /api/feedback · GET|POST /api/ai/history
 * .env: GEMINI_API_KEY (можно несколько через запятую), GEMINI_MODEL, PORT, ALASH_GROUNDING=0.
 * Аккаунты хранятся в server/data/users.json (пароли — scrypt), сессия — httpOnly‑cookie.
 */
'use strict';
const http = require('http'), fs = require('fs'), path = require('path'), crypto = require('crypto');

const ROOT = path.resolve(__dirname, '..');
const SITE = path.join(ROOT, 'plugins/alashlaw-site/web'), AI = path.join(ROOT, 'plugins/alashlaw-ai');
const DATA = path.join(__dirname, 'data');
loadEnv(path.join(ROOT, '.env'));
const PORT = +process.env.PORT || 8080;
const KEYS = String(process.env.GEMINI_API_KEY || '').split(/[\s,]+/).filter(Boolean);
const GROUNDING = process.env.ALASH_GROUNDING !== '0';
const MODELS = [...new Set([process.env.GEMINI_MODEL, 'gemini-3.1-flash-lite', 'gemini-3-flash-preview', 'gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-flash-latest'].filter(Boolean))];
const LAWS = JSON.parse(fs.readFileSync(path.join(SITE, 'data/laws.json'), 'utf8'));
const CYBER = JSON.parse(fs.readFileSync(path.join(SITE, 'data/cyber.json'), 'utf8'));
const BLOG = JSON.parse(fs.readFileSync(path.join(SITE, 'data/blog.json'), 'utf8'));
const PROMPT = { law: fs.readFileSync(path.join(AI, 'prompts/law.md'), 'utf8'), cyber: fs.readFileSync(path.join(AI, 'prompts/cyber.md'), 'utf8') };
const TYPES = { '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8', '.css': 'text/css; charset=utf-8', '.json': 'application/json; charset=utf-8', '.svg': 'image/svg+xml', '.png': 'image/png', '.webmanifest': 'application/manifest+json' };

function loadEnv(f) { try { fs.readFileSync(f, 'utf8').split(/\r?\n/).forEach((l) => { const m = /^\s*([A-Z_]+)\s*=\s*(.*)\s*$/.exec(l); if (m && !process.env[m[1]]) process.env[m[1]] = m[2].replace(/^["']|["']$/g, ''); }); } catch (e) { /* без .env */ } }

/* Страница сайта с подключённым чатом (как делает WordPress, когда включён плагин ИИ) */
function sitePage() {
	return fs.readFileSync(path.join(SITE, 'index.html'), 'utf8')
		.replace('<!--ALASH:HEAD-->', '<script>window.ALASH_CONFIG={auth:{password:true}};</script>\n<link rel="stylesheet" href="./ai/chat.css">')
		.replace('<!--ALASH:FOOT-->', '<script src="./ai/docs.js"></script>\n<script src="./ai/chat.js"></script>');
}

/* ---------- RAG ---------- */
const STOP = /^(и|в|на|по|о|об|с|к|за|из|у|не|ли|без|для|при|от|до|ма|ме|бе|ба|және|мен|туралы|бойынша|үшін|что|как|мне|меня|я|менің|қалай|не|это|мой|моя)$/;
const norm = (s) => String(s || '').toLowerCase().replace(/ё/g, 'е');
function terms(q) { return norm(q).replace(/[«»"'.,;:!?()]/g, ' ').split(/\s+/).filter((w) => w && w.length > 1 && !STOP.test(w)).map((w) => (/^\d/.test(w) ? w : w.length > 5 ? w.slice(0, Math.max(4, w.length - 3)) : w)); }
function retrieve(q, mode) {
	const ts = terms(q), nums = q.match(/\b\d{1,4}\b/g) || [], hits = [];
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
	return hits.sort((x, y) => y.s - x.s).slice(0, 8);
}
const adilet = (law, lang) => (law.doc ? `https://adilet.zan.kz/${lang === 'ru' ? 'rus' : 'kaz'}/docs/${law.doc}` : `https://adilet.zan.kz/ (${lang === 'ru' ? 'поиск: ' + law.ru : 'іздеу: ' + law.kz})`);
function contextBlock(hits, mode, lang) {
	const out = hits.map((h) => (h.a ? `- ${h.law.ru} / ${h.law.kz} — ст. ${h.a.n} «${h.a.ru}» [краткое изложение]: ${h.a.sum_ru} [${adilet(h.law, lang)}]` : `- ${h.law.ru} / ${h.law.kz}: ${h.law.sum_ru}${h.law.note_ru ? ' ВНИМАНИЕ: ' + h.law.note_ru : ''} [${adilet(h.law, lang)}]`));
	if (mode === 'cyber') out.push('Алгоритм при мошенничестве: ' + CYBER.algorithm_ru.join(' → '), 'Официальные ресурсы: ' + CYBER.resources.map((r) => r.url).join(', '));
	return out.length ? out.join('\n') : '(в базе ALASHLAW нет точных совпадений — опирайся на общие знания законодательства РК и обязательно отсылай к adilet.zan.kz)';
}

/* ---------- Gemini ---------- */
async function gemini(body) {
	if (!KEYS.length) throw Object.assign(new Error('AI not configured'), { code: 503 });
	let last = null;
	for (const key of KEYS) for (const model of MODELS) {
		const b = JSON.parse(JSON.stringify(body));
		if (model.startsWith('gemini-2.5-flash')) b.generationConfig.thinkingConfig = { thinkingBudget: 0 };
		else if (model.startsWith('gemini-3')) b.generationConfig.thinkingConfig = { thinkingLevel: 'low' };
		for (let i = 0; i < 3; i++) {
			let res;
			try { res = await fetch(`https://generativelanguage.googleapis.com/v1beta/models/${encodeURIComponent(model)}:generateContent`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'x-goog-api-key': key }, body: JSON.stringify(b), signal: AbortSignal.timeout(60000) }); } catch (e) { last = e; break; }
			const j = await res.json().catch(() => ({}));
			if (res.ok) { const text = (j.candidates?.[0]?.content?.parts || []).filter((p) => p.text && !p.thought).map((p) => p.text).join(''); if (text) return { text, json: j, model }; last = new Error('empty'); break; }
			const msg = j.error?.message || ''; last = new Error(`${model}: HTTP ${res.status} ${msg.slice(0, 160)}`);
			if (res.status === 400 && /thinking/i.test(msg)) { delete b.generationConfig.thinkingConfig; continue; }
			if (res.status === 400 && /tool|search|grounding/i.test(msg) && b.tools) { delete b.tools; continue; }
			break;
		}
	}
	throw last || new Error('AI error');
}
function sourcesOf(j, hits, lang) {
	const out = [], seen = new Set(), add = (title, url) => { if (url && !seen.has(url) && /^https?:\/\//.test(url)) { seen.add(url); out.push({ title, url }); } };
	for (const c of j?.candidates?.[0]?.groundingMetadata?.groundingChunks || []) if (c.web) add(c.web.title || c.web.uri, c.web.uri);
	for (const h of hits.slice(0, 3)) if (h.law.doc) add((lang === 'ru' ? h.law.ru : h.law.kz).slice(0, 60), adilet(h.law, lang));
	return out.slice(0, 6);
}
async function chat(req) {
	const mode = req.mode === 'cyber' ? 'cyber' : 'law', lang = req.lang === 'ru' ? 'ru' : 'kz';
	const msgs = (Array.isArray(req.messages) ? req.messages : []).slice(-12).map((m) => ({ role: m.role === 'model' ? 'model' : 'user', text: String(m.text || '').slice(0, 6000) })).filter((m) => m.text);
	if (!msgs.length || msgs[msgs.length - 1].role !== 'user') throw Object.assign(new Error('empty'), { code: 400 });
	const q = msgs[msgs.length - 1].text, hits = retrieve(q + ' ' + String(req.file?.text || '').slice(0, 2000), mode);
	const contents = msgs.map((m) => ({ role: m.role, parts: [{ text: m.text }] })), last = contents[contents.length - 1];
	if (req.file?.text) last.parts.push({ text: `\n\n=== Документ пользователя «${String(req.file.name || '').slice(0, 80)}» ===\n${String(req.file.text).slice(0, 60000)}` });
	if (req.file?.data && req.file?.mime === 'application/pdf') last.parts.push({ inlineData: { mimeType: 'application/pdf', data: String(req.file.data) } });
	const sys = PROMPT[mode].replace('{{LANG}}', lang === 'ru' ? 'русский' : 'қазақ тілі').replace('{{CONTEXT}}', contextBlock(hits, mode, lang));
	const body = { systemInstruction: { parts: [{ text: sys }] }, contents, generationConfig: { temperature: 0.25, maxOutputTokens: 3072 } };
	if (GROUNDING) body.tools = [{ google_search: {} }];
	const r = await gemini(body), id = crypto.randomUUID();
	jsonl('dialogs.jsonl', { id, ts: new Date().toISOString(), mode, lang, q: q.slice(0, 500), model: r.model, reply: r.text.slice(0, 4000) });
	return { reply: r.text.trim(), sources: sourcesOf(r.json, hits, lang), id };
}

/* ---------- аккаунты (локальные) ---------- */
const USERS_F = path.join(DATA, 'users.json'), sessions = new Map();
function users() { try { return JSON.parse(fs.readFileSync(USERS_F, 'utf8')); } catch (e) { return {}; } }
function saveUsers(u) { fs.mkdirSync(DATA, { recursive: true }); fs.writeFileSync(USERS_F, JSON.stringify(u, null, 1)); }
function hashPw(pw, salt) { salt = salt || crypto.randomBytes(16).toString('hex'); return salt + ':' + crypto.scryptSync(pw, salt, 32).toString('hex'); }
function checkPw(pw, h) { const [salt, x] = String(h).split(':'); const y = crypto.scryptSync(pw, salt, 32).toString('hex'); return x && crypto.timingSafeEqual(Buffer.from(x, 'hex'), Buffer.from(y, 'hex')); }
function cookie(req, n) { const m = new RegExp('(?:^|;\\s*)' + n + '=([^;]+)').exec(req.headers.cookie || ''); return m ? m[1] : ''; }
function me(req) { const email = sessions.get(cookie(req, 'al_sid')); const u = email && users()[email]; return u ? { email, u } : null; }
const pub = (email, u) => ({ user: { name: u.name, nick: u.nick || '', email: u.email != null ? u.email : email, avatar: u.avatar || '', lang: u.lang || '', theme: u.theme || '', since: String(u.created || '').slice(0, 10) }, data: u.data || { saved: [] } });
const CODES = new Map();
function login(res, email) { const sid = crypto.randomBytes(24).toString('hex'); sessions.set(sid, email); res.setHeader('Set-Cookie', `al_sid=${sid}; HttpOnly; SameSite=Lax; Path=/; Max-Age=2592000`); }

/* ---------- лимит и журнал ---------- */
const rl = new Map();
function limited(ip) { const now = Date.now(), a = (rl.get(ip) || []).filter((t) => now - t < 600000); a.push(now); rl.set(ip, a); return a.length > 20; }
function jsonl(f, row) { try { fs.mkdirSync(path.join(__dirname, 'logs'), { recursive: true }); fs.appendFileSync(path.join(__dirname, 'logs', f), JSON.stringify(row) + '\n'); } catch (e) { /* не обязательно */ } }

/* ---------- HTTP ---------- */
function send(res, code, obj, type) { res.writeHead(code, { 'Content-Type': type || 'application/json; charset=utf-8', 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' }); res.end(typeof obj === 'string' || Buffer.isBuffer(obj) ? obj : JSON.stringify(obj)); }
function readBody(req) { return new Promise((ok, no) => { let n = 0; const ch = []; req.on('data', (d) => { n += d.length; if (n > 12e6) { no(new Error('too big')); req.destroy(); } else ch.push(d); }); req.on('end', () => { try { ok(JSON.parse(Buffer.concat(ch).toString('utf8') || '{}')); } catch (e) { no(e); } }); }); }
function serveFile(res, base, rel) {
	const f = path.join(base, path.normalize('/' + rel).replace(/^[/\\]+/, ''));
	if (!f.startsWith(base)) return send(res, 403, 'forbidden', 'text/plain');
	fs.readFile(f, (err, data) => { if (err) return send(res, 404, 'not found', 'text/plain'); res.writeHead(200, { 'Content-Type': TYPES[path.extname(f)] || 'application/octet-stream', 'Cache-Control': /\.(webmanifest)$|sw\.js$/.test(f) ? 'no-cache' : 'public, max-age=300' }); res.end(data); });
}
async function api(req, res, p) {
	const M = req.method;
	if (p === 'health') return send(res, 200, { ok: true, ai: KEYS.length > 0, grounding: GROUNDING, laws: LAWS.laws.length });
	if (p === 'laws') return send(res, 200, LAWS);
	if (p === 'blog') return send(res, 200, { posts: BLOG.map(({ body_kz, body_ru, ...x }) => x) });
	if (p.startsWith('blog/')) { const b = BLOG.find((x) => x.slug === p.slice(5)); return b ? send(res, 200, b) : send(res, 404, { message: 'not found' }); }
	if (p === 'account/forgot' && M === 'POST') { await readBody(req); return send(res, 200, { ok: true }); } // локально писем нет
	if (p === 'account/profile' && M === 'POST') {
		const m = me(req); if (!m) return send(res, 401, { message: 'not logged in' });
		const b = await readBody(req), all = users(), u = all[m.email];
		if (b.name != null) { const n = String(b.name).trim().slice(0, 60); if (n.length < 2) return send(res, 400, { message: 'Атыңызды жазыңыз / Укажите имя' }); u.name = n; }
		if (b.nick != null) u.nick = String(b.nick).trim().slice(0, 40);
		if (['kz', 'ru'].includes(b.lang)) u.lang = b.lang;
		if (['light', 'dark', 'auto'].includes(b.theme)) u.theme = b.theme;
		if (b.removeAvatar) u.avatar = '';
		saveUsers(all); return send(res, 200, pub(m.email, u));
	}
	if (p === 'account/avatar' && M === 'POST') {
		const m = me(req); if (!m) return send(res, 401, { message: 'not logged in' });
		const b = await readBody(req), all = users();
		if (!/^data:image\/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$/.test(String(b.image || '')) || b.image.length > 700000) return send(res, 400, { message: 'Сурет қате / Неверное изображение' });
		all[m.email].avatar = b.image; saveUsers(all); return send(res, 200, pub(m.email, all[m.email]));
	}
	if (p === 'account/password' && M === 'POST') {
		const m = me(req); if (!m) return send(res, 401, { message: 'not logged in' });
		const b = await readBody(req), all = users();
		if (!checkPw(String(b.current || ''), all[m.email].pw)) return send(res, 401, { message: 'Қазіргі құпиясөз қате / Текущий пароль неверный' });
		if (String(b.new || '').length < 8) return send(res, 400, { message: 'Кемінде 8 таңба / Не менее 8 символов' });
		all[m.email].pw = hashPw(String(b.new)); saveUsers(all); return send(res, 200, pub(m.email, all[m.email]));
	}
	if (p === 'ai/transcribe' && M === 'POST') {
		const b = await readBody(req);
		if (!/^audio\//.test(String(b.mime || '')) || String(b.data || '').length < 100) return send(res, 400, { message: 'bad audio' });
		try {
			const r = await gemini({ contents: [{ role: 'user', parts: [{ inlineData: { mimeType: String(b.mime).split(';')[0], data: String(b.data) } }, { text: 'Расшифруй это голосовое сообщение дословно. Язык — казахский или русский. Верни только текст, без пояснений. Если речи нет — пустую строку.' }] }], generationConfig: { temperature: 0, maxOutputTokens: 1024 } });
			return send(res, 200, { text: r.text.trim() });
		} catch (e) { return send(res, e.code || 502, { message: String(e.message || e) }); }
	}
	if (p === 'account/me') { const m = me(req); return m ? send(res, 200, pub(m.email, m.u)) : send(res, 401, { message: 'not logged in' }); }
	if (p === 'account/register' && M === 'POST') {
		const b = await readBody(req), email = String(b.email || '').trim().toLowerCase(), lg = (String(b.login || '').trim() || email.split('@')[0].replace(/[^a-z0-9._-]/gi, '')).toLowerCase(), name = String(b.name || '').trim().slice(0, 60) || lg, pw = String(b.password || '');
		if (!/^[a-z0-9._-]{3,30}$/.test(lg)) return send(res, 400, { message: 'Логин: 3–30 латын әрпі / Логин: 3–30 латинских букв, цифр' });
		if (pw.length < 8) return send(res, 400, { message: 'Құпиясөз кемінде 8 таңба / Пароль не менее 8 символов' });
		if (String(b.name || '').trim().length < 3) return send(res, 400, { message: 'Аты-жөніңізді жазыңыз / Укажите ФИО' });
		if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) return send(res, 400, { message: 'Email дұрыс емес / Неверный email' });
		if (!b.consent) return send(res, 400, { message: 'Келісім қажет / Нужно согласие' });
		const u = users(); if (u[lg]) return send(res, 409, { message: 'Бұл логин бос емес / Этот логин занят' });
		u[lg] = { name, nick: lg, email, pw: hashPw(pw), created: new Date().toISOString(), data: { saved: [] }, chats: [] }; saveUsers(u);
		login(res, lg); return send(res, 200, pub(lg, u[lg]));
	}
	/* вход по коду из письма: на локальном сервере письмо не отправляется — код печатается в консоли */
	if (p === 'auth/email/start' && M === 'POST') {
		const b = await readBody(req), email = String(b.email || '').trim().toLowerCase();
		if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) return send(res, 400, { message: 'Email дұрыс емес / Неверный email' });
		const code = String(crypto.randomInt(100000, 1000000)); CODES.set(email, { code, exp: Date.now() + 600000, n: 0 });
		console.log('[ALASH] код входа для ' + email + ': ' + code);
		return send(res, 200, { sent: true, exists: !!users()[email] });
	}
	if (p === 'auth/email/verify' && M === 'POST') {
		const b = await readBody(req), email = String(b.email || '').trim().toLowerCase(), c = CODES.get(email);
		if (!c || c.exp < Date.now() || c.n >= 5) { CODES.delete(email); return send(res, 400, { message: 'Код ескірді / Код устарел' }); }
		if (String(b.code || '') !== c.code) { c.n++; return send(res, 400, { message: 'Код қате / Неверный код' }); }
		CODES.delete(email);
		const all = users();
		if (!all[email]) { all[email] = { name: String(b.name || '').trim().slice(0, 60) || email.split('@')[0], nick: email.split('@')[0], pw: hashPw(crypto.randomBytes(16).toString('hex')), created: new Date().toISOString(), data: { saved: [] }, chats: [] }; saveUsers(all); }
		login(res, email); return send(res, 200, pub(email, all[email]));
	}
	if (p === 'account/login' && M === 'POST') {
		const b = await readBody(req), all = users(), key = String(b.login || b.email || '').trim().toLowerCase(), email = all[key] ? key : Object.keys(all).find((k) => all[k].email === key), u = email && all[email];
		if (!u || !checkPw(String(b.password || ''), u.pw)) return send(res, 401, { message: 'Логин немесе құпиясөз қате / Неверный логин или пароль' });
		login(res, email); return send(res, 200, pub(email, u));
	}
	if (p === 'account/logout' && M === 'POST') { sessions.delete(cookie(req, 'al_sid')); res.setHeader('Set-Cookie', 'al_sid=; Path=/; Max-Age=0'); return send(res, 200, { user: null }); }
	if (p === 'account/data' && M === 'POST') {
		const m = me(req); if (!m) return send(res, 401, { message: 'not logged in' });
		const b = await readBody(req), all = users(), d = all[m.email].data || {};
		if (Array.isArray(b.saved)) d.saved = b.saved.map(String).slice(0, 200);
		if (Array.isArray(b.results)) d.results = b.results.slice(0, 50).map((r) => ({ set: r.set === 'cyber' ? 'cyber' : 'law', ok: +r.ok || 0, n: +r.n || 0, pct: +r.pct || 0, date: String(r.date || '').slice(0, 10) }));
		all[m.email].data = d; saveUsers(all); return send(res, 200, { ok: true });
	}
	if (p === 'ai/history') {
		const m = me(req); if (!m) return send(res, 401, { message: 'not logged in' });
		const all = users(), list = all[m.email].chats || [];
		if (M === 'GET') return send(res, 200, { chats: list });
		const c = (await readBody(req)).chat; if (!c || !c.id) return send(res, 400, { message: 'bad' });
		all[m.email].chats = [{ id: String(c.id).slice(0, 40), mode: c.mode === 'cyber' ? 'cyber' : 'law', title: String(c.title || '').slice(0, 80), ts: +c.ts || Date.now(), messages: (c.messages || []).slice(-40) }].concat(list.filter((x) => x.id !== c.id)).slice(0, 60);
		saveUsers(all); return send(res, 200, { ok: true });
	}
	if (p === 'chat' && M === 'POST') {
		if (limited(req.socket.remoteAddress || '')) return send(res, 429, { message: 'rate limit' });
		try { return send(res, 200, await chat(await readBody(req))); } catch (e) { return send(res, e.code || 502, { message: String(e.message || e) }); }
	}
	if (p === 'feedback' && M === 'POST') { const b = await readBody(req); jsonl('dialogs.jsonl', { feedback: String(b.id || '').slice(0, 64), rating: +b.rating || 0 }); return send(res, 200, { ok: true }); }
	return send(res, 404, { message: 'not found' });
}
const server = http.createServer(async (req, res) => {
	const u = new URL(req.url, 'http://x');
	try {
		if (u.pathname.startsWith('/api/')) return await api(req, res, u.pathname.slice(5));
		if (u.pathname === '/' || u.pathname === '/index.html') return send(res, 200, sitePage(), TYPES['.html']);
		if (u.pathname.startsWith('/ai/')) return serveFile(res, path.join(AI, 'assets'), u.pathname.slice(4));
		return serveFile(res, SITE, decodeURIComponent(u.pathname));
	} catch (e) { send(res, 500, { message: 'server error' }); }
});
if (require.main === module) server.listen(PORT, () => console.log(`ALASH LAW → http://localhost:${PORT}  (AI: ${KEYS.length ? 'ключей: ' + KEYS.length : 'нет GEMINI_API_KEY — офлайн-режим'})`));
module.exports = { retrieve, contextBlock, server, sitePage };
