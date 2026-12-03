#!/usr/bin/env node
/*!
 * Автотесты ALASHLAW (без зависимостей):  node tests/run.js
 *  1. база законов: структура, уникальные id, оба языка, ссылки adilet;
 *  2. поиск (RAG) находит нужные статьи;
 *  3. сервер: /api/health, главная с чатом, аккаунты, офлайн‑ответ без ключа;
 *  4. PHP: синтаксис всех файлов плагина (если установлен php).
 */
'use strict';
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const ROOT = path.resolve(__dirname, '..');
let fail = 0, ok = 0;
const t = (name, cond, info) => { if (cond) { ok++; console.log('  ✓ ' + name); } else { fail++; console.log('  ✗ ' + name + (info ? ' — ' + info : '')); } };

console.log('1. База законов');
const db = JSON.parse(fs.readFileSync(path.join(ROOT, 'plugins/alashlaw-site/web/data/laws.json'), 'utf8'));
const ids = new Set(), br = new Set(db.branches.map((b) => b.id));
db.laws.forEach((l) => ids.add(l.id));
t('id законов уникальны', ids.size === db.laws.length);
t('у каждого закона есть название kz и ru', db.laws.every((l) => l.kz && l.ru));
t('у каждого закона известные отрасли', db.laws.every((l) => l.branches.length && l.branches.every((b) => br.has(b))), db.laws.filter((l) => !l.branches.every((b) => br.has(b))).map((l) => l.id).join(','));
t('у каждой статьи номер и оба языка', db.laws.every((l) => l.articles.every((a) => a.n && a.kz && a.ru && a.sum_kz && a.sum_ru)));
t('коды adilet в правильном формате', db.laws.every((l) => !l.doc || /^[KZPUV](\d{10}|\d{9}_)$/.test(l.doc)), db.laws.filter((l) => l.doc && !/^[KZPUV](\d{10}|\d{9}_)$/.test(l.doc)).map((l) => l.doc).join(','));
t('покрыты все 15 отраслей из ТЗ', ['constitution', 'civil', 'criminal', 'admin', 'labour', 'family', 'tax', 'land', 'housing', 'consumer', 'education', 'social', 'business', 'data', 'procedure'].every((b) => db.laws.some((l) => l.branches.includes(b))));
const blog = JSON.parse(fs.readFileSync(path.join(ROOT, 'plugins/alashlaw-site/web/data/blog.json'), 'utf8'));
t('блог: у статей есть slug, заголовок и текст на двух языках', blog.length > 0 && blog.every((b) => b.slug && b.title_kz && b.title_ru && b.body_kz && b.body_ru));
const icons = fs.readFileSync(path.join(ROOT, 'plugins/alashlaw-site/web/assets/js/icons.js'), 'utf8');
const hasIc = (n) => new RegExp('\\b' + n + ': \\{').test(icons) || new RegExp('\\b' + n + ": '").test(icons);
t('у каждой отрасли есть иконка (своя или псевдоним)', db.branches.every((b) => hasIc(b.icon)), db.branches.filter((b) => !hasIc(b.icon)).map((b) => b.icon).join(','));
t('отрасли сгруппированы: каждая в одной группе, у групп есть иконки', Array.isArray(db.groups) && db.groups.length >= 5 && db.groups.length <= 9 && db.branches.every((b) => db.groups.filter((g) => g.branches.includes(b.id)).length === 1) && db.groups.every((g) => hasIc(g.icon)));
t('знак Alash.ai — две звезды (плоский), логотип — шаңырақ', /sparkle: \{/.test(icons) && /logo: \{/.test(icons));
const php = (f) => fs.readFileSync(path.join(ROOT, 'plugins', f), 'utf8');
t('вход через eGov подключён (OIDC, ИИН хранится хэшем)', /ALS_Egov::init\(\)/.test(php('alashlaw-site/alashlaw-site.php')) && /hash_hmac/.test(php('alashlaw-site/includes/class-als-egov.php')) && !/update_user_meta\([^;]*'alash_iin'\s*,/.test(php('alashlaw-site/includes/class-als-egov.php')));
t('вход: email‑код, телефон, Google, eGov', /email_start/.test(php('alashlaw-site/includes/class-als-auth.php')) && /phone_hash/.test(php('alashlaw-site/includes/class-als-auth.php')) && /alashlaw_google/.test(php('alashlaw-site/includes/class-als-auth.php')));
t('документы открываются у нас: полный текст закона хранится на сайте', /full_text/.test(php('alashlaw-site/includes/class-als-data.php')) && /laws\/\(\?P<id>/.test(php('alashlaw-site/includes/class-als-rest.php')) && /articles\/save/.test(php('alashlaw-admin/app/admin.js')));
t('база знаний ИИ: добавить / убрать в приложении', /save_kb/.test(php('alashlaw-ai/includes/class-ala-settings.php')) && /ai\/kb/.test(php('alashlaw-admin/app/admin.js')) && /БАЗА ЗНАНИЙ/.test(php('alashlaw-ai/includes/class-ala-ai.php')));
t('ИИ без эмодзи и чужих алфавитов', /function clean/.test(php('alashlaw-ai/includes/class-ala-ai.php')) && /function clean/.test(php('alashlaw-ai/assets/chat.js')));
t('знак Alash.ai — графика логотипа; в интерфейсе «Alash.ai»', /img: 'img\/logo-mark\.png'/.test(icons) && !/Алашпен сұхбаттар|Диалоги с Алашем/.test(php('alashlaw-site/web/assets/js/site.js')));
t('SEO: название сайта для поиска, robots.txt и sitemap.xml файлами, логины скрыты, без личных данных', /"WebSite"|'WebSite'/.test(php('alashlaw-seo/includes/class-alseo.php')) && /alternateName/.test(php('alashlaw-seo/includes/class-alseo.php')) && /sitemap\.xml/.test(php('alashlaw-seo/includes/class-alseo.php')) && /wp\/v2\/users/.test(php('alashlaw-seo/includes/class-alseo.php')) && /alashlaw_html/.test(php('alashlaw-site/includes/class-als-front.php')) && !/founder|telephone|email/i.test(php('alashlaw-seo/includes/class-alseo.php')));
t('у фото есть подписи авторов (лицензии)', /slide__cr/.test(php('alashlaw-site/web/assets/js/site.js')) && /cover-cr/.test(php('alashlaw-site/web/assets/js/site.js')));
t('обучение ИИ: образцы ответов и «Научить ИИ» в диалогах', /ОБРАЗЦЫ ОТВЕТОВ/.test(php('alashlaw-ai/includes/class-ala-ai.php')) && /S.train/.test(php('alashlaw-admin/app/admin.js')) && /id="teach"/.test(php('alashlaw-admin/app/admin.js')));
t('переходы без View Transitions (низ страницы не пропадает)', !/startViewTransition\(/.test(php('alashlaw-site/web/assets/js/site.js')));
t('плагин «Қауым»: лента, лайки, ответы, жалобы, профиль, модерация', /\/feed/.test(php('alashlaw-community/includes/class-alc-rest.php')) && /mod\/act/.test(php('alashlaw-community/includes/class-alc-rest.php')) && /S.community/.test(php('alashlaw-admin/app/admin.js')) && /A.page\('blog'/.test(php('alashlaw-community/assets/community.js')));
{
	const r = require('child_process').spawnSync('php', ['-r', 'define("ABSPATH","/");function get_option($a,$b=null){return array();}require "' + path.join(ROOT, 'plugins/alashlaw-community/includes/class-alc-filter.php') + '";$bad=["иди нахуй","ты сука","х.у.й","заебал","сіктір","амыңды","fuck you","blyat","бляяя","ты дебил","идиот","мразь","ақымақсың","оңбаған","иттің баласы","jalab","dalbayob","siktir","курва","moron","твою мать","чурка"];$ok=["Есік ашылмады","Небо","Хулиган","Застрахуй машину","Вебинар","Сукно","Себе","Мандарин","Көтеру","Жұмыстан шығарды","Меня уволили без причины","Идиома","Урожай","Жалоба в суд","Мал шаруашылығы","Ит ұстау ережесі","Тупой угол","Курьер","Сракаевна"];$e=0;foreach($bad as $t)if(!ALC_Filter::check($t)){echo "MISS $t\n";$e++;}foreach($ok as $t)if(ALC_Filter::check($t)){echo "FALSE $t\n";$e++;}echo $e;'], { encoding: 'utf8' });
	t('фильтр мата и оскорблений (каз., рус., англ., узб., кырг., укр., тур.) не трогает обычные слова', r.stdout.trim().endsWith('0'), r.stdout.trim());
}
t('лента: публикация сразу (без премодерации), без кэша, фото к записям', /\$status = 'publish'/.test(php('alashlaw-community/includes/class-alc-rest.php')) && /X-LiteSpeed-Cache-Control/.test(php('alashlaw-community/includes/class-alc-rest.php')) && /'\/upload'/.test(php('alashlaw-community/includes/class-alc-rest.php')) && /capture="environment"/.test(php('alashlaw-community/assets/community.js')) && /new FormData/.test(php('alashlaw-community/assets/community.js')) && /ALC_DB::repair/.test(php('alashlaw-community/includes/class-alc-rest.php')));
t('лента: адрес API работает без ЧПУ (index.php?rest_route=…)', /function api\(path\)/.test(php('alashlaw-community/assets/community.js')) && !/C\.api \+ path/.test(php('alashlaw-community/assets/community.js')));
t('лента как в Threads: строка ответа, меню «…», «Поделиться», вкладки профиля', ['th-rbar', 'function shareSheet', 'function more(', 'alc_saved', "'media'"].every(function (k) { return php('alashlaw-community/assets/community.js').indexOf(k) > -1; }));
t('ключи ИИ меняются только в WordPress', !/addKeys/.test(php('alashlaw-admin/includes/class-alad-rest.php')) && !/addKeys/.test(php('alashlaw-admin/app/admin.js')));
t('роли: администратор и менеджер приложения', /alash_manager/.test(php('alashlaw-admin/includes/class-alad-roles.php')));
t('проверка ИИ: кнопка в WordPress и в приложении', /ala_probe/.test(php('alashlaw-ai/alashlaw-ai.php')) && /ai\/probe/.test(php('alashlaw-admin/includes/class-alad-rest.php')) && /ai\/probe/.test(php('alashlaw-admin/app/admin.js')));

console.log('2. Поиск (RAG)');
const { retrieve, server } = require(path.join(ROOT, 'server/server.js'));
const top = (q, m) => retrieve(q, m || 'law').slice(0, 3).map((h) => h.law.id + ':' + (h.a ? h.a.n : '-'));
t('«уволили» → Трудовой кодекс', top('меня уволили с работы').some((x) => x.startsWith('labour:')), top('меня уволили с работы'));
t('«алимент» → КоБС ст.139', top('алимент балаға').includes('family:139'), top('алимент балаға'));
t('«188-бап ұрлық» → УК ст.188', top('188-бап ұрлық').includes('criminal:188'), top('188-бап ұрлық'));
t('«мошенничество» → УК ст.190', top('интернет мошенничество').includes('criminal:190'), top('интернет мошенничество'));
t('кибер‑режим: «персональные данные»', retrieve('утечка персональных данных', 'cyber').some((h) => h.law.id === 'personal-data' || (h.a && h.a.n === '147')));

console.log('3. Сервер');
(async () => {
	delete process.env.GEMINI_API_KEY;
	await new Promise((r) => server.listen(0, r));
	const base = 'http://127.0.0.1:' + server.address().port;
	const h = await (await fetch(base + '/api/health')).json();
	t('/api/health отвечает', h.ok === true && h.laws === db.laws.length);
	const html = await (await fetch(base + '/')).text();
	t('главная отдаётся и подключает чат ИИ', /ALASH/.test(html) && /ai\/chat\.js/.test(html));
	const me0 = await fetch(base + '/api/account/me');
	t('кабинет: гость получает 401', me0.status === 401);
	const email = 't' + Date.now() + '@mail.kz';
	const rg = await fetch(base + '/api/account/register', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ name: 'Тест', email, password: 'password123', consent: true }) });
	const ck = (rg.headers.get('set-cookie') || '').split(';')[0];
	t('регистрация работает', rg.status === 200 && !!ck);
	const me1 = await (await fetch(base + '/api/account/me', { headers: { cookie: ck } })).json();
	t('после входа кабинет знает пользователя', me1.user && me1.user.email === email);
	const bad = await fetch(base + '/api/account/login', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email, password: 'wrong-pass' }) });
	t('неверный пароль отклоняется', bad.status === 401);
	const pr = await (await fetch(base + '/api/account/profile', { method: 'POST', headers: { 'Content-Type': 'application/json', cookie: ck }, body: JSON.stringify({ nick: 'tester', theme: 'dark', lang: 'ru' }) })).json();
	t('профиль: ник, тема и язык сохраняются', pr.user && pr.user.nick === 'tester' && pr.user.theme === 'dark' && pr.user.lang === 'ru');
	const pw = await fetch(base + '/api/account/password', { method: 'POST', headers: { 'Content-Type': 'application/json', cookie: ck }, body: JSON.stringify({ current: 'password123', new: 'newpassword1' }) });
	const lg2 = await fetch(base + '/api/account/login', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email, password: 'newpassword1' }) });
	t('смена пароля работает', pw.status === 200 && lg2.status === 200);
	const bl = await (await fetch(base + '/api/blog')).json();
	t('блог отдаётся', bl.posts && bl.posts.length === blog.length);
	t('manifest отдаётся', (await fetch(base + '/manifest.webmanifest')).ok);
	const c = await fetch(base + '/api/chat', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ mode: 'law', lang: 'ru', messages: [{ role: 'user', text: 'test' }] }) });
	t('/api/chat без ключа → 503 (приложение включает офлайн‑режим)', c.status === 503 || !!process.env.GEMINI_API_KEY);
	t('выход за пределы папки запрещён', (await fetch(base + '/../server/server.js')).status !== 200);
	server.close();

	console.log('4. PHP');
	try {
		execFileSync('php', ['-v'], { stdio: 'ignore' });
		const php = [];
		(function walk(d) { for (const f of fs.readdirSync(d)) { const a = path.join(d, f); if (fs.statSync(a).isDirectory()) walk(a); else if (f.endsWith('.php')) php.push(a); } })(path.join(ROOT, 'plugins'));
		for (const f of php) { let good = true; try { execFileSync('php', ['-l', f], { stdio: 'pipe' }); } catch (e) { good = false; } t('php -l ' + path.relative(ROOT, f), good); }
	} catch (e) { console.log('  (php не установлен — пропущено)'); }
	console.log(`\n${ok} пройдено, ${fail} ошибок`);
	process.exit(fail ? 1 : 0);
})();
