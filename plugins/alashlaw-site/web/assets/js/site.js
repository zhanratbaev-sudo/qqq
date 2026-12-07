/*!
 * ALASH LAW — сайт (плагин «ALASHLAW — Сайт»), Liquid Glass.
 * Маршруты: #/ · #/zan · #/zan/t/<тип> · #/zan/b/<отрасль> · #/zan/<закон>[/<статья>] · #/blog[/<slug>] · #/cyber · #/help · #/about
 *           #/kabinet[/name|nick|password|saved|forgot]
 * ИИ «Алаш» подключается плагином «ALASHLAW — AI» через window.ALASH.route('ai', …).
 */
(function () {
	'use strict';
	var ALASH_DBV = 2;
	var CFG = window.ALASH_CONFIG || {}, BASE = CFG.base || './', API = CFG.api || 'api/';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var root = document.documentElement, main = $('#al-main');
	function ls(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
	function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
	var ic = function (n, o) { return window.ALI ? ALI.svg(n, o) : ''; };

	/* ============================================================ тексты */
	var T = {
		kz: {
			tab_laws: 'Заңдар', tab_acc: 'Аккаунт', tab_home: 'Басты', home: 'Басты', laws: 'Заңдар', blog: 'Блог', cyber: 'Цифрлық қауіпсіздік', help: 'Азаматқа көмек', about: 'Жоба туралы', account: 'Аккаунт', settings: 'Баптаулар', menu: 'Мәзір',
			alash: 'Alash.ai', search: 'Іздеу', all_arts: 'Барлық баптар', tour_next: 'Келесі', tour_skip: 'Өткізу', tour_done: 'Бастау', tour_reg: 'Тіркелу', loading_text: 'Толық мәтін жүктелуде…', au_login_ph: 'Логин (латынша)', au_opt: 'Міндетті емес — қалауыңыз бойынша:', or_other: 'немесе', news: 'Соңғы жаңалықтар', back: 'Артқа', tag_news: 'Жаңалық', tag_blog: 'Блог', groups: 'Құқық салалары', popular: 'Жиі іздейтіндер', recent: 'Соңғы іздеулер', all_laws: 'Барлық заңдар', egov_btn: 'eGov арқылы кіру', egov_note: 'Кіру eGov арқылы: аты-жөніңіз және ЖСН автоматты түрде алынады.', or_email: 'немесе email арқылы', egov_err: 'eGov арқылы кіру сәтсіз аяқталды. Қайталап көріңіз.',

			slides: [['@img/slide-akorda.jpg', 'KNOW YOUR RIGHTS. PROTECT YOUR FUTURE.', 'Қазақстан заңдары — түсінікті тілмен', 'Заңды, бапты және оның қарапайым түсіндірмесін табыңыз.', '', 'Фото: jtstewart, CC BY-SA 2.0, Wikimedia Commons'], ['@img/slide-court.jpg', 'Alash.ai', 'Жағдайыңызды жазыңыз — Alash.ai заңды тауып, түсіндіреді', 'Қай жерде құқығыңыз бар, не істеу керек — бірнеше секундта.', '', 'Фото: Мазур Владимир, CC BY-SA 4.0, Wikimedia Commons'], ['@img/slide-esil.jpg', 'Цифрлық қауіпсіздік', 'Күмәнді SMS пен сілтемені тексеріңіз', 'Алаяқтардан қорғанудың қарапайым ережелері.', '', 'Фото: Matti Blume, CC BY-SA 4.0, Wikimedia Commons']],
			au_t: 'ALASH LAW-ға қош келдіңіз', au_p: 'Тіркеліп, Alash.ai-мен шектеусіз сөйлесіңіз, заңдарды сақтаңыз, тарихыңыз барлық құрылғыда сақталады.', au_in: 'Кіру немесе тіркелу', au_egov: 'eGov арқылы', au_google: 'Google арқылы', au_phone: 'Телефон нөмірі арқылы', au_email: 'Email арқылы',
			au_skip: 'Тіркелусіз жалғастыру', au_note: 'Тіркелусіз Alash.ai-мен сөйлесу шектеулі. Жалғастыра отырып, дербес деректерді өңдеуге келісесіз.', au_code_t: 'Кодты енгізіңіз', au_code_p: 'Кодты жібердік: ', au_tg_p: 'Telegram-да ботты ашып, «Start», содан кейін «Нөмірді жіберу» батырмасын басыңыз — код ботқа келеді.', au_tg_open: 'Telegram-да кодты алу', au_tg_sent: 'Кодты Telegram-ға жібердік: ', au_send: 'Код жіберу', au_ok: 'Растау', au_resend: 'Кодты қайта жіберу', au_name: 'Аты-жөніңіз (ТАӘ)', au_phone_opt: 'Телефон (міндетті емес)', au_need: 'Аты-жөніңізді және email-ді жазыңыз', au_phone_ph: '+7 7XX XXX XX XX', au_err_g: 'Google арқылы кіру сәтсіз аяқталды.', au_off: 'Кіру тәсілдері әлі қосылмаған. Әкімші оларды баптауларда қоса алады.', welcome: 'Қош келдіңіз!',
			tour: [['book', 'Заңдар', 'Конституция, кодекстер, заңдар — бап бойынша іздеу және қарапайым түсіндірме.'], ['sparkle', 'Alash.ai', 'Жағдайыңызды жазыңыз — Alash.ai қай заң қолданылатынын және не істеу керегін айтады.'], ['user', 'Аккаунт', 'eGov, Google, телефон немесе email арқылы тіркеліңіз.']],
			help_alash_t: 'Алдымен — Alash.ai', help_alash_p: 'Жағдайыңызды өз сөзіңізбен жазыңыз: Alash.ai қай заң мен бап қолданылатынын, қай жерде құқығыңыз бар екенін және қайда жүгіну керегін айтады. Өтініш жобасын да дайындап береді.', help_alash_b: 'Alash.ai-ға жазу', help_more: 'Мемлекеттік ресурстар',
			about_what: 'ALASH не істейді', about_feats: [['book', 'Заңдар түсінікті тілмен', 'Конституция, кодекстер және заңдар — бап бойынша іздеу, ресми мәтін adilet.zan.kz-тен.'], ['sparkle', 'Alash.ai көмекшісі', 'Жағдайды талдайды: қай заң қолданылады, қай жерде құқығыңыз бар, келесі қадам қандай.'], ['doc', 'Құжаттарды талдау', 'PDF не DOCX жүктеңіз — шарттағы тәуекелдерді түсіндіреді.'], ['shieldlock', 'Цифрлық қауіпсіздік', 'Фишингті, алаяқтықты тануға және дербес деректерді қорғауға үйретеді.']],
			about_problem_t: 'Мәселе', about_problem: 'Көпшілікке заңдарды түсіну қиын, адамдар өз құқықтарын біле бермейді, ал интернетте алаяқтық, фишинг және деректердің жылыстауы көбейіп келеді.',
			about_principles_t: 'Қағидаттарымыз', about_principles: ['Ресми дереккөздер: adilet.zan.kz, egov.kz, gov.kz.', 'Жасанды интеллект ойдан бап құрастырмайды — сенімсіз болса, ашық айтады.', 'Құқықтық ақпарат пен түсіндірме береміз; күрделі істе — адвокатқа жүгінуге кеңес береміз.', 'Дербес деректерді құрметтейміз: ЖСН мен телефон толық сақталмайды.'],
			about_team: 'ALASH — студенттік командалық жоба. Мемлекеттік орган емес.',
			cy_quick: 'Жедел көмек', cy_quick_items: [['phone', '102', 'Полиция: алаяқтық туралы арыз', 'tel:102'], ['wallet', 'Банк', 'Картаны бірден бұғаттаңыз: банктің ресми нөмірі картаның артында', ''], ['shield', 'KZ-CERT · 1400', 'Фишинг сайт пен киберинцидент туралы хабарлау', 'https://cert.gov.kz/'], ['doc', 'e-Otinish', 'Мемлекеттік органға ресми өтініш', 'https://eotinish.kz/']], cy_rules_t: 'Қорғанудың 7 ережесі', cy_rules: ['SMS-тегі кодты ешкімге айтпаңыз — банк те, полиция да оны сұрамайды.', 'Сілтемені баспас бұрын мекенжайды тексеріңіз: бір әріптің өзгеруі — фишинг белгісі.', 'Әр сервиске бөлек құпиясөз және екі факторлы аутентификация.', '«Шұғыл аударыңыз» дегенде — тоқтаңыз да, туысыңызға өзіңіз қоңырау шалыңыз.', 'Қосымшаларды тек App Store / Google Play-ден орнатыңыз.', 'Картаңыздың суретін, ЖСН мен құжаттарды мессенджерге жібермеңіз.', 'Күмәнді хабарламаны Alash.ai-ға жіберіп тексеріңіз.'],
			intro_t: 'Мен — Alash.ai', intro_p: 'Сіздің AI көмекшіңіз. Заң, құқық немесе цифрлық қауіпсіздік бойынша кез келген сұрақ қойыңыз.',
			hero_t: 'Қазақстан заңдары — түсінікті тілмен', hero_p: 'Заңды, бапты және оның қарапайым түсіндірмесін табыңыз. Ал жағдайыңызды төмендегі Alash.ai-ға жазыңыз.',
			search_ph: 'Алимент, 188-бап, демалыс…', acts: 'нормативтік акт', arts: 'негізгі бап', branches_n: 'құқық саласы',
			sec_branches: 'Құқық салалары', sec_popular: 'Жиі ізделетін баптар', sec_blog: 'Блог', sec_cyber: 'Цифрлық қауіпсіздік', sec_help: 'Азаматқа көмек', sec_about: 'Жоба туралы', all: 'Барлығы', more: 'Толығырақ',
			t_all: 'Барлығы', t_constitution: 'Конституция', t_code: 'Кодекстер', t_constitutional_law: 'Конституциялық заңдар', t_law: 'Заңдар', branches: 'Құқық салалары', types: 'Акт түрлері',
			art: 'бап', n_arts: 'бап', arts_found: 'Баптар', acts_found: 'Нормативтік актілер', empty: 'Ештеңе табылмады. Сұрағыңызды Alash.ai-ға жазып көріңіз.',
			laws_p: 'Конституция, кодекстер және заңдар. Атауы, сөз немесе бап нөмірі бойынша іздеңіз.',
			official_kz: 'Ресми мәтін · қаз', official_ru: 'Ресми мәтін · орыс', find_adilet: 'adilet.zan.kz-тен іздеу', ask: 'Alash.ai-дан сұрау', save: 'Сақтау', saved: 'Сақталды',
			key_arts: 'Негізгі баптар', full_text: 'Толық мәтін', in_law_ph: 'Осы заңнан іздеу…', no_arts: 'Бұл акттің ресми мәтіні adilet.zan.kz сайтынан жүктелуде — сәл кейінірек қайта ашыңыз. Әзірге мәтінді adilet.zan.kz сайтынан көруге болады.', link_search: 'Құжат коды тексерілмеген — сілтеме adilet.zan.kz бойынша іздеуді ашады.', official_src: 'Ресми мәтін', summary_src: 'Қысқаша мазмұны — ақпараттық түсіндірме',
			cy_lead: 'Күмәнді SMS, сілтеме немесе «банктен» қоңырау? Хабарламаны Alash.ai-ға жіберіңіз — фишинг белгілерін тауып, не істеу керегін айтады.', cy_check: 'Хабарламаны тексеру', cy_signs: 'Алаяқтық белгілері', cy_alg: 'Алданып қалсаңыз', resources: 'Ресми ресурстар',
			help_lead: 'Мемлекеттік қызметтер, өтініштер және тегін заң көмегі — бір жерде.', about_lead: 'ALASH — құқықтық сауаттылық пен цифрлық қауіпсіздікке арналған жоба.',
			about_body: 'ALASH — Қазақстан азаматтарының құқықтық сауаттылығын арттыруға және цифрлық қауіпсіздігін нығайтуға бағытталған инновациялық жоба. ALASHLAW сайты жасанды интеллект көмекшісі арқылы заңнаманы түсіндіруге, құқықтық ақпарат іздеуге, құжаттарды талдауға және интернеттегі киберқауіптерден қорғану жолдарын ұсынуға мүмкіндік береді.',
			about_goal: 'Мақсатымыз — заңды білетін және цифрлық ортада қауіпсіз әрекет ететін саналы қоғам қалыптастыру.', about_tech: 'Технологиялар: AI/ML · Web',
			foot_p: 'Құқықтық ақпараттық платформа. Мемлекеттік орган емес.',
			login: 'Кіру', register: 'Тіркелу', name: 'Аты', nick: 'Лақап аты', email: 'Email', password: 'Құпиясөз', pass_hint: 'Кемінде 8 таңба', consent: 'Дербес деректерімді өңдеуге келісемін.',
			forgot: 'Құпиясөзді ұмыттыңыз ба?', forgot_t: 'Құпиясөзді қалпына келтіру', forgot_p: 'Аккаунтыңыздың поштасын жазыңыз — оған 6 цифрлы код келеді. Кодты енгізіп, жаңа құпиясөз ойлап табасыз.', forgot_btn: 'Әкімшіге сұрау жіберу', forgot_ok: 'Дайын. Аккаунт табылса, жаңа құпиясөз поштаңызға келеді (Спам бумасын да қараңыз), ал телефон бойынша — Alash Team әкімшісі WhatsApp арқылы жібереді.', forgot_who: 'Поштаңыз (немесе телефон)', vf_t: 'Кодты енгізіңіз', vf_sent: 'Код жіберілді', vf_sms: 'SMS‑код жіберілді', vf_btn: 'Растау', vf_reset_btn: 'Құпиясөзді сақтау', vf_newpw: 'Жаңа құпиясөз (кемінде 8 таңба)', vf_re: 'Кодты қайта жіберу', vf_re_in: 'Қайта жіберу', vf_re_ok: 'Жаңа код жіберілді', vf_spam: 'Хат келмесе — «Спам» бумасын қараңыз', vf_ok_reg: 'Аккаунт ашылды', vf_ok_in: 'Кіру расталды', vf_ok_reset: 'Құпиясөз жаңартылды', vf_code6: '6 цифрлы кодты енгізіңіз', vf_queued: 'Аккаунтта пошта жоқ. Alash Team әкімшісі сізбен WhatsApp немесе қоңырау арқылы байланысып, жаңа құпиясөз береді. Немесе аккаунтты жаңадан ашуға болады.', vf_send: 'Код жіберу', vf_change: 'Өзгерту', news_mail: 'Жаңалықтар поштаға', forgot_note: 'Түсініктеме (міндетті емес)',
			acc_lead: 'Сақталған заңдар, Alash.ai-мен сұхбаттар және баптаулар — барлық құрылғыда.', profile: 'Профиль', photo: 'Фото', change_photo: 'Фотоны өзгерту', remove_photo: 'Фотоны алып тастау',
			app: 'Қосымша', language: 'Тіл', theme: 'Тақырып', light: 'Ашық', dark: 'Қараңғы', auto: 'Жүйе', security: 'Қауіпсіздік', change_pw: 'Құпиясөзді өзгерту', cur_pw: 'Қазіргі құпиясөз', new_pw: 'Жаңа құпиясөз',
			mine: 'Менің', saved_laws: 'Сақталған заңдар', chats: 'Alash.ai-мен сұхбаттар', logout: 'Шығу', save_btn: 'Сақтау', done: 'Сақталды', none: 'Әзірге бос.', since: 'Тіркелген',
			acc_off: 'Аккаунт alash-law.kz сайтында қолжетімді.', err_net: 'Байланыс қатесі. Қайталап көріңіз.', login_need: 'Сақтау үшін аккаунтқа кіріңіз',
			help_items: [['egov', 'eGov', 'Мемлекеттік қызметтер: анықтамалар, тіркеу, жәрдемақы', 'https://egov.kz/'], ['doc', 'e-Otinish', 'Мемлекеттік органдарға ресми өтініш және шағым', 'https://eotinish.kz/'], ['phone', '102 · 112', 'Полиция · Төтенше жағдай — тегін', 'tel:102'], ['book', 'Заңдар', 'Заңдардың толық мәтіндері — ALASH LAW-да', '#/zan'], ['scale', 'Тегін заң көмегі', 'Мемлекет кепілдік беретін заң көмегі', 'https://www.gov.kz/'], ['shield', 'KZ-CERT', 'Фишинг сайттар мен киберинциденттер туралы хабарлау', 'https://cert.gov.kz/']],
			help_how: 'Мемлекеттік органға қалай жүгінуге болады', help_steps: ['Мәселені нақты сипаттаңыз: не болды, қашан, кім.', 'Қай орган жауапты екенін анықтаңыз (әкімдік, полиция, инспекция, сот).', 'eotinish.kz арқылы немесе ХҚКО-да өтініш беріңіз — жауап берудің заңды мерзімі бар.', 'Жауап қанағаттандырмаса — жоғары тұрған органға немесе сотқа шағымданыңыз.', 'Жағдайыңызды Alash.ai-ға жазыңыз — ол өтініш жобасын дайындап береді.']
		},
		ru: {
			tab_laws: 'Законы', tab_acc: 'Аккаунт', tab_home: 'Главная', home: 'Главная', laws: 'Законы', blog: 'Блог', cyber: 'Цифровая безопасность', help: 'Помощь гражданам', about: 'О проекте', account: 'Аккаунт', settings: 'Настройки', menu: 'Меню',
			alash: 'Alash.ai', search: 'Поиск', all_arts: 'Все статьи', tour_next: 'Далее', tour_skip: 'Пропустить', tour_done: 'Начать', tour_reg: 'Регистрация', loading_text: 'Загружаем полный текст…', au_login_ph: 'Логин (латиницей)', au_opt: 'Необязательно — по желанию:', or_other: 'или', news: 'Последние новости', back: 'Назад', tag_news: 'Новость', tag_blog: 'Блог', groups: 'Отрасли права', popular: 'Часто ищут', recent: 'Недавние запросы', all_laws: 'Все законы', egov_btn: 'Войти через eGov', egov_note: 'Вход через eGov: ФИО и ИИН подтягиваются автоматически.', or_email: 'или через email', egov_err: 'Не удалось войти через eGov. Попробуйте ещё раз.',

			slides: [['@img/slide-akorda.jpg', 'KNOW YOUR RIGHTS. PROTECT YOUR FUTURE.', 'Законы Казахстана — понятным языком', 'Найдите закон, статью и её простое объяснение.', '', 'Фото: jtstewart, CC BY-SA 2.0, Wikimedia Commons'], ['@img/slide-court.jpg', 'Alash.ai', 'Опишите ситуацию — Alash.ai найдёт закон и объяснит', 'В чём вы правы и что делать дальше — за несколько секунд.', '', 'Фото: Мазур Владимир, CC BY-SA 4.0, Wikimedia Commons'], ['@img/slide-esil.jpg', 'Цифровая безопасность', 'Проверьте подозрительное SMS или ссылку', 'Простые правила защиты от мошенников.', '', 'Фото: Matti Blume, CC BY-SA 4.0, Wikimedia Commons']],
			au_t: 'Добро пожаловать в ALASH LAW', au_p: 'Зарегистрируйтесь, чтобы общаться с Alash.ai без ограничений, сохранять законы и видеть историю на всех устройствах.', au_in: 'Вход или регистрация', au_egov: 'Через eGov', au_google: 'Через Google', au_phone: 'По номеру телефона', au_email: 'По email',
			au_skip: 'Продолжить без регистрации', au_note: 'Без регистрации общение с Alash.ai ограничено. Продолжая, вы соглашаетесь на обработку персональных данных.', au_code_t: 'Введите код', au_code_p: 'Мы отправили код на ', au_tg_p: 'Откройте бота в Telegram, нажмите «Start», затем «Отправить номер» — код придёт в бот.', au_tg_open: 'Получить код в Telegram', au_tg_sent: 'Мы отправили код в Telegram: ', au_send: 'Получить код', au_ok: 'Подтвердить', au_resend: 'Отправить код ещё раз', au_name: 'ФИО', au_phone_opt: 'Телефон (необязательно)', au_need: 'Укажите ФИО и email', au_phone_ph: '+7 7XX XXX XX XX', au_err_g: 'Не удалось войти через Google.', au_off: 'Способы входа ещё не подключены. Администратор может включить их в настройках.', welcome: 'Добро пожаловать!',
			tour: [['book', 'Законы', 'Конституция, кодексы, законы — поиск по статье и простое объяснение.'], ['sparkle', 'Alash.ai', 'Опишите ситуацию — Alash.ai скажет, какой закон применим и что делать.'], ['user', 'Аккаунт', 'Регистрация через eGov, Google, телефон или email.']],
			help_alash_t: 'Сначала — Alash.ai', help_alash_p: 'Опишите ситуацию своими словами: Alash.ai подскажет, какой закон и статья применимы, в чём вы правы и куда обратиться. И подготовит проект обращения.', help_alash_b: 'Написать Alash.ai', help_more: 'Государственные ресурсы',
			about_what: 'Что делает ALASH', about_feats: [['book', 'Законы понятным языком', 'Конституция, кодексы и законы — поиск по статье, официальный текст с adilet.zan.kz.'], ['sparkle', 'Помощник Alash.ai', 'Разбирает ситуацию: какой закон применим, в чём вы правы, какой следующий шаг.'], ['doc', 'Анализ документов', 'Загрузите PDF или DOCX — объяснит риски в договоре.'], ['shieldlock', 'Цифровая безопасность', 'Учит распознавать фишинг, мошенничество и защищать персональные данные.']],
			about_problem_t: 'Проблема', about_problem: 'Многим трудно понять законы, люди не знают своих прав, а в интернете растёт мошенничество, фишинг и утечки данных.',
			about_principles_t: 'Наши принципы', about_principles: ['Официальные источники: adilet.zan.kz, egov.kz, gov.kz.', 'ИИ не выдумывает статьи — если не уверен, говорит об этом прямо.', 'Даём правовую информацию и разъяснение; в сложных делах советуем обратиться к адвокату.', 'Уважаем персональные данные: ИИН и телефон целиком не хранятся.'],
			about_team: 'ALASH — студенческий командный проект. Не является государственным органом.',
			cy_quick: 'Срочная помощь', cy_quick_items: [['phone', '102', 'Полиция: заявление о мошенничестве', 'tel:102'], ['wallet', 'Банк', 'Сразу заблокируйте карту: официальный номер банка — на обороте карты', ''], ['shield', 'KZ-CERT · 1400', 'Сообщить о фишинговом сайте или киберинциденте', 'https://cert.gov.kz/'], ['doc', 'e-Otinish', 'Официальное обращение в госорган', 'https://eotinish.kz/']], cy_rules_t: '7 правил защиты', cy_rules: ['Никому не называйте код из SMS — ни банк, ни полиция его не спрашивают.', 'Перед переходом по ссылке проверьте адрес: одна изменённая буква — признак фишинга.', 'Отдельный пароль для каждого сервиса и двухфакторная аутентификация.', 'Если просят «срочно перевести» — остановитесь и сами перезвоните близкому.', 'Устанавливайте приложения только из App Store / Google Play.', 'Не отправляйте фото карты, ИИН и документы в мессенджеры.', 'Подозрительное сообщение отправьте Alash.ai на проверку.'],
			intro_t: 'Я — Alash.ai', intro_p: 'Ваш AI‑помощник. Задайте любой вопрос о законе, правах или цифровой безопасности.',
			hero_t: 'Законы Казахстана — понятным языком', hero_p: 'Найдите закон, статью и её простое объяснение. А свою ситуацию опишите Alash.ai внизу.',
			search_ph: 'Алименты, ст. 188, отпуск…', acts: 'нормативных актов', arts: 'ключевых статей', branches_n: 'отраслей права',
			sec_branches: 'Отрасли права', sec_popular: 'Часто ищут', sec_blog: 'Блог', sec_cyber: 'Цифровая безопасность', sec_help: 'Помощь гражданам', sec_about: 'О проекте', all: 'Все', more: 'Подробнее',
			t_all: 'Все', t_constitution: 'Конституция', t_code: 'Кодексы', t_constitutional_law: 'Конституционные законы', t_law: 'Законы', branches: 'Отрасли права', types: 'Виды актов',
			art: 'ст.', n_arts: 'ст.', arts_found: 'Статьи', acts_found: 'Нормативные акты', empty: 'Ничего не найдено. Попробуйте спросить Alash.ai.',
			laws_p: 'Конституция, кодексы и законы. Ищите по названию, словам или номеру статьи.',
			official_kz: 'Официальный текст · каз', official_ru: 'Официальный текст · рус', find_adilet: 'Найти на adilet.zan.kz', ask: 'Спросить Alash.ai', save: 'Сохранить', saved: 'Сохранено',
			key_arts: 'Ключевые статьи', full_text: 'Полный текст', in_law_ph: 'Поиск в этом законе…', no_arts: 'Официальный текст этого акта загружается с adilet.zan.kz — откройте страницу чуть позже. Пока текст можно посмотреть на adilet.zan.kz.', link_search: 'Код документа не проверен — ссылка откроет поиск на adilet.zan.kz.', official_src: 'Официальный текст', summary_src: 'Краткое изложение — информационное пояснение',
			cy_lead: 'Подозрительное SMS, ссылка или звонок «из банка»? Отправьте сообщение Alash.ai — он найдёт признаки фишинга и подскажет, что делать.', cy_check: 'Проверить сообщение', cy_signs: 'Признаки мошенничества', cy_alg: 'Если вас обманули', resources: 'Официальные ресурсы',
			help_lead: 'Госуслуги, обращения и бесплатная юридическая помощь — в одном месте.', about_lead: 'ALASH — проект о правовой грамотности и цифровой безопасности.',
			about_body: 'ALASH — инновационный проект, направленный на повышение правовой грамотности граждан Казахстана и укрепление их цифровой безопасности. Сайт ALASHLAW с помощью ИИ‑помощника объясняет законы, помогает искать правовую информацию, анализировать документы и защищаться от киберугроз в интернете.',
			about_goal: 'Наша цель — сформировать осознанное общество, которое знает закон и безопасно действует в цифровой среде.', about_tech: 'Технологии: AI/ML · Web',
			foot_p: 'Правовая информационная платформа. Не является государственным органом.',
			login: 'Вход', register: 'Регистрация', name: 'Имя', nick: 'Никнейм', email: 'Email', password: 'Пароль', pass_hint: 'Не менее 8 символов', consent: 'Согласен(на) на обработку персональных данных.',
			forgot: 'Забыли пароль?', forgot_t: 'Восстановление пароля', forgot_p: 'Укажите почту своего аккаунта — на неё придёт 6‑значный код. Введите его и придумайте новый пароль.', forgot_btn: 'Отправить запрос администратору', forgot_ok: 'Готово. Если аккаунт найден, новый пароль придёт на почту (проверьте и «Спам»), а по номеру телефона — администратор Alash Team пришлёт его в WhatsApp.', forgot_who: 'Ваша почта (или телефон)', vf_t: 'Введите код', vf_sent: 'Код отправлен на', vf_sms: 'SMS‑код отправлен на', vf_btn: 'Подтвердить', vf_reset_btn: 'Сохранить пароль', vf_newpw: 'Новый пароль (не менее 8 символов)', vf_re: 'Отправить код ещё раз', vf_re_in: 'Повторно через', vf_re_ok: 'Новый код отправлен', vf_spam: 'Не пришло письмо — проверьте папку «Спам»', vf_ok_reg: 'Аккаунт создан', vf_ok_in: 'Вход подтверждён', vf_ok_reset: 'Пароль обновлён', vf_code6: 'Введите 6‑значный код', vf_queued: 'У аккаунта нет почты. Администратор Alash Team свяжется с вами в WhatsApp или позвонит и выдаст новый пароль. Или можно открыть аккаунт заново.', vf_send: 'Отправить код', vf_change: 'Изменить', news_mail: 'Новости на почту', forgot_note: 'Комментарий (необязательно)',
			acc_lead: 'Сохранённые законы, диалоги с Alash.ai и настройки — на всех устройствах.', profile: 'Профиль', photo: 'Фото', change_photo: 'Сменить фото', remove_photo: 'Удалить фото',
			app: 'Приложение', language: 'Язык', theme: 'Оформление', light: 'Светлое', dark: 'Тёмное', auto: 'Системное', security: 'Безопасность', change_pw: 'Сменить пароль', cur_pw: 'Текущий пароль', new_pw: 'Новый пароль',
			mine: 'Моё', saved_laws: 'Сохранённые законы', chats: 'Диалоги с Alash.ai', logout: 'Выйти', save_btn: 'Сохранить', done: 'Сохранено', none: 'Пока пусто.', since: 'С нами с',
			acc_off: 'Аккаунт доступен на сайте alash-law.kz.', err_net: 'Ошибка связи. Попробуйте ещё раз.', login_need: 'Войдите, чтобы сохранять',
			help_items: [['egov', 'eGov', 'Госуслуги: справки, регистрация, пособия', 'https://egov.kz/'], ['doc', 'e-Otinish', 'Официальные обращения и жалобы в госорганы', 'https://eotinish.kz/'], ['phone', '102 · 112', 'Полиция · Экстренные службы — бесплатно', 'tel:102'], ['book', 'Законы', 'Полные тексты законов — на ALASH LAW', '#/zan'], ['scale', 'Бесплатная юрпомощь', 'Гарантированная государством юридическая помощь', 'https://www.gov.kz/'], ['shield', 'KZ-CERT', 'Сообщить о фишинговом сайте или киберинциденте', 'https://cert.gov.kz/']],
			help_how: 'Как обратиться в госорган', help_steps: ['Опишите проблему конкретно: что случилось, когда, кто.', 'Определите ответственный орган (акимат, полиция, инспекция, суд).', 'Подайте обращение через eotinish.kz или в ЦОН — у ответа есть законный срок.', 'Не устраивает ответ — обжалуйте в вышестоящий орган или в суд.', 'Опишите ситуацию Alash.ai — он подготовит проект обращения.']
		}
	};
	var POP = { kz: ['Алимент', 'Жұмыстан шығару', 'Еңбек демалысы', '188-бап ұрлық', 'Алаяқтық', 'Тауарды қайтару', 'Мұрагерлік', 'Жер учаскесі'], ru: ['Алименты', 'Увольнение', 'Отпуск', 'ст. 188 кража', 'Мошенничество', 'Возврат товара', 'Наследство', 'Земельный участок'] };
	var lang = ls('al_lang') || (/^ru/i.test(navigator.language || '') ? 'ru' : 'kz');
	function t(k) { return T[lang][k] != null ? T[lang][k] : T.kz[k]; }
	function L(o, k) { if (!o) return ''; var a = (k ? k + '_' : '') + lang, b = (k ? k + '_' : '') + (lang === 'kz' ? 'ru' : 'kz'); return o[a] || o[b] || ''; }
	function staticI18n() { root.lang = lang === 'ru' ? 'ru' : 'kk'; $$('[data-i]').forEach(function (el) { el.textContent = t(el.getAttribute('data-i')); }); $$('[data-ph]').forEach(function (el) { el.setAttribute('placeholder', t(el.getAttribute('data-ph'))); if (el._vf) el._vf.render(); }); }

	/* ============================================================ тема (по умолчанию — светлая) */
	function themePref() { return ls('al_theme') || 'light'; }
	function applyTheme(p) {
		p = p || themePref();
		var dark = p === 'dark' || (p === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
		root.setAttribute('data-theme', dark ? 'dark' : 'light');
		var m = $('meta[name="theme-color"]'); if (m) m.setAttribute('content', dark ? '#000000' : '#F5F6F8');
	}
	matchMedia('(prefers-color-scheme: dark)').addEventListener && matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () { if (themePref() === 'auto') applyTheme('auto'); });

	/* ============================================================ данные */
	var DB = { laws: [], branches: [], news: [], groups: [] }, CY = null, BLOG = null, byId = {}, brById = {}, grById = {};
	function load(p) { return fetch(/^https?:|^\//.test(p) ? p : BASE + p, { cache: 'no-cache', credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); }
	function adilet(law, l) { l = l || lang; return law.doc ? 'https://adilet.zan.kz/' + (l === 'ru' ? 'rus' : 'kaz') + '/docs/' + law.doc : 'https://www.google.com/search?q=' + encodeURIComponent('site:adilet.zan.kz ' + (l === 'ru' ? law.ru : law.kz)); }
	/* автор‑основатель: подпись «Негізін қалаушы · Alash Team» (WordPress присылает founder, в статичных данных — по имени) */
	function isFounder(p) { return p.founder != null ? !!p.founder : p.author === 'Муратбаев Нуржан'; }
	function loadBlog() { if (BLOG) return Promise.resolve(BLOG); return load(CFG.blogUrl || 'data/blog.json').then(function (j) { BLOG = (j.posts || j).map(function (p, i) { p.slug = p.slug || ('p' + i); return p; }); return BLOG; }).catch(function () { BLOG = []; return BLOG; }); }

	/* ============================================================ поиск */
	function norm(s) { return String(s || '').toLowerCase().replace(/ё/g, 'е'); }
	var STOP = /^(и|в|на|по|о|об|с|со|к|за|из|у|не|ли|без|для|при|от|до|про|мой|моя|это|если|или|но|а|да|нет|ма|ме|бе|ба|па|пе|және|мен|бен|пен|туралы|бойынша|үшін|что|как|мне|меня|я|менің|қалай|не|бұл|бар|жоқ)$/;
	function terms(q) { return norm(q).replace(/[«»"'.,;:!?()]/g, ' ').split(/\s+/).filter(function (w) { return w && !STOP.test(w); }).map(function (w) { return /^\d+(-\d+)?$/.test(w) ? w : (w.length > 5 ? w.slice(0, Math.max(4, w.length - 3)) : w); }); }
	function artNum(q) { var m = /(?:^|\s)(?:ст\.?|статья|статьи|статье|бап|бабы|art\.?)\s*(\d+(?:-\d+)?)|(\d+(?:-\d+)?)\s*-?\s*(?:бап|бабы|баптың|ст\.?|статья)/i.exec(q) || /^\s*(\d+(?:-\d+)?)\s*$/.exec(q); return m ? (m[1] || m[2]) : null; }
	function hay(o) { return norm([o.kz, o.ru, o.sum_kz, o.sum_ru, o.tags || ''].join(' ')); }
	function search(q, o) {
		o = o || {};
		var ts = terms(q), words = ts.filter(function (w) { return !/^\d/.test(w); }), num = artNum(q), laws = [], arts = [];
		DB.laws.forEach(function (law) {
			if (o.branch && law.branches.indexOf(o.branch) < 0) return;
			if (o.group && !law.branches.some(function (b) { return grById[o.group] && grById[o.group].branches.indexOf(b) > -1; })) return;
			if (o.type && law.type !== o.type) return;
			var h = law._h || (law._h = hay(law)), s = 0;
			words.forEach(function (w) { if (h.indexOf(w) > -1) s += norm(L(law)).indexOf(w) > -1 ? 3 : 1; });
			law.articles.forEach(function (a) {
				var ah = a._h || (a._h = hay(a)), as = 0;
				if (num && a.n === num) as += 6;
				words.forEach(function (w) { if (ah.indexOf(w) > -1) as += norm(L(a)).indexOf(w) > -1 ? 3 : 1.5; });
				if (num && !words.length && a.n !== num) as = 0;
				if (as > 0) arts.push({ law: law, a: a, s: as + s * 0.3 });
			});
			if (!ts.length || s > 0) laws.push({ law: law, s: s });
		});
		laws.sort(function (a, b) { return b.s - a.s; }); arts.sort(function (a, b) { return b.s - a.s; });
		if (arts.length) { var top = arts[0].s; arts = arts.filter(function (x) { return x.s >= top * 0.45; }); }
		return { laws: laws.map(function (x) { return x.law; }), arts: arts };
	}
	function hl(text, q) { var s = esc(text); terms(q || '').filter(function (w) { return w.length > 2 && !/^\d/.test(w); }).forEach(function (w) { s = s.replace(new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '[а-яёәіңғүұқөһa-z]*)', 'gi'), '<mark>$1</mark>'); }); return s; }
	function artLabel(n) { return lang === 'ru' ? 'ст. ' + n : n + '-бап'; }
	var TYPE_IC = { constitution: 'landmark', code: 'book', constitutional_law: 'flag', law: 'doc' };
	function groupOf(l) { var g = null; (DB.groups || []).some(function (x) { if (l.branches.some(function (b) { return x.branches.indexOf(b) > -1; })) { g = x; return true; } }); return g; }
	function lawIcon(l) { var g = groupOf(l); return l.type === 'constitution' ? 'columns' : (g ? g.icon : TYPE_IC[l.type]); }

	/* ============================================================ разметка‑помощники */
	function row(href, title, sub, o) { o = o || {}; return '<a class="row press' + (o.ic ? ' has-ic' : '') + '" href="' + href + '"' + (o.ext ? ' target="_blank" rel="noopener"' : '') + '>' + (o.ic ? '<span class="row__ic' + (o.soft ? ' row__ic--soft' : '') + '">' + ic(o.ic) + '</span>' : '') + (o.num != null ? '<span class="num">' + esc(artLabel(o.num)) + '</span>' : '') + '<span class="row__main"><span class="row__t">' + (o.raw ? title : esc(title)) + '</span>' + (sub ? '<span class="row__s">' + (o.raw ? sub : esc(sub)) + '</span>' : '') + '</span>' + (o.v ? '<span class="row__v">' + esc(o.v) + '</span>' : '') + '<span class="row__chev">' + ic(o.ext ? 'ext' : 'chev', { anim: false }) + '</span></a>'; }
	function lawRow(l, q) { return row('#/zan/' + l.id, hl(L(l), q), esc(t('t_' + l.type)) + ' · ' + hl(L(l, 'sum'), q), { ic: lawIcon(l), soft: true, raw: true, v: l.articles.length ? l.articles.length + ' ' + t('n_arts') : '' }); }
	function artRow(l, a, q) { return row('#/zan/' + l.id + '/' + a.n, hl(L(a), q), esc(L(l)), { num: a.n, raw: true }); }
	function asset(u) { return /^@img\//.test(u || '') ? BASE + 'assets/' + u.slice(1) : (u || ''); }
	function pageHead(title, back) { return '<div class="phead">' + (back ? '<a class="al-ib" href="' + back + '" data-back aria-label="' + esc(t('back')) + '">' + ic('back') + '</a>' : '') + '<h1 class="lt">' + esc(title) + '</h1></div>'; }
	function on_(k) { var b = CFG.ui && CFG.ui.blocks; return !b || b[k] !== false; }
	function secHead(icn, title, href) { return '<div class="sec__h"><span class="sec__ic">' + ic(icn) + '</span><h2>' + esc(title) + '</h2>' + (href ? '<a class="sec__more" href="' + href + '">' + esc(t('all')) + ic('chev', { anim: false }) + '</a>' : '') + '</div>'; }
	function md(src) {
		var lines = esc(src).split(/\r?\n/), out = [], list = null, para = [];
		function inl(s) { return s.replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>').replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>'); }
		function fp() { if (para.length) { out.push('<p>' + inl(para.join('<br>')) + '</p>'); para = []; } }
		function fl() { if (list) { out.push('<' + list.t + '>' + list.i.map(function (x) { return '<li>' + inl(x) + '</li>'; }).join('') + '</' + list.t + '>'); list = null; } }
		lines.forEach(function (ln) { var m; if (/^\s*$/.test(ln)) { fp(); fl(); return; } if ((m = /^\s*!\[([^\]]*)\]\((https?:\/\/[^\s)]+)\)\s*$/.exec(ln))) { fp(); fl(); out.push('<figure class="prose__img"><img src="' + m[2] + '" alt="' + m[1] + '" loading="lazy">' + (m[1] ? '<figcaption>' + m[1] + '</figcaption>' : '') + '</figure>'); return; } if ((m = /^#{1,4}\s+(.*)$/.exec(ln))) { fp(); fl(); out.push('<h3>' + inl(m[1]) + '</h3>'); return; } if ((m = /^\s*[-•]\s+(.*)$/.exec(ln))) { fp(); if (!list || list.t !== 'ul') { fl(); list = { t: 'ul', i: [] }; } list.i.push(m[1]); return; } if ((m = /^\s*\d+[.)]\s+(.*)$/.exec(ln))) { fp(); if (!list || list.t !== 'ol') { fl(); list = { t: 'ol', i: [] }; } list.i.push(m[1]); return; } fl(); para.push(ln); });
		fp(); fl(); return out.join('');
	}
	var TAG = { news: 'news', project: 'info', cyber: 'shieldlock', labour: 'briefcase', tax: 'wallet', family: 'people' };
	function postTag(p) { return ['c-post', TAG[p.tag] || 'news']; }
	function postCard(p) { var tg = postTag(p); return '<a class="post ' + tg[0] + '" href="#/blog/' + esc(p.slug) + '"><span class="post__cover">' + (p.cover ? '<img src="' + esc(asset(p.cover)) + '" alt="" decoding="async">' : ic(tg[1])) + '</span><span class="post__body"><span class="post__meta">' + esc(t(p.tag === 'news' ? 'tag_news' : 'tag_blog')) + ' · ' + esc(fmtDate(p.date)) + '</span><span class="post__t">' + esc(L(p, 'title')) + '</span><span class="post__x">' + esc(L(p, 'excerpt')) + '</span></span></a>'; }
	function fmtDate(d) { if (!d) return ''; var p = d.split('-'); return p[2] + '.' + p[1] + '.' + p[0]; }
	function seg(items, cur, attr) { return '<div class="seg" role="tablist">' + items.map(function (x) { return '<button type="button" ' + attr + '="' + x[0] + '" class="' + (x[0] === cur ? 'is-on' : '') + '">' + esc(x[1]) + '</button>'; }).join('') + '<i class="seg__thumb"></i></div>'; }
	function segThumb(box, instant) { $$('.seg', box).forEach(function (s) { var on = $('.is-on', s), th = $('.seg__thumb', s); if (!on || !th) return; if (instant) th.style.transition = 'none'; th.style.width = on.offsetWidth + 'px'; th.style.transform = 'translateX(' + (on.offsetLeft - 2) + 'px)'; if (instant) { void th.offsetWidth; th.style.transition = ''; } }); }
	/* Подвал — как у официального сайта: о проекте, разделы, Alash.ai, контакты (меняются в приложении администратора) */
	var IG = '<svg class="ali" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.9"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/></svg>';
	function foot() {
		var C = (CFG.ui && CFG.ui.contacts) || {}, ru = lang === 'ru', y = new Date().getFullYear();
		var link = function (h, txt) { return '<a href="' + h + '">' + esc(txt) + '</a>'; };
		var cts = (C.phone ? '<a class="foot__ct" href="tel:' + esc(C.phone.replace(/[^0-9+]/g, '')) + '">' + ic('phone') + '<span><small>' + esc(ru ? 'Телефон' : 'Телефон') + '</small>' + esc(C.phone) + '</span></a>' : '') +
			(C.email ? '<a class="foot__ct" href="mailto:' + esc(C.email) + '">' + ic('mail') + '<span><small>Email</small>' + esc(C.email) + '</span></a>' : '') +
			(C.instagram ? '<a class="foot__ct" href="' + esc(C.instagram) + '" target="_blank" rel="noopener">' + IG + '<span><small>Instagram</small>' + esc('@' + C.instagram.replace(/^https?:\/\/(www\.)?instagram\.com\//, '').replace(/[/?#].*$/, '')) + '</span></a>' : '') +
			(C.address ? '<span class="foot__ct">' + ic('pin') + '<span><small>' + esc(ru ? 'Адрес' : 'Мекенжай') + '</small>' + esc(C.address) + '</span></span>' : '');
		return '<footer class="foot foot--x"><div class="foot__top">' +
			'<div class="foot__brand"><span class="foot__logo"><img class="al-logo__img" src="' + BASE + 'assets/img/logo-dark.png" alt="ALASH LAW"></span><p>' + esc(t('foot_p')) + '</p><p class="foot__q">KNOW YOUR RIGHTS. PROTECT YOUR FUTURE.</p>' + (C.instagram ? '<div class="foot__soc"><a href="' + esc(C.instagram) + '" target="_blank" rel="noopener" aria-label="Instagram">' + IG + '</a></div>' : '') + '</div>' +
			'<nav class="foot__col"><h4>' + esc(ru ? 'Разделы' : 'Бөлімдер') + '</h4>' + link('#/zan', t('laws')) + link('#/blog', t('blog')) + link('#/cyber', t('cyber')) + link('#/help', t('help')) + link('#/about', t('about')) + '</nav>' +
			'<nav class="foot__col" data-ai-only><h4>Alash.ai</h4><a href="#/ai" data-ai="law">' + esc(ru ? 'Юридический помощник' : 'Заң көмекшісі') + '</a><a href="#/ai/cyber" data-ai="cyber">' + esc(ru ? 'Кибер‑помощник' : 'Кибер көмекші') + '</a>' + link('#/kabinet', t('account')) + link('#/kabinet/settings', t('settings')) + '</nav>' +
			'<div class="foot__col foot__col--ct"><h4>' + esc(ru ? 'Контакты' : 'Байланыс') + '</h4>' + (cts || '<p class="foot__none">' + esc(ru ? 'Контакты появятся скоро' : 'Байланыс деректері жақында') + '</p>') + '</div>' +
			'</div><div class="foot__bot"><span>© ' + y + ' ALASHLAW · alash-law.kz</span><span>' + esc(ru ? 'Информация на сайте не является юридической консультацией.' : 'Сайттағы ақпарат заңгерлік кеңес болып табылмайды.') + '</span></div></footer>';
	}
	/* Блоки «спросите Alash.ai» — встречаются по всему сайту */
	function aiQs() { return lang === 'ru' ? ['Меня уволили без предупреждения — что делать?', 'Как подать на алименты?', 'Мне звонят «из банка» — это мошенники?'] : ['Мені ескертусіз жұмыстан шығарды — не істеу керек?', 'Алиментке қалай арыз беремін?', '«Банктен» қоңырау шалып жатыр — алаяқтар ма?']; }
	function aiBanner() {
		var ru = lang === 'ru';
		return '<section class="aib" data-ai-only><div class="aib__l"><span class="al-spark aib__logo"><span data-icon="alash"></span></span><div><p class="aib__k">Alash.ai</p><h2>' + esc(ru ? 'Опишите ситуацию — Alash.ai подскажет закон и следующий шаг' : 'Жағдайыңызды жазыңыз — Alash.ai заңды және келесі қадамды айтады') + '</h2><p class="aib__p">' + esc(ru ? 'Бесплатно, на казахском и русском. Можно приложить фото или документ.' : 'Тегін, қазақ және орыс тілдерінде. Сурет не құжат тіркеуге болады.') + '</p></div></div>' +
			'<div class="aib__r"><button type="button" class="aib__in" data-ai="law"><span>' + esc(ru ? 'Задайте вопрос Alash.ai…' : 'Alash.ai-ға сұрақ қойыңыз…') + '</span><b>' + ic('chev') + '</b></button>' +
			'<div class="aib__qs">' + aiQs().map(function (q, i) { return '<button type="button" data-ai-q="' + (i === 2 ? 'cyber' : 'law') + '" data-q="' + esc(q) + '">' + ic(i === 2 ? 'shieldlock' : 'sparkle') + '<span>' + esc(q) + '</span></button>'; }).join('') + '</div></div></section>';
	}
	function aiCta(title, text, mode, q) {
		return '<div class="aicta" data-ai-only><span class="al-spark"><span data-icon="alash"></span></span><div class="aicta__t"><b>' + esc(title) + '</b><p>' + esc(text) + '</p></div><button type="button" class="btn aicta__b" ' + (q ? 'data-ai-q="' + (mode || 'law') + '" data-q="' + esc(q) + '"' : 'data-ai="' + (mode || 'law') + '"') + '>' + esc(lang === 'ru' ? 'Спросить Alash.ai' : 'Alash.ai-дан сұрау') + ic('chev') + '</button></div>';
	}

	/* ============================================================ страницы */
	var P = {};
	function groupTiles() { return '<div class="tiles">' + (DB.groups || []).map(function (g) { var c = DB.laws.filter(function (l) { return l.branches.some(function (b) { return g.branches.indexOf(b) > -1; }); }).length; return '<a class="tile" href="#/zan/g/' + g.id + '"><span class="tile__ic">' + ic(g.icon) + '</span><b>' + esc(L(g)) + '</b><small>' + c + ' ' + esc(t('acts')) + '</small></a>'; }).join('') + '</div>'; }
	function slidesData() { return CFG.ui && CFG.ui.slides && CFG.ui.slides.length ? CFG.ui.slides.map(function (x) { return [x.img || '@img/slide-akorda.jpg', x.kicker || '', L(x, 'title'), L(x, 'text'), x.href, x.credit || '']; }) : t('slides'); }
	P.home = function () {
		var nArts = DB.laws.reduce(function (s, l) { return s + l.articles.length; }, 0);
		var pop = [['family', '139'], ['labour', '56'], ['criminal', '190'], ['civil-general', '178'], ['labour', '88']].map(function (x) { var l = byId[x[0]], a = l && l.articles.filter(function (y) { return y.n === x[1]; })[0]; return a ? artRow(l, a, '') : ''; }).join('');
		var sl = slidesData();
		return '<div class="wrap page page--home"><div class="st-row" data-stories></div>' +
			'<section class="hero2">' + (on_('slides') ? '<div class="slides" id="slides">' + sl.map(function (x, i) { return '<div class="slide' + (i ? '' : ' is-on') + '"><img src="' + esc(asset(x[0])) + '" alt="" ' + (i ? 'loading="lazy"' : 'fetchpriority="high"') + '><div class="slide__t">' + (x[1] ? '<p class="kicker">' + esc(x[1]) + '</p>' : '') + '<h2>' + esc(x[2]) + '</h2>' + (x[3] ? '<p>' + esc(x[3]) + '</p>' : '') + '</div>' + (x[5] ? '<small class="slide__cr">' + esc(x[5]) + '</small>' : '') + '</div>'; }).join('') + (sl.length > 1 ? '<div class="dots">' + sl.map(function (x, i) { return '<button type="button" data-dot="' + i + '" class="' + (i ? '' : 'is-on') + '" aria-label="' + (i + 1) + '"></button>'; }).join('') + '</div>' : '') : '<div class="slides slides--plain"><div class="slide is-on"><div class="slide__t"><h2>' + esc(t('hero_t')) + '</h2></div></div>') +
			'<form class="hero2__search" id="hero-form" role="search"><span class="al-field__ic">' + ic('search') + '</span><input type="search" id="hero-q" autocomplete="off" placeholder="' + esc(t('search_ph')) + '" enterkeyhint="search"><button class="hero2__go" aria-label="Search">' + ic('chev') + '</button></form></div>' +
			'<p class="hero__stats"><span><b>' + DB.laws.length + '</b> ' + esc(t('acts')) + '</span><span><b>' + nArts + '</b> ' + esc(t('arts')) + '</span></p></section><div class="hero2__res" id="hero-res" hidden></div>' + aiBanner() +
			(on_('groups') ? '<section class="sec c-laws">' + secHead('scale', t('groups'), '#/zan') + groupTiles() + '</section>' : '') +
			(on_('news') ? '<section class="sec c-post">' + secHead('news', t('news'), '#/blog') + '<div class="posts posts--4" id="home-news"></div></section>' : '') +
			(on_('popular') ? '<section class="sec c-laws">' + secHead('bookmark', t('sec_popular')) + '<div class="list">' + pop + '</div></section>' : '') +
			(on_('cyber') ? '<section class="sec c-cyber">' + secHead('shieldlock', t('sec_cyber'), '#/cyber') + '<div class="promo promo--cyber promo--row"><span class="promo__ic"><span data-icon="shieldlock"></span></span><div class="promo__t"><b>' + esc(t('cy_check')) + '</b><p>' + esc(lang === 'ru' ? 'SMS, ссылка или звонок «из банка» — Alash.ai покажет признаки мошенничества.' : 'SMS, сілтеме не «банктен» қоңырау — Alash.ai алаяқтық белгілерін көрсетеді.') + '</p></div><button type="button" class="btn" data-ai="cyber" data-ai-only>' + ic('chev') + '</button></div></section>' : '') +
			(on_('help') ? '<section class="sec c-help">' + secHead('help', t('sec_help'), '#/help') + '<div class="list">' + t('help_items').slice(0, 4).map(function (h) { return row(h[3], h[1], h[2], { ic: h[0], ext: /^http/.test(h[3]) }); }).join('') + '</div></section>' : '') +
			(on_('about') ? '<section class="sec c-about">' + secHead('info', t('sec_about'), '#/about') + '<div class="callout"><p>' + esc(t('about_goal')) + '</p></div></section>' : '') +
			foot() + '</div>';
	};
	/* ============================================================ сторис
	   Кружки сверху: первый — «ALASH LAW» (что это за сайт), дальше — свежие публикации сайта.
	   На весь экран: полоски прогресса, 6 секунд на кадр, нажатие слева/справа — назад/вперёд,
	   удержание — пауза, свайп вниз или × — закрыть, «Оқу / Читать» — открыть статью. Просмотренные — серым кольцом. */
	function storySeen(id, add) { var l; try { l = JSON.parse(localStorage.getItem('al_st_seen') || '[]'); } catch (e) { l = []; } if (add && l.indexOf(id) < 0) { l.unshift(id); try { localStorage.setItem('al_st_seen', JSON.stringify(l.slice(0, 200))); } catch (e) {} } return l.indexOf(id) > -1; }
	function storyData(posts) {
		var ru = lang === 'ru', logo = asset('@img/logo-mark.png'), nA = DB.laws.reduce(function (n, l) { return n + l.articles.length; }, 0);
		var intro = { id: 'alash-1', ring: logo, name: 'ALASH LAW', logo: true, frames: [
			{ bg: asset('@img/slide-akorda.jpg'), kick: 'ALASH LAW', title: ru ? 'Первый сайт, который помогает людям разобраться в законе' : 'Адамдарға заңды түсінуге көмектесетін алғашқы сайт', text: ru ? 'Законы Казахстана — простым языком, бесплатно, на казахском и русском.' : 'Қазақстан заңдары — қарапайым тілмен, тегін, қазақ және орыс тілінде.', go: '#/about', btn: ru ? 'О проекте' : 'Жоба туралы' },
			{ bg: asset('@img/slide-court.jpg'), kick: ru ? 'Законы' : 'Заңдар', title: DB.laws.length + ' ' + t('acts') + ' · ' + nA + ' ' + t('arts'), text: ru ? 'Найдите статью под свою ситуацию и откройте официальный текст на adilet.zan.kz.' : 'Жағдайыңызға сай бапты тауып, ресми мәтінді adilet.zan.kz сайтынан ашыңыз.', go: '#/zan', btn: ru ? 'Открыть законы' : 'Заңдарды ашу' },
			{ bg: asset('@img/slide-esil.jpg'), kick: 'Alash.ai', title: ru ? 'Спросите — ответ со ссылкой на закон' : 'Сұраңыз — жауап заң сілтемесімен', text: ru ? 'Alash.ai объясняет ваши права и подсказывает, что делать дальше.' : 'Alash.ai құқықтарыңызды түсіндіріп, әрі қарай не істеу керегін айтады.', ai: 1, btn: ru ? 'Спросить Alash.ai' : 'Alash.ai-дан сұрау' },
			{ bg: asset('@img/slide-court.jpg'), kick: ru ? 'Лента' : 'Лента', title: ru ? 'Задайте вопрос людям и команде Alash Team' : 'Адамдар мен Alash Team командасына сұрақ қойыңыз', text: ru ? 'Новости, разборы законов и ответы — каждый день.' : 'Жаңалықтар, заң талдаулары және жауаптар — күн сайын.', go: '#/blog', btn: ru ? 'Открыть ленту' : 'Лентаны ашу' }
		] };
		var list = [intro];
		posts.slice(0, 12).forEach(function (p) {
			var img = p.cover && !/\.svg$/i.test(p.cover) ? asset(p.cover) : '';
			list.push({ id: 'p-' + p.slug, ring: img || logo, name: (L(p, 'title') || '').split(' ').slice(0, 2).join(' '), frames: [{ bg: img, kick: (p.tag === 'news' ? t('tag_news') : t('tag_blog')) + ' · ' + fmtDate(p.date), title: L(p, 'title'), text: L(p, 'excerpt'), by: p.author + (isFounder(p) ? ' · ' + (ru ? 'Основатель · Alash Team' : 'Негізін қалаушы · Alash Team') : ''), go: '#/blog/' + p.slug, btn: ru ? 'Читать' : 'Оқу' }] });
		});
		return list;
	}
	function stories(el) {
		if (!el) return;
		loadBlog().then(function (posts) {
			if (!document.body.contains(el)) return;
			var S = storyData(posts.filter(function (p) { return !p.status || p.status === 'publish'; }));
			el.innerHTML = S.map(function (x, i) { return '<button type="button" class="st-c' + (storySeen(x.id) ? ' is-seen' : '') + (x.logo ? ' st-c--logo' : '') + '" data-st="' + i + '"><span class="st-c__r"><img src="' + esc(x.ring) + '" alt="" loading="lazy"></span><span class="st-c__n">' + esc(x.name) + '</span></button>'; }).join('');
			el.onclick = function (e) { var b = e.target.closest('[data-st]'); if (b) storyOpen(S, +b.getAttribute('data-st'), el); };
		});
	}
	function storyOpen(S, si, row) {
		var fi = 0, T = 0, start = 0, left = 0, paused = false, DUR = 6000;
		var ov = document.createElement('div'); ov.className = 'st-ov'; ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true');
		document.body.appendChild(ov); document.body.classList.add('al-menu-open');
		requestAnimationFrame(function () { ov.classList.add('is-on'); });
		function close() {
			clearTimeout(T); ov.classList.remove('is-on'); document.body.classList.remove('al-menu-open'); document.removeEventListener('keydown', key);
			setTimeout(function () { if (ov.parentNode) ov.parentNode.removeChild(ov); }, 260);
			if (row) $$('[data-st]', row).forEach(function (b) { b.classList.toggle('is-seen', storySeen(S[+b.getAttribute('data-st')].id)); });
		}
		function draw() {
			var st = S[si], f = st.frames[fi]; storySeen(st.id, true);
			ov.innerHTML = '<div class="st-box' + (f.bg ? '' : ' st-box--plain') + '">' + (f.bg ? '<img class="st-bg" src="' + esc(f.bg) + '" alt="">' : '') + '<div class="st-shade"></div>' +
				'<div class="st-bars">' + st.frames.map(function (x, k) { return '<i class="' + (k < fi ? 'is-done' : '') + '"><b' + (k === fi ? ' class="is-run" style="animation-duration:' + DUR + 'ms"' : '') + '></b></i>'; }).join('') + '</div>' +
				'<div class="st-top"><span class="st-av"><img src="' + esc(asset('@img/logo-mark.png')) + '" alt=""></span><b>ALASH LAW</b><button type="button" class="st-x" data-stx aria-label="×">' + ic('close') + '</button></div>' +
				'<button type="button" class="st-tap st-tap--l" data-stp aria-label="←"></button><button type="button" class="st-tap st-tap--r" data-stn aria-label="→"></button>' +
				'<div class="st-body">' + (f.kick ? '<p class="st-kick">' + esc(f.kick) + '</p>' : '') + '<h2>' + esc(f.title || '') + '</h2>' + (f.text ? '<p class="st-text">' + esc(f.text) + '</p>' : '') + (f.by ? '<p class="st-by">' + esc(f.by) + '</p>' : '') +
				(f.btn ? '<button type="button" class="st-go" data-stgo>' + esc(f.btn) + ic('chev') + '</button>' : '') + '</div></div>';
			ALI.fill(ov); start = Date.now(); left = DUR; paused = false; clearTimeout(T); T = setTimeout(next, DUR);
			var n = S[si + 1]; if (n && n.frames[0].bg) { var im = new Image(); im.src = n.frames[0].bg; }
		}
		function next() { if (fi < S[si].frames.length - 1) fi++; else if (si < S.length - 1) { si++; fi = 0; } else { close(); return; } draw(); }
		function prev() { if (fi > 0) fi--; else if (si > 0) { si--; fi = S[si].frames.length - 1; } else fi = 0; draw(); }
		function pause(on) { var b = $('.st-bars .is-run', ov); if (on && !paused) { paused = true; clearTimeout(T); left -= Date.now() - start; if (b) b.style.animationPlayState = 'paused'; } else if (!on && paused) { paused = false; start = Date.now(); T = setTimeout(next, Math.max(300, left)); if (b) b.style.animationPlayState = 'running'; } }
		function key(e) { if (e.key === 'Escape') close(); if (e.key === 'ArrowRight') next(); if (e.key === 'ArrowLeft') prev(); }
		document.addEventListener('keydown', key);
		var y0 = null, x0 = null, held = 0, hT = 0;
		ov.addEventListener('pointerdown', function (e) { if (e.target.closest('[data-stx],[data-stgo]')) return; y0 = e.clientY; x0 = e.clientX; held = 0; hT = setTimeout(function () { held = 1; pause(true); }, 250); });
		ov.addEventListener('pointerup', function (e) {
			clearTimeout(hT); if (y0 == null) return; var dy = e.clientY - y0, dx = e.clientX - x0; y0 = null;
			if (held) { pause(false); return; }
			if (dy > 80 && Math.abs(dx) < 60) { close(); return; }
			if (Math.abs(dx) > 60) { if (dx < 0) { if (si < S.length - 1) { si++; fi = 0; draw(); } else close(); } else if (si > 0) { si--; fi = 0; draw(); } return; }
			if (e.target.closest('[data-stp]')) prev(); else if (e.target.closest('[data-stn]')) next();
		});
		ov.addEventListener('click', function (e) {
			if (e.target.closest('[data-stx]') || e.target === ov) { close(); return; }
			if (e.target.closest('[data-stgo]')) {
				var f = S[si].frames[fi]; close();
				if (f.ai) openAI('law');
				else go(f.go);
			}
		});
		draw();
	}

	var slideT = 0;
	function slider() {
		var box = $('#slides'); clearInterval(slideT); if (!box) return;
		var items = $$('.slide', box), dots = $$('[data-dot]', box), i = 0; if (items.length < 2) return;
		function show(n) { i = (n + items.length) % items.length; items.forEach(function (x, k) { x.classList.toggle('is-on', k === i); }); dots.forEach(function (x, k) { x.classList.toggle('is-on', k === i); }); }
		function auto() { clearInterval(slideT); slideT = setInterval(function () { if (!document.hidden && $('#slides') === box) show(i + 1); else if (!document.body.contains(box)) clearInterval(slideT); }, 6000); }
		box.addEventListener('click', function (e) { var d = e.target.closest('[data-dot]'); if (d) { show(+d.getAttribute('data-dot')); auto(); } });
		var x0 = null; box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		box.addEventListener('touchend', function (e) { if (x0 == null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { show(i + (dx < 0 ? 1 : -1)); auto(); } x0 = null; }, { passive: true });
		auto();
	}
	P.home.after = function () {
		stories($('[data-stories]'));
		var q = $('#hero-q');
		bindField(q, { onEnter: goSearch, enter: lang === 'ru' ? 'Найти' : 'Іздеу' });
		$('#hero-form').addEventListener('submit', function (e) { e.preventDefault(); goSearch(); });
		function goSearch() { var v = q.value.trim(); if (KB) KB.hide(); remember(v); go('#/zan' + (v ? '?q=' + encodeURIComponent(v) : '')); }
		var res = $('#hero-res'), form = $('#hero-form'), hT = 0;
		function heroRes() { var v = q.value.trim(); if (!v) { res.hidden = true; res.innerHTML = ''; return; } res.innerHTML = resHTML(v); res.hidden = false; ALI.fill(res); }
		q.addEventListener('input', function () { clearTimeout(hT); hT = setTimeout(heroRes, 120); });
		/* при нажатии поле поднимается к верху экрана, чтобы клавиатура его не закрывала */
		form.addEventListener('click', function () { setTimeout(function () { var y = form.getBoundingClientRect().top + window.scrollY - $('#al-bar').offsetHeight - 12; window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' }); }, 60); });
		res.addEventListener('click', function (e) { if (e.target.closest('a')) { remember(q.value.trim()); if (KB) KB.hide(); } });
		/* на главной, пока поле поиска на слайде видно, кнопка поиска в шапке не нужна */
		if ('IntersectionObserver' in window) { var io = new IntersectionObserver(function (en) { document.body.classList.toggle('al-hero-search', en[0].isIntersecting); }, { rootMargin: '-60px 0px 0px 0px' }); io.observe(form); window.addEventListener('hashchange', function f() { io.disconnect(); document.body.classList.remove('al-hero-search'); window.removeEventListener('hashchange', f); }); }
		slider();
		loadBlog().then(function (b) { var h = $('#home-news'); if (h) { var n = b.filter(function (p) { return p.tag === 'news'; }); h.innerHTML = (n.length ? n : b).slice(0, 4).map(postCard).join(''); ALI.fill(h); } });
	};

	/* --- законы --- */
	var F = { q: '', g: '', ty: '' };
	P.zan = function (p, q) {
		if (q.q != null) F.q = q.q; if (q.g != null) F.g = q.g; if (q.ty != null) F.ty = q.ty;
		return '<div class="wrap page c-laws"><h1 class="lt">' + esc(t('laws')) + '</h1><p class="lead">' + esc(t('laws_p')) + '</p>' +
			'<div class="toolbar"><form class="al-field" id="zan-form" role="search"><span class="al-field__ic">' + ic('search') + '</span><input type="search" id="zan-q" autocomplete="off" placeholder="' + esc(t('search_ph')) + '" value="' + esc(F.q) + '"></form>' +
			'<div class="toolbar__row">' + seg([['', t('t_all')], ['constitution', t('t_constitution')], ['code', t('t_code')], ['law', t('t_law')]], F.ty, 'data-ty') + '</div>' +
			'<div class="chips" id="zan-g">' + [{ id: '', kz: t('all'), ru: t('all'), icon: 'list' }].concat(DB.groups || []).map(function (g) { return '<button type="button" class="chip' + (F.g === g.id ? ' is-on' : '') + '" data-g="' + g.id + '">' + ic(g.icon) + esc(L(g)) + '</button>'; }).join('') + '</div></div>' +
			'<div class="results" id="zan-res">' + zanResults() + '</div>' + aiCta(lang === 'ru' ? 'Не нашли нужный закон?' : 'Керек заңды таппадыңыз ба?', lang === 'ru' ? 'Опишите ситуацию своими словами — Alash.ai найдёт статью.' : 'Жағдайды өз сөзіңізбен жазыңыз — Alash.ai қажет бапты табады.') + foot() + '</div>';
	};
	function zanResults() {
		var ty = F.ty === 'law' ? '' : F.ty, r = search(F.q, { group: F.g, type: ty });
		var laws = F.ty === 'law' ? r.laws.filter(function (l) { return l.type === 'law' || l.type === 'constitutional_law'; }) : r.laws;
		var h = '';
		if (F.q && r.arts.length) h += '<p class="sub">' + esc(t('arts_found')) + '</p><div class="list">' + r.arts.slice(0, 8).map(function (x) { return artRow(x.law, x.a, F.q); }).join('') + '</div>';
		if (laws.length) h += (F.q && r.arts.length ? '<p class="sub">' + esc(t('acts_found')) + '</p>' : '<p class="count">' + laws.length + ' ' + esc(t('acts')) + '</p>') + '<div class="list">' + laws.map(function (l) { return lawRow(l, F.q); }).join('') + '</div>';
		return h || '<p class="empty">' + esc(t('empty')) + '</p>';
	}
	function swapResults() {
		var box = $('#zan-res'); if (!box) return;
		box.style.minHeight = box.offsetHeight + 'px'; box.classList.add('is-swap');
		clearTimeout(swapResults.t);
		swapResults.t = setTimeout(function () { box.innerHTML = zanResults(); ALI.fill(box); box.classList.remove('is-swap'); setTimeout(function () { box.style.minHeight = ''; }, 200); }, 120);
		var hash = '#/zan' + qs({ q: F.q, g: F.g, ty: F.ty }); if (location.hash !== hash) history.replaceState(null, '', hash);
	}
	function qs(o) { var a = []; for (var k in o) if (o[k]) a.push(k + '=' + encodeURIComponent(o[k])); return a.length ? '?' + a.join('&') : ''; }
	P.zan.after = function () {
		var q = $('#zan-q'), tq = 0;
		bindField(q, { onEnter: function () { KB.hide(); remember(q.value.trim()); } });
		q.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(function () { F.q = q.value.trim(); swapResults(); }, 180); });
		$('#zan-form').addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); remember(q.value.trim()); });
		main.querySelector('.seg').addEventListener('click', function (e) { var b = e.target.closest('[data-ty]'); if (!b) return; $$('[data-ty]').forEach(function (x) { x.classList.toggle('is-on', x === b); }); segThumb(main); F.ty = b.getAttribute('data-ty'); swapResults(); });
		$('#zan-g').addEventListener('click', function (e) { var b = e.target.closest('[data-g]'); if (!b) return; $$('#zan-g .chip').forEach(function (x) { x.classList.toggle('is-on', x === b); }); F.g = b.getAttribute('data-g'); var c = $('#zan-g'); c.scrollTo({ left: b.offsetLeft - c.offsetWidth / 2 + b.offsetWidth / 2, behavior: 'smooth' }); swapResults(); });
		segThumb(main, true);
	};

	/* --- группа отраслей и отрасль --- */
	P.group = function (p) {
		var g = grById[p[2]]; if (!g) return P.zan(p, {});
		var list = DB.laws.filter(function (l) { return l.branches.some(function (b) { return g.branches.indexOf(b) > -1; }); });
		return '<div class="wrap page c-laws"><span class="tile__ic" style="width:52px;height:52px;border-radius:14px">' + ic(g.icon, { size: 28 }) + '</span><h1 class="lt" style="margin-top:12px">' + esc(L(g)) + '</h1><p class="lead">' + list.length + ' ' + esc(t('acts')) + '</p>' +
			(g.branches.length > 1 ? g.branches.map(function (bid) { var b = brById[bid], ls2 = list.filter(function (l) { return l.branches.indexOf(bid) > -1; }); return b && ls2.length ? '<p class="sub">' + esc(L(b)) + '</p><div class="list">' + ls2.map(function (l) { return lawRow(l, ''); }).join('') + '</div>' : ''; }).join('') : '<div class="list" style="margin-top:16px">' + list.map(function (l) { return lawRow(l, ''); }).join('') + '</div>') + foot() + '</div>';
	};
	P.branch = function (p) {
		var b = brById[p[2]]; if (!b) return P.zan(p, {});
		var list = DB.laws.filter(function (l) { return l.branches.indexOf(b.id) > -1; });
		return '<div class="wrap page c-laws"><h1 class="lt">' + esc(L(b)) + '</h1><p class="lead">' + list.length + ' ' + esc(t('acts')) + '</p><div class="list" style="margin-top:16px">' + list.map(function (l) { return lawRow(l, ''); }).join('') + '</div>' + foot() + '</div>';
	};
	P.types = function (p) {
		var ty = p[2], list = DB.laws.filter(function (l) { return ty === 'law' ? l.type === 'law' : l.type === ty; });
		return '<div class="wrap page c-laws"><h1 class="lt">' + esc(t('t_' + ty)) + '</h1><p class="lead">' + list.length + ' ' + esc(t('acts')) + '</p><div class="list" style="margin-top:16px">' + list.map(function (l) { return lawRow(l, ''); }).join('') + '</div>' + foot() + '</div>';
	};

	/* --- закон --- */
	P.law = function (p) {
		var law = byId[p[1]]; if (!law) return P.zan(p, {});
		var saved = ACC.user && (ACC.data.saved || []).indexOf(law.id) > -1;
		return '<div class="wrap wrap--narrow page c-laws"><section class="law-head"><span class="badge">' + ic(lawIcon(law)) + esc(t('t_' + law.type)) + ' · ' + law.year + '</span><h1 class="lt">' + esc(L(law)) + '</h1><p class="lead">' + esc(L(law, 'sum')) + '</p>' +
			(L(law, 'note') ? '<p class="note">' + ic('alert') + '<span>' + esc(L(law, 'note')) + '</span></p>' : '') +
			'<div class="actions"><button type="button" class="btn btn--sm" data-ask data-ai-only>' + ic('sparkle') + esc(t('ask')) + '</button><button type="button" class="btn btn--sm btn--plain" data-save>' + ic(saved ? 'bookmarkf' : 'bookmark') + esc(saved ? t('saved') : t('save')) + '</button></div></section>' +
			aiCta(lang === 'ru' ? 'Непонятна статья?' : 'Бап түсініксіз бе?', lang === 'ru' ? 'Alash.ai объяснит её простыми словами и подскажет, что делать.' : 'Alash.ai оны қарапайым тілмен түсіндіріп, не істеу керегін айтады.', 'law', (lang === 'ru' ? 'Объясните простыми словами: ' : 'Қарапайым тілмен түсіндіріңіз: ') + L(law)) +
			'<div id="law-text"><p class="sub">' + esc(t('full_text')) + '</p><div class="list"><div class="row"><span class="spin"></span><span class="row__main"><span class="row__t">' + esc(t('loading_text')) + '</span></span></div></div></div>' + foot() + '</div>';
	};
	var FT = {};
	function lawText(law) {
		var k = law.id + '|' + lang;
		if (FT[k]) return Promise.resolve(FT[k]);
		var fallback = function () { return { official: false, articles: law.articles.map(function (a) { return { n: a.n, title: L(a), body: L(a, 'sum') }; }) }; };
		if (ACC.on === false || !CFG.api || /\.github\.io$/.test(location.hostname)) return Promise.resolve(FT[k] = fallback());
		return api('laws/' + encodeURIComponent(law.id) + '/text?lang=' + lang).then(function (j) { return (FT[k] = j.articles && j.articles.length ? j : fallback()); }).catch(function () { return fallback(); });
	}
	function artRows(law, list, q) {
		var n0 = q ? (artNum(q) || (/^\d+$/.test(q.trim()) ? q.trim() : null)) : null;
		var f = list.filter(function (a) { if (!q) return true; return n0 ? a.n === n0 || a.n.indexOf(n0) === 0 : norm(a.title + ' ' + a.body).indexOf(norm(q)) > -1; });
		return f.map(function (a) { return '<a class="row" href="#/zan/' + law.id + '/' + encodeURIComponent(a.n) + '"><span class="num">' + esc(artLabel(a.n)) + '</span><span class="row__main"><span class="row__t">' + hl(a.title, q) + '</span><span class="row__s">' + hl(a.body.slice(0, 160), q) + '</span></span><span class="row__chev">' + ic('chev', { anim: false }) + '</span></a>'; }).join('') || '<p class="empty">' + esc(t('empty')) + '</p>';
	}
	function artBody(txt) {
		return String(txt || '').split(/\n+/).map(function (ln) { ln = ln.trim(); if (!ln) return ''; var m = /^(\d+(?:-\d+)?[.)])\s+(.*)$/.exec(ln) || /^(\d+\))\s*(.*)$/.exec(ln); return m ? '<p class="pt"><b>' + esc(m[1]) + '</b> ' + esc(m[2]) + '</p>' : '<p>' + esc(ln) + '</p>'; }).join('');
	}
	function arts(list, open, q) {
		var n0 = q ? (artNum(q) || (/^\d+$/.test(q.trim()) ? q.trim() : null)) : null;
		var f = list.filter(function (a) { if (!q) return true; return n0 ? a.n === n0 || a.n.indexOf(n0) === 0 : norm(a.title + ' ' + a.body).indexOf(norm(q)) > -1; });
		return f.map(function (a) { var o = open === a.n; return '<div class="art' + (o ? ' is-open is-hl' : '') + '" id="art-' + esc(a.n) + '"><button type="button" class="art__h" data-art="' + esc(a.n) + '"><span class="num">' + esc(artLabel(a.n)) + '</span><b>' + hl(a.title, q) + '</b><span class="art__chev">' + ic('chev') + '</span></button><div class="art__body"><div><p class="art__text">' + hl(a.body, q) + '</p><div class="actions art__act"><button type="button" class="btn btn--sm btn--plain" data-ask-art="' + esc(a.n) + '" data-ai-only>' + ic('sparkle') + esc(t('ask')) + '</button></div></div></div></div>'; }).join('') || '<p class="empty">' + esc(t('empty')) + '</p>';
	}
	P.law.after = function (p) {
		var law = byId[p[1]]; if (!law) return;
		var list = [], art = null;
		main.onclick = function (e) {
			if (e.target.closest('[data-save]')) { toggleSave(law.id); return; }
			var b = e.target.closest('[data-ask],[data-ask-art]'); if (!b) return;
			var a = b.hasAttribute('data-ask-art') ? art : null;
			openAI('law', a ? (lang === 'ru' ? 'Объясните простым языком ' + artLabel(a.n) + ' «' + a.title + '» (' + L(law) + '): когда применяется и что делать гражданину?' : L(law) + ', ' + artLabel(a.n) + ' «' + a.title + '» — қарапайым тілмен түсіндіріңіз: қашан қолданылады және азаматқа не істеу керек?')
				: (lang === 'ru' ? 'Кратко: что регулирует «' + L(law) + '» и какие главные права и обязанности граждан там закреплены?' : 'Қысқаша: «' + L(law) + '» нені реттейді және азаматтардың негізгі құқықтары мен міндеттері қандай?'));
		};
		lawText(law).then(function (tx) {
			var box = $('#law-text'); if (!box || !document.body.contains(box)) return;
			list = tx.articles;
			var src = '<p class="fine" style="margin:10px 16px">' + esc(tx.official ? t('official_src') + (tx.updated ? ' · ' + fmtDate(tx.updated) : '') + (tx.lang !== lang ? ' · ' + (tx.lang === 'ru' ? 'орыс тілінде' : 'на казахском') : '') : t('summary_src')) + '</p>';
			if (p[2]) {
				/* полноценная страница статьи */
				var i = -1; list.some(function (a, k) { if (a.n === p[2]) { i = k; return true; } });
				art = list[i];
				if (!art) { box.innerHTML = '<p class="empty">' + esc(t('empty')) + '</p>'; return; }
				var prev = list[i - 1], next = list[i + 1];
				$('.law-head', main).classList.add('law-head--min');
				box.innerHTML = '<article class="art-page"><p class="kicker">' + esc(artLabel(art.n)) + '</p><h1 class="art-page__t">' + esc(art.title) + '</h1><div class="art-page__body">' + artBody(art.body) + '</div>' +
					'<div class="actions"><button type="button" class="btn" data-ask-art data-ai-only>' + ic('sparkle') + esc(t('ask')) + '</button><a class="btn btn--plain" href="#/zan/' + law.id + '">' + ic('list') + esc(t('all_arts')) + '</a></div>' + src +
					'<nav class="art-nav">' + (prev ? '<a href="#/zan/' + law.id + '/' + encodeURIComponent(prev.n) + '">' + ic('back') + '<span><small>' + esc(artLabel(prev.n)) + '</small>' + esc(prev.title) + '</span></a>' : '<i></i>') + (next ? '<a class="art-nav__next" href="#/zan/' + law.id + '/' + encodeURIComponent(next.n) + '"><span><small>' + esc(artLabel(next.n)) + '</small>' + esc(next.title) + '</span>' + ic('chev') + '</a>' : '') + '</nav></article>';
				ALI.fill(box); return;
			}
			box.innerHTML = '<p class="sub">' + esc(tx.official ? t('full_text') : t('key_arts')) + ' · ' + list.length + '</p>' +
				(list.length > 6 ? '<form class="al-field" id="in-law" style="margin-bottom:10px"><span class="al-field__ic">' + ic('search') + '</span><input type="search" id="in-law-q" autocomplete="off" placeholder="' + esc(t('in_law_ph')) + '"></form>' : '') +
				'<div class="list" id="arts">' + artRows(law, list) + '</div>' + src;
			ALI.fill(box);
			var iq = $('#in-law-q');
			if (iq) { bindField(iq, { onEnter: function () { KB.hide(); } }); var tt = 0; iq.addEventListener('input', function () { clearTimeout(tt); tt = setTimeout(function () { var a2 = $('#arts'); a2.innerHTML = artRows(law, list, iq.value.trim()); ALI.fill(a2); }, 160); }); $('#in-law').addEventListener('submit', function (e) { e.preventDefault(); }); }
		});
	};

	/* --- блог --- */
	P.blog = function () { return '<div class="wrap page c-blog"><h1 class="lt">' + esc(t('blog')) + '</h1><div class="posts" id="blog-list" style="margin-top:16px"></div>' + aiCta(lang === 'ru' ? 'Есть вопрос по теме?' : 'Тақырып бойынша сұрағыңыз бар ма?', lang === 'ru' ? 'Alash.ai ответит со ссылками на закон.' : 'Alash.ai заң сілтемелерімен жауап береді.') + foot() + '</div>'; };
	P.blog.after = function () { loadBlog().then(function (b) { var el = $('#blog-list'); if (el) { el.innerHTML = b.map(postCard).join('') || '<p class="empty">' + esc(t('none')) + '</p>'; ALI.fill(el); } }); };
	P.post = function () { return '<div class="wrap wrap--narrow page" id="post-box"></div>'; };
	P.post.after = function (p) {
		loadBlog().then(function (b) {
			var post = b.filter(function (x) { return x.slug === p[1]; })[0], box = $('#post-box'); if (!box) return;
			if (!post) { box.innerHTML = '<p class="empty">' + esc(t('none')) + '</p>'; return; }
			var full = post.body_kz || post.body_ru ? Promise.resolve(post) : load(CFG.blogUrl ? CFG.blogUrl + '/' + post.slug : 'data/blog.json').catch(function () { return post; });
			full.then(function (fp) { var tg = postTag(fp); box.className += ' ' + tg[0]; box.innerHTML = '<article class="article"><p class="byline"><span class="byline__ava">' + esc((fp.author || 'A').charAt(0)) + '</span><span><b>' + esc(fp.author || 'ALASH LAW') + '</b>' + (isFounder(fp) ? '<small class="byline__role">' + esc(lang === 'ru' ? 'Основатель · Alash Team' : 'Негізін қалаушы · Alash Team') + '</small>' : '') + '<small>' + esc(t(fp.tag === 'news' ? 'tag_news' : 'tag_blog')) + ' · ' + esc(fmtDate(fp.date)) + (fp.time && fp.time !== '10:00' && fp.time !== '00:00' ? ' · ' + esc(fp.time) : '') + '</small></span></p><h1 class="lt" style="margin-top:6px">' + esc(L(fp, 'title')) + '</h1><div class="post__cover">' + (fp.cover ? '<img src="' + esc(asset(fp.cover)) + '" alt="">' : ic(tg[1])) + '</div>' + (fp.credit ? '<p class="fine cover-cr">' + esc(fp.credit) + '</p>' : '') + '<div class="prose">' + md(L(fp, 'body')) + '</div><div class="actions"><button type="button" class="btn" data-ai="law" data-ai-only>' + ic('chat') + esc(t('ask')) + '</button></div></article><section class="art-cm" id="art-cm"></section>' + foot(); ALI.fill(box); setCrumbs([[t('home'), '#/'], [t('blog'), '#/blog'], [L(fp, 'title')]]); /* комментарии (плагин «Сообщество») */ document.dispatchEvent(new CustomEvent('alash:article', { detail: { slug: fp.slug, el: $('#art-cm'), post: fp } })); });
		});
	};

	/* --- кибер, помощь, о проекте --- */
	P.cyber = function () {
		var c = CY || { topics: [], resources: [] };
		return '<div class="wrap wrap--narrow page c-cyber"><h1 class="lt">' + esc(t('cyber')) + '</h1><p class="lead">' + esc(t('cy_lead')) + '</p>' +
			'<div class="promo promo--cyber" style="margin-top:18px" data-ai-only><span class="al-spark"><span data-icon="alash"></span></span><div class="promo__t"><b>' + esc(t('cy_check')) + '</b><p>' + esc(lang === 'ru' ? 'Вставьте текст SMS, письма или ссылку — Alash.ai покажет признаки мошенничества.' : 'SMS, хат мәтінін не сілтемені қойыңыз — Alash.ai алаяқтық белгілерін көрсетеді.') + '</p></div><button type="button" class="btn" data-ai="cyber">' + esc(t('cy_check')) + '</button></div>' +
			'<p class="sub">' + esc(t('cy_quick')) + '</p><div class="list">' + t('cy_quick_items').map(function (h) { return h[3] ? row(h[3], h[1], h[2], { ic: h[0], ext: /^http/.test(h[3]) }) : '<div class="row has-ic"><span class="row__ic">' + ic(h[0]) + '</span><span class="row__main"><span class="row__t">' + esc(h[1]) + '</span><span class="row__s">' + esc(h[2]) + '</span></span></div>'; }).join('') + '</div>' +
			'<p class="sub">' + esc(t('cy_rules_t')) + '</p><ol class="list steps">' + t('cy_rules').map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ol>' +
			'<p class="sub">' + esc(t('cy_signs')) + '</p>' + c.topics.map(function (tp, i) { return '<div class="list art' + (i ? '' : ' is-open') + '" style="margin-bottom:10px"><button type="button" class="art__h" data-art="' + i + '"><span class="row__ic row__ic--soft">' + ic('alert') + '</span><b>' + esc(L(tp)) + '</b><span class="art__chev">' + ic('chev') + '</span></button><div class="art__body"><div><ul class="signs">' + (L(tp, 'signs') || []).map(function (x) { return '<li>' + ic('alert') + '<span>' + esc(x) + '</span></li>'; }).join('') + '</ul></div></div></div>'; }).join('') +
			'<p class="sub">' + esc(t('cy_alg')) + '</p><ol class="list steps">' + (L(c, 'algorithm') || []).map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ol>' +
			'<p class="sub">' + esc(t('resources')) + '</p><div class="list">' + c.resources.map(function (r) { return row(r.url, r.title, r.url.replace(/^https?:\/\//, '').replace(/\/$/, ''), { ic: 'globe', ext: true }); }).join('') + '</div>' + foot() + '</div>';
	};
	P.cyber.after = function () { main.onclick = function (e) { var h = e.target.closest('[data-art]'); if (h) h.parentNode.classList.toggle('is-open'); }; };
	P.help = function () {
		return '<div class="wrap wrap--narrow page c-help"><h1 class="lt">' + esc(t('help')) + '</h1><p class="lead">' + esc(t('help_lead')) + '</p>' +
			'<div class="promo" style="margin-top:18px" data-ai-only><span class="al-spark"><span data-icon="alash"></span></span><div class="promo__t"><b>' + esc(t('help_alash_t')) + '</b><p>' + esc(t('help_alash_p')) + '</p></div><button type="button" class="btn" data-ai="law">' + esc(t('help_alash_b')) + '</button></div>' +
			'<p class="sub">' + esc(t('help_more')) + '</p><div class="list">' + t('help_items').map(function (h) { return row(h[3], h[1], h[2], { ic: h[0], ext: /^http/.test(h[3]) }); }).join('') + '</div>' +
			'<p class="sub">' + esc(t('help_how')) + '</p><ol class="list steps">' + t('help_steps').map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ol>' + foot() + '</div>';
	};
	P.about = function () {
		return '<div class="wrap wrap--narrow page c-about"><p class="kicker">ALASH · ALASHLAW</p><h1 class="lt" style="margin-top:6px">' + esc(t('about')) + '</h1><p class="lead">' + esc(t('about_body')) + '</p>' +
			'<p class="sub">' + esc(t('about_problem_t')) + '</p><div class="callout"><p>' + esc(t('about_problem')) + '</p></div>' +
			'<p class="sub">' + esc(t('about_what')) + '</p><div class="grid2">' + t('about_feats').map(function (f) { return '<div class="feat"><span class="row__ic row__ic--soft">' + ic(f[0]) + '</span><div><b>' + esc(f[1]) + '</b><p>' + esc(f[2]) + '</p></div></div>'; }).join('') + '</div>' +
			'<p class="sub">' + esc(t('about_principles_t')) + '</p><ul class="list signs">' + t('about_principles').map(function (x) { return '<li>' + ic('check') + '<span>' + esc(x) + '</span></li>'; }).join('') + '</ul>' +
			'<div class="callout" style="margin-top:16px"><p style="font-weight:600">' + esc(t('about_goal')) + '</p><p class="fine" style="margin-top:8px">' + esc(t('about_tech')) + ' · ' + esc(t('about_team')) + '</p></div>' +
			'<p class="quote">KNOW YOUR RIGHTS. PROTECT YOUR FUTURE.</p>' + aiCta(lang === 'ru' ? 'Попробуйте Alash.ai' : 'Alash.ai-ды байқап көріңіз', lang === 'ru' ? 'Задайте любой правовой вопрос — это бесплатно.' : 'Кез келген құқықтық сұрақ қойыңыз — бұл тегін.') + foot() + '</div>';
	};

	/* ============================================================ аккаунт и настройки (как в iPhone) */
	var ACC = { on: null, user: null, nonce: CFG.nonce || '', data: { saved: [] } }, accTab = 'login';
	function refreshNonce() { if (!CFG.ajax) return Promise.reject(); return fetch(CFG.ajax + '?action=alashlaw_nonce', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) { ACC.nonce = j.nonce; return j; }); }
	/* Экран загрузки: только при переходе на страницу, которой нужны данные. Закрывает страницу сразу,
	   до первой отрисовки (сначала загрузка → потом страница, без мигания «страница → загрузка → страница»).
	   Считаются только GET-запросы, начатые при открытии страницы: ответы ИИ, отправка, живые обновления — никогда. */
	var LD = document.getElementById('al-load'), ldN = 0, ldMax = 0, navAt = Date.now();
	function ldOff() { if (!LD || LD.classList.contains('is-off')) return; LD.classList.add('is-off'); setTimeout(function () { if (LD.classList.contains('is-off')) LD.hidden = true; }, 220); }
	function ldOn() { if (!LD) return; LD.hidden = false; LD.classList.remove('is-off'); clearTimeout(ldMax); ldMax = setTimeout(function () { ldN = 0; ldOff(); }, 12000); }
	function track(pr, post) {
		if (post || Date.now() - navAt > 250 || !pr || !pr.then) return pr;
		if (++ldN === 1) ldOn();
		var done = function () { if (--ldN <= 0) { ldN = 0; ldOff(); } };
		pr.then(done, done); return pr;
	}
	function api(path, body, method, retried) { return retried ? api0(path, body, method, retried) : track(api0(path, body, method), !!body || (method && method !== 'GET')); }
	function api0(path, body, method, retried) {
		var h = { 'Content-Type': 'application/json' }; if (ACC.nonce) h['X-WP-Nonce'] = ACC.nonce;
		return fetch(API + (API.indexOf('?') > -1 ? path.replace('?', '&') : path), { method: method || (body ? 'POST' : 'GET'), headers: h, credentials: 'include', body: body ? JSON.stringify(body) : undefined })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
				if (r.status === 403 && j.code === 'rest_cookie_invalid_nonce' && !retried) return refreshNonce().then(function () { return api(path, body, method, true); });
				if (!r.ok) { var e = new Error(j.message || r.status); e.status = r.status; e.code = j.code; throw e; } return j; }); });
	}
	function setUser(j) {
		ACC.user = j && j.user || null; if (j && j.nonce) ACC.nonce = j.nonce; ACC.data = (j && j.data) || { saved: [] };
		if (j && j.device) ls('al_dev', j.device);
		ls('al_user', ACC.user ? { name: ACC.user.name, nick: ACC.user.nick, avatar: ACC.user.avatar } : null);
		if (ACC.user && ACC.user.theme && ACC.user.theme !== themePref()) { ls('al_theme', ACC.user.theme); applyTheme(); }
		if (ACC.user && ACC.user.lang && ACC.user.lang !== lang) setLang(ACC.user.lang, true);
		avatars(); fire('account', ACC);
	}
	function avatars() { if (window.ALASH_SIDE) setTimeout(drawSide, 0); var u = ACC.user, img = u && u.avatar ? '<img src="' + esc(u.avatar) + '" alt="">' : ic('user'); var a = $('#al-dock-ava'), b = $('#al-bar-ava'), n = $('#al-acc-t'); if (a) a.innerHTML = img; if (b) b.innerHTML = img; if (n) { n.textContent = u ? (u.name || u.nick || t('account')) : t('login'); n.removeAttribute('data-i'); } var s = $('#al-acc-s'); if (s) s.textContent = u ? (u.email || (u.nick ? '@' + u.nick : '')) : ''; }
	function avaHTML(u, cam) { return '<span class="ava-wrap"><span class="ava">' + (u.avatar ? '<img src="' + esc(u.avatar) + '" alt="">' : esc((u.name || '?').charAt(0).toUpperCase())) + '</span>' + (cam ? '<span class="ava__cam">' + ic('camera') + '</span>' : '') + '</span>'; }
	function toggleSave(id) {
		if (!ACC.user) { toast(t('login_need')); go('#/kabinet'); return; }
		var s = ACC.data.saved || [], i = s.indexOf(id); if (i > -1) s.splice(i, 1); else s.unshift(id);
		ACC.data.saved = s.slice(0, 200); api('account/data', { saved: ACC.data.saved }).catch(function () {});
		toast(i > -1 ? '—' : t('saved')); render(true);
	}
	var THEMES = function () { return [['light', t('light')], ['dark', t('dark')], ['auto', t('auto')]]; }, LANGS = [['kz', 'Қазақша'], ['ru', 'Русский']];
	function labelOf(list, v) { var x = list.filter(function (y) { return y[0] === v; })[0]; return x ? x[1] : ''; }
	function settingsRows() { return '<div class="list list--sys">' + row('#/kabinet/settings', t('language'), '', { ic: 'globe', v: labelOf(LANGS, lang) }) + row('#/kabinet/settings', t('theme'), '', { ic: 'moon', v: labelOf(THEMES(), themePref()) }) + '</div>'; }
	function settingsPage() {
		var th = themePref();
		return '<div class="wrap wrap--narrow page c-acc">' + pageHead(t('settings'), '#/kabinet') +
			'<div class="set-sec"><p class="sub">' + esc(t('language')) + '</p>' + seg(LANGS, lang, 'data-lang').replace('class="seg"', 'class="seg seg--big"') + '</div>' +
			'<div class="set-sec"><p class="sub">' + esc(t('theme')) + '</p><div class="list themes">' + THEMES().map(function (x) { return '<button type="button" class="theme theme--' + x[0] + (x[0] === th ? ' is-on' : '') + '" data-theme-set="' + x[0] + '"><span class="theme__pv"><i></i><i></i><i></i><i></i></span><span>' + esc(x[1]) + '</span><span class="theme__r">' + ic('check') + '</span></button>'; }).join('') + '</div></div>' +
			'<div class="set-sec"><div class="list list--sys">' + row('#/kabinet', ACC.user ? ACC.user.name : t('account'), '', { ic: 'user' }) + row('#/about', t('about'), '', { ic: 'info' }) + '</div></div></div>';
	}
	function choicePage(title, list, cur, attr) { return '<div class="wrap wrap--narrow page c-acc">' + pageHead(title, '#/kabinet/settings') + '<div class="list" style="margin-top:16px">' + list.map(function (x) { return '<button type="button" class="row" ' + attr + '="' + x[0] + '"><span class="row__main"><span class="row__t">' + esc(x[1]) + '</span></span>' + (x[0] === cur ? '<span class="row__check">' + ic('check') + '</span>' : '') + '</button>'; }).join('') + '</div></div>'; }
	P.kabinet = function (p) {
		var sub = p[1], E = CFG.egov || {};
		if (sub === 'theme') return choicePage(t('theme'), THEMES(), themePref(), 'data-theme-set');
		if (sub === 'lang') return choicePage(t('language'), LANGS, lang, 'data-lang');
		if (sub === 'settings') return settingsPage();
		if (ACC.on === false) return '<div class="wrap wrap--narrow page c-acc"><h1 class="lt">' + esc(t('account')) + '</h1><p class="lead">' + esc(t('acc_off')) + '</p><p class="sub">' + esc(t('app')) + '</p>' + settingsRows() + foot() + '</div>';
		if (sub === 'forgot') return '<div class="wrap wrap--narrow page c-acc">' + pageHead(t('forgot_t'), '#/kabinet') + '<div class="callout vf-wrap" id="fg-box" style="margin-top:16px"><p class="lead" style="margin:0 0 14px">' + esc(t('forgot_p')) + '</p><form class="form" id="f-forgot" novalidate><div class="al-field"><span class="al-field__ic">' + ic('mail') + '</span><input name="who" type="email" inputmode="email" placeholder="' + esc(t('forgot_who')) + '" autocomplete="username" autocapitalize="off"></div><p class="err" hidden></p><button class="btn btn--block">' + esc(t('vf_send')) + '</button></form></div></div>';
		var u = ACC.user;
		if (!u) {
			return '<div class="wrap wrap--narrow page c-acc"><h1 class="lt">' + esc(t('account')) + '</h1><p class="lead">' + esc(t('acc_lead')) + '</p>' +
				(/(egov|auth)_error/.test(location.search) ? '<p class="note">' + ic('alert') + '<span>' + esc(/_error=banned/.test(location.search) ? (lang === 'ru' ? 'С этого устройства открыть новый аккаунт нельзя: прежний аккаунт заблокирован на месяц.' : 'Бұл құрылғыдан жаңа аккаунт ашуға болмайды: бұрынғы аккаунт бір айға бұғатталған.') : /auth_error/.test(location.search) ? t('au_err_g') : t('egov_err')) + '</span></p>' : '') +
				'<div class="callout" style="margin-top:16px">' + authButtons() + '</div><p class="sub">' + esc(t('app')) + '</p>' + settingsRows() + foot() + '</div>';
		}
		if (sub === 'name' || sub === 'nick') return editPage(sub, sub === 'name' ? t('name') : t('nick'), sub === 'name' ? u.name : u.nick);
		if (sub === 'password') return '<div class="wrap wrap--narrow page c-acc">' + pageHead(t('change_pw'), '#/kabinet') + '<form class="form callout" id="f-pw" style="margin-top:16px" novalidate><div class="al-field"><span class="al-field__ic">' + ic('key') + '</span><input name="current" type="password" placeholder="' + esc(t('cur_pw')) + '" autocomplete="current-password"></div><div class="al-field"><span class="al-field__ic">' + ic('lock') + '</span><input name="new" type="password" placeholder="' + esc(t('new_pw')) + '" autocomplete="new-password"></div><p class="err" hidden></p><button class="btn btn--block">' + esc(t('save_btn')) + '</button></form></div>';
		if (sub === 'saved') { var sv = (ACC.data.saved || []).map(function (id) { return byId[id]; }).filter(Boolean); return '<div class="wrap wrap--narrow page c-laws">' + pageHead(t('saved_laws'), '#/kabinet') + '<div class="list" style="margin-top:16px">' + (sv.length ? sv.map(function (l) { return lawRow(l, ''); }).join('') : '<p class="empty">' + esc(t('none')) + '</p>') + '</div></div>'; }
		var nChats = 0; try { nChats = (JSON.parse(localStorage.getItem('al_chats3') || '[]') || []).length; } catch (e) {}
		return '<div class="wrap wrap--narrow page c-acc"><div class="prof"><label style="cursor:pointer">' + avaHTML(u, true) + '<input type="file" accept="image/*" id="ava-file" hidden></label><b>' + esc(u.name) + '</b><span>' + (u.nick ? '@' + esc(u.nick) + ' · ' : '') + esc(u.egov ? (lang === 'ru' ? 'Подтверждено через eGov' : 'eGov арқылы расталған') + (u.email ? ' · ' + u.email : '') : (u.email || u.phone || '')) + '</span></div>' +
			'<p class="sub">' + esc(t('profile')) + '</p><div class="list list--sys">' + row('#/kabinet/name', t('name'), '', { ic: 'user', v: u.name }) + row('#/kabinet/nick', t('nick'), '', { ic: 'pen', v: u.nick ? '@' + u.nick : '' }) +
			(u.avatar ? '<button type="button" class="row has-ic" data-ava-rm><span class="row__ic" style="--c:#8E8E93">' + ic('trash') + '</span><span class="row__main"><span class="row__t">' + esc(t('remove_photo')) + '</span></span></button>' : '') + '</div>' +
			'<p class="sub">' + esc(t('app')) + '</p>' + settingsRows() +
			(u.email ? '<div class="list list--sys" style="margin-top:10px"><button type="button" class="row has-ic" data-news><span class="row__ic" style="--c:#C9973F">' + ic('mail') + '</span><span class="row__main"><span class="row__t">' + esc(t('news_mail')) + '</span><span class="row__s">' + esc(u.email) + '</span></span><span class="sw-mini' + (u.news !== false ? ' is-on' : '') + '"><i></i></span></button></div>' : '') +
			'<p class="sub">' + esc(t('mine')) + '</p><div class="list list--sys">' + (window.ALASH_COMMUNITY ? row('#/friends', lang === 'ru' ? 'Друзья' : 'Достар', '', { ic: 'team', v: String(SOC.fr || '') }) + row('#/dm', 'Чат', '', { ic: 'chat', v: SOC.unread ? String(SOC.unread) : '' }) : '') + row('#/kabinet/saved', t('saved_laws'), '', { ic: 'bookmark', v: String((ACC.data.saved || []).length) }) + (ACC.user.staff && CFG.admin ? row(CFG.admin, 'Админка', '', { ic: 'shield' }) : '') + (CFG.ai ? '<button type="button" class="row has-ic" data-ai="law"><span class="row__ic">' + ic('chat') + '</span><span class="row__main"><span class="row__t">' + esc(t('chats')) + '</span></span><span class="row__v">' + nChats + '</span><span class="row__chev">' + ic('chev') + '</span></button>' : '') + '</div>' +
	
			'<div class="list" style="margin-top:24px"><button type="button" class="row" data-logout><span class="row__main"><span class="row__t" style="color:var(--bad);text-align:center">' + esc(t('logout')) + '</span></span></button></div>' +
			'<p class="fine" style="text-align:center;margin-top:12px">' + esc(t('since')) + ' ' + esc(fmtDate(u.since)) + '</p>' + foot() + '</div>';
	};
	function editPage(key, label, val) { return '<div class="wrap wrap--narrow page c-acc">' + pageHead(label, '#/kabinet') + '<form class="form callout" id="f-edit" style="margin-top:16px" data-key="' + key + '" novalidate><div class="al-field"><span class="al-field__ic">' + ic(key === 'name' ? 'user' : 'pen') + '</span><input name="v" type="text" maxlength="' + (key === 'name' ? 60 : 40) + '" value="' + esc(val || '') + '" placeholder="' + esc(label) + '"></div><p class="err" hidden></p><button class="btn btn--block">' + esc(t('save_btn')) + '</button></form></div>'; }
	P.kabinet.after = function (p) {
		segThumb(main, true); bindPw(main);
		$$('input[type=text],input[type=email],input[type=password]', main).forEach(function (inp) { bindField(inp, { enter: 'OK', onEnter: function () { KB.hide(); } }); });
		main.onclick = function (e) {
			var b;
			if ((b = e.target.closest('[data-lang]'))) { setLang(b.getAttribute('data-lang')); if (ACC.user) api('account/profile', { lang: lang }).catch(function () {}); return; }
			if ((b = e.target.closest('[data-theme-set]'))) { var v = b.getAttribute('data-theme-set'); ls('al_theme', v); applyTheme(v); render(true); if (ACC.user) api('account/profile', { theme: v }).catch(function () {}); return; }
			if (e.target.closest('[data-logout]')) { var dv = ls('al_dev'); ls('al_dev', ''); if (navigator.credentials && navigator.credentials.preventSilentAccess) navigator.credentials.preventSilentAccess().catch(function () {}); api('account/logout', { device: dv || '' }).then(setUser).catch(function () { setUser(null); }).then(function () { render(true); }); return; }
			if (e.target.closest('[data-news]')) { var on = ACC.user.news === false; $('.sw-mini', main).classList.toggle('is-on', on); api('account/profile', { news: on }).then(function (j) { setUser(j); toast(t('done')); }).catch(function (x) { toast(x.message); render(true); }); return; }
			if (e.target.closest('[data-ava-rm]')) { api('account/profile', { removeAvatar: true }).then(function (j) { setUser(j); render(true); }); }
		};
		var f = $('#f-acc'), err = function (form, m) { var x = $('.err', form); x.textContent = m; x.hidden = !m; };
		if (f) f.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); var reg = accTab === 'reg', d = { email: f.email.value.trim(), password: f.password.value }; if (reg) { d.name = f.name.value.trim(); d.consent = f.consent.checked; } err(f, ''); api(reg ? 'account/register' : 'account/login', d).then(function (j) { authTab = 'login'; setUser(j); if (!j.user.theme) api('account/profile', { theme: themePref(), lang: lang }).catch(function () {}); render(true); }).catch(function (x) { err(f, x.status ? x.message : t('err_net')); }); });
		var ff = $('#f-forgot'); if (ff) ff.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); var fb = $('button', ff), who = ff.who.value.trim(); if (fb.disabled) return; if (who.length < 3) { err(ff, t('forgot_who')); return; } fb.disabled = true; err(ff, '');
			api('account/forgot', { who: who, lang: lang }).then(function (j) { fb.disabled = false; var box = $('#fg-box');
				if (j.queued) { box.innerHTML = '<div class="vf"><span class="vf__ic">' + ic('chat') + '</span><p class="vf__p">' + esc(t('vf_queued')) + '</p><a class="btn btn--block" href="#/kabinet">' + esc(t('account')) + '</a></div>'; return; }
				verifyIn(box, j, function (r) { setUser(r); go('#/kabinet'); render(true); }, function () { render(true); });
			}).catch(function (x) { fb.disabled = false; err(ff, x.status ? x.message : t('err_net')); }); });
		var fe = $('#f-edit'); if (fe) fe.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); var d = {}; d[fe.getAttribute('data-key')] = fe.v.value.trim(); api('account/profile', d).then(function (j) { setUser(j); toast(t('done')); go('#/kabinet'); }).catch(function (x) { err(fe, x.message); }); });
		var fp = $('#f-pw'); if (fp) fp.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); api('account/password', { current: fp.current.value, new: fp['new'].value }).then(function (j) { setUser(j); toast(t('done')); go('#/kabinet'); }).catch(function (x) { err(fp, x.message); }); });
		var af = $('#ava-file'); if (af) af.addEventListener('change', function () { var file = af.files && af.files[0]; if (!file) return; shrink(file, 256).then(function (data) { return api('account/avatar', { image: data }); }).then(function (j) { setUser(j); render(true); toast(t('done')); }).catch(function (x) { toast(x.message || t('err_net')); }); });
	};
	function shrink(file, size) {
		return new Promise(function (ok, no) {
			var img = new Image(), url = URL.createObjectURL(file);
			img.onload = function () { var c = document.createElement('canvas'), s = Math.min(img.width, img.height); c.width = c.height = size; c.getContext('2d').drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 0, 0, size, size); URL.revokeObjectURL(url); ok(c.toDataURL('image/jpeg', .86)); };
			img.onerror = no; img.src = url;
		});
	}

	/* ============================================================ вход и регистрация: eGov · Google · телефон · email (код) */
	function AU() { return CFG.auth || { egov: CFG.egov && CFG.egov.enabled ? CFG.egov.url : null, email: false, phone: false, google: null, password: ACC.on !== false }; }
	/* ============================================================ код подтверждения: 6 ячеек, «Отправить ещё раз», галочка */
	function verifyIn(box, j, onDone, onBack) {
		var reset = j.purpose === 'reset', left = 59, timer;
		box.innerHTML = '<form class="vf" novalidate><span class="vf__ic">' + ic(j.via === 'sms' ? 'mobile' : 'mail') + '</span><h3 class="vf__t">' + esc(t('vf_t')) + '</h3>' +
			'<p class="vf__p">' + esc(t(j.via === 'sms' ? 'vf_sms' : 'vf_sent')) + '</p><button type="button" class="vf__to" data-vf-back>' + esc(j.to) + '<small>' + esc(t('vf_change')) + '</small></button>' +
			'<label class="vf__code"><input name="code" data-num inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="6" aria-label="' + esc(t('vf_code6')) + '">' + '<i></i><i></i><i></i><em></em><i></i><i></i><i></i>' + '</label>' +
			(reset ? '<div class="al-field vf__pw"><span class="al-field__ic">' + ic('lock') + '</span><input name="password" type="password" placeholder="' + esc(t('vf_newpw')) + '" autocomplete="new-password"></div>' : '') +
			'<p class="err" hidden></p><button class="btn btn--block vf__go">' + esc(t(reset ? 'vf_reset_btn' : 'vf_btn')) + '</button>' +
			'<button type="button" class="vf__re" data-vf-re disabled></button>' + (j.via === 'email' ? '<p class="vf__hint">' + esc(t('vf_spam')) + '</p>' : '') + '</form>';
		var f = $('form', box), inp = f.code, cells = $$('.vf__code i', f), x = $('.err', f), re = $('[data-vf-re]', f), busy = false;
		/* код и новый пароль печатаются клавиатурой сайта (как во всех полях) */
		bindField(inp, { enter: 'OK', onEnter: function () { submit(); } }); if (f.password) bindField(f.password, { enter: 'OK', onEnter: function () { submit(); } });
		function focusIt(el) { if (KB && el._vf) { if (el._vf.hybrid) try { el.focus({ preventScroll: true }); } catch (e) {} KB.show(el._vf); } else try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); } }
		function paint() { var v = inp.value.replace(/\D/g, '').slice(0, 6); if (v !== inp.value) inp.value = v; cells.forEach(function (c, i) { c.textContent = v[i] || ''; c.className = (i === v.length || (i === 5 && v.length === 6)) && document.activeElement === inp ? 'on' : (v[i] ? 'full' : ''); }); f.classList.remove('is-bad'); }
		function tick() { clearInterval(timer); re.disabled = true; left = 59; var up = function () { re.textContent = left > 0 ? t('vf_re_in') + ' 0:' + (left < 10 ? '0' : '') + left : t('vf_re'); re.disabled = left > 0; left--; if (left < -1) clearInterval(timer); }; up(); timer = setInterval(up, 1000); }
		function bad(m) { x.textContent = m; x.hidden = false; f.classList.remove('is-bad'); void f.offsetWidth; f.classList.add('is-bad'); }
		inp.addEventListener('input', function () { paint(); x.hidden = true; if (inp.value.length === 6 && !reset) submit(); else if (inp.value.length === 6 && f.password && f.password.value.length >= 8) submit(); else if (inp.value.length === 6 && f.password) focusIt(f.password); });
		$('.vf__code', f).addEventListener('click', function () { focusIt(inp); });
		inp.addEventListener('focus', paint); inp.addEventListener('blur', paint);
		function submit() {
			if (busy) return; if (KB) KB.hide();
			if (inp.value.length !== 6) { bad(t('vf_code6')); focusIt(inp); return; }
			if (reset && f.password.value.length < 8) { bad(t('vf_newpw')); focusIt(f.password); return; }
			busy = true; $('.vf__go', f).disabled = true;
			api('account/verify', { token: j.verify, code: inp.value, password: reset ? f.password.value : undefined }).then(function (r) {
				clearInterval(timer); success(box, t(reset ? 'vf_ok_reset' : j.purpose === 'register' ? 'vf_ok_reg' : 'vf_ok_in'), function () { onDone(r); });
			}).catch(function (er) { busy = false; $('.vf__go', f).disabled = false; if (er.status === 410 || er.status === 429) { re.disabled = false; clearInterval(timer); re.textContent = t('vf_re'); } if (!/password|құпиясөз|пароль/i.test(er.message)) { inp.value = ''; paint(); focusIt(inp); } bad(er.status ? er.message : t('err_net')); });
		}
		f.addEventListener('submit', function (e) { e.preventDefault(); submit(); });
		re.addEventListener('click', function () { re.disabled = true; api('account/resend', { token: j.verify }).then(function () { toast(t('vf_re_ok')); tick(); inp.value = ''; paint(); focusIt(inp); }).catch(function (er) { re.disabled = false; bad(er.message); }); });
		$('[data-vf-back]', f).addEventListener('click', function () { clearInterval(timer); onBack && onBack(); });
		tick(); paint(); setTimeout(function () { try { inp.focus({ preventScroll: true }); } catch (e) { focusIt(inp); } }, 60);
	}
	/* галочка: круг рисуется, затем «птичка», затем человек уже внутри */
	function success(box, text, then) {
		if (KB) KB.hide(); try { document.activeElement && document.activeElement.blur(); } catch (e) {}
		var ov = document.createElement('div'); ov.className = 'vf-ok-ov';
		ov.innerHTML = '<div class="vf-ok"><svg viewBox="0 0 64 64" width="96" height="96" aria-hidden="true"><circle class="vf-ok__c" cx="32" cy="32" r="29"/><path class="vf-ok__k" d="M19 33.5l9 9 18-19"/></svg><b>' + esc(text) + '</b></div>';
		document.body.appendChild(ov); box.innerHTML = '';
		if (navigator.vibrate) try { navigator.vibrate(18); } catch (e) {}
		setTimeout(function () { ov.classList.add('is-out'); try { window.scrollTo(0, 0); } catch (e) {} then(); setTimeout(function () { ov.remove(); }, 320); }, 1350);
	}

	var authTab = 'login';
	function pwForm() {
		var reg = authTab === 'reg', fld = function (n, type, icn, ph, ac, extra) { return '<div class="al-field"><span class="al-field__ic">' + ic(icn) + '</span><input name="' + n + '" type="' + type + '" placeholder="' + esc(ph) + '" autocomplete="' + ac + '"' + (extra || '') + '></div>'; };
		return seg([['login', t('login')], ['reg', t('register')]], authTab, 'data-atab') + '<form class="form" id="au-pw" style="margin-top:12px" novalidate>' +
			fld('login', 'text', 'user', t('au_login_ph'), 'username', ' maxlength="60" autocapitalize="off"') + fld('password', 'password', 'key', reg ? t('pass_hint') : t('password'), reg ? 'new-password' : 'current-password') +
			(reg ? fld('name', 'text', 'user', t('au_name'), 'name', ' maxlength="60" required') + fld('email', 'email', 'mail', 'Email', 'email', ' required') + fld('phone', 'tel', 'mobile', t('au_phone_opt'), 'tel') + '<label class="check"><input type="checkbox" name="consent"><span>' + esc(t('consent')) + '</span></label>' : '') +
			'<p class="err" hidden></p><button class="btn btn--block">' + esc(reg ? t('register') : t('login')) + '</button>' + (reg ? '' : '<a class="au-forgot" href="#/kabinet/forgot">' + esc(t('forgot')) + '</a>') + '</form>';
	}
	/* Сохранённые пароли браузера (Chrome, Android, Edge): после входа — «Сохранить пароль?», в следующий раз — «Войти как …» */
	var credAsked = false;
	function credSave(id, pw, name) { try { if (window.PasswordCredential && navigator.credentials) navigator.credentials.store(new PasswordCredential({ id: id, password: pw, name: name || id })).catch(function () {}); } catch (e) {} }
	function credOffer(f) {
		if (credAsked || ACC.user || !window.PasswordCredential || !navigator.credentials) return; credAsked = true;
		navigator.credentials.get({ password: true, mediation: 'optional' }).then(function (c) {
			if (!c || !c.password || ACC.user || !document.body.contains(f)) return;
			f.login.value = c.id; f.password.value = c.password; f.dispatchEvent(new Event('submit', { cancelable: true }));
		}).catch(function () {});
	}
	function bindPw(root) {
		var f = $('#au-pw', root); if (!f) return;
		segThumb(root, true);
		$$('input:not([type=checkbox])', f).forEach(function (inp) { bindField(inp, { native: inp.name === 'login' || inp.name === 'password', enter: 'OK', onEnter: function () { KB.hide(); } }); });
		if (authTab === 'login') credOffer(f);
		f.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); var reg = authTab === 'reg', d = { login: f.login.value.trim(), password: f.password.value }, x = $('.err', f); if (reg) { d.name = f.name.value.trim(); d.email = f.email.value.trim(); d.phone = f.phone.value.trim(); d.consent = f.consent.checked; if (d.name.length < 3 || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(d.email)) { x.textContent = t('au_need'); x.hidden = false; return; } } x.hidden = true;
			d.lang = lang; var fb = $('button.btn', f); fb.disabled = true;
			var done = function (j) { authTab = 'login'; setUser(j); credSave(d.login, d.password, j.user && j.user.name); if (!j.user.theme) api('account/profile', { theme: themePref(), lang: lang }).catch(function () {}); closeAuth(); toast(t('welcome')); render(true); };
			api(reg ? 'account/register' : 'account/login', d).then(function (j) { fb.disabled = false; if (!j.verify) return done(j); var box = document.createElement('div'); box.className = 'vf-wrap'; f.parentNode.replaceChild(box, f); var sg = box.previousElementSibling; if (sg && sg.classList.contains('seg')) sg.hidden = true; verifyIn(box, j, done, function () { if (sg) sg.hidden = false; box.outerHTML = pwForm().replace(/^[\s\S]*?(<form)/, '$1'); bindPw(sg ? sg.parentNode : document); }); }).catch(function (er) { fb.disabled = false; x.textContent = er.status ? er.message : t('err_net'); x.hidden = false; }); });
	}
	function authButtons() {
		var m = AU(), h = '';
		/* второй способ входа — eGov: открывается eGov, человек входит, сайт открывается снова уже с именем (ИИН не показываем) */
		if (m.egov) h += '<a class="abtn abtn--egov" href="' + esc(m.egov) + '">' + ic('egov') + '<span>' + esc(t('au_egov')) + '</span></a>'; // кнопка только когда eGov подключён
		if (m.google) h += '<a class="abtn abtn--google" href="' + esc(m.google) + '">' + ic('google') + '<span>' + esc(t('au_google')) + '</span></a>';
		if (m.phone) h += '<button type="button" class="abtn" data-auth-go="phone">' + ic('mobile') + '<span>' + esc(t('au_phone')) + '</span></button>';
		if (m.email) h += '<button type="button" class="abtn" data-auth-go="email">' + ic('mail') + '<span>' + esc(t('au_email')) + '</span></button>';
		if (ACC.on === false) return '<p class="fine" style="text-align:center">' + esc(t('acc_off')) + '</p>';
		return (m.password ? pwForm() : '') + (h ? (m.password ? '<p class="or">' + esc(t('or_other')) + '</p>' : '') + '<div class="abtns">' + h + '</div>' : '') || '<p class="fine" style="text-align:center">' + esc(t('au_off')) + '</p>';
	}
	var sheet = $('#al-auth'), sheetBody = $('#al-auth-body'), AS = { step: 'main', kind: '', id: '', exists: true };
	function openAuth(first) {
		if (ACC.user) { go('#/kabinet'); return; }
		AS = { step: 'main', first: !!first }; drawAuth();
		sheet.classList.remove('is-out'); sheet.hidden = false; document.body.classList.add('al-menu-open');
	}
	function closeAuth() { if (sheet.hidden) return; if (KB) KB.hide(); ls('al_welcome_done', 1); sheet.classList.add('is-out'); document.body.classList.remove('al-menu-open'); setTimeout(function () { sheet.hidden = true; sheet.classList.remove('is-out'); }, 250); }
	function drawAuth() {
		var h;
		if (AS.step === 'main') {
			h = '<div class="auth__head"><span class="al-spark"><span data-icon="alash"></span></span><h2>' + esc(AS.first ? t('au_t') : t('au_in')) + '</h2><p>' + esc(t('au_p')) + '</p></div>' +
				(AS.first ? '<div class="tour">' + t('tour').map(function (x) { return '<div class="feat"><span class="row__ic row__ic--soft">' + ic(x[0]) + '</span><div><b>' + esc(x[1]) + '</b><p>' + esc(x[2]) + '</p></div></div>'; }).join('') + '</div>' : '') +
				(AS.first ? '<button type="button" class="btn btn--block" data-auth-go="main2">' + esc(t('au_in')) + '</button>' : authButtons()) + '<p class="auth__note">' + esc(t('au_note')) + '</p><button type="button" class="auth__skip" data-auth-x>' + esc(t('au_skip')) + '</button>';
		} else if (AS.step === 'id') {
			var ph = AS.kind === 'phone';
			h = '<div class="phead"><button type="button" class="al-ib" data-auth-go="main">' + ic('back') + '</button><h2 style="font-size:20px;font-weight:750">' + esc(ph ? t('au_phone') : t('au_email')) + '</h2></div>' +
				'<form class="form" id="au-f" style="margin-top:14px" novalidate><div class="al-field"><span class="al-field__ic">' + ic(ph ? 'mobile' : 'mail') + '</span><input name="id" type="' + (ph ? 'tel' : 'email') + '" inputmode="' + (ph ? 'tel' : 'email') + '" autocomplete="' + (ph ? 'tel' : 'email') + '" placeholder="' + esc(ph ? t('au_phone_ph') : 'name@mail.kz') + '" value="' + esc(AS.id || (ph ? '+7 ' : '')) + '"></div><p class="err" hidden></p><button class="btn btn--block">' + esc(t('au_send')) + '</button></form>';
		} else {
			h = '<div class="phead"><button type="button" class="al-ib" data-auth-go="id">' + ic('back') + '</button><h2 style="font-size:20px;font-weight:750">' + esc(t('au_code_t')) + '</h2></div><p class="fine" style="margin:6px 0 14px">' + esc(AS.tg ? t('au_tg_p') : (AS.via === 'tg' ? t('au_tg_sent') : t('au_code_p')) + AS.id) + '</p>' +
				(AS.tg ? '<a class="btn btn--block au-tg" href="' + esc(AS.tg) + '" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M21.4 4.3 2.9 11.5c-1.3.5-1.2 1.3-.2 1.6l4.7 1.5 1.8 5.6c.2.6.4.8.9.8.4 0 .6-.2.9-.5l2.3-2.2 4.8 3.5c.9.5 1.5.2 1.7-.8l3.1-14.7c.3-1.3-.5-1.9-1.4-1.5zM8.9 14.2l9.1-5.7c.4-.3.8-.1.5.2l-7.6 6.9-.3 3.2-1.7-4.6z"/></svg><span>' + esc(t('au_tg_open')) + '</span></a>' : '') +
				'<form class="form" id="au-c" novalidate><div class="al-field"><span class="al-field__ic">' + ic('key') + '</span><input name="code" data-num inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="••••••"></div>' + (AS.exists ? '' : '<div class="al-field"><span class="al-field__ic">' + ic('user') + '</span><input name="name" type="text" autocomplete="name" maxlength="60" placeholder="' + esc(t('au_name')) + '"></div>') +
				'<p class="err" hidden></p><button class="btn btn--block">' + esc(t('au_ok')) + '</button><button type="button" class="auth__skip" data-auth-resend>' + esc(t('au_resend')) + '</button></form>';
		}
		sheetBody.innerHTML = h; ALI.fill(sheetBody); bindPw(sheetBody);
		$$('input', sheetBody).forEach(function (inp) { bindField(inp, { enter: 'OK', onEnter: function () { KB.hide(); var fm = inp.closest('form'); if (fm) fm.dispatchEvent(new Event('submit', { cancelable: true })); } }); });
		var f = $('#au-f', sheetBody), c = $('#au-c', sheetBody), err = function (form, m) { var x = $('.err', form); x.textContent = m; x.hidden = !m; };
		function sendCode(form) { AS.id = (form ? form.id.value : AS.id).trim(); var body = {}; body[AS.kind] = AS.id; if (form) err(form, ''); return api('auth/' + AS.kind + '/start', body).then(function (j) { AS.exists = AS.kind === 'email' ? !!j.exists : true; AS.via = j.via || ''; AS.tg = j.tg || ''; AS.step = 'code'; drawAuth(); setTimeout(function () { var ci = $('#au-c [name=code]', sheetBody); if (ci) { if (ci._vf) KB.show(ci._vf); else ci.focus(); } }, 120); }).catch(function (x) { if (form) err(form, x.message || t('err_net')); else toast(x.message || t('err_net')); }); }
		if (f) { setTimeout(function () { if (f.id._vf) KB.show(f.id._vf); else f.id.focus(); }, 120); f.addEventListener('submit', function (e) { e.preventDefault(); sendCode(f); }); }
		if (c) {
			c.addEventListener('submit', function (e) { e.preventDefault(); if (KB) KB.hide(); var body = { code: c.code.value.trim(), name: c.name ? c.name.value.trim() : '' }; body[AS.kind] = AS.id; err(c, ''); api('auth/' + AS.kind + '/verify', body).then(function (j) { setUser(j); if (!j.user.theme) api('account/profile', { theme: themePref(), lang: lang }).catch(function () {}); closeAuth(); toast(t('welcome')); render(true); }).catch(function (x) { err(c, x.message || t('err_net')); }); });
			c.code.addEventListener('input', function () { if (/^\d{6}$/.test(c.code.value.trim()) && !c.name) c.requestSubmit ? c.requestSubmit() : c.dispatchEvent(new Event('submit', { cancelable: true })); });
			$('[data-auth-resend]', c).addEventListener('click', function () { sendCode(null); });
		}
	}
	document.addEventListener('click', function (e) {
		var at = e.target.closest('[data-atab]'); if (at) { authTab = at.getAttribute('data-atab'); if (!sheet.hidden) drawAuth(); else render(true); return; }
		var g = e.target.closest('[data-auth-go]');
		if (g) { var k = g.getAttribute('data-auth-go'); if (k === 'email' || k === 'phone') { if (sheet.hidden) openAuth(); AS.kind = k; AS.id = ''; AS.step = 'id'; } else if (k === 'main2') { AS.first = false; AS.step = 'main'; } else AS.step = k; drawAuth(); return; }
		if (e.target.closest('[data-auth-x]')) { closeAuth(); return; }
		if (e.target.closest('[data-auth-open]')) { e.preventDefault(); openAuth(); }
	});
	sheet.addEventListener('click', function (e) { if (e.target === sheet) closeAuth(); });
	$('#al-acc').addEventListener('click', function (e) { if (!ACC.user && ACC.on !== false) { e.preventDefault(); openAuth(); } });

	/* ============================================================ меню (бургер, телефон) */
	function menuHTML() {
		var gr = (DB.groups || []).map(function (g) { return row('#/zan/g/' + g.id, L(g), '', { ic: g.icon, soft: true }); }).join('');
		var ty = [['constitution', 'columns'], ['code', 'book'], ['constitutional_law', 'flag'], ['law', 'doc']].map(function (x) { return row('#/zan/t/' + x[0], t('t_' + x[0]), '', { ic: x[1], soft: true }); }).join('');
		function tree(id, icn, title, kids, c) { return '<div class="tree" data-tree="' + id + '"><button type="button" class="row has-ic" data-tree-t><span class="row__ic" style="--c:' + c + '">' + ic(icn) + '</span><span class="row__main"><span class="row__t">' + esc(title) + '</span></span><span class="row__chev">' + ic('chev') + '</span></button><div class="tree__kids"><div>' + kids + '</div></div></div>'; }
		function r2(href, title, icn, c) { return row(href, title, '', { ic: icn }).replace('class="row__ic"', 'class="row__ic" style="--c:' + c + '"'); }
		return '<div class="al-lang al-lang--menu" role="group"><button type="button" data-setlang="kz">Қазақша</button><button type="button" data-setlang="ru">Русский</button><i class="al-lang__thumb"></i></div><div class="list list--sys">' + r2('#/', t('home'), 'house', '#8E8E93') + r2('#/zan', t('laws'), 'book', '#1D5BD8') + tree('types', 'doc', t('types'), ty, '#0A84FF') + tree('groups', 'scale', t('groups'), gr, '#0A2A66') + r2('#/blog', t('blog'), 'news', '#E8890C') + r2('#/cyber', t('cyber'), 'shieldlock', '#6E4BD8') + r2('#/help', t('help'), 'help', '#0E9F6E') + r2('#/about', t('about'), 'info', '#0A2A66') + '</div>' +
			'<div class="list list--sys" style="margin-top:20px">' + r2('#/kabinet', ACC.user ? ACC.user.name : t('account'), 'user', '#5856D6') + (ACC.user && SOC.fr ? r2('#/friends', lang === 'ru' ? 'Друзья' : 'Достар', 'team', '#0E9F6E') + r2('#/dm', 'Чат', 'chat', '#C9973F').replace('<span class="row__chev">', socBadge() + '<span class="row__chev">') : '') + r2('#/kabinet/settings', t('settings'), 'gear', '#8E8E93') + (ACC.user && ACC.user.staff && CFG.admin ? r2(CFG.admin, 'Админка', 'shield', '#14213A') : '') + '</div>';
	}
	var menu = $('#al-menu');
	function openMenu() { $('#al-menu-body').innerHTML = menuHTML(); ALI.fill(menu); menu.classList.remove('is-out'); menu.hidden = false; document.body.classList.add('al-menu-open', 'al-burger-open'); requestAnimationFrame(langThumb); }
	function closeMenu() { if (menu.hidden) return; menu.classList.add('is-out'); document.body.classList.remove('al-menu-open', 'al-burger-open'); setTimeout(function () { menu.hidden = true; menu.classList.remove('is-out'); }, 250); }
	$('[data-menu]').addEventListener('click', openMenu);
	$('[data-menu-x]').addEventListener('click', closeMenu);
	menu.addEventListener('click', function (e) {
		if (e.target === menu) { closeMenu(); return; }
		var tr = e.target.closest('[data-tree-t]'); if (tr) { tr.parentNode.classList.toggle('is-open'); return; }
		if (e.target.closest('a')) closeMenu();
	});

	/* ============================================================ поиск поверх страницы */
	var sov = $('#al-search-ov'), sq = $('#al-sq');
	/* ПК: «/» — открыть поиск */
	document.addEventListener('keydown', function (e) { if (e.key === '/' && !e.ctrlKey && !e.metaKey && !/^(INPUT|TEXTAREA)$/.test((e.target.tagName || '')) && !e.target.isContentEditable && sov.hidden && !/^#\/ai/.test(location.hash)) { e.preventDefault(); openSearch(); } });
	function openSearch() { sov.hidden = false; ALI.fill(sov); if (sq._vf) KB.show(sq._vf); else setTimeout(function () { sq.focus(); }, 60); runSearch(); }
	function closeSearch() { sov.hidden = true; if (KB) KB.hide(); }
	function remember(v) { if (!v) return; var r = (ls('al_recent') || []).filter(function (x) { return x !== v; }); r.unshift(v); ls('al_recent', r.slice(0, 6)); }
	function chipsHTML(list) { return '<div class="chips" style="flex-wrap:wrap;margin:0;padding:0 4px">' + list.map(function (x) { return '<button type="button" class="chip" data-sq="' + esc(x) + '">' + esc(x) + '</button>'; }).join('') + '</div>'; }
	function resHTML(q) { var r = search(q, {}); return (r.arts.length ? '<p class="sub">' + esc(t('arts_found')) + '</p><div class="list">' + r.arts.slice(0, 6).map(function (x) { return artRow(x.law, x.a, q); }).join('') + '</div>' : '') + (r.laws.length ? '<p class="sub">' + esc(t('acts_found')) + '</p><div class="list">' + r.laws.slice(0, 8).map(function (l) { return lawRow(l, q); }).join('') + '</div>' : '') || '<p class="empty">' + esc(t('empty')) + '</p>'; }
	function runSearch() {
		var q = sq.value.trim(), box = $('#al-sres');
		if (!q) { var rec = ls('al_recent') || []; box.innerHTML = (rec.length ? '<p class="sub">' + esc(t('recent')) + '</p>' + chipsHTML(rec) : '') + '<p class="sub">' + esc(t('popular')) + '</p>' + chipsHTML(POP[lang]); return; }
		box.innerHTML = resHTML(q);
		ALI.fill(box);
	}
	$('#al-sres').addEventListener('click', function (e) { var c = e.target.closest('[data-sq]'); if (c) { setField(sq, c.getAttribute('data-sq')); runSearch(); } if (e.target.closest('a')) remember(sq.value.trim()); });
	$$('[data-search]').forEach(function (b) { b.addEventListener('click', openSearch); });
	$('[data-search-x]').addEventListener('click', closeSearch);
	sov.addEventListener('click', function (e) { if (e.target === sov) closeSearch(); if (e.target.closest('a')) closeSearch(); });
	var sT = 0; sq.addEventListener('input', function () { clearTimeout(sT); sT = setTimeout(runSearch, 120); });
	$('#al-sform').addEventListener('submit', function (e) { e.preventDefault(); var v = sq.value.trim(); remember(v); closeSearch(); go('#/zan' + (v ? '?q=' + encodeURIComponent(v) : '')); });

	/* ============================================================ клавиатура ALASH (телефон) */
	var KB = null;
	/* клавиатура телефона: высота над полем (--kb-h) и скрытие нижнего меню, пока человек печатает */
	if (!(window.ALKB && ALKB.touch) && window.visualViewport && matchMedia('(pointer: coarse)').matches) (function () {
		var vv = window.visualViewport, de = document.documentElement, t = 0;
		function typing() { var a = document.activeElement; return !!a && (a.tagName === 'TEXTAREA' || a.isContentEditable || (a.tagName === 'INPUT' && !/^(checkbox|radio|button|submit|file|range|color)$/.test(a.type))); }
		function upd() { var on = typing(), h = on ? Math.max(0, Math.round(innerHeight - vv.height - vv.offsetTop)) : 0; if (h < 60) h = 0; de.style.setProperty('--kb-h', h + 'px'); document.body.classList.toggle('al-kb-open', on); }
		vv.addEventListener('resize', upd); vv.addEventListener('scroll', upd);
		document.addEventListener('focusin', upd); document.addEventListener('focusout', function () { clearTimeout(t); t = setTimeout(upd, 120); });
	})();
	if (window.ALKB && ALKB.touch) KB = ALKB.Keyboard({ order: lang === 'ru' ? ['ru', 'kz', 'en'] : ['kz', 'ru', 'en'], context: function () { return ''; } });
	function bindField(inp, o) {
		o = o || {}; if (inp._vf || inp._bound) return inp; inp._bound = true; var box = inp.closest('.al-field') || inp.parentNode;
		/* логин и пароль — настоящие поля: телефон сам предлагает сохранённый пароль, «Вставить», Face ID / отпечаток */
		if (KB && o.native) { inp.setAttribute('data-native', ''); inp.addEventListener('focus', function () { KB.hide(); }); box.addEventListener('click', function (e) { if (!e.target.closest('button,a')) inp.focus(); }); return inp; }
		if (KB) { inp._vf = KB.bind(ALKB.VField(inp, o)); box.addEventListener('click', function (e) { if (!e.target.closest('button')) KB.show(inp._vf); }); }
		else box.addEventListener('click', function (e) { if (!e.target.closest('button,a')) inp.focus(); });
		return inp;
	}
	function setField(el, v) { if (el._vf) el._vf.value = v; else { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); } }
	bindField(sq, { onEnter: function () { $('#al-sform').dispatchEvent(new Event('submit', { cancelable: true })); } });

	/* ============================================================ ПК: боковое меню — все страницы и подстраницы */
	var sideOpen = ls('al_side_open') || { zan: true };
	/* «Достар / Друзья»: появляется в меню, когда есть хотя бы один друг (взаимная подписка). Данные даёт плагин ленты */
	var SOC = (function () { try { return JSON.parse(localStorage.getItem('al_soc') || 'null') || { fr: 0, unread: 0 }; } catch (e) { return { fr: 0, unread: 0 }; } })();
	function socBadge() { return SOC.unread ? '<em class="sd-badge">' + (SOC.unread > 99 ? '99+' : SOC.unread) + '</em>' : ''; }
	function setSocial(o) {
		var n = { fr: +o.fr || 0, unread: +o.unread || 0 }; if (n.fr === SOC.fr && n.unread === SOC.unread) return; SOC = n;
		try { localStorage.setItem('al_soc', JSON.stringify(SOC)); } catch (e) {}
		drawSide(); if (!menu.hidden) { $('#al-menu-body').innerHTML = menuHTML(); ALI.fill(menu); langThumb(); }
	}
	function sideHTML(navKey) {
		var ru = lang === 'ru', p = parse().path, hash = location.hash || '#/';
		var a = function (href, icn, title, key, extra) { var on = key ? key === navKey : hash === href; return '<a href="' + href + '" class="sd' + (on ? ' is-on' : '') + '"' + (extra || '') + '>' + ic(icn) + '<span>' + esc(title) + '</span></a>'; };
		var sub = function (href, title) { return '<a href="' + href + '" class="sd-sub' + (hash === href ? ' is-on' : '') + '">' + esc(title) + '</a>'; };
		var tree = function (id, href, icn, title, key, kids) { var open = sideOpen[id] || key === navKey; return '<div class="sd-tree' + (open ? ' is-open' : '') + '" data-sd="' + id + '"><div class="sd-row">' + a(href, icn, title, key) + '<button type="button" class="sd-tog" data-sd-tog aria-label="+">' + ic('chev', { anim: false }) + '</button></div><div class="sd-kids"><div>' + kids + '</div></div></div>'; };
		var types = [['constitution'], ['code'], ['constitutional_law'], ['law']].map(function (x) { return sub('#/zan/t/' + x[0], t('t_' + x[0])); }).join('');
		var groups = (DB.groups || []).map(function (g) { return sub('#/zan/g/' + g.id, L(g)); }).join('');
		var u = ACC.user;
		return '<div class="sd-sec">' + a('#/', 'house', t('home'), 'home') +
			tree('zan', '#/zan', 'book', t('laws'), 'zan', '<p class="sd-cap">' + esc(t('types')) + '</p>' + types + '<p class="sd-cap">' + esc(t('groups')) + '</p>' + groups) +
			a('#/blog', 'news', ru ? 'Блог и новости' : 'Блог және жаңалықтар', 'blog') + a('#/cyber', 'shieldlock', t('cyber'), 'cyber') + a('#/help', 'help', t('help'), 'help') + a('#/about', 'info', t('about'), 'about') + '</div>' +
			(CFG.ai ? '<div class="sd-sec"><p class="sd-h">Alash.ai</p><a href="#/ai" class="sd" data-ai="law"><span class="sd-ai al-spark"><span data-icon="alash"></span></span><span>' + esc(ru ? 'Юридический помощник' : 'Заң көмекшісі') + '</span></a><a href="#/ai/cyber" class="sd" data-ai="cyber">' + ic('shieldlock') + '<span>' + esc(ru ? 'Кибер‑помощник' : 'Кибер көмекші') + '</span></a></div>' : '') +
			'<div class="sd-sec"><p class="sd-h">' + esc(ru ? 'Личное' : 'Жеке') + '</p>' + a('#/kabinet', 'user', u ? (u.name || t('account')) : t('login'), 'kabinet') + (u && SOC.fr ? a('#/friends', 'team', ru ? 'Друзья' : 'Достар', 'friends') + a('#/dm', 'chat', ru ? 'Чат' : 'Чат', 'dm').replace('</span></a>', '</span>' + socBadge() + '</a>') : '') + a('#/kabinet/settings', 'gear', t('settings'), 'settings') + (u && u.staff && CFG.admin ? '<a href="' + esc(CFG.admin) + '" class="sd sd--adm">' + ic('shield') + '<span>' + 'Админка' + '</span></a>' : '') + '</div>' +
			'<div class="sd-foot">' + (CFG.ai ? '<button type="button" class="sd-cta" data-ai="law">' + ic('sparkle') + esc(ru ? 'Спросить Alash.ai' : 'Alash.ai-дан сұрау') + '</button>' : '') + '<p>© 2024–' + new Date().getFullYear() + ' ALASHLAW</p></div>';
	}
	var side = $('#al-rail'), sideKey = 'home'; window.ALASH_SIDE = 1;
	function drawSide(k) { if (k) sideKey = k; if (!side || !matchMedia('(min-width:1024px)').matches) return; side.innerHTML = sideHTML(sideKey); ALI.fill(side); }
	if (side) side.addEventListener('click', function (e) {
		var tg = e.target.closest('[data-sd-tog]'); if (!tg) return; e.preventDefault();
		var tr = tg.closest('[data-sd]'), id = tr.getAttribute('data-sd'), open = !tr.classList.contains('is-open');
		tr.classList.toggle('is-open', open); sideOpen[id] = open; ls('al_side_open', sideOpen);
	});
	matchMedia('(min-width:1024px)').addEventListener && matchMedia('(min-width:1024px)').addEventListener('change', function () { drawSide(); });
	/* «Спросить Alash.ai» с готовым вопросом */
	document.addEventListener('click', function (e) { var b = e.target.closest('[data-ai-q]'); if (!b || !CFG.ai) return; e.preventDefault(); e.stopPropagation(); openAI(b.getAttribute('data-ai-q'), b.getAttribute('data-q')); }, true);

	/* ============================================================ маршрутизация, хлебные крошки, переходы */
	var routes = {}, hooks = {}, silent = false, cur = { key: '' };
	function on(n, f) { (hooks[n] = hooks[n] || []).push(f); }
	function fire(n, d) { (hooks[n] || []).forEach(function (f) { try { f(d); } catch (e) { if (window.console) console.error(e); } }); }
	function parse() { var h = location.hash.replace(/^#/, '') || '/', qi = h.indexOf('?'), qstr = qi > -1 ? h.slice(qi + 1) : '', path = (qi > -1 ? h.slice(0, qi) : h).split('/').filter(Boolean).map(decodeURIComponent), q = {}; qstr.split('&').forEach(function (x) { var kv = x.split('='); if (kv[0]) q[kv[0]] = decodeURIComponent((kv[1] || '').replace(/\+/g, ' ')); }); return { path: path, q: q }; }
	function go(h) { location.hash = h; }
	function pick(p) {
		if (!p[0]) return ['home', [[t('home')]]];
		if (p[0] === 'zan') {
			if (!p[1]) return ['zan', [[t('home'), '#/'], [t('laws')]]];
			if (p[1] === 'g') return ['group', [[t('home'), '#/'], [t('laws'), '#/zan'], [L(grById[p[2]]) || '']]];
			if (p[1] === 'b') return ['branch', [[t('home'), '#/'], [t('laws'), '#/zan'], [L(brById[p[2]]) || '']]];
			if (p[1] === 't') return ['types', [[t('home'), '#/'], [t('laws'), '#/zan'], [t('t_' + p[2])]]];
			var law = byId[p[1]], g = law && groupOf(law), c = [[t('home'), '#/'], [t('laws'), '#/zan']];
			if (g) c.push([L(g), '#/zan/g/' + g.id]);
			c.push(p[2] ? [law ? shortTitle(L(law)) : '', '#/zan/' + p[1]] : [law ? shortTitle(L(law)) : '']);
			if (p[2]) c.push([artLabel(p[2])]);
			return ['law', c];
		}
		if (p[0] === 'blog') return p[1] ? ['post', [[t('home'), '#/'], [t('blog'), '#/blog'], ['…']]] : ['blog', [[t('home'), '#/'], [t('blog')]]];
		if (P[p[0]] && P[p[0]].crumbs) return [p[0], P[p[0]].crumbs(p)];
		if (P[p[0]]) { var c2 = [[t('home'), '#/'], [t(p[0] === 'kabinet' ? 'account' : p[0]), p[1] ? '#/' + p[0] : null]]; if (p[1]) c2.push([{ name: t('name'), nick: t('nick'), password: t('change_pw'), saved: t('saved_laws'), forgot: t('forgot_t'), theme: t('theme'), lang: t('language'), settings: t('settings') }[p[1]] || p[1]]); return [p[0], c2]; }
		return ['home', [[t('home')]]];
	}
	function shortTitle(s) { return s.replace(/^«(.+)»\s.*$/, '$1').replace(/ Қазақстан Республикасының| Республики Казахстан/g, '').slice(0, 48); }
	function setCrumbs(c) {
		var el = $('#al-crumbs');
		if (c.length < 2) { el.hidden = true; return; }
		el.hidden = false;
		el.innerHTML = c.map(function (x, i) { return (i ? ic('chev') : '') + (x[1] && i < c.length - 1 ? '<a href="' + x[1] + '">' + esc(x[0]) + '</a>' : '<span>' + esc(x[0]) + '</span>'); }).join('');
		requestAnimationFrame(function () { el.scrollLeft = el.scrollWidth; });
	}
	function render(keepScroll) {
		var r = parse(), p = r.path;
		if (p[0] && routes[p[0]]) { if (!main.firstChild) { main.innerHTML = P.home(); ALI.fill(main); P.home.after(); setCrumbs([[t('home')]]); cur.key = 'home'; } routes[p[0]](p, r.q); return; }
		fire('leave-overlay'); navAt = Date.now();
		var pr = pick(p), key = pr[0], fn = P[key] || P.home, html = fn(p, r.q);
		var swap = function () {
			main.innerHTML = html; ALI.fill(main); if (fn.after) fn.after(p, r.q);
			setCrumbs(pr[1]);
			if (!keepScroll) window.scrollTo(0, 0);
			var navKey = P[key] && P[key].nav ? P[key].nav : /^(law|branch|types|group)$/.test(key) ? 'zan' : key === 'post' ? 'blog' : key === 'kabinet' && p[1] === 'settings' ? 'settings' : key;
			$$('[data-tab]', $('#al-dock')).forEach(function (a) { a.classList.toggle('is-on', a.getAttribute('data-tab') === navKey); });
			drawSide(navKey);
			var ft = $('.foot', main); if (ft && ft.parentNode !== main) main.appendChild(ft); /* подвал — на всю ширину, вне карточки страницы */
			$$('[data-tab]', $('#al-dock')).forEach(function (a) { if (key === 'kabinet' && a.getAttribute('data-tab') === 'kabinet') a.classList.add('is-on'); });
			document.title = (key === 'home' ? 'ALASH LAW — ' + t('hero_t') : (pr[1][pr[1].length - 1][0] + ' — ALASH LAW'));
			if (!window.CFG_NO_AI && !CFG.ai) $$('[data-ai-only]', main).forEach(function (x) { x.remove(); });
		};
		if (KB) KB.hide();
		swap(); /* без View Transitions: снимок страницы на iPhone «съедал» низ под стеклянным меню */
		cur.key = key + (p[1] || '');
	}
	window.addEventListener('hashchange', function () { if (!sov.hidden) closeSearch(); closeMenu(); closeAuth(); render(); });

	/* ============================================================ ИИ: кнопка в центре меню */
	function openAI(mode, q) { if (!CFG.ai) return; ALASH._pendingAsk = q || null; go(mode === 'cyber' ? '#/ai/cyber' : '#/ai'); }
	document.addEventListener('click', function (e) { var b = e.target.closest('[data-ai]'); if (b) { e.preventDefault(); closeMenu(); closeAuth(); openAI(b.getAttribute('data-ai')); } });
	if (!CFG.ai) document.body.classList.add('al-no-ai');
	var TOUR = {
		kz: [['search', 'Іздеу', 'Заңды, бапты немесе кез келген сөзді осы жерден іздеңіз.'], ['zan', 'Заңдар', 'Конституция, кодекстер және заңдар — толық мәтінімен, әр бап бөлек бетте.'], ['ai', 'Alash.ai', 'Жағдайыңызды жазыңыз — Alash.ai қай заң қолданылатынын және не істеу керегін айтады.'], ['blog', 'Блог', 'Жаңалықтар және заң өзгерістері туралы мақалалар.'], ['acc', 'Аккаунт', 'Тіркеліңіз: заңдарды сақтаңыз, Alash.ai-мен сұхбаттар барлық құрылғыда қалады.'], ['menu', 'Мәзір және тіл', 'Барлық бөлімдер, қазақша / орысша ауыстыру және баптаулар.']],
		ru: [['search', 'Поиск', 'Ищите закон, статью или любое слово прямо здесь.'], ['zan', 'Законы', 'Конституция, кодексы и законы — полный текст, у каждой статьи своя страница.'], ['ai', 'Alash.ai', 'Опишите ситуацию — Alash.ai скажет, какой закон применим и что делать.'], ['blog', 'Блог', 'Новости и статьи об изменениях в законах.'], ['acc', 'Аккаунт', 'Зарегистрируйтесь: сохраняйте законы, диалоги с Alash.ai — на всех устройствах.'], ['menu', 'Меню и язык', 'Все разделы, переключение қазақша / русский и настройки.']]
	};
	function tourTarget(k) {
		var desk = matchMedia('(min-width:1024px)').matches, heroS = document.documentElement.classList.contains('al-hero-search') || document.body.classList.contains('al-hero-search');
		var m = { search: heroS && $('#hero-form') ? '#hero-form' : '.al-bar__search', zan: '#al-dock [data-tab="zan"]', ai: '.al-dock__ai', blog: '#al-dock [data-tab="blog"]', acc: desk ? '#al-acc' : '#al-dock [data-tab="kabinet"]', menu: desk ? '.al-lang--bar' : '.al-bar__menu' }[k];
		var el = m && $(m); return el && el.offsetWidth ? el : null;
	}
	function startTour() {
		ls('al_welcome_done', 1); window.scrollTo(0, 0);
		var steps = TOUR[lang].filter(function (x) { return tourTarget(x[0]) && (x[0] !== 'ai' || CFG.ai); }), i = 0;
		var ov = document.createElement('div'); ov.className = 'tour-ov'; ov.innerHTML = '<div class="tour-hole"></div><div class="tour-tip" role="dialog"></div>'; document.body.appendChild(ov);
		var hole = $('.tour-hole', ov), tip = $('.tour-tip', ov);
		function end(reg) { ov.classList.add('is-out'); setTimeout(function () { ov.remove(); }, 260); window.removeEventListener('resize', show); window.removeEventListener('hashchange', end0); if (reg) openAuth(); }
		function end0() { end(); }
		function show() {
			var st = steps[i], el = tourTarget(st[0]); if (!el) { end(); return; }
			var r = el.getBoundingClientRect(), pad = 6, last = i === steps.length - 1;
			hole.style.cssText = 'left:' + (r.left - pad) + 'px;top:' + (r.top - pad) + 'px;width:' + (r.width + pad * 2) + 'px;height:' + (r.height + pad * 2) + 'px;border-radius:' + Math.min(24, (r.height + pad * 2) / 2) + 'px';
			tip.innerHTML = '<b>' + esc(st[1]) + '</b><p>' + esc(st[2]) + '</p><div class="tour-tip__f"><span class="tour-dots">' + steps.map(function (x, k) { return '<i class="' + (k === i ? 'on' : '') + '"></i>'; }).join('') + '</span>' + (last ? (ACC.user || ACC.on === false ? '' : '<button type="button" class="tour-skip" data-t="reg">' + esc(t('tour_reg')) + '</button>') + '<button type="button" class="tour-next" data-t="end">' + esc(t('tour_done')) + '</button>' : '<button type="button" class="tour-skip" data-t="end">' + esc(t('tour_skip')) + '</button><button type="button" class="tour-next" data-t="next">' + esc(t('tour_next')) + '</button>') + '</div>';
			var tw = Math.min(320, innerWidth - 24), below = r.top < innerHeight / 2;
			tip.style.width = tw + 'px'; tip.style.left = Math.max(12, Math.min(innerWidth - tw - 12, r.left + r.width / 2 - tw / 2)) + 'px';
			tip.style.top = below ? (r.bottom + 14) + 'px' : ''; tip.style.bottom = below ? '' : (innerHeight - r.top + 14) + 'px';
			tip.classList.remove('is-in'); void tip.offsetWidth; tip.classList.add('is-in');
		}
		ov.addEventListener('click', function (e) { var b = e.target.closest('[data-t]'); if (!b) return; var a = b.getAttribute('data-t'); if (a === 'next') { i++; show(); } else end(a === 'reg'); });
		window.addEventListener('resize', show); window.addEventListener('hashchange', end0);
		show();
	}
	function showIntro() { if (ls('al_welcome_done') || ACC.on === false) return; setTimeout(function () { if (ls('al_welcome_done') || !/^(#\/?)?$/.test(location.hash) || !sheet.hidden) return; startTour(); }, 1200); }
	function hideIntro() {}

	/* ============================================================ прочее */
	var langT = 0;
	function setLang(l, quiet) {
		var apply = function () { ls('al_lang', l); staticI18n(); langThumb(); avatars(); if (!quiet) render(true); fire('lang', l); };
		if (quiet || matchMedia('(prefers-reduced-motion: reduce)').matches) { lang = l; apply(); return; }
		lang = l; langThumb(); clearTimeout(langT);
		root.classList.add('al-lang-sw');
		langT = setTimeout(function () { apply(); requestAnimationFrame(function () { requestAnimationFrame(function () { root.classList.remove('al-lang-sw'); }); }); }, 170);
	}
	function langThumb() { $$('.al-lang').forEach(function (box) { var on = null; $$('[data-setlang]', box).forEach(function (b) { var x = b.getAttribute('data-setlang') === lang; b.classList.toggle('is-on', x); if (x) on = b; }); var th = $('.al-lang__thumb', box); if (on && th && on.offsetWidth) { th.style.width = on.offsetWidth + 'px'; th.style.transform = 'translateX(' + on.offsetLeft + 'px)'; } }); }
	document.addEventListener('click', function (e) { var b = e.target.closest('[data-setlang]'); if (!b) return; var l = b.getAttribute('data-setlang'); if (l === lang) return; setLang(l); if (ACC.user) api('account/profile', { lang: l }).catch(function () {}); if (!menu.hidden) { $('#al-menu-body').innerHTML = menuHTML(); ALI.fill(menu); langThumb(); } });
	var bar = $('#al-bar'), lastY = 0, ticking = false;
	window.addEventListener('scroll', function () {
		if (ticking) return; ticking = true;
		requestAnimationFrame(function () {
			/* шапка прячется при прокрутке вниз и возвращается при заметной прокрутке вверх.
			   Отскок iPhone у верхнего и нижнего края не считается — иначе шапка дёргается */
			var max = Math.max(0, document.documentElement.scrollHeight - window.innerHeight), y = Math.min(Math.max(window.scrollY, 0), max), d = y - lastY;
			ticking = false;
			if (document.body.classList.contains('al-kb-open') || document.body.classList.contains('al-menu-open')) { lastY = y; return; }
			var hide = null;
			if (y < 80 || max < 240) hide = false; // короткая страница — шапку не прячем
			else if (d > 10) hide = true;
			else if (d < -40 && y < max - 4) hide = false;
			else if (Math.abs(d) < 10) return;
			if (hide !== null && hide !== bar.classList.contains('is-hidden')) { bar.classList.toggle('is-hidden', hide); document.body.classList.toggle('is-bar-hidden', hide); }
			if (hide !== null || d > 0) lastY = y;
		});
	}, { passive: true });
	var tT = 0;
	function toast(m) { var el = $('#al-toast'); el.textContent = m; el.hidden = false; el.style.animation = 'none'; void el.offsetWidth; el.style.animation = ''; clearTimeout(tT); tT = setTimeout(function () { el.hidden = true; }, 2200); }
	if ('serviceWorker' in navigator && (location.protocol === 'https:' || /^(localhost|127\.0\.0\.1)$/.test(location.hostname))) window.addEventListener('load', function () { navigator.serviceWorker.register(CFG.sw || 'sw.js', CFG.swScope ? { scope: CFG.swScope } : undefined).catch(function () {}); });

	window.ALASH = {
		cfg: CFG, t: t, L: L, esc: esc, lang: function () { return lang; }, on: on, route: function (n, f) { routes[n] = f; }, rerender: function () { render(); },
		search: search, adilet: function (law) { return '#/zan/' + law.id; }, artLabel: artLabel, db: function () { return DB; }, cyber: function () { return CY; }, kb: function () { return KB; }, bindField: bindField, setField: setField,
		account: ACC, api: api, track: track, social: setSocial, toast: toast, icon: ic, md: md, openAuth: function () { openAuth(); }, go: go, fmtDate: fmtDate, foot: foot, seg: seg, segThumb: segThumb, setCrumbs: setCrumbs, stories: stories, posts: loadBlog, postsReset: function () { BLOG = null; }, postCard: postCard, pageHead: pageHead,
		/* плагины добавляют свои страницы: ALASH.page('имя', render, after, {crumbs, nav}) */
		page: function (n, f, after, o) { P[n] = f; if (after) f.after = after; if (o) { f.crumbs = o.crumbs; f.nav = o.nav; } },
		user: function () { return ACC.user; }, _pendingAsk: null
	};

	applyTheme(); staticI18n(); ALI.fill(document); requestAnimationFrame(function () { requestAnimationFrame(function () { root.classList.add('al-ready'); if (!ldN) ldOff(); }); }); langThumb(); window.addEventListener('resize', langThumb);
	if (CFG.ui && CFG.ui.logo) $$('.al-logo__img').forEach(function (im) { im.src = CFG.ui.logo; });
	/* база законов: сразу показываем сохранённую копию (страница открывается мгновенно), затем тихо обновляем */
	function useDB(db, cy) { DB = db; CY = cy; byId = {}; brById = {}; grById = {}; DB.laws.forEach(function (l) { byId[l.id] = l; }); DB.branches.forEach(function (b) { brById[b.id] = b; }); (DB.groups || []).forEach(function (g) { grById[g.id] = g; }); }
	var cached = null; try { cached = JSON.parse(localStorage.getItem('al_db') || 'null'); } catch (e) {}
	var started = false;
	function start() { if (started) return; started = true; render(); fire('ready'); showIntro(); }
	function whenReady(f) { if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', f); else f(); }
	if (cached && cached.v === ALASH_DBV && cached.db && cached.db.laws) { useDB(cached.db, cached.cy); whenReady(start); }
	Promise.all([load(CFG.lawsUrl || 'data/laws.json'), load('data/cyber.json').catch(function () { return null; })]).then(function (r) {
		var fresh = JSON.stringify(r[0]), changed = !cached || JSON.stringify(cached.db) !== fresh;
		useDB(r[0], r[1]);
		try { localStorage.setItem('al_db', JSON.stringify({ v: ALASH_DBV, db: r[0], cy: r[1] })); } catch (e) {}
		if (!started) whenReady(start); else if (changed && !/^#\/ai/.test(location.hash)) render(true);
	}).catch(function () { if (!started) main.innerHTML = '<p class="empty">Data error</p>'; });
	avatars();
	/* Вход не слетает: cookie на год и продлевается сам; если cookie потерялся (приложение на телефоне) — вход
	 * восстанавливается по ключу устройства; при сбое сети или сервера человек НЕ выходит — повторяем позже. */
	var bootTry = 0;
	function boot() {
		api('account/me?_=' + Date.now()).then(function (j) {
			ACC.on = true; setUser(j); if (/^#\/kabinet|^#\/zan\//.test(location.hash)) render(true);
			if (!ls('al_dev')) api('account/device', {}).then(function (d) { ls('al_dev', d.device); }).catch(function () {});
		}).catch(function (e) {
			if (e.code === 'als_guest') {
				ACC.on = true;
				var dv = ls('al_dev');
				if (dv) return api('account/resume', { device: dv }).then(function (j) { setUser(j); render(true); }).catch(function (er) { if (er.code === 'als_device') { ls('al_dev', ''); setUser(null); render(true); } else retry(); });
				setUser(null); if (/^#\/kabinet/.test(location.hash)) render(true); return;
			}
			ACC.on = ACC.on || e.status === 401 || e.status === 403; retry();
		});
	}
	function retry() { if (bootTry++ < 6) setTimeout(boot, 4000 * bootTry); }
	/* пока сеть отвечает — показываем того, кто входил (имя и аватар), а не «Кіру» */
	(function () { var u = ls('al_user'); if (u && !ACC.user) { ACC.user = u; ACC.user.cached = true; avatars(); ACC.user = null; } })();
	boot();
	if (/[?&]egov=ok/.test(location.search)) { setTimeout(function () { toast(t('welcome')); }, 600); try { history.replaceState(null, '', location.pathname + location.hash); } catch (e) {} }
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && ACC.on && !ACC.user && ls('al_dev')) { bootTry = 0; boot(); } });
})();
