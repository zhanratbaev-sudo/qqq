/* OSCAR CLINIC — личный кабинет пациента (без библиотек). */
(function () {
	'use strict';
	var B = window.OCC || {};
	var app = document.getElementById('app');
	var L = B.lang === 'kz' ? 'kz' : 'ru';
	var D = null;          // данные кабинета (/me)
	var pollT = null, threadT = null;

	/* ------------------------------------------------------------------ *
	 * Тексты
	 * ------------------------------------------------------------------ */
	var T = {
		ru: {
			cab: 'Личный кабинет', login_sub: 'Войдите по номеру телефона — пароль не нужен', phone: 'Номер телефона', get_code: 'Получить код',
			code_sent: 'Код отправлен на', code: 'Код из SMS', enter: 'Войти', change: 'Изменить номер', resend: 'Отправить код ещё раз', resend_in: 'Новый код через',
			demo: 'Демо‑режим (SMS не подключены). Ваш код:', reg_t: 'Давайте познакомимся', reg_sub: 'Это нужно один раз — данные увидит только ваш врач',
			name: 'Как вас зовут (ФИО)', birth: 'Дата рождения', gender: 'Пол', male: 'Мужской', female: 'Женский', city: 'Филиал',
			consent: 'Даю согласие на сбор и обработку персональных данных (Закон РК «О персональных данных и их защите»)', policy: 'Политика',
			create: 'Создать кабинет', perk1: 'Ближайшие записи и напоминания', perk2: 'Медкарта, заключения и назначения врача', perk3: 'Чат с вашим врачом и ИИ‑помощник',
			staff: 'Вы вошли как сотрудник', staff_sub: 'Кабинет предназначен для пациентов. Выйдите, чтобы войти по номеру телефона.', logout: 'Выйти',
			home: 'Главная', visits: 'Записи', card: 'Медкарта', chats: 'Чаты', ai: 'Оскар', profile: 'Профиль',
			morning: 'Доброе утро', day: 'Добрый день', evening: 'Добрый вечер', night: 'Доброй ночи',
			next: 'Ближайшая запись', no_next: 'Нет ближайших записей', no_next_sub: 'Запишитесь на приём — администратор подберёт удобное время', book: 'Записаться',
			qr: 'Я в клинике', route: 'Маршрут', calendar: 'В календарь', resched: 'Перенести', cancel: 'Отменить',
			qr_t: 'QR для регистратуры', qr_sub: 'Покажите код на ресепшене — карта откроется сразу, без заполнения бумаг', qr_upd: 'Код обновится через',
			write_doc: 'Написать врачу', ask_ai: 'Спросить Оскара', my_card: 'Медкарта', call: 'Позвонить',
			todo_review: 'Оцените приём', todo_review_sub: 'Это займёт минуту — нам важно ваше мнение', todo_wb: 'Как ваше самочувствие?', todo_wb_sub: 'День после операции:',
			drops_t: 'Назначения', drops_eye: { OD: 'правый глаз', OS: 'левый глаз', OU: 'оба глаза' }, per_day: 'р/день', days: 'дн.', control: 'Контрольный осмотр',
			ref_t: 'Приведите близких', ref_sub: 'Поделитесь кодом — заботьтесь о зрении вместе', share: 'Поделиться',
			upcoming: 'Предстоящие', past: 'Прошедшие', pending: 'Заявка отправлена — администратор позвонит', no_visits: 'Записей пока нет',
			st: { planned: 'Запланирована', confirmed: 'Подтверждена', arrived: 'Вы в клинике', done: 'Состоялась', canceled: 'Отменена', noshow: 'Пропущена' },
			surgery: 'Операция', doctor: 'Врач', service: 'Услуга', any_doc: 'Любой врач', any_svc: 'Консультация / не знаю', when: 'Удобные дни и время', when_ph: 'Например: будни после 14:00', comment: 'Комментарий', send_req: 'Отправить заявку',
			book_ok: 'Заявка отправлена! Администратор свяжется с вами, чтобы подтвердить время.', req_ok: 'Просьба отправлена в регистратуру', req_t_res: 'Перенести запись', req_t_can: 'Отменить запись', req_why: 'Комментарий (необязательно)',
			records: 'Заключения врачей', anketa: 'Анкета здоровья', anketa_sub: 'Заполните до визита — врач увидит заранее, и приём пройдёт быстрее', save: 'Сохранить', saved: 'Сохранено',
			no_records: 'Здесь появятся заключения и назначения врача после приёма', va: 'Острота зрения', vacc: 'С коррекцией', iop: 'ВГД', ref: 'Рефракция',
			complaints: 'Жалобы', diagnosis: 'Диагноз', conclusion: 'Заключение', recommend: 'Рекомендации', yes: 'Да',
			chats_sub: 'Ответят в рабочее время. При острой боли или резком ухудшении зрения — звоните.', write: 'Сообщение…', no_msgs: 'Напишите первым — врач ответит здесь',
			ai_sub: 'Знает ваши записи и назначения. Не заменяет врача.', ai_hello: 'Здравствуйте, {name}! Я Оскар. Я вижу ваши записи и назначения — спросите, например, как закапывать капли или как подготовиться к визиту.',
			ai_q: ['Когда мой следующий приём?', 'Как закапывать мои капли?', 'Как подготовиться к визиту?', 'Что значит моё заключение?', 'Как добраться до клиники?'],
			ai_err: 'Не получилось ответить. Попробуйте ещё раз или напишите в регистратуру.', ai_off: 'ИИ‑помощник сейчас выключен. Напишите в регистратуру — вам ответят.',
			to_chat: 'Написать в регистратуру', to_doc: 'Написать врачу',
			lang: 'Язык', sms_ok: 'SMS‑напоминания о записях и контроле', install: 'Установить на телефон', install_sub: 'iPhone: «Поделиться» → «На экран „Домой“». Android: ⋮ → «Установить приложение».', site: 'Сайт клиники', since: 'Пациент с',
			rv_t: 'Как прошёл приём?', rv_liked: 'Что понравилось', rv_improve: 'Что нам улучшить', rv_send: 'Отправить отзыв', rv_thanks: 'Спасибо за отзыв!', rv_public: 'Будем благодарны, если поделитесь впечатлением на картах — это помогает другим пациентам выбрать клинику.', rv_2gis: 'Оставить отзыв в 2ГИС',
			rv_sorry: 'Нам очень жаль. Руководство клиники уже получило ваш отзыв и свяжется с вами.',
			wb_t: 'Самочувствие после операции', wb_pain: 'Боль или дискомфорт', wb_vision: 'Зрение по сравнению со вчера', better: 'Лучше', same: 'Так же', worse: 'Хуже',
			wb_red: 'Покраснение', wb_tear: 'Слезотечение', wb_flash: 'Вспышки, «мушки», пелена', wb_send: 'Отправить врачу', wb_ok: 'Спасибо! Врач увидит ваши ответы.', wb_alert: 'Пожалуйста, позвоните в клинику сейчас — врачу важно вас осмотреть.',
			err: 'Ошибка. Проверьте интернет и попробуйте ещё раз.', months: ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'], wd: ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'],
			today: 'Сегодня', tomorrow: 'Завтра', date_soon: 'Дата уточняется', copied: 'Скопировано', clinic_reg: 'Регистратура',
			dr_t: 'Капли сегодня', dr_sub: 'Отмечайте каждое закапывание — врач увидит, как идёт лечение', dr_done: 'На сегодня всё закапано', dr_left: 'осталось', dr_streak: 'дн. подряд без пропусков', dr_mark: 'Отметить', dr_undo: 'Отменено',
			dr_cheer: ['Отлично! Глаза скажут спасибо.', 'Так держать — это половина успеха лечения.', 'Готово! Регулярность важнее всего.', 'Молодец! Врач увидит вашу аккуратность.'],
			dr_till: 'до',
			ob_t: 'Подготовьтесь к визиту', ob_of: 'из', ob_anketa: 'Заполните анкету здоровья', ob_anketa_sub: '2 минуты — врач увидит заранее', ob_install: 'Добавьте кабинет на экран телефона', ob_install_sub: 'Открывается в одно касание, как приложение', ob_sms: 'Включите SMS‑напоминания', ob_sms_sub: 'Напомним о приёме накануне',
			am_t: 'Проверка зрения', am_card: 'Проверьте зрение за 1 минуту', am_card_sub: 'Сетка Амслера — простой домашний тест для сетчатки', am_go: 'Начать',
			am_intro: ['Наденьте очки для чтения, если носите их.', 'Держите телефон на расстоянии 30–35 см, яркость — максимальная.', 'Закройте ладонью один глаз и смотрите на точку в центре, не отводя взгляд.'],
			am_eye: { od: 'Закройте левый глаз — проверяем правый', os: 'Закройте правый глаз — проверяем левый' },
			am_q1: 'Линии выглядят волнистыми или искривлёнными?', am_q2: 'Есть пропавшие, размытые или тёмные участки?', no: 'Нет', next_eye: 'Дальше', am_finish: 'Готово',
			am_ok: 'Искажений не заметно. Повторяйте тест раз в месяц — так проще заметить изменения вовремя.', am_bad: 'Вы отметили искажения. Мы передали результат врачу — запишитесь на осмотр в ближайшие дни.',
			am_note: 'Тест не заменяет осмотр врача.', am_hist: 'Самопроверки', am_last: 'Последняя проверка',
			theme: 'Оформление', th_auto: 'Авто', th_light: 'Светлое', th_dark: 'Тёмное', install_btn: 'Установить',
			nt_t: 'Напоминания на телефоне', nt_sub: 'Капли по расписанию, приём накануне и за 2 часа', nt_on: 'Напоминания включены', nt_off: 'Разрешите уведомления в настройках телефона', ob_notify: 'Включите напоминания на телефоне', ob_notify_sub: 'Не пропустите капли и приём',
			nt_drop: 'Время закапать', nt_visit_day: 'Завтра приём в OSCAR CLINIC', nt_visit_soon: 'Через 2 часа приём в OSCAR CLINIC', nt_am: 'Пора проверить зрение — 1 минута', nt_cal: 'Напомним накануне и за 2 часа до приёма',
			get_app: 'Приложение OSCAR CLINIC', get_app_sub: 'Напоминания о каплях и приёме прямо на телефоне',
			del_t: 'Удалить аккаунт', del_txt: 'Будут удалены вход в кабинет, анкета здоровья, дневник капель, переписка и отзывы. SMS‑рассылки отключатся. Медицинские документы клиники (осмотры, визиты) хранятся клиникой по закону — их можно запросить в регистратуре.', del_btn: 'Удалить навсегда', del_ok: 'Аккаунт удалён',
			ios_install: 'Нажмите «Поделиться» внизу Safari, затем «На экран „Домой“».', and_install: 'Откройте меню браузера ⋮ и выберите «Установить приложение» или «Добавить на главный экран».', tests: 'Тесты'
		},
		kz: {
			cab: 'Жеке кабинет', login_sub: 'Телефон нөмірімен кіріңіз — құпиясөз керек емес', phone: 'Телефон нөмірі', get_code: 'Код алу',
			code_sent: 'Код жіберілді:', code: 'SMS‑тегі код', enter: 'Кіру', change: 'Нөмірді өзгерту', resend: 'Кодты қайта жіберу', resend_in: 'Жаңа код',
			demo: 'Демо режим (SMS қосылмаған). Сіздің кодыңыз:', reg_t: 'Танысайық', reg_sub: 'Бір рет қажет — деректерді тек дәрігеріңіз көреді',
			name: 'Аты‑жөніңіз', birth: 'Туған күніңіз', gender: 'Жынысы', male: 'Ер', female: 'Әйел', city: 'Филиал',
			consent: 'Дербес деректерді жинауға және өңдеуге келісемін (ҚР «Дербес деректер және оларды қорғау туралы» Заңы)', policy: 'Саясат',
			create: 'Кабинет ашу', perk1: 'Жақын жазылулар мен еске салулар', perk2: 'Медкарта, дәрігер қорытындысы мен тағайындаулары', perk3: 'Дәрігеріңізбен чат және ЖИ‑көмекші',
			staff: 'Сіз қызметкер ретінде кірдіңіз', staff_sub: 'Кабинет пациенттерге арналған. Телефон арқылы кіру үшін шығыңыз.', logout: 'Шығу',
			home: 'Басты', visits: 'Жазылу', card: 'Медкарта', chats: 'Чаттар', ai: 'Оскар', profile: 'Профиль',
			morning: 'Қайырлы таң', day: 'Қайырлы күн', evening: 'Қайырлы кеш', night: 'Қайырлы түн',
			next: 'Жақын жазылу', no_next: 'Жақын жазылу жоқ', no_next_sub: 'Қабылдауға жазылыңыз — әкімші ыңғайлы уақыт таңдайды', book: 'Жазылу',
			qr: 'Мен клиникадамын', route: 'Бағыт', calendar: 'Күнтізбеге', resched: 'Ауыстыру', cancel: 'Бас тарту',
			qr_t: 'Тіркеу орнына арналған QR', qr_sub: 'Кодты ресепшенде көрсетіңіз — карта бірден ашылады', qr_upd: 'Код жаңарады:',
			write_doc: 'Дәрігерге жазу', ask_ai: 'Оскардан сұрау', my_card: 'Медкарта', call: 'Қоңырау',
			todo_review: 'Қабылдауды бағалаңыз', todo_review_sub: 'Бір минут — пікіріңіз біз үшін маңызды', todo_wb: 'Жағдайыңыз қалай?', todo_wb_sub: 'Операциядан кейінгі күн:',
			drops_t: 'Тағайындаулар', drops_eye: { OD: 'оң көз', OS: 'сол көз', OU: 'екі көз' }, per_day: 'рет/күн', days: 'күн', control: 'Бақылау тексеруі',
			ref_t: 'Жақындарыңызды шақырыңыз', ref_sub: 'Кодпен бөлісіңіз — көру денсаулығына бірге қамқор болыңыз', share: 'Бөлісу',
			upcoming: 'Алдағы', past: 'Өткен', pending: 'Өтінім жіберілді — әкімші хабарласады', no_visits: 'Әзірге жазылу жоқ',
			st: { planned: 'Жоспарланған', confirmed: 'Расталған', arrived: 'Сіз клиникадасыз', done: 'Өтті', canceled: 'Бас тартылды', noshow: 'Келмеді' },
			surgery: 'Операция', doctor: 'Дәрігер', service: 'Қызмет', any_doc: 'Кез келген дәрігер', any_svc: 'Кеңес / білмеймін', when: 'Ыңғайлы күн мен уақыт', when_ph: 'Мысалы: жұмыс күндері 14:00‑тен кейін', comment: 'Түсініктеме', send_req: 'Өтінім жіберу',
			book_ok: 'Өтінім жіберілді! Әкімші уақытты растау үшін хабарласады.', req_ok: 'Өтініш тіркеу орнына жіберілді', req_t_res: 'Жазылуды ауыстыру', req_t_can: 'Жазылудан бас тарту', req_why: 'Түсініктеме (міндетті емес)',
			records: 'Дәрігер қорытындылары', anketa: 'Денсаулық сауалнамасы', anketa_sub: 'Келгенге дейін толтырыңыз — дәрігер алдын ала көреді', save: 'Сақтау', saved: 'Сақталды',
			no_records: 'Қабылдаудан кейін мұнда дәрігер қорытындысы мен тағайындаулары шығады', va: 'Көру өткірлігі', vacc: 'Түзетумен', iop: 'КІҚ', ref: 'Рефракция',
			complaints: 'Шағымдар', diagnosis: 'Диагноз', conclusion: 'Қорытынды', recommend: 'Ұсыныстар', yes: 'Иә',
			chats_sub: 'Жұмыс уақытында жауап береді. Қатты ауырса немесе көру күрт нашарласа — қоңырау шалыңыз.', write: 'Хабарлама…', no_msgs: 'Бірінші жазыңыз — дәрігер осында жауап береді',
			ai_sub: 'Жазылуларыңыз бен тағайындауларыңызды біледі. Дәрігерді алмастырмайды.', ai_hello: 'Сәлеметсіз бе, {name}! Мен Оскармын. Жазылуларыңыз бен тағайындауларыңызды көріп тұрмын — мысалы, тамшыны қалай тамызу керегін сұраңыз.',
			ai_q: ['Келесі қабылдауым қашан?', 'Тамшыларымды қалай тамызамын?', 'Қабылдауға қалай дайындалу керек?', 'Қорытындым нені білдіреді?', 'Клиникаға қалай жетемін?'],
			ai_err: 'Жауап бере алмадым. Қайталап көріңіз немесе тіркеу орнына жазыңыз.', ai_off: 'ЖИ‑көмекші қазір өшірулі. Тіркеу орнына жазыңыз.',
			to_chat: 'Тіркеу орнына жазу', to_doc: 'Дәрігерге жазу',
			lang: 'Тіл', sms_ok: 'Жазылу мен бақылау туралы SMS', install: 'Телефонға орнату', install_sub: 'iPhone: «Бөлісу» → «Басты экранға». Android: ⋮ → «Қолданбаны орнату».', site: 'Клиника сайты', since: 'Пациент',
			rv_t: 'Қабылдау қалай өтті?', rv_liked: 'Не ұнады', rv_improve: 'Нені жақсартайық', rv_send: 'Пікір жіберу', rv_thanks: 'Пікіріңізге рахмет!', rv_public: 'Картада пікір қалдырсаңыз, басқа пациенттерге клиника таңдауға көмектеседі.', rv_2gis: '2ГИС‑те пікір қалдыру',
			rv_sorry: 'Өкінішті. Клиника басшылығы пікіріңізді алды және сізбен хабарласады.',
			wb_t: 'Операциядан кейінгі жағдай', wb_pain: 'Ауырсыну немесе жайсыздық', wb_vision: 'Кешемен салыстырғанда көру', better: 'Жақсы', same: 'Бірдей', worse: 'Нашар',
			wb_red: 'Қызару', wb_tear: 'Жас ағу', wb_flash: 'Жарқыл, «шыбындар», перде', wb_send: 'Дәрігерге жіберу', wb_ok: 'Рахмет! Дәрігер жауаптарыңызды көреді.', wb_alert: 'Қазір клиникаға қоңырау шалыңыз — дәрігерге сізді тексеру маңызды.',
			err: 'Қате. Интернетті тексеріп, қайталаңыз.', months: ['қаң', 'ақп', 'нау', 'сәу', 'мам', 'мау', 'шіл', 'там', 'қыр', 'қаз', 'қар', 'жел'], wd: ['жс', 'дс', 'сс', 'ср', 'бс', 'жм', 'сб'],
			today: 'Бүгін', tomorrow: 'Ертең', date_soon: 'Күні нақтыланады', copied: 'Көшірілді', clinic_reg: 'Тіркеу орны',
			dr_t: 'Бүгінгі тамшылар', dr_sub: 'Әр тамызуды белгілеңіз — дәрігер емнің барысын көреді', dr_done: 'Бүгінге бәрі тамызылды', dr_left: 'қалды', dr_streak: 'күн қатарынан өткізбей', dr_mark: 'Белгілеу', dr_undo: 'Болдырылмады',
			dr_cheer: ['Керемет! Көздеріңіз рахмет айтады.', 'Осылай жалғастырыңыз — емнің жартысы осы.', 'Дайын! Ең бастысы — тұрақтылық.', 'Жарайсыз! Дәрігер ұқыптылығыңызды көреді.'],
			dr_till: 'дейін',
			ob_t: 'Қабылдауға дайындалыңыз', ob_of: '/', ob_anketa: 'Денсаулық сауалнамасын толтырыңыз', ob_anketa_sub: '2 минут — дәрігер алдын ала көреді', ob_install: 'Кабинетті телефон экранына қосыңыз', ob_install_sub: 'Қолданба сияқты бір басумен ашылады', ob_sms: 'SMS еске салуды қосыңыз', ob_sms_sub: 'Қабылдау алдында еске саламыз',
			am_t: 'Көруді тексеру', am_card: 'Көруді 1 минутта тексеріңіз', am_card_sub: 'Амслер торы — торқабыққа арналған үй тесті', am_go: 'Бастау',
			am_intro: ['Оқу көзілдірігін киіңіз (болса).', 'Телефонды 30–35 см қашықтықта ұстаңыз, жарықтық — ең жоғары.', 'Бір көзді алақанмен жауып, ортадағы нүктеге қараңыз.'],
			am_eye: { od: 'Сол көзді жабыңыз — оң көзді тексереміз', os: 'Оң көзді жабыңыз — сол көзді тексереміз' },
			am_q1: 'Сызықтар толқынды немесе қисық көріне ме?', am_q2: 'Жоғалған, бұлыңғыр немесе қараңғы жерлер бар ма?', no: 'Жоқ', next_eye: 'Әрі қарай', am_finish: 'Дайын',
			am_ok: 'Бұрмалану байқалмайды. Тестті айына бір рет қайталаңыз.', am_bad: 'Сіз бұрмалануды белгіледіңіз. Нәтиже дәрігерге жіберілді — жақын күндері тексеруге жазылыңыз.',
			am_note: 'Тест дәрігер тексеруін алмастырмайды.', am_hist: 'Өзін‑өзі тексеру', am_last: 'Соңғы тексеру',
			theme: 'Безендіру', th_auto: 'Авто', th_light: 'Ашық', th_dark: 'Қараңғы', install_btn: 'Орнату',
			nt_t: 'Телефондағы еске салулар', nt_sub: 'Тамшылар кестесі, қабылдау алдында және 2 сағат бұрын', nt_on: 'Еске салулар қосылды', nt_off: 'Телефон баптауларында хабарландыруға рұқсат беріңіз', ob_notify: 'Телефондағы еске салуды қосыңыз', ob_notify_sub: 'Тамшы мен қабылдауды өткізбеңіз',
			nt_drop: 'Тамызу уақыты', nt_visit_day: 'Ертең OSCAR CLINIC‑те қабылдау', nt_visit_soon: '2 сағаттан кейін OSCAR CLINIC‑те қабылдау', nt_am: 'Көруді тексеру уақыты — 1 минут', nt_cal: 'Қабылдау алдында және 2 сағат бұрын еске саламыз',
			get_app: 'OSCAR CLINIC қолданбасы', get_app_sub: 'Тамшы мен қабылдау туралы еске салу телефонда',
			del_t: 'Аккаунтты жою', del_txt: 'Кабинетке кіру, сауалнама, тамшы күнделігі, хат алмасу мен пікірлер жойылады. SMS тоқтайды. Клиниканың медициналық құжаттары заң бойынша клиникада сақталады — оларды тіркеу орнынан сұрай аласыз.', del_btn: 'Біржола жою', del_ok: 'Аккаунт жойылды',
			ios_install: 'Safari төменгі жағындағы «Бөлісу», содан кейін «Басты экранға» басыңыз.', and_install: 'Браузер мәзірін ⋮ ашып, «Қолданбаны орнату» таңдаңыз.', tests: 'Тесттер'
		}
	};
	function t(k) { return (T[L] && T[L][k] !== undefined) ? T[L][k] : T.ru[k]; }

	/* ------------------------------------------------------------------ *
	 * Утилиты
	 * ------------------------------------------------------------------ */
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function $(s, r) { return (r || document).querySelector(s); }
	function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
	var I = {
		home: '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
		cal: '<rect x="3" y="4.5" width="18" height="16.5" rx="3"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
		card: '<path d="M6 2.5h9l4 4V20a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20V4a1.5 1.5 0 0 1 1-1.5z"/><path d="M15 2.5V7h4M12 11v6M9 14h6"/>',
		chat: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-5 4v-4.2A2.5 2.5 0 0 1 4 13.5z"/>',
		user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
		back: '<path d="m15 5-7 7 7 7"/>', chev: '<path d="m9 5 7 7-7 7"/>', x: '<path d="M6 6l12 12M18 6 6 18"/>',
		qr: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>',
		pin: '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		phone: '<path d="M5 3.5h3.5l1.5 4.5-2.2 1.5a12 12 0 0 0 6.7 6.7l1.5-2.2 4.5 1.5V19a1.5 1.5 0 0 1-1.6 1.5A17 17 0 0 1 3.5 5.1 1.5 1.5 0 0 1 5 3.5z"/>',
		send: '<path d="M5 12h13M13 6l6 6-6 6"/>', plus: '<path d="M12 5v14M5 12h14"/>', star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
		drop: '<path d="M12 3s6 6.6 6 11a6 6 0 0 1-12 0c0-4.4 6-11 6-11z"/>', spark: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
		eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>', check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>', grid: '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18M15 3v18M3 9h18M3 15h18"/>',
		share: '<path d="M12 3v12M7 8l5-5 5 5M5 14v5a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5"/>', out: '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l4-4-4-4M14 12H4"/>'
	};
	function ic(n, s) { return '<svg width="' + (s || 22) + '" height="' + (s || 22) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (I[n] || '') + '</svg>'; }
	function orbIc(s) { return '<svg width="' + (s || 22) + '" height="' + (s || 22) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 4v3M12 17v3M4 12h3M17 12h3"/><circle cx="12" cy="12" r="3.2" fill="currentColor" stroke="none"/></svg>'; }
	function initials(n) { n = String(n || '').trim().split(/\s+/); return ((n[0] || '')[0] || '') + ((n[1] || '')[0] || ''); }
	function ava(name, photo, cls) { return '<span class="ava ' + (cls || '') + '">' + (photo ? '<img src="' + esc(photo) + '" alt="" loading="lazy" onerror="this.replaceWith(document.createTextNode(\'' + esc(initials(name).toUpperCase()) + '\'))">' : esc(initials(name).toUpperCase())) + '</span>'; }
	function d(s) { return s ? new Date(String(s).replace(' ', 'T')) : null; }
	function dd(s) { var x = d(s); return x ? x.getDate() + ' ' + t('months')[x.getMonth()] : ''; }
	function hm(s) { var x = d(s); return x ? ('0' + x.getHours()).slice(-2) + ':' + ('0' + x.getMinutes()).slice(-2) : ''; }
	function relDay(s) {
		var x = d(s); if (!x) return '';
		var n = new Date(); n.setHours(0, 0, 0, 0); var y = new Date(x); y.setHours(0, 0, 0, 0);
		var diff = Math.round((y - n) / 864e5);
		return diff === 0 ? t('today') : diff === 1 ? t('tomorrow') : t('wd')[x.getDay()] + ', ' + dd(s);
	}
	function toast(msg) { var el = document.createElement('div'); el.className = 'toast'; el.textContent = msg; document.body.appendChild(el); setTimeout(function () { el.remove(); }, 2600); }
	/* ---- Мобильное приложение (Capacitor): нативные уведомления, вибрация, «Поделиться» ---- */
	var CAP = window.Capacitor, NATIVE = !!(CAP && CAP.isNativePlatform && CAP.isNativePlatform()), NP = NATIVE ? (CAP.Plugins || {}) : {};
	if (NATIVE) document.documentElement.classList.add('in-app');
	function buzz(ms) {
		try {
			if (NP.Haptics) { NP.Haptics.impact({ style: (Array.isArray(ms) || ms > 8) ? 'MEDIUM' : 'LIGHT' }); return; }
			if (navigator.vibrate) navigator.vibrate(ms || 8);
		} catch (e) {}
	}
	function notifyOn() { return NATIVE && !!NP.LocalNotifications && lsGet('occ_notify') === '1'; }
	function enableNotify() {
		if (!NATIVE || !NP.LocalNotifications) return Promise.resolve(false);
		return NP.LocalNotifications.requestPermissions().then(function (r) {
			var ok = r && r.display === 'granted';
			lsSet('occ_notify', ok ? '1' : null);
			toast(ok ? t('nt_on') : t('nt_off'));
			if (ok) syncReminders();
			return ok;
		}).catch(function () { return false; });
	}
	function at(day, h, m) { var x = new Date(day + 'T00:00:00'); x.setHours(h, m || 0, 0, 0); return x; }
	function dropHours(n) { return n === 1 ? [9] : n === 2 ? [9, 21] : n === 3 ? [9, 15, 21] : n === 4 ? [8, 12, 16, 20] : Array.apply(null, Array(n)).map(function (_, i) { return Math.round((8 + i * 14 / (n - 1)) * 2) / 2; }); }
	/* Расписание на 7 дней вперёд — пересобирается при каждом открытии кабинета (у iOS лимит 64 уведомления) */
	function syncReminders() {
		if (!notifyOn() || !D) return;
		var LN = NP.LocalNotifications, list = [], now = new Date();
		var push = function (id, title, body, when, url) { if (when > now && list.length < 60) list.push({ id: id, title: title, body: body, schedule: { at: when, allowWhileIdle: true }, extra: { url: url } }); };
		dropCourse().forEach(function (c, ci) {
			for (var k = 0; k < 7; k++) {
				var day = addDays(today(), k); if (day > c.end) break;
				dropHours(c.times).forEach(function (h, hi) { push(1000 + ci * 100 + k * 10 + hi, t('nt_drop'), c.name + ' · ' + (t('drops_eye')[c.eye] || ''), at(day, Math.floor(h), (h % 1) * 60), '#/home'); });
			}
		});
		D.visits.filter(function (v) { return v.upcoming && v.starts; }).slice(0, 5).forEach(function (v, i) {
			var x = d(v.starts), c = city(v.city);
			var eve = new Date(x); eve.setDate(eve.getDate() - 1); eve.setHours(19, 0, 0, 0);
			push(2000 + i * 2, t('nt_visit_day'), hm(v.starts) + ' · ' + (v.doctor_name || v.service || '') + ' · ' + c.address, eve, '#/visits');
			push(2001 + i * 2, t('nt_visit_soon'), hm(v.starts) + ' · ' + c.address, new Date(x.getTime() - 2 * 3600e3), '#/visits');
		});
		var am = lastAmsler();
		if (am) { var nx = d(am.created); nx.setDate(nx.getDate() + 30); nx.setHours(11, 0, 0, 0); push(3000, t('am_t'), t('nt_am'), nx, '#/test'); }
		LN.getPending().then(function (r) {
			var old = ((r && r.notifications) || []).map(function (n) { return { id: n.id }; });
			return old.length ? LN.cancel({ notifications: old }) : null;
		}).then(function () { return list.length ? LN.schedule({ notifications: list }) : null; }).catch(function () {});
	}
	if (NATIVE && NP.LocalNotifications && NP.LocalNotifications.addListener) {
		NP.LocalNotifications.addListener('localNotificationActionPerformed', function (a) { var u = a && a.notification && a.notification.extra && a.notification.extra.url; if (u) location.hash = u; });
	}
	if (NATIVE && NP.App && NP.App.addListener) {
		// Ссылка из SMS (Universal Link / App Link) — открыть нужный экран кабинета
		NP.App.addListener('appUrlOpen', function (e) { try { var u = new URL(e.url); if (u.host === location.host) location.href = u.href; } catch (x) {} });
		// Вернулись в приложение — обновить данные и расписание напоминаний
		NP.App.addListener('resume', function () { if (D && route().name !== 'chat' && route().name !== 'ai') load(); });
	}
	if (NATIVE) setTimeout(function () { applyTheme(lsGet('occ_theme') === 'dark' ? 'dark' : null); }, 0);
	function nativeShare(title, text, url) {
		if (NP.Share) return NP.Share.share({ title: title, text: text, url: url, dialogTitle: title }).catch(function () {});
		if (navigator.share) return navigator.share({ title: title, text: text, url: url }).catch(function () {});
		if (navigator.clipboard) navigator.clipboard.writeText(text + ' ' + url).then(function () { toast(t('copied')); });
	}
	function storeLink() {
		var st = B.stores || {}, ios = /iphone|ipad|ipod/i.test(navigator.userAgent), andr = /android/i.test(navigator.userAgent);
		return ios ? st.ios : andr ? st.android : (st.android || st.ios);
	}
	function lsGet(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
	function lsSet(k, v) { try { if (v == null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
	function applyTheme(v) {
		if (v === 'light' || v === 'dark') document.documentElement.setAttribute('data-theme', v); else document.documentElement.removeAttribute('data-theme');
		try { if (NP.StatusBar) NP.StatusBar.setStyle({ style: v === 'dark' ? 'DARK' : 'LIGHT' }); } catch (e) {}
	}
	var installEvt = null;
	window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); installEvt = e; });
	function standalone() { return (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true; }
	function installed() { return NATIVE || standalone() || lsGet('occ_installed') === '1'; }
	window.addEventListener('appinstalled', function () { lsSet('occ_installed', '1'); });
	function openInstall() {
		if (storeLink()) { window.open(storeLink(), '_blank'); return; }
		if (installEvt) { installEvt.prompt(); installEvt.userChoice.then(function (c) { if (c.outcome === 'accepted') lsSet('occ_installed', '1'); installEvt = null; if (route().name === 'home') vHome(); }); return; }
		var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
		sheet(t('install'), '<p style="margin-bottom:16px">' + (ios ? t('ios_install') : t('and_install')) + '</p><button class="btn btn--glass btn--block" data-act="installed">' + ic('check', 18) + t('saved') + '</button>');
	}
	function md(text) {
		var s = esc(text);
		s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
		s = s.replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>');
		s = s.replace(/(^|\n)[-•] (.+)/g, '$1• $2');
		return s;
	}

	function api(path, opt) {
		opt = opt || {};
		var url = B.rest + path;
		if (opt.query) { var q = Object.keys(opt.query).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(opt.query[k]); }).join('&'); url += (url.indexOf('?') === -1 ? '?' : '&') + q; }
		return fetch(url, {
			method: opt.body ? 'POST' : (opt.method || 'GET'),
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': B.nonce },
			body: opt.body ? JSON.stringify(opt.body) : undefined
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (!r.ok) { var e = new Error((j && j.message) || t('err')); e.code = j && j.code; e.status = r.status; throw e; }
				return j;
			});
		});
	}

	/* ------------------------------------------------------------------ *
	 * Лист (bottom sheet)
	 * ------------------------------------------------------------------ */
	function sheet(title, body, onMount) {
		closeSheet();
		var el = document.createElement('div');
		el.className = 'sheet'; el.id = 'sheet';
		el.innerHTML = '<div class="sheet__scrim" data-x></div><div class="sheet__panel" role="dialog" aria-modal="true"><div class="sheet__grab"></div><div class="sheet__head"><h3>' + esc(title) + '</h3><button class="x" data-x aria-label="×">' + ic('x', 18) + '</button></div><div class="sheet__body">' + body + '</div></div>';
		document.body.appendChild(el);
		el.addEventListener('click', function (e) { if (e.target.closest('[data-x]')) closeSheet(); });
		if (onMount) onMount(el);
		return el;
	}
	var qrTimer = null;
	function closeSheet() { var s = $('#sheet'); if (s) s.remove(); clearInterval(qrTimer); }

	/* ------------------------------------------------------------------ *
	 * Вход и регистрация
	 * ------------------------------------------------------------------ */
	function langSeg() {
		return '<div class="seg" role="group"><button data-lang="ru" class="' + (L === 'ru' ? 'on' : '') + '">Рус</button><button data-lang="kz" class="' + (L === 'kz' ? 'on' : '') + '">Қаз</button></div>';
	}
	function setLang(l) {
		L = l; try { document.cookie = 'oc_lang=' + l + ';path=/;max-age=31536000'; } catch (e) {}
		document.documentElement.lang = l === 'kz' ? 'kk' : 'ru';
		if (D) { api('me/profile', { body: { lang: l } }).then(function () { load(); }); } else { render(); }
	}

	function authView(state) {
		state = state || {};
		var html = '<div class="bg" aria-hidden="true"><i></i><i></i><i></i></div><div class="auth"><div class="auth__lang">' + langSeg() + '</div><div class="auth__card glass">'
			+ '<img class="auth__logo" src="' + esc(B.logo) + '" alt="OSCAR CLINIC">';
		if (B.staff) {
			html += '<h1>' + t('staff') + '</h1><p class="sub">' + esc(B.staff) + '. ' + t('staff_sub') + '</p><a class="btn btn--ink btn--block" href="' + esc(B.logout) + '">' + t('logout') + '</a>';
		} else if (state.step === 'code') {
			html += '<h1>' + t('code') + '</h1><p class="sub">' + t('code_sent') + ' ' + esc(state.phoneFmt) + '</p>'
				+ (state.demo ? '<div class="demo">' + t('demo') + ' <b>' + esc(state.demo) + '</b></div>' : '')
				+ '<form id="f-code"><div class="otp">' + [0, 1, 2, 3].map(function (i) { return '<input inputmode="numeric" autocomplete="' + (i ? 'off' : 'one-time-code') + '" maxlength="' + (i ? 1 : 4) + '" aria-label="' + (i + 1) + '">'; }).join('') + '</div>'
				+ '<div class="err" id="err" hidden></div><button class="btn btn--gold btn--block" type="submit">' + t('enter') + '</button></form>'
				+ '<div class="btns" style="margin-top:12px"><button class="btn btn--glass btn--sm" data-act="change-phone">' + t('change') + '</button><button class="btn btn--glass btn--sm" id="resend" data-act="resend" disabled>' + t('resend') + '</button></div>';
		} else if (state.step === 'register') {
			html += '<h1>' + t('reg_t') + '</h1><p class="sub">' + t('reg_sub') + '</p><form id="f-reg">'
				+ '<label class="f"><span>' + t('name') + '</span><input class="in" name="name" required minlength="2" autocomplete="name"></label>'
				+ '<label class="f"><span>' + t('birth') + '</span><input class="in" name="birth" type="date" max="' + new Date().toISOString().slice(0, 10) + '"></label>'
				+ '<div class="f"><span>' + t('gender') + '</span><div class="chips"><label class="chip"><input type="radio" name="gender" value="f">' + t('female') + '</label><label class="chip"><input type="radio" name="gender" value="m">' + t('male') + '</label></div></div>'
				+ '<div class="f"><span>' + t('city') + '</span><div class="chips">' + B.cities.map(function (c) { return '<label class="chip"><input type="radio" name="city" value="' + c.id + '"' + (c.id === B.city ? ' checked' : '') + '>' + esc(c.name) + '</label>'; }).join('') + '</div></div>'
				+ '<label class="chk"><input type="checkbox" name="consent" required><span>' + t('consent') + (B.consent ? ' · <a href="' + esc(B.consent) + '" target="_blank" rel="noopener">' + t('policy') + '</a>' : '') + '</span></label>'
				+ '<div class="err" id="err" hidden></div><button class="btn btn--gold btn--block" type="submit">' + t('create') + '</button></form>';
		} else {
			html += '<h1>' + t('cab') + '</h1><p class="sub">' + t('login_sub') + '</p><form id="f-phone">'
				+ '<label class="f"><span>' + t('phone') + '</span><input class="in" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+7 (7__) ___ __ __" required value="' + esc(state.phone || '+7 ') + '"></label>'
				+ '<div class="err" id="err" hidden></div><button class="btn btn--gold btn--block" type="submit">' + t('get_code') + '</button></form>';
		}
		html += '</div>';
		if (!state.step && !B.staff) {
			html += '<div class="perks"><div class="perk"><i>' + ic('cal', 20) + '</i>' + t('perk1') + '</div><div class="perk"><i>' + ic('card', 20) + '</i>' + t('perk2') + '</div><div class="perk"><i>' + ic('chat', 20) + '</i>' + t('perk3') + '</div></div>';
		}
		html += '</div>';
		app.innerHTML = html;
		bindAuth(state);
	}

	function showErr(msg) { var e = $('#err'); if (e) { e.textContent = msg; e.hidden = false; } }
	function phoneMask(v) {
		var dgt = v.replace(/\D/g, ''); if (dgt[0] === '8') dgt = '7' + dgt.slice(1); if (dgt[0] !== '7') dgt = '7' + dgt; dgt = dgt.slice(0, 11);
		var o = '+7'; if (dgt.length > 1) o += ' (' + dgt.slice(1, 4); if (dgt.length >= 4) o += ') ' + dgt.slice(4, 7); if (dgt.length >= 7) o += ' ' + dgt.slice(7, 9); if (dgt.length >= 9) o += ' ' + dgt.slice(9, 11);
		return o;
	}

	function bindAuth(state) {
		var fp = $('#f-phone');
		if (fp) {
			var inp = fp.phone;
			inp.addEventListener('input', function () { inp.value = phoneMask(inp.value); });
			inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length);
			fp.addEventListener('submit', function (e) {
				e.preventDefault();
				var btn = fp.querySelector('button'); btn.disabled = true;
				api('auth/code', { body: { phone: inp.value, lang: L } }).then(function (r) {
					authView({ step: 'code', phone: inp.value, phoneFmt: r.phone, demo: r.demo_code });
				}).catch(function (er) { btn.disabled = false; showErr(er.message); });
			});
		}
		var fc = $('#f-code');
		if (fc) {
			var boxes = $$('.otp input', fc);
			var all = function () { return boxes.map(function (b) { return b.value; }).join(''); };
			boxes.forEach(function (b, i) {
				b.addEventListener('input', function () {
					var v = b.value.replace(/\D/g, '');
					if (v.length > 1) { v.split('').slice(0, 4).forEach(function (ch, j) { if (boxes[j]) boxes[j].value = ch; }); boxes[Math.min(3, v.length - 1)].focus(); }
					else { b.value = v; if (v && boxes[i + 1]) boxes[i + 1].focus(); }
					if (all().length === 4) fc.requestSubmit ? fc.requestSubmit() : fc.dispatchEvent(new Event('submit'));
				});
				b.addEventListener('keydown', function (e) { if (e.key === 'Backspace' && !b.value && boxes[i - 1]) boxes[i - 1].focus(); });
			});
			boxes[0].focus();
			var left = 60, rs = $('#resend');
			var tick = setInterval(function () { left--; if (!rs.isConnected) return clearInterval(tick); rs.textContent = left > 0 ? t('resend_in') + ' ' + left + ' с' : t('resend'); rs.disabled = left > 0; if (left <= 0) clearInterval(tick); }, 1000);
			fc.addEventListener('submit', function (e) {
				e.preventDefault();
				if (all().length < 4) return;
				api('auth/verify', { body: { phone: state.phone, code: all(), lang: L } }).then(function (r) {
					if (r.register) { authView({ step: 'register', phone: state.phone, ticket: r.ticket }); }
					else { location.reload(); }
				}).catch(function (er) { showErr(er.message); boxes.forEach(function (b) { b.value = ''; }); boxes[0].focus(); });
			});
		}
		var fr = $('#f-reg');
		if (fr) {
			fr.name.focus();
			fr.addEventListener('submit', function (e) {
				e.preventDefault();
				var fd = new FormData(fr), btn = fr.querySelector('button[type=submit]'); btn.disabled = true;
				api('auth/register', { body: { ticket: state.ticket, name: fd.get('name'), birth: fd.get('birth'), gender: fd.get('gender') || '', city: fd.get('city'), consent: !!fd.get('consent'), lang: L, ref: B.ref } })
					.then(function () { location.reload(); })
					.catch(function (er) { btn.disabled = false; showErr(er.message); });
			});
		}
		app.onclick = function (e) {
			var l = e.target.closest('[data-lang]'); if (l) { setLang(l.dataset.lang); return; }
			var a = e.target.closest('[data-act]'); if (!a) return;
			if (a.dataset.act === 'change-phone') authView({ phone: state.phone });
			if (a.dataset.act === 'resend') { a.disabled = true; api('auth/code', { body: { phone: state.phone, lang: L } }).then(function (r) { authView({ step: 'code', phone: state.phone, phoneFmt: r.phone, demo: r.demo_code }); }).catch(function (er) { showErr(er.message); }); }
		};
	}

	/* ------------------------------------------------------------------ *
	 * Каркас кабинета
	 * ------------------------------------------------------------------ */
	function route() { var h = (location.hash || '#/home').slice(2).split('/'); return { name: h[0] || 'home', arg: h[1] || '' }; }
	function unread() { return (D.threads || []).reduce(function (s, x) { return s + (x.unread || 0); }, 0); }
	function greet() { var h = new Date().getHours(); return h < 5 ? t('night') : h < 12 ? t('morning') : h < 18 ? t('day') : t('evening'); }
	function first(n) { return String(n || '').trim().split(/\s+/)[0]; }

	function shell(inner, opt) {
		opt = opt || {};
		var r = route().name, u = unread();
		var tab = function (id, icon, label, badge) { return '<a href="#/' + id + '"' + (r === id ? ' aria-current="page"' : '') + ' class="' + (r === id ? 'on' : '') + '">' + ic(icon, 23) + '<span>' + label + '</span>' + (badge ? '<span class="badge">' + badge + '</span>' : '') + '</a>'; };
		var top = opt.title
			? '<div class="top__row"><button class="back glass" data-lg="circle" data-lg-scale="18" data-act="back" aria-label="' + (L === 'kz' ? 'Артқа' : 'Назад') + '">' + ic('back', 22) + '</button><div class="top__t"><b>' + esc(opt.title) + '</b>' + (opt.sub ? '<small>' + esc(opt.sub) + '</small>' : '') + '</div>' + (opt.right || '') + '</div>'
			: '<div class="top__row"><a class="top__logo" href="' + esc(B.site) + '" aria-label="OSCAR CLINIC"><img src="' + esc(B.logo) + '" alt="OSCAR CLINIC"></a><span class="top__cab">' + t('cab') + '</span><a class="top__me" href="#/profile" aria-label="' + t('profile') + '">' + ava(D.patient.name, '', 'ava--sm') + '</a></div>';
		app.innerHTML = '<div class="bg" aria-hidden="true"><i></i><i></i><i></i></div><header class="top"><div class="top__bar glass" data-lg="pill" data-lg-edge="16" data-lg-scale="14">' + top + '</div></header>'
			+ '<main class="main"><div class="wrap view">' + inner + '</div></main>'
			+ (opt.noTabs ? '' : '<nav class="tabbar glass" data-lg="pill" data-lg-edge="20" data-lg-scale="18" aria-label="' + esc(t('cab')) + '">' + tab('home', 'home', t('home')) + tab('visits', 'cal', t('visits'))
				+ (D.ai ? '<a href="#/ai" class="tabbar__ai ' + (r === 'ai' ? 'on' : '') + '"><span class="orb">' + orbIc(22) + '</span><span>' + esc(D.ai_name || t('ai')) + '</span></a>' : '')
				+ tab('card', 'card', t('card')) + tab('chat', 'chat', t('chats'), u) + '</nav>');
	}

	function render() {
		clearInterval(threadT);
		if (!D) return authView();
		var r = route();
		var views = { test: vAmsler, home: vHome, visits: vVisits, card: vCard, chat: vChat, ai: vAI, profile: vProfile, book: vHomeBook, review: vReview, wellbeing: vWellbeing, qr: vHomeQR };
		(views[r.name] || vHome)(r.arg);
		window.scrollTo(0, 0);
	}

	/* ------------------------------------------------------------------ *
	 * Главная
	 * ------------------------------------------------------------------ */
	function city(id) { return D.cities[id] || D.cities[D.patient.city] || D.cities[Object.keys(D.cities)[0]]; }
	function nextVisit() {
		var up = D.visits.filter(function (v) { return v.upcoming && v.starts; });
		up.sort(function (a, b) { return d(a.starts) - d(b.starts); });
		return up[0] || null;
	}
	function pendingVisits() { return D.visits.filter(function (v) { return !v.starts && v.status === 'planned'; }); }
	function lastDrops() {
		for (var i = 0; i < D.records.length; i++) { var r = D.records[i]; if (r.data && r.data.drops && r.data.drops.length) return r; }
		return null;
	}
	function nextControl() {
		var today = new Date().toISOString().slice(0, 10);
		var c = D.records.map(function (r) { return r.control_date; }).filter(function (x) { return x && x >= today; }).sort();
		return c[0] || null;
	}

	function visitCard(v) {
		var c = city(v.city), x = d(v.starts);
		return '<section class="glass next"><span class="pill ' + (v.status === 'confirmed' || v.status === 'arrived' ? 'pill--green' : 'pill--gold') + '">' + esc(t('st')[v.status] || v.status) + '</span>'
			+ (v.surgery ? ' <span class="pill pill--blue">' + t('surgery') + '</span>' : '')
			+ '<div class="next__date"><span class="next__day">' + x.getDate() + '</span><span class="next__mon">' + esc(t('months')[x.getMonth()]) + ', ' + esc(t('wd')[x.getDay()]) + '<br>' + esc(relDay(v.starts)) + '</span><span class="next__time">' + hm(v.starts) + '</span></div>'
			+ (v.doctor_name ? '<div class="next__doc">' + ava(v.doctor_name, v.doctor_photo, '') + '<div><b>' + esc(v.doctor_name) + '</b><span class="sub">' + esc(v.service || '') + '</span></div></div>' : (v.service ? '<p style="margin-bottom:12px;font-weight:600">' + esc(v.service) + '</p>' : ''))
			+ '<p class="sub" style="margin-bottom:14px">' + ic('pin', 15) + ' ' + esc(c.address) + '</p>'
			+ '<div class="btns"><button class="btn btn--gold" data-act="qr">' + ic('qr', 20) + t('qr') + '</button><a class="btn btn--glass" href="' + esc(c.map) + '" target="_blank" rel="noopener">' + ic('pin', 18) + t('route') + '</a></div>'
			+ '<div class="btns" style="margin-top:8px"><button class="btn btn--glass btn--sm" data-act="ics" data-id="' + v.id + '">' + ic('cal', 16) + t('calendar') + '</button><button class="btn btn--glass btn--sm" data-act="req" data-kind="reschedule" data-id="' + v.id + '">' + t('resched') + '</button></div></section>';
	}

	function vHome() {
		var p = D.patient, v = nextVisit(), html = '';
		html += '<p class="eyebrow">' + t('cab') + '</p><h1 class="hello">' + esc(greet()) + ', ' + esc(first(p.name)) + '!</h1>';
		html += '<div class="h2" style="margin-top:14px">' + t('next') + '</div>';
		if (v) { html += visitCard(v); }
		else {
			var pend = pendingVisits();
			html += '<section class="glass empty"><div class="empty__ic">' + ic('cal', 26) + '</div><b>' + (pend.length ? t('pending') : t('no_next')) + '</b><p class="sub" style="margin:4px 0 14px">' + (pend.length ? esc(pend[0].service || '') : t('no_next_sub')) + '</p>'
				+ '<div class="btns"><a class="btn btn--gold" href="#/book">' + t('book') + '</a><button class="btn btn--glass" data-act="qr">' + ic('qr', 18) + 'QR</button></div></section>';
		}
		(D.todo || []).forEach(function (td) {
			if (td.kind === 'review') html += '<a class="glass todo" href="#/review/' + td.visit + '"><div class="row__grow"><b>' + t('todo_review') + '</b><span class="sub">' + esc(td.doctor_name || '') + ' · ' + esc(dd(td.date)) + '</span></div>' + ic('chev', 18) + '</a>';
			if (td.kind === 'wellbeing') html += '<a class="glass todo" style="border-left-color:var(--blue)" href="#/wellbeing/' + td.visit + '"><div class="row__grow"><b>' + t('todo_wb') + '</b><span class="sub">' + t('todo_wb_sub') + ' ' + td.day + '</span></div>' + ic('chev', 18) + '</a>';
		});
		html += '<div class="grid4" style="margin-top:12px">'
			+ '<a class="glass qa" href="#/book"><i>' + ic('plus', 22) + '</i>' + t('book') + '</a>'
			+ '<a class="glass qa" href="#/chat"><i>' + ic('chat', 22) + '</i>' + t('write_doc') + '</a>'
			+ (D.ai ? '<a class="glass qa" href="#/ai"><i>' + ic('spark', 22) + '</i>' + t('ask_ai') + '</a>' : '<a class="glass qa" href="tel:' + esc((city().phones[0] || '').replace(/[^\d+]/g, '')) + '"><i>' + ic('phone', 22) + '</i>' + t('call') + '</a>')
			+ '<a class="glass qa" href="#/card"><i>' + ic('card', 22) + '</i>' + t('my_card') + '</a></div>';

		html += onboarding();
		var r = lastDrops(), ctl = nextControl(), course = dropCourse();
		if (course.length) html += dropsToday(course);
		if ((r && !course.length) || ctl) {
			html += '<div class="h2">' + t('drops_t') + '<a href="#/card">' + t('card') + ' →</a></div><section class="glass card">';
			if (r && !course.length) html += r.data.drops.map(dropRow).join('');
			if (ctl) html += '<div class="drop"><span class="drop__n" style="background:rgba(199,175,114,.18);color:var(--gold-d)">' + ic('cal', 18) + '</span><div class="row__grow"><b>' + t('control') + '</b><div class="sub">' + esc(relDay(ctl)) + '</div></div><a class="btn btn--glass btn--sm" href="#/book">' + t('book') + '</a></div>';
			html += '</section>';
		}
		var am = lastAmsler();
		if (!am || (Date.now() - d(am.created)) > 30 * 864e5) {
			html += '<a class="glass todo todo--test" href="#/test"><span class="todo__ic">' + ic('grid', 22) + '</span><div class="row__grow"><b>' + t('am_card') + '</b><span class="sub">' + t('am_card_sub') + '</span></div>' + ic('chev', 18) + '</a>';
		}
		html += '<div class="h2"></div><section class="ref"><div class="row__grow"><b>' + t('ref_t') + '</b><div class="muted small">' + t('ref_sub') + '</div><code>' + esc(p.ref_code) + '</code></div><button class="btn btn--gold btn--sm" data-act="share">' + ic('share', 16) + t('share') + '</button></section>';
		shell(html);
	}
	function dropRow(x) {
		return '<div class="drop"><span class="drop__n">' + ic('drop', 18) + '</span><div class="row__grow"><b>' + esc(x.name) + '</b><div class="sub">' + esc((t('drops_eye')[x.eye] || '')) + (x.times ? ' · ' + x.times + ' ' + t('per_day') : '') + (x.days ? ' · ' + x.days + ' ' + t('days') : '') + (x.note ? ' · ' + esc(x.note) : '') + '</div></div></div>';
	}

	/* ---- Дневник капель: курс из последнего осмотра, отметки по дням ---- */
	function today() { return D.today || new Date().toISOString().slice(0, 10); }
	function addDays(day, n) { var x = new Date(day + 'T12:00:00'); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); }
	function dropCourse() {
		var r = lastDrops(); if (!r) return [];
		var start = String(r.created).slice(0, 10), out = [];
		r.data.drops.forEach(function (x, i) {
			var days = +x.days || 14, end = addDays(start, days - 1);
			if (today() >= start && today() <= end) out.push({ key: 'r' + r.id + '-' + i, name: x.name, eye: x.eye, times: Math.max(1, Math.min(12, +x.times || 1)), note: x.note, end: end, start: start });
		});
		return out;
	}
	function marks(day, key) { var m = (D.drops || {})[day]; return m && m[key] ? +m[key] : 0; }
	function dayDone(day, course) {
		return course.every(function (c) { return day < c.start || day > c.end || marks(day, c.key) >= c.times; });
	}
	function streak(course) {
		var n = 0, day = today();
		if (!dayDone(day, course)) day = addDays(day, -1);
		while (n < 60 && day >= course.reduce(function (m, c) { return c.start < m ? c.start : m; }, today()) && dayDone(day, course)) { n++; day = addDays(day, -1); }
		return n;
	}
	function dropsToday(course) {
		var total = 0, done = 0;
		course.forEach(function (c) { total += c.times; done += Math.min(c.times, marks(today(), c.key)); });
		var pct = total ? done / total : 0, st = streak(course), R = 22, C = 2 * Math.PI * R;
		var h = '<div id="drops"><div class="h2">' + t('dr_t') + '<a href="#/card">' + t('card') + ' →</a></div><section class="glass card drops">'
			+ '<div class="drops__head"><svg class="ring" width="56" height="56" viewBox="0 0 56 56" aria-hidden="true"><circle cx="28" cy="28" r="' + R + '" class="ring__bg"/><circle cx="28" cy="28" r="' + R + '" class="ring__fg" stroke-dasharray="' + C.toFixed(1) + '" stroke-dashoffset="' + (C * (1 - pct)).toFixed(1) + '"/></svg>'
			+ '<span class="ring__n">' + done + '/' + total + '</span><div class="row__grow"><b>' + (done >= total ? t('dr_done') : (total - done) + ' ' + t('dr_left')) + '</b><div class="sub small">' + (st > 1 ? '<span class="streak">' + st + ' ' + t('dr_streak') + '</span>' : t('dr_sub')) + '</div></div></div>';
		course.forEach(function (c) {
			var m = marks(today(), c.key);
			h += '<div class="drop"><span class="drop__n">' + ic('drop', 18) + '</span><div class="row__grow"><b>' + esc(c.name) + '</b><div class="sub">' + esc(t('drops_eye')[c.eye] || '') + (c.note ? ' · ' + esc(c.note) : '') + ' · ' + t('dr_till') + ' ' + esc(dd(c.end)) + '</div></div>'
				+ '<div class="dots" role="group" aria-label="' + esc(c.name) + '">';
			for (var i = 0; i < c.times; i++) h += '<button class="dot' + (i < m ? ' on' : '') + '" data-act="drop" data-key="' + esc(c.key) + '" data-i="' + i + '" aria-pressed="' + (i < m) + '" aria-label="' + t('dr_mark') + ' ' + (i + 1) + '/' + c.times + '">' + ic('check', 14) + '</button>';
			h += '</div></div>';
		});
		return h + '</section></div>';
	}
	function markDrop(key, i) {
		var course = dropCourse(), c = course.filter(function (x) { return x.key === key; })[0]; if (!c) return;
		var m = marks(today(), key), n = i < m ? i : i + 1; // нажали на закрашенную — снимаем отметку (отмена без диалогов)
		var wasDone = dayDone(today(), course);
		D.drops = D.drops || {}; D.drops[today()] = D.drops[today()] || {}; D.drops[today()][key] = n;
		buzz(n > m ? 10 : 4);
		var box = $('#drops'); if (box) box.outerHTML = dropsToday(course);
		if (!wasDone && dayDone(today(), course)) { var ch = t('dr_cheer'); buzz([10, 60, 10]); toast(ch[Math.floor(Math.random() * ch.length)]); }
		else if (n < m) toast(t('dr_undo'));
		api('me/drops', { body: { day: today(), key: key, n: n } }).then(function (r) { D.drops = r.drops; }).catch(function (e) { toast(e.message); });
	}

	/* ---- Онбординг: маленькие шаги, которые делают следующий визит проще ---- */
	function anketaFilled() { var m = D.medcard || {}; return Object.keys(m).some(function (k) { var v = m[k]; return v && (!Array.isArray(v) || v.length); }); }
	function onboarding() {
		var steps = [
			{ ok: anketaFilled(), t: t('ob_anketa'), s: t('ob_anketa_sub'), href: '#/card', act: 'anketa', ic: 'card' },
			NATIVE ? { ok: notifyOn(), t: t('ob_notify'), s: t('ob_notify_sub'), act: 'notify', ic: 'cal' }
				: { ok: installed(), t: storeLink() ? t('get_app') : t('ob_install'), s: storeLink() ? t('get_app_sub') : t('ob_install_sub'), act: 'install', ic: 'plus' },
			{ ok: !!D.patient.sms_ok, t: t('ob_sms'), s: t('ob_sms_sub'), act: 'sms', ic: 'phone' }
		];
		var done = steps.filter(function (x) { return x.ok; }).length;
		if (done === steps.length || lsGet('occ_ob_hide') === '1') return '';
		return '<section class="glass card ob"><div class="ob__head"><b>' + t('ob_t') + '</b><span class="sub small">' + done + ' ' + t('ob_of') + ' ' + steps.length + '</span><button class="x" data-act="ob-hide" aria-label="×">' + ic('x', 14) + '</button></div>'
			+ '<div class="ob__bar"><i style="width:' + Math.round(done / steps.length * 100) + '%"></i></div>'
			+ steps.map(function (x) { return '<button class="ob__step' + (x.ok ? ' ok' : '') + '" data-act="ob" data-v="' + x.act + '"' + (x.ok ? ' disabled' : '') + '><span class="ob__ic">' + ic(x.ok ? 'check' : x.ic, 18) + '</span><span class="row__grow"><b>' + esc(x.t) + '</b><span class="sub small">' + esc(x.s) + '</span></span>' + (x.ok ? '' : ic('chev', 16)) + '</button>'; }).join('')
			+ '</section>';
	}

	/* ---- Сетка Амслера: домашний тест, результат уходит врачу ---- */
	function lastAmsler() { return (D.feedback || []).filter(function (f) { return f.kind === 'amsler'; })[0] || null; }
	function amslerGrid() {
		var g = '<svg class="amsler" viewBox="0 0 200 200" role="img" aria-label="Amsler grid"><rect width="200" height="200" fill="#fff"/>';
		for (var i = 0; i <= 20; i++) { g += '<path d="M' + (i * 10) + ' 0V200M0 ' + (i * 10) + 'H200" stroke="#111" stroke-width="' + (i % 10 ? .6 : 1.1) + '"/>'; }
		return g + '<circle cx="100" cy="100" r="3.2" fill="#111"/></svg>';
	}
	function vAmsler() {
		var st = { step: 0, ans: {} };
		var draw = function () {
			var v = $('.view'), h = '';
			if (st.step === 0) {
				h = '<section class="glass card" style="margin-top:10px"><div class="am-mini">' + amslerGrid() + '</div><ol class="am-steps">' + t('am_intro').map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ol><p class="sub small" style="margin:10px 0 16px">' + t('am_note') + '</p><button class="btn btn--gold btn--block" data-am="next">' + t('am_go') + '</button></section>';
			} else if (st.step <= 2) {
				var eye = st.step === 1 ? 'od' : 'os';
				h = '<p class="am-eye">' + ic('eye', 18) + ' ' + esc(t('am_eye')[eye]) + '</p><div class="am-wrap">' + amslerGrid() + '</div>'
					+ ['wavy', 'missing'].map(function (q, qi) {
						var k = eye + '_' + q, a = st.ans[k];
						return '<div class="am-q"><span>' + t(qi ? 'am_q2' : 'am_q1') + '</span><div class="seg"><button data-am="ans" data-k="' + k + '" data-v="0" class="' + (a === false ? 'on' : '') + '">' + t('no') + '</button><button data-am="ans" data-k="' + k + '" data-v="1" class="' + (a === true ? 'on' : '') + '">' + t('yes') + '</button></div></div>';
					}).join('')
					+ '<button class="btn btn--gold btn--block" data-am="next"' + (st.ans[eye + '_wavy'] === undefined || st.ans[eye + '_missing'] === undefined ? ' disabled' : '') + '>' + (st.step === 1 ? t('next_eye') : t('am_finish')) + '</button>';
			}
			v.innerHTML = h;
		};
		shell('<div></div>', { title: t('am_t'), noTabs: true });
		draw();
		$('.view').addEventListener('click', function (e) {
			var b = e.target.closest('[data-am]'); if (!b || b.disabled) return;
			if (b.dataset.am === 'ans') { st.ans[b.dataset.k] = b.dataset.v === '1'; buzz(5); draw(); return; }
			if (st.step < 2) { st.step++; draw(); window.scrollTo(0, 0); return; }
			b.disabled = true;
			api('me/feedback', { body: { kind: 'amsler', data: st.ans } }).then(function (r) {
				D.feedback = r.feedback;
				var bad = Object.keys(st.ans).some(function (k) { return st.ans[k]; });
				$('.view').innerHTML = '<section class="glass card center" style="margin-top:10px">' + (bad ? '<div class="alert">' + t('am_bad') + '</div><a class="btn btn--gold btn--block" href="#/book">' + t('book') + '</a>' : '<div class="empty__ic">' + ic('check', 26) + '</div><div class="ok">' + t('am_ok') + '</div>')
					+ '<a class="btn btn--glass btn--block" style="margin-top:8px" href="#/home">' + t('home') + '</a></section>';
			}).catch(function (er) { b.disabled = false; toast(er.message); });
		});
	}
	function vHomeQR() { vHome(); openQR(); }
	function vHomeBook() { route().name === 'book' && history.replaceState(null, '', '#/visits'); vVisits(); openBook(); }

	function openQR() {
		var el = sheet(t('qr_t'), '<p class="sub center" style="margin-bottom:12px">' + t('qr_sub') + '</p><div class="qr" id="qrbox"><div class="boot" style="min-height:200px"><img src="' + esc(B.mark) + '" width="40" alt=""></div></div><p class="sub center" id="qrleft"></p><p class="center" style="margin-top:10px;font-weight:700;font-size:18px">' + esc(D.patient.name) + '</p>');
		var draw = function () {
			api('me/qr').then(function (r) {
				var q = window.qrcode(0, 'M'); q.addData(r.code); q.make();
				var box = $('#qrbox', el); if (!box) return;
				box.innerHTML = q.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
				var left = r.ttl - 30;
				clearInterval(qrTimer);
				qrTimer = setInterval(function () {
					left--; var lt = $('#qrleft', el); if (!lt) return clearInterval(qrTimer);
					lt.textContent = t('qr_upd') + ' ' + Math.floor(left / 60) + ':' + ('0' + (left % 60)).slice(-2);
					if (left <= 0) { clearInterval(qrTimer); draw(); }
				}, 1000);
			}).catch(function (e) { toast(e.message); });
		};
		draw();
	}

	function ics(v) {
		var x = d(v.starts), end = new Date(x.getTime() + 3600e3), c = city(v.city);
		var f = function (z) { return z.getFullYear() + ('0' + (z.getMonth() + 1)).slice(-2) + ('0' + z.getDate()).slice(-2) + 'T' + ('0' + z.getHours()).slice(-2) + ('0' + z.getMinutes()).slice(-2) + '00'; };
		var txt = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Oscar Clinic//Cabinet//RU', 'BEGIN:VEVENT', 'UID:occ-' + v.id + '@oscarclinic', 'DTSTAMP:' + f(new Date()), 'DTSTART:' + f(x), 'DTEND:' + f(end),
			'SUMMARY:OSCAR CLINIC — ' + (v.service || t('visits')), 'LOCATION:' + c.address, 'DESCRIPTION:' + (v.doctor_name || '') + ' ' + (c.phones[0] || ''), 'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:OSCAR CLINIC', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR'].join('\r\n');
		var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([txt], { type: 'text/calendar' })); a.download = 'oscar-clinic.ics'; a.click();
	}

	/* ------------------------------------------------------------------ *
	 * Записи
	 * ------------------------------------------------------------------ */
	function vVisits() {
		var up = D.visits.filter(function (v) { return v.upcoming || (!v.starts && v.status === 'planned'); });
		var past = D.visits.filter(function (v) { return up.indexOf(v) === -1; });
		var row = function (v) {
			var x = d(v.starts);
			return '<button class="item" data-act="visit" data-id="' + v.id + '"><span class="item__date">' + (x ? '<b>' + x.getDate() + '</b><small>' + esc(t('months')[x.getMonth()]) + '</small>' : '<b>…</b><small>' + ic('cal', 12) + '</small>') + '</span>'
				+ '<span class="row__grow"><span class="item__t" style="display:block">' + esc(v.service || t('visits')) + '</span><span class="sub">' + (x ? esc(hm(v.starts)) + ' · ' : '') + esc(v.doctor_name || city(v.city).name) + '</span></span>'
				+ '<span class="pill ' + ({ confirmed: 'pill--green', arrived: 'pill--green', done: '', canceled: 'pill--red', noshow: 'pill--red' }[v.status] || 'pill--gold') + '">' + esc(x || v.status !== 'planned' ? t('st')[v.status] : t('date_soon')) + '</span></button>';
		};
		var html = '<div class="h2" style="margin-top:10px">' + t('upcoming') + '<a href="#/book">+ ' + t('book') + '</a></div>'
			+ (up.length ? '<section class="glass list">' + up.map(row).join('') + '</section>' : '<section class="glass empty"><div class="empty__ic">' + ic('cal', 26) + '</div><b>' + t('no_next') + '</b><p class="sub" style="margin:4px 0 14px">' + t('no_next_sub') + '</p><a class="btn btn--gold" href="#/book">' + t('book') + '</a></section>');
		if (past.length) html += '<div class="h2">' + t('past') + '</div><section class="glass list">' + past.map(row).join('') + '</section>';
		shell(html);
	}

	function openVisit(id) {
		var v = D.visits.filter(function (x) { return x.id === +id; })[0]; if (!v) return;
		var c = city(v.city), html = '';
		if (v.starts) html += '<p style="font-size:22px;font-weight:800">' + esc(relDay(v.starts)) + ', ' + hm(v.starts) + '</p>';
		html += '<p class="sub" style="margin:4px 0 14px"><span class="pill">' + esc(t('st')[v.status] || '') + '</span>' + (v.surgery ? ' <span class="pill pill--blue">' + t('surgery') + '</span>' : '') + '</p>';
		if (v.doctor_name) html += '<div class="row" style="margin-bottom:12px">' + ava(v.doctor_name, v.doctor_photo, '') + '<div><b>' + esc(v.doctor_name) + '</b><div class="sub">' + t('doctor') + '</div></div></div>';
		if (v.service) html += '<p style="margin-bottom:8px"><b>' + esc(v.service) + '</b></p>';
		if (v.wish) html += '<p class="sub" style="margin-bottom:8px">' + esc(v.wish) + '</p>';
		html += '<p class="sub" style="margin-bottom:16px">' + ic('pin', 15) + ' ' + esc(c.address) + '</p>';
		if (v.upcoming) {
			html += '<div class="btns">' + (v.starts ? '<button class="btn btn--gold" data-act="qr">' + ic('qr', 18) + t('qr') + '</button>' : '') + '<a class="btn btn--glass" href="' + esc(c.map) + '" target="_blank" rel="noopener">' + t('route') + '</a></div>'
				+ '<div class="btns" style="margin-top:8px">' + (v.starts ? '<button class="btn btn--glass btn--sm" data-act="ics" data-id="' + v.id + '">' + t('calendar') + '</button>' : '') + '<button class="btn btn--glass btn--sm" data-act="req" data-kind="reschedule" data-id="' + v.id + '">' + t('resched') + '</button><button class="btn btn--danger btn--sm" data-act="req" data-kind="cancel" data-id="' + v.id + '">' + t('cancel') + '</button></div>';
		} else if (v.status === 'done') {
			html += '<div class="btns"><a class="btn btn--glass" href="#/review/' + v.id + '">' + ic('star', 18) + t('todo_review') + '</a></div>';
		}
		sheet(v.service || t('visits'), html);
	}

	function openReq(id, kind) {
		sheet(kind === 'cancel' ? t('req_t_can') : t('req_t_res'), '<form id="f-req"><label class="f"><span>' + t('req_why') + '</span><textarea class="in" name="comment" placeholder="' + (kind === 'cancel' ? '' : esc(t('when_ph'))) + '"></textarea></label><button class="btn btn--gold btn--block">' + t('send_req') + '</button></form>', function (el) {
			$('#f-req', el).addEventListener('submit', function (e) {
				e.preventDefault();
				api('me/visit/' + id + '/request', { body: { action: kind, comment: e.target.comment.value } }).then(function () { closeSheet(); toast(t('req_ok')); load(); }).catch(function (er) { toast(er.message); });
			});
		});
	}

	function openBook(prefill) {
		prefill = prefill || {};
		var p = D.patient;
		var cityOpts = Object.keys(D.cities).map(function (c) { return '<label class="chip"><input type="radio" name="city" value="' + c + '"' + (c === p.city ? ' checked' : '') + '>' + esc(D.cities[c].name) + '</label>'; }).join('');
		var docs = function (c) { return '<option value="">' + t('any_doc') + '</option>' + D.doctors.filter(function (x) { return !x.cities.length || x.cities.indexOf(c) !== -1; }).map(function (x) { return '<option value="' + esc(x.id) + '"' + (prefill.doctor === x.id ? ' selected' : '') + '>' + esc(x.name) + '</option>'; }).join(''); };
		var svcs = function (c) { return '<option value="">' + t('any_svc') + '</option>' + D.services.filter(function (x) { return !x.cities.length || x.cities.indexOf(c) !== -1; }).map(function (x) { return '<option>' + esc(x.title) + '</option>'; }).join(''); };
		sheet(t('book'), '<form id="f-book"><div class="f"><span>' + t('city') + '</span><div class="chips">' + cityOpts + '</div></div>'
			+ '<label class="f"><span>' + t('service') + '</span><select class="in" name="service">' + svcs(p.city) + '</select></label>'
			+ '<label class="f"><span>' + t('doctor') + '</span><select class="in" name="doctor">' + docs(p.city) + '</select></label>'
			+ '<label class="f"><span>' + t('when') + '</span><input class="in" name="when" placeholder="' + esc(t('when_ph')) + '"></label>'
			+ '<label class="f"><span>' + t('comment') + '</span><textarea class="in" name="comment">' + esc(prefill.comment || '') + '</textarea></label>'
			+ '<button class="btn btn--gold btn--block">' + t('send_req') + '</button></form>', function (el) {
			var f = $('#f-book', el);
			f.addEventListener('change', function (e) { if (e.target.name === 'city') { f.doctor.innerHTML = docs(e.target.value); f.service.innerHTML = svcs(e.target.value); } });
			f.addEventListener('submit', function (e) {
				e.preventDefault();
				var fd = new FormData(f), btn = f.querySelector('button'); btn.disabled = true;
				api('me/book', { body: { city: fd.get('city'), service: fd.get('service'), doctor: fd.get('doctor'), when: fd.get('when'), comment: fd.get('comment'), lang: L } })
					.then(function (r) { D.visits = r.visits; closeSheet(); toast(t('book_ok')); if (route().name === 'visits') vVisits(); })
					.catch(function (er) { btn.disabled = false; toast(er.message); });
			});
		});
	}

	/* ------------------------------------------------------------------ *
	 * Медкарта
	 * ------------------------------------------------------------------ */
	var cardTab = 'records';
	function vCard() {
		var html = '<div class="seg" style="margin:10px 0 6px"><button data-act="cardtab" data-v="records" class="' + (cardTab === 'records' ? 'on' : '') + '">' + (L === 'kz' ? 'Қорытынды' : 'Заключения') + '</button><button data-act="cardtab" data-v="anketa" class="' + (cardTab === 'anketa' ? 'on' : '') + '">' + (L === 'kz' ? 'Сауалнама' : 'Анкета') + '</button><button data-act="cardtab" data-v="tests" class="' + (cardTab === 'tests' ? 'on' : '') + '">' + t('tests') + '</button></div>';
		if (cardTab === 'records') {
			html += D.records.length ? D.records.map(recordCard).join('') : '<section class="glass empty" style="margin-top:12px"><div class="empty__ic">' + ic('card', 26) + '</div><p class="sub">' + t('no_records') + '</p></section>';
		} else if (cardTab === 'tests') {
			var tests = (D.feedback || []).filter(function (f) { return f.kind === 'amsler'; });
			html += '<a class="glass todo todo--test" style="margin-top:12px" href="#/test"><span class="todo__ic">' + ic('grid', 22) + '</span><div class="row__grow"><b>' + t('am_t') + '</b><span class="sub">' + t('am_card_sub') + '</span></div>' + ic('chev', 18) + '</a>';
			if (tests.length) html += '<div class="h2">' + t('am_hist') + '</div><section class="glass list">' + tests.map(function (f) { var x = f.data || {}; return '<div class="item"><span class="row__grow"><span class="item__t" style="display:block">' + esc(dd(f.created)) + ' ' + esc(String(f.created).slice(0, 4)) + '</span><span class="sub">OD: ' + (x.od_wavy || x.od_missing ? '⚠' : '✓') + ' · OS: ' + (x.os_wavy || x.os_missing ? '⚠' : '✓') + '</span></span><span class="pill ' + (f.alert ? 'pill--red' : 'pill--green') + '">' + (f.alert ? (L === 'kz' ? 'Дәрігерге' : 'Передано врачу') : (L === 'kz' ? 'Қалыпты' : 'Без искажений')) + '</span></div>'; }).join('') + '</section>';
		} else {
			html += '<p class="sub" style="margin:12px 4px">' + t('anketa_sub') + '</p><form id="f-mc" class="glass card">' + D.schema.map(field).join('') + '<button class="btn btn--gold btn--block">' + t('save') + '</button></form>';
		}
		shell(html);
		var f = $('#f-mc');
		if (f) f.addEventListener('submit', function (e) {
			e.preventDefault();
			var data = {};
			D.schema.forEach(function (s) {
				if (s.t === 'bool') data[s.k] = !!(f[s.k] && f[s.k].checked);
				else if (s.t === 'multi') data[s.k] = $$('input[name="' + s.k + '"]:checked', f).map(function (x) { return x.value; });
				else data[s.k] = f[s.k] ? f[s.k].value : '';
			});
			api('me/medcard', { body: { data: data } }).then(function (r) { D.medcard = r.medcard; toast(t('saved')); }).catch(function (er) { toast(er.message); });
		});
	}
	function field(s) {
		var v = D.medcard[s.k], lab = s[L] || s.ru;
		if (s.t === 'bool') return '<label class="chk"><input type="checkbox" name="' + s.k + '"' + (v ? ' checked' : '') + '><span>' + esc(lab) + '</span></label>';
		if (s.t === 'multi') return '<div class="f"><span>' + esc(lab) + '</span><div class="chips">' + s.o.map(function (o) { return '<label class="chip"><input type="checkbox" name="' + s.k + '" value="' + o.v + '"' + ((v || []).indexOf(o.v) !== -1 ? ' checked' : '') + '>' + esc(o[L] || o.ru) + '</label>'; }).join('') + '</div></div>';
		if (s.t === 'select') return '<label class="f"><span>' + esc(lab) + '</span><select class="in" name="' + s.k + '"><option value=""></option>' + s.o.map(function (o) { return '<option value="' + o.v + '"' + (v === o.v ? ' selected' : '') + '>' + esc(o[L] || o.ru) + '</option>'; }).join('') + '</select></label>';
		if (s.t === 'text') return '<label class="f"><span>' + esc(lab) + '</span><textarea class="in" name="' + s.k + '">' + esc(v || '') + '</textarea></label>';
		return '<label class="f"><span>' + esc(lab) + '</span><input class="in" name="' + s.k + '" value="' + esc(v || '') + '"></label>';
	}
	function recordCard(r) {
		var x = r.data || {}, h = '<section class="glass rec"><div class="rec__head"><div><b>' + esc(dd(r.created)) + ' ' + esc(String(r.created).slice(0, 4)) + '</b><div class="sub">' + esc(r.doctor_name) + '</div></div>' + (r.control_date ? '<span class="pill pill--gold">' + t('control') + ': ' + esc(dd(r.control_date)) + '</span>' : '') + '</div>';
		if (x.va_od || x.va_os || x.iop_od || x.iop_os || x.vacc_od || x.ref_od) {
			h += '<div class="va"><span></span><span>OD</span><span>OS</span>';
			if (x.va_od || x.va_os) h += '<span>' + t('va') + '</span><b>' + esc(x.va_od || '—') + '</b><b>' + esc(x.va_os || '—') + '</b>';
			if (x.vacc_od || x.vacc_os) h += '<span>' + t('vacc') + '</span><b>' + esc(x.vacc_od || '—') + '</b><b>' + esc(x.vacc_os || '—') + '</b>';
			if (x.ref_od || x.ref_os) h += '<span>' + t('ref') + '</span><b>' + esc(x.ref_od || '—') + '</b><b>' + esc(x.ref_os || '—') + '</b>';
			if (x.iop_od || x.iop_os) h += '<span>' + t('iop') + '</span><b>' + esc(x.iop_od || '—') + '</b><b>' + esc(x.iop_os || '—') + '</b>';
			h += '</div>';
		}
		['complaints', 'diagnosis', 'conclusion', 'recommend'].forEach(function (k) { if (x[k]) h += '<p><b>' + t(k) + '</b>' + esc(x[k]) + '</p>'; });
		if (x.drops && x.drops.length) h += '<p><b>' + t('drops_t') + '</b></p>' + x.drops.map(dropRow).join('');
		return h + '</section>';
	}

	/* ------------------------------------------------------------------ *
	 * Чаты с врачами и регистратурой
	 * ------------------------------------------------------------------ */
	function vChat(id) {
		if (id) return vThread(id);
		var html = '<p class="sub" style="margin:10px 4px 12px">' + t('chats_sub') + '</p><section class="glass list">' + D.threads.map(function (th) {
			return '<a class="item" href="#/chat/' + esc(th.id) + '">' + (th.id === 'clinic' ? '<span class="ava" style="background:var(--ink)">' + ic('phone', 18) + '</span>' : ava(th.name, th.photo, '')) + '<span class="row__grow"><span class="item__t" style="display:block">' + esc(th.name) + '</span><span class="sub" style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(th.last ? th.last.body : th.role) + '</span></span>' + (th.unread ? '<span class="badge">' + th.unread + '</span>' : ic('chev', 18)) + '</a>';
		}).join('') + '</section>';
		shell(html);
	}
	function msgHtml(m) {
		var me = m.sender === 'p';
		var sys = m.sender === 's' && /^✅/.test(m.body);
		return '<div class="msg ' + (sys ? 'msg--sys' : me ? 'msg--me' : 'msg--them') + '">' + (m.author && !me ? '<small style="margin:0 0 2px;opacity:.6">' + esc(m.author) + '</small>' : '') + esc(m.body) + '<small>' + esc(hm(m.created)) + ' · ' + esc(dd(m.created)) + '</small></div>';
	}
	function vThread(id) {
		var th = D.threads.filter(function (x) { return x.id === id; })[0] || { id: id, name: id === 'clinic' ? t('clinic_reg') : '' };
		shell('<div class="chat" id="chat"><div class="boot" style="min-height:30vh"><img src="' + esc(B.mark) + '" width="36" alt=""></div></div>'
			+ '<form class="composer composer--full" id="f-msg"><div class="wrap"><div class="composer__box glass" data-lg="26" data-lg-edge="16" data-lg-scale="14"><textarea name="body" rows="1" placeholder="' + esc(t('write')) + '"></textarea><button class="send" aria-label="→">' + ic('send', 20) + '</button></div></div></form>',
			{ title: th.name, sub: th.role || '', noTabs: true });
		var box = $('#chat'), last = 0, f = $('#f-msg');
		var paint = function (list, replace) {
			if (replace) box.innerHTML = list.length ? '' : '<p class="sub center" style="margin-top:20vh">' + t('no_msgs') + '</p>';
			if (list.length && !replace && box.querySelector('p.sub')) box.innerHTML = '';
			list.forEach(function (m) { if (m.id > last) { box.insertAdjacentHTML('beforeend', msgHtml(m)); last = m.id; } });
			if (list.length) window.scrollTo(0, document.body.scrollHeight);
		};
		var pull = function (first) { return api('me/messages/' + encodeURIComponent(id), { query: { after: first ? 0 : last } }).then(function (r) { paint(r.messages, first); }); };
		pull(true).then(function () { th.unread = 0; });
		threadT = setInterval(function () { if (!document.hidden) pull(false).catch(function () {}); }, 8000);
		autosize(f.body);
		f.addEventListener('submit', function (e) {
			e.preventDefault(); var body = f.body.value.trim(); if (!body) return;
			f.body.value = ''; f.body.style.height = '';
			api('me/messages/' + encodeURIComponent(id), { body: { body: body, after: last } }).then(function (r) { paint(r.messages, false); }).catch(function (er) { toast(er.message); f.body.value = body; });
		});
		f.body.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.matchMedia('(pointer:fine)').matches) { e.preventDefault(); f.requestSubmit(); } });
	}
	function autosize(ta) { ta.addEventListener('input', function () { ta.style.height = 'auto'; ta.style.height = Math.min(140, ta.scrollHeight) + 'px'; }); }

	/* ------------------------------------------------------------------ *
	 * Личный ИИ «Оскар»
	 * ------------------------------------------------------------------ */
	var aiMsgs = [];
	try { aiMsgs = JSON.parse(sessionStorage.getItem('occ_ai') || '[]'); } catch (e) {}
	function saveAi() { try { sessionStorage.setItem('occ_ai', JSON.stringify(aiMsgs.slice(-30))); } catch (e) {} }

	function vAI() {
		if (!D.ai) { shell('<section class="glass empty" style="margin-top:20px"><p>' + t('ai_off') + '</p><a class="btn btn--gold" style="margin-top:14px" href="#/chat/clinic">' + t('to_chat') + '</a></section>'); return; }
		var name = D.ai_name || 'Оскар';
		shell('<div class="glass ai-head"><span class="orb">' + orbIc(22) + '</span><div><b>' + esc(name) + '</b><div class="sub small">' + t('ai_sub') + '</div></div></div><div class="chat" id="chat"></div>'
			+ '<form class="composer" id="f-ai"><div class="wrap"><div class="suggest" id="sugg">' + t('ai_q').map(function (q) { return '<button type="button" data-q="' + esc(q) + '">' + esc(q) + '</button>'; }).join('') + '</div><div class="composer__box glass" data-lg="26" data-lg-edge="16" data-lg-scale="14"><textarea name="q" rows="1" placeholder="' + esc(t('write')) + '"></textarea><button class="send" aria-label="→">' + ic('send', 20) + '</button></div></div></form>');
		var box = $('#chat'), f = $('#f-ai');
		var bubble = function (m) {
			if (m.role === 'user') return '<div class="msg msg--me">' + esc(m.text) + '</div>';
			var acts = '';
			if (m.book) acts += '<a class="btn btn--gold" href="#/book">' + t('book') + '</a>';
			if (m.doctor) acts += '<a class="btn btn--glass" href="#/chat">' + t('to_doc') + '</a>';
			if (m.reschedule) acts += '<a class="btn btn--glass" href="#/visits">' + t('resched') + '</a>';
			if (m.emergency) acts += '<a class="btn btn--danger" href="tel:103">103</a><a class="btn btn--danger" href="tel:112">112</a>';
			return '<div class="msg msg--them">' + md(m.text) + (acts ? '<div class="msg__acts">' + acts + '</div>' : '') + '</div>';
		};
		var paint = function () {
			box.innerHTML = '<div class="msg msg--them">' + md(t('ai_hello').replace('{name}', first(D.patient.name))) + '</div>' + aiMsgs.map(bubble).join('');
			$('#sugg').hidden = aiMsgs.length > 0;
			window.scrollTo(0, document.body.scrollHeight);
		};
		paint();
		var ask = function (q) {
			q = q.trim(); if (!q) return;
			aiMsgs.push({ role: 'user', text: q }); saveAi(); paint();
			box.insertAdjacentHTML('beforeend', '<div class="msg msg--them" id="typing"><span class="typing"><i></i><i></i><i></i></span></div>');
			window.scrollTo(0, document.body.scrollHeight);
			var btn = f.querySelector('.send'); btn.disabled = true;
			api('me/ai', { body: { lang: L, messages: aiMsgs.map(function (m) { return { role: m.role, text: m.text }; }) } })
				.then(function (r) { aiMsgs.push({ role: 'model', text: r.reply, book: r.book, doctor: r.doctor, reschedule: r.reschedule, emergency: r.emergency }); })
				.catch(function (er) { aiMsgs.push({ role: 'model', text: er.message || t('ai_err'), doctor: true }); })
				.then(function () { btn.disabled = false; saveAi(); if (box.isConnected) paint(); });
		};
		autosize(f.q);
		f.addEventListener('submit', function (e) { e.preventDefault(); var q = f.q.value; f.q.value = ''; f.q.style.height = ''; ask(q); });
		f.q.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.matchMedia('(pointer:fine)').matches) { e.preventDefault(); f.requestSubmit(); } });
		$('#sugg').addEventListener('click', function (e) { var b = e.target.closest('[data-q]'); if (b) ask(b.dataset.q); });
	}

	/* ------------------------------------------------------------------ *
	 * Профиль
	 * ------------------------------------------------------------------ */
	function vProfile() {
		var p = D.patient;
		var html = '<section class="glass card" style="margin-top:10px"><div class="row">' + ava(p.name, '', 'ava--lg') + '<div class="row__grow"><b style="font-size:18px">' + esc(p.name) + '</b><div class="sub">' + esc(p.phone) + '</div><div class="sub small">' + t('since') + ' ' + esc(dd(p.created)) + ' ' + esc(String(p.created).slice(0, 4)) + '</div></div></div></section>'
			+ '<form id="f-prof" class="glass card">'
			+ '<label class="f"><span>' + t('name') + '</span><input class="in" name="name" value="' + esc(p.name) + '" required minlength="2"></label>'
			+ '<label class="f"><span>' + t('birth') + '</span><input class="in" type="date" name="birth" value="' + esc(p.birth || '') + '"></label>'
			+ '<div class="f"><span>' + t('gender') + '</span><div class="chips"><label class="chip"><input type="radio" name="gender" value="f"' + (p.gender === 'f' ? ' checked' : '') + '>' + t('female') + '</label><label class="chip"><input type="radio" name="gender" value="m"' + (p.gender === 'm' ? ' checked' : '') + '>' + t('male') + '</label></div></div>'
			+ '<div class="f"><span>' + t('city') + '</span><div class="chips">' + Object.keys(D.cities).map(function (c) { return '<label class="chip"><input type="radio" name="city" value="' + c + '"' + (p.city === c ? ' checked' : '') + '>' + esc(D.cities[c].name) + '</label>'; }).join('') + '</div></div>'
			+ '<label class="chk"><input type="checkbox" name="sms_ok"' + (p.sms_ok ? ' checked' : '') + '><span>' + t('sms_ok') + '</span></label>'
			+ '<button class="btn btn--gold btn--block">' + t('save') + '</button></form>'
			+ '<section class="glass card"><div class="row"><div class="row__grow"><b>' + t('lang') + '</b></div><div style="width:150px">' + langSeg() + '</div></div></section>'
			+ '<section class="glass card"><div class="row"><div class="row__grow"><b>' + t('theme') + '</b></div><div class="seg" style="width:200px">' + ['light', 'dark'].map(function (k) { var cur = lsGet('occ_theme') === 'dark' ? 'dark' : 'light'; return '<button data-act="theme" data-v="' + k + '" class="' + (cur === k ? 'on' : '') + '">' + t('th_' + k) + '</button>'; }).join('') + '</div></div></section>'
			+ (NATIVE ? '<section class="glass card"><label class="row" style="cursor:pointer"><div class="row__grow"><b>' + t('nt_t') + '</b><p class="sub small" style="margin-top:4px">' + t('nt_sub') + '</p></div><input type="checkbox" class="switch" data-act="notify"' + (notifyOn() ? ' checked' : '') + '></label></section>'
				: (standalone() ? '' : '<section class="glass card"><div class="row"><div class="row__grow"><b>' + (storeLink() ? t('get_app') : t('install')) + '</b><p class="sub small" style="margin-top:4px">' + (storeLink() ? t('get_app_sub') : t('ob_install_sub')) + '</p></div><button class="btn btn--glass btn--sm" data-act="install">' + t('install_btn') + '</button></div></section>'))
			+ '<div class="btns" style="margin-top:6px"><a class="btn btn--glass" href="' + esc(B.site) + '">' + t('site') + '</a><button class="btn btn--danger" data-act="logout">' + ic('out', 18) + t('logout') + '</button></div>'
			+ '<p class="center" style="margin:22px 0 8px"><button class="linkbtn" data-act="delete">' + t('del_t') + '</button></p>';
		shell(html, { title: t('profile') });
		$('#f-prof').addEventListener('submit', function (e) {
			e.preventDefault(); var f = e.target, fd = new FormData(f);
			api('me/profile', { body: { name: fd.get('name'), birth: fd.get('birth'), gender: fd.get('gender') || '', city: fd.get('city'), sms_ok: f.sms_ok.checked } })
				.then(function (r) { D.patient = r.patient; toast(t('saved')); }).catch(function (er) { toast(er.message); });
		});
	}

	/* ------------------------------------------------------------------ *
	 * Отзыв и самочувствие
	 * ------------------------------------------------------------------ */
	function vReview(vid) {
		var v = D.visits.filter(function (x) { return x.id === +vid; })[0] || {};
		var html = '<section class="glass card center" style="margin-top:10px">' + (v.doctor_name ? '<div style="display:flex;justify-content:center;margin-bottom:8px">' + ava(v.doctor_name, v.doctor_photo, 'ava--lg') + '</div><b>' + esc(v.doctor_name) + '</b><div class="sub">' + esc(v.service || '') + ' · ' + esc(dd(v.starts)) + '</div>' : '')
			+ '<div class="stars" id="stars">' + [1, 2, 3, 4, 5].map(function (n) { return '<button type="button" data-n="' + n + '" aria-label="' + n + '">★</button>'; }).join('') + '</div></section>'
			+ '<form id="f-rv" class="glass card"><label class="f"><span>' + t('rv_liked') + '</span><textarea class="in" name="liked"></textarea></label><label class="f"><span>' + t('rv_improve') + '</span><textarea class="in" name="improve"></textarea></label><button class="btn btn--gold btn--block" disabled>' + t('rv_send') + '</button></form>';
		shell(html, { title: t('rv_t') });
		var rating = 0, f = $('#f-rv');
		$('#stars').addEventListener('click', function (e) { var b = e.target.closest('[data-n]'); if (!b) return; rating = +b.dataset.n; $$('#stars button').forEach(function (x) { x.classList.toggle('on', +x.dataset.n <= rating); }); f.querySelector('button').disabled = false; });
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			api('me/feedback', { body: { kind: 'review', visit: +vid || 0, doctor: v.doctor_id || '', rating: rating, data: { liked: f.liked.value, improve: f.improve.value, comment: [f.liked.value, f.improve.value].filter(Boolean).join(' / ') } } }).then(function (r) {
				D.feedback = r.feedback; D.todo = (D.todo || []).filter(function (x) { return !(x.kind === 'review' && x.visit === +vid); });
				var out = '<section class="glass card center" style="margin-top:10px"><div class="empty__ic">' + ic('star', 26) + '</div><b style="font-size:18px">' + t('rv_thanks') + '</b>';
				if (rating <= 3) out += '<p class="sub" style="margin-top:8px">' + t('rv_sorry') + '</p>';
				if (r.public) out += '<p class="sub" style="margin:8px 0 14px">' + t('rv_public') + '</p><a class="btn btn--gold btn--block" href="' + esc(r.public) + '" target="_blank" rel="noopener">' + t('rv_2gis') + '</a>';
				out += '<a class="btn btn--glass btn--block" style="margin-top:8px" href="#/home">' + t('home') + '</a></section>';
				$('.view').innerHTML = out;
			}).catch(function (er) { toast(er.message); });
		});
	}

	function vWellbeing(vid) {
		var v = D.visits.filter(function (x) { return x.id === +vid; })[0] || {};
		var c = city(v.city), tel = (c.phones[0] || '').replace(/[^\d+]/g, '');
		var html = '<form id="f-wb" class="glass card" style="margin-top:10px">'
			+ '<div class="f"><span>' + t('wb_pain') + ': <b id="pv">0</b>/10</span><input class="range" type="range" name="pain" min="0" max="10" value="0"></div>'
			+ '<div class="f"><span>' + t('wb_vision') + '</span><div class="chips"><label class="chip"><input type="radio" name="vision" value="better">' + t('better') + '</label><label class="chip"><input type="radio" name="vision" value="same" checked>' + t('same') + '</label><label class="chip"><input type="radio" name="vision" value="worse">' + t('worse') + '</label></div></div>'
			+ '<div class="f"><div class="chips"><label class="chip"><input type="checkbox" name="redness">' + t('wb_red') + '</label><label class="chip"><input type="checkbox" name="tearing">' + t('wb_tear') + '</label><label class="chip"><input type="checkbox" name="flashes">' + t('wb_flash') + '</label></div></div>'
			+ '<label class="f"><span>' + t('comment') + '</span><textarea class="in" name="comment"></textarea></label>'
			+ '<button class="btn btn--gold btn--block">' + t('wb_send') + '</button></form>';
		shell(html, { title: t('wb_t'), sub: v.service || '' });
		var f = $('#f-wb');
		f.pain.addEventListener('input', function () { $('#pv').textContent = f.pain.value; });
		f.addEventListener('submit', function (e) {
			e.preventDefault(); var fd = new FormData(f);
			var data = { pain: +fd.get('pain'), vision: fd.get('vision'), redness: !!fd.get('redness'), tearing: !!fd.get('tearing'), flashes: !!fd.get('flashes'), comment: fd.get('comment') };
			api('me/feedback', { body: { kind: 'wellbeing', visit: +vid || 0, data: data } }).then(function () {
				var alert = data.pain >= 7 || data.vision === 'worse' || data.flashes;
				D.todo = (D.todo || []).filter(function (x) { return !(x.kind === 'wellbeing' && x.visit === +vid); });
				$('.view').innerHTML = '<section class="glass card center" style="margin-top:10px">' + (alert ? '<div class="alert">' + t('wb_alert') + '</div><a class="btn btn--gold btn--block" href="tel:' + esc(tel) + '">' + ic('phone', 18) + esc(c.phones[0] || '') + '</a>' : '<div class="ok">' + t('wb_ok') + '</div>') + '<a class="btn btn--glass btn--block" style="margin-top:8px" href="#/home">' + t('home') + '</a></section>';
			}).catch(function (er) { toast(er.message); });
		});
	}

	/* ------------------------------------------------------------------ *
	 * Общие действия
	 * ------------------------------------------------------------------ */
	document.addEventListener('click', function (e) {
		if (!D) return;
		var a = e.target.closest('[data-act]'); if (!a) { var l = e.target.closest('[data-lang]'); if (l) setLang(l.dataset.lang); return; }
		var act = a.dataset.act;
		if (act === 'back') { history.length > 1 ? history.back() : (location.hash = '#/home'); }
		else if (act === 'qr') { openQR(); }
		else if (act === 'ics' && NATIVE) { (notifyOn() ? Promise.resolve(true) : enableNotify()).then(function (ok) { if (ok) { syncReminders(); toast(t('nt_cal')); } }); }
		else if (act === 'ics') { ics(D.visits.filter(function (v) { return v.id === +a.dataset.id; })[0]); }
		else if (act === 'req') { openReq(a.dataset.id, a.dataset.kind); }
		else if (act === 'visit') { openVisit(a.dataset.id); }
		else if (act === 'cardtab') { cardTab = a.dataset.v; vCard(); }
		else if (act === 'drop') { markDrop(a.dataset.key, +a.dataset.i); }
		else if (act === 'notify') {
			if (a.type === 'checkbox' && !a.checked) { lsSet('occ_notify', null); if (NP.LocalNotifications) NP.LocalNotifications.getPending().then(function (r) { var o = ((r && r.notifications) || []).map(function (n) { return { id: n.id }; }); if (o.length) NP.LocalNotifications.cancel({ notifications: o }); }); }
			else enableNotify().then(function (ok) { if (a.type === 'checkbox') a.checked = ok; });
		}
		else if (act === 'delete') {
			sheet(t('del_t'), '<p style="margin-bottom:16px">' + t('del_txt') + '</p><button class="btn btn--danger btn--block" data-act="delete-yes">' + t('del_btn') + '</button>');
		}
		else if (act === 'delete-yes') {
			a.disabled = true;
			api('me/delete', { body: { confirm: 'DELETE' } }).then(function () {
				try { sessionStorage.clear(); localStorage.removeItem('occ_notify'); } catch (x) {}
				if (NP.LocalNotifications) NP.LocalNotifications.getPending().then(function (r) { var o = ((r && r.notifications) || []).map(function (n) { return { id: n.id }; }); if (o.length) NP.LocalNotifications.cancel({ notifications: o }); });
				toast(t('del_ok')); setTimeout(function () { location.hash = ''; location.reload(); }, 1200);
			}).catch(function (er) { a.disabled = false; toast(er.message); });
		}
		else if (act === 'install') { openInstall(); }
		else if (act === 'installed') { lsSet('occ_installed', '1'); closeSheet(); if (route().name === 'home') vHome(); }
		else if (act === 'ob-hide') { lsSet('occ_ob_hide', '1'); var ob = a.closest('.ob'); if (ob) ob.remove(); }
		else if (act === 'theme') { lsSet('occ_theme', a.dataset.v === 'dark' ? 'dark' : null); applyTheme(a.dataset.v); $$('[data-act="theme"]').forEach(function (x) { x.classList.toggle('on', x === a); }); }
		else if (act === 'ob') {
			var v = a.dataset.v;
			if (v === 'anketa') { cardTab = 'anketa'; location.hash = '#/card'; }
			else if (v === 'install') openInstall();
			else if (v === 'notify') enableNotify().then(function () { if (route().name === 'home') vHome(); });
			else if (v === 'sms') { a.disabled = true; api('me/profile', { body: { sms_ok: true } }).then(function (r) { D.patient = r.patient; toast(t('saved')); vHome(); }).catch(function (er) { a.disabled = false; toast(er.message); }); }
		}
		else if (act === 'logout') { api('auth/logout', { body: {} }).then(function () { try { sessionStorage.removeItem('occ_ai'); } catch (x) {} location.hash = ''; location.reload(); }); }
		else if (act === 'share') {
			var url = location.origin + location.pathname + '?ref=' + D.patient.ref_code;
			var txt = 'OSCAR CLINIC — ' + (L === 'kz' ? 'көз клиникасы. Менің кодым: ' : 'клиника микрохирургии глаза. Мой код: ') + D.patient.ref_code;
			nativeShare('OSCAR CLINIC', txt, url);
		}
	});
	window.addEventListener('hashchange', function () { closeSheet(); if (D) render(); });

	function load() {
		return api('me').then(function (r) { D = r; L = r.patient.lang === 'kz' ? 'kz' : 'ru'; document.documentElement.lang = L === 'kz' ? 'kk' : 'ru'; render(); syncReminders(); })
			.catch(function (e) { if (e.status === 401 || e.status === 403) { D = null; authView(); } else { app.innerHTML = '<div class="auth"><div class="auth__card glass center"><p>' + esc(e.message) + '</p><button class="btn btn--gold" style="margin-top:14px" onclick="location.reload()">↻</button></div></div>'; } });
	}

	// Непрочитанные — раз в 30 секунд
	function startPoll() {
		clearInterval(pollT);
		pollT = setInterval(function () {
			if (!D || document.hidden) return;
			api('me/poll').then(function (r) {
				if (r.unread === unread()) return;
				api('me').then(function (x) {
					D = x;
					var rt = route();
					if (rt.name === 'home' || rt.name === 'visits' || (rt.name === 'chat' && !rt.arg)) { render(); return; }
					var tab = $('.tabbar a[href="#/chat"]'); // в остальных экранах — только значок
					if (tab) { var b = tab.querySelector('.badge'); if (b) b.remove(); if (unread()) tab.insertAdjacentHTML('beforeend', '<span class="badge">' + unread() + '</span>'); }
				});
			}).catch(function () {});
		}, 30000);
	}

	if (!NATIVE && 'serviceWorker' in navigator && B.sw) { navigator.serviceWorker.register(B.sw, { scope: B.scope }).catch(function () {}); }
	document.documentElement.lang = L === 'kz' ? 'kk' : 'ru';
	if (B.logged) { load().then(startPoll); } else { authView(); }
})();
