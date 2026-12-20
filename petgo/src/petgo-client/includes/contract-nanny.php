<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.18 ДОГОВОР С ЗООНЯНЕЙ
   Договор возмездного оказания услуг (гражданско-правовой, не трудовой) между PetGo (Заказчик)
   и зооняней (Исполнитель). Подписывается ТОЛЬКО электронной цифровой подписью в eGov mobile
   (QR-подписание через SIGEX): зооняня читает договор, ставит галочку «прочитала и согласна»,
   подписывает в eGov. Проверяем: подписан именно этот PDF, сертификат НУЦ РК действует,
   ИИН в подписи совпадает с ИИН в договоре.
   Без подписанного договора зооняня не может брать и принимать заказы (можно выключить в настройках).
   Реквизиты Заказчика — те же, что в договоре с клиентами (Настройки → «Договор с клиентами»).
   ============================================================ */

define('PETGO_NCT_TPL', '2026.12');

function petgo_nct_cfg() {
    $c = get_option('petgo_nct', array());
    return array_merge(array('req' => '1', 'pay' => 'раз в неделю, по понедельникам, за выполненные и подтверждённые Заказы прошедшей недели'), is_array($c) ? $c : array());
}

/* договор можно подписывать, когда заполнены реквизиты PetGo */
function petgo_nct_ready() {
    return function_exists('petgo_ct_cfg') && ($c = petgo_ct_cfg()) && $c['name'] !== '' && $c['id'] !== '' && $c['addr'] !== '';
}

function petgo_nct_get($uid) {
    $r = petgo_nct_raw($uid);
    return ($r && (!function_exists('petgo_ctx_fresh') || petgo_ctx_fresh('nanny', $r))) ? $r : null;
}

/* 42.30: последний подписанный договор, даже если вышла новая редакция; старая редакция — нужно подписать заново */
function petgo_nct_raw($uid) {
    $r = get_user_meta((int) $uid, 'petgo_nct', true);
    return (is_array($r) && !empty($r['st'])) ? $r : null;
}

function petgo_nct_old($uid) {
    return !petgo_nct_get($uid) && petgo_nct_raw($uid) ? petgo_nct_raw($uid) : null;
}

function petgo_nct_is_nanny($uid) {
    $u = get_userdata((int) $uid);
    return $u && function_exists('petgo_role_of') && petgo_role_of($u) === 'nanny';
}

/* без договора зооняня не берёт и не принимает заказы */
function petgo_nct_block($uid) {
    /* 42.19: договор обязателен всегда — без него зооняня не берёт, не принимает и не начинает заказ */
    return petgo_nct_ready() && petgo_nct_is_nanny($uid) && !petgo_nct_get($uid);
}

/* ИИН: 12 цифр и контрольная сумма */
/* имя сотрудника из профиля */
function petgo_nct_pname($uid) {
    $u = get_userdata((int) $uid);
    return $u ? trim($u->display_name) : '';
}

function petgo_iin_ok($iin) {
    if (!preg_match('/^\d{12}$/', (string) $iin)) {
        return false;
    }
    $d = array_map('intval', str_split($iin));
    $s = 0;
    for ($i = 0; $i < 11; $i++) {
        $s += $d[$i] * ($i + 1);
    }
    $k = $s % 11;
    if ($k === 10) {
        $s = 0;
        for ($i = 0; $i < 11; $i++) {
            $s += $d[$i] * ((($i + 2) % 11) ?: 11);
        }
        $k = $s % 11;
        if ($k === 10) {
            return false;
        }
    }
    return $k === $d[11];
}

function petgo_nct_data($uid, $in, $ts = 0) {
    $ts = $ts ? $ts : time();
    return array(
        'uid' => (int) $uid, 'no' => 'Н-' . (int) $uid . '/' . wp_date('dmy', $ts, petgo_tz()), 'ts' => $ts, 'date' => petgo_ct_date($ts),
        'name' => (string) $in['name'], 'iin' => (string) $in['iin'], 'addr' => (string) $in['addr'], 'bank' => (string) $in['bank'],
        'phone' => function_exists('petgo_site_phone_fmt') ? petgo_site_phone_fmt((string) get_user_meta($uid, 'petgo_phone', true)) : '',
        'ex' => petgo_ct_cfg(), 'pay' => petgo_nct_cfg()['pay'], 'lead' => function_exists('petgo_nn_reply_hours') ? petgo_nn_reply_hours() : 12,
        'ver' => PETGO_NCT_TPL . (function_exists('petgo_ctx_ver') ? '-' . petgo_ctx_ver('nanny') : ''),
    );
}

/* ============================================================
   ТЕКСТ ДОГОВОРА. **…** — жирным.
   ============================================================ */
function petgo_nct_blocks($d) {
    $ex  = $d['ex'];
    $nm  = $d['name'] !== '' ? $d['name'] : '____________________';
    $iin = $d['iin'] !== '' ? $d['iin'] : 'согласно сертификату ЭЦП, которой подписан Договор';
    $h   = (int) $d['lead'];
    $B   = array();
    $B[] = array('title', 'Договор возмездного оказания услуг');
    $B[] = array('sub', 'с исполнителем услуг по уходу за животными (зооняней PetGo) · № ' . $d['no']);
    $B[] = array('meta', $ex['city'] . ' · ' . $d['date']);
    $B[] = array('p', '**' . $ex['name'] . '**, ' . $ex['idt'] . ' ' . $ex['id'] . ', адрес: ' . $ex['addr'] . ', именуемый далее «Заказчик», с одной стороны, и **' . $nm . '**, ИИН ' . $iin . ', именуемый(ая) далее «Исполнитель», с другой стороны, вместе — «Стороны», заключили настоящий договор (далее — «Договор») о нижеследующем.');

    $B[] = array('h', '1. Предмет договора');
    $B[] = array('p', '1.1. Исполнитель по заданиям Заказчика оказывает услуги по уходу за домашними животными клиентов Заказчика (далее — «Питомец» и «Клиент»): выгул собак, посещение Питомца на дому (кормление, смена воды, уборка лотка, игра) и другие услуги, представленные на сайте petgo.kz (далее — «Услуги»), а Заказчик оплачивает оказанные Услуги.');
    $B[] = array('p', '1.2. Каждое задание передаётся Исполнителю в приложении PetGo (далее — «Приложение») и называется «Заказ». В Заказе указываются Питомец, вид Услуги, дата, время, продолжительность, адрес, анкета Питомца и пожелания Клиента. Заказ, принятый Исполнителем в Приложении, обязателен для исполнения.');
    $B[] = array('p', '1.3. Договор является гражданско-правовым (глава 33 Гражданского кодекса Республики Казахстан) и не является трудовым договором. Исполнитель сам определяет время, когда готов оказывать Услуги, отмечая его в графике в Приложении, и оказывает Услуги лично, своими силами.');

    $B[] = array('h', '2. Порядок получения и выполнения Заказов');
    $B[] = array('p', '2.1. Исполнитель указывает в Приложении дни и часы, когда свободен, свой район и ограничения (вес и породы собак). Заказы предлагаются Исполнителю в соответствии с графиком.');
    $B[] = array('p', '2.2. Назначенный Заказ Исполнитель принимает или отклоняет в Приложении. Отказаться от назначенного Заказа можно **не позднее чем за ' . $h . ' часов** до его начала. Позже отказ невозможен: замену Исполнителя производит только администратор Заказчика по уважительной причине (болезнь, чрезвычайное обстоятельство), о которой Исполнитель сообщает немедленно.');
    $B[] = array('p', '2.3. Исполнитель не вправе передавать Заказ другому лицу, приводить с собой посторонних или поручать оказание Услуг третьим лицам.');
    $B[] = array('p', '2.4. Приход, начало и окончание Услуги Исполнитель отмечает в Приложении: по геолокации или QR-коду Клиента. По окончании Исполнитель присылает в Приложении фото Питомца и краткий отчёт.');

    $B[] = array('h', '3. Правила оказания Услуг (обязанности Исполнителя)');
    $B[] = array('p', '3.1. Приходить точно в назначенное время. О возможном опоздании — сообщать Клиенту и Заказчику заранее через Приложение.');
    $B[] = array('p', '3.2. Выгуливать собаку только на поводке, в исправной шлейке или ошейнике. Спускать с поводка запрещено, кроме огороженной площадки для выгула собак и только с письменного согласия Клиента в Приложении.');
    $B[] = array('p', '3.3. Не оставлять Питомца без присмотра, не привязывать его на улице, не передавать третьим лицам, не выгуливать одновременно собак разных Клиентов без их согласия.');
    $B[] = array('p', '3.4. Не допускать драк и контакта Питомца с агрессивными и бездомными животными, не позволять подбирать еду с земли; кормить только кормом и лакомствами Клиента.');
    $B[] = array('p', '3.5. Соблюдать зону прогулки, указанную Клиентом, Правила содержания и выгула животных в г. Алматы и правила благоустройства: убирать за Питомцем, не выгуливать на детских площадках и в запрещённых местах.');
    $B[] = array('p', '3.6. Бережно относиться к Питомцу: не применять физических наказаний, не кричать, следить за самочувствием, учитывать погоду и указания анкеты.');
    $B[] = array('p', '3.7. В доме Клиента: не приводить посторонних, не пользоваться вещами Клиента, кроме необходимых для ухода за Питомцем, оставлять помещение в порядке, закрывать двери и окна.');
    $B[] = array('p', '3.8. Ключи и коды доступа: использовать только для Заказа, не копировать, не передавать третьим лицам, возвращать в срок.');
    $B[] = array('p', '3.9. Во время оказания Услуг не находиться в состоянии алкогольного, наркотического или иного опьянения, не курить рядом с Питомцем и в доме Клиента.');
    $B[] = array('p', '3.10. Немедленно сообщать Клиенту и Заказчику о любом происшествии: травма или плохое самочувствие Питомца, потеря Питомца, укус, конфликт с людьми или животными, поломка или протечка в помещении. При угрозе жизни Питомца — действовать по анкете и указаниям Клиента или администратора, при необходимости доставить Питомца в ветеринарную клинику.');
    $B[] = array('p', '3.11. Быть вежливым, опрятным, на связи во время Заказа; общаться с Клиентами по Заказам через Приложение.');
    $B[] = array('p', '3.12. Своевременно обновлять в Приложении график, адрес и фото профиля. Фото должно быть настоящим и узнаваемым.');

    $B[] = array('h', '4. Конфиденциальность, Клиенты и персональные данные');
    $B[] = array('p', '4.1. Сведения о Клиентах (имя, телефон, адрес, коды доступа, обстановка в доме, распорядок дня) являются конфиденциальными. Исполнитель не разглашает их во время действия Договора и бессрочно после его окончания и использует только для выполнения Заказов.');
    $B[] = array('p', '4.2. Исполнитель не публикует фото Клиентов, их домов и адресов. Фото Питомцев — только с разрешения Клиента и Заказчика.');
    $B[] = array('p', '4.3. Исполнитель не предлагает Клиентам Заказчика оказывать услуги по уходу за животными напрямую, в обход Заказчика, во время действия Договора и в течение 12 месяцев после его прекращения.');
    $B[] = array('p', '4.4. Исполнитель даёт согласие Заказчику на сбор и обработку своих персональных данных (фамилия, имя, ИИН, телефон, фото, адрес, реквизиты для выплат, геолокация во время выполнения Заказа, отзывы Клиентов) для исполнения Договора, выплат, налоговой и иной отчётности в соответствии с Законом Республики Казахстан «О персональных данных и их защите». Имя, фото, описание и рейтинг Исполнителя показываются Клиентам на сайте petgo.kz и в Приложении. Геолокация собирается только во время выполнения Заказа. Согласие действует на срок действия Договора и срок хранения документов по законодательству.');

    $B[] = array('h', '5. Вознаграждение и порядок выплат');
    $B[] = array('p', '5.1. Вознаграждение Исполнителя за каждый Заказ рассчитывается по ставкам, действующим в Приложении на дату Заказа (за час выгула, за визит). Сумма видна Исполнителю в Приложении до принятия Заказа.');
    $B[] = array('p', '5.2. Оплачиваются выполненные Заказы, подтверждённые в Приложении (приход, отчёт, фото). Выплаты производятся ' . $d['pay'] . ', переводом на банковскую карту или счёт Исполнителя' . ($d['bank'] !== '' ? ' (' . $d['bank'] . ')' : '') . '.');
    $B[] = array('p', '5.3. Отчёт о выполненных Заказах и сумме за период в Приложении является актом оказанных услуг. Если Исполнитель не заявил возражений в течение 3 рабочих дней после выплаты, Услуги считаются принятыми без замечаний.');
    $B[] = array('p', '5.4. Налоги и обязательные платежи: если Исполнитель не зарегистрирован в качестве индивидуального предпринимателя (или плательщика специального налогового режима), Заказчик как налоговый агент удерживает с вознаграждения и перечисляет индивидуальный подоходный налог, обязательные пенсионные взносы и иные обязательные платежи в порядке, установленном Налоговым кодексом Республики Казахстан и законодательством о социальном и медицинском страховании. Если Исполнитель — индивидуальный предприниматель, он уплачивает налоги самостоятельно и сообщает об этом Заказчику.');

    $B[] = array('h', '6. Ответственность');
    $B[] = array('p', '6.1. Стороны отвечают за неисполнение Договора в соответствии с законодательством Республики Казахстан и Договором.');
    $B[] = array('p', '6.2. **Потеря, гибель или травма Питомца.** Если Питомец потерялся, погиб или травмирован по вине Исполнителя (нарушение правил раздела 3), Исполнитель возмещает Заказчику реальный ущерб, который Заказчик возместил Клиенту: стоимость лечения, стоимость Питомца, расходы на поиски, — на основании подтверждающих документов (чеки, заключение ветеринарного врача, документы о стоимости Питомца).');
    $B[] = array('p', '6.3. При потере Питомца Исполнитель немедленно сообщает Клиенту и администратору, остаётся на месте и участвует в поисках по указанию Клиента и Заказчика.');
    $B[] = array('p', '6.4. Утеря ключей по вине Исполнителя — возмещение стоимости замены замков и ключей. Вред имуществу Клиента по вине Исполнителя — возмещение реального ущерба.');
    $B[] = array('p', '6.5. Неявка на принятый Заказ без предупреждения или отказ позже срока по пункту 2.2 без уважительной причины — неустойка в размере вознаграждения по этому Заказу.');
    $B[] = array('p', '6.6. Подтверждённые суммы возмещения и неустойки Заказчик вправе зачесть в счёт вознаграждения Исполнителя, уведомив его через Приложение с указанием причины и документов (статья 370 Гражданского кодекса Республики Казахстан). Исполнитель вправе оспорить зачёт в течение 5 рабочих дней.');
    $B[] = array('p', '6.7. Исполнитель не отвечает за болезни и травмы Питомца, не связанные с его действиями, за скрытые заболевания и особенности поведения, о которых Клиент не сообщил, если Исполнитель соблюдал правила раздела 3.');
    $B[] = array('p', '6.8. Вред, причинённый Исполнителем третьим лицам или их имуществу по его вине, Исполнитель возмещает самостоятельно.');

    $B[] = array('h', '7. Допуск к Заказам');
    $B[] = array('p', '7.1. Заказчик вправе провести собеседование и обучение Исполнителя и проверить его работу на первом Заказе.');
    $B[] = array('p', '7.2. Заказчик вправе приостановить доступ Исполнителя к новым Заказам при нарушении правил раздела 3, обоснованных жалобах Клиентов или низком рейтинге, сообщив причину в Приложении.');

    $B[] = array('h', '8. Срок действия и расторжение');
    $B[] = array('p', '8.1. Договор вступает в силу с момента подписания Исполнителем и действует бессрочно.');
    $B[] = array('p', '8.2. Любая Сторона вправе расторгнуть Договор, уведомив другую Сторону через Приложение не менее чем за 3 календарных дня. Принятые Заказы Исполнитель выполняет или передаёт через администратора.');
    $B[] = array('p', '8.3. Заказчик вправе расторгнуть Договор немедленно при грубом нарушении: жестокое обращение с животными, потеря Питомца из-за нарушения правил, разглашение сведений о Клиентах, оказание Услуг в состоянии опьянения, работа с Клиентами в обход Заказчика, хищение.');
    $B[] = array('p', '8.4. После прекращения Договора Заказчик выплачивает вознаграждение за выполненные Заказы, а Исполнитель возвращает ключи и не использует сведения о Клиентах.');

    $B[] = array('h', '9. Обстоятельства непреодолимой силы');
    $B[] = array('p', '9.1. Стороны освобождаются от ответственности за неисполнение обязательств вследствие обстоятельств непреодолимой силы (стихийные бедствия, чрезвычайное положение, решения государственных органов), если сообщили о них другой Стороне без промедления.');

    $B[] = array('h', '10. Заключительные положения');
    $B[] = array('p', '10.1. Договор заключается в электронной форме. Условия Договора предложены Заказчиком в Приложении; Исполнитель принимает их, подписав Договор электронной цифровой подписью (ЭЦП) в приложении eGov mobile. В соответствии с Законом Республики Казахстан «Об электронном документе и электронной цифровой подписи» электронный документ, подписанный ЭЦП, равнозначен подписанному документу на бумаге.');
    $B[] = array('p', '10.2. Изменения Договора оформляются новой редакцией, которую Исполнитель подписывает ЭЦП. Правила работы и ставки, опубликованные в Приложении, являются частью Договора.');
    $B[] = array('p', '10.3. Уведомления Стороны направляют через Приложение, по телефону или в мессенджере; такие уведомления имеют силу письменных.');
    $B[] = array('p', '10.4. Фамилия, имя, отчество и ИИН Исполнителя определяются по регистрационному свидетельству (сертификату) ЭЦП Национального удостоверяющего центра Республики Казахстан, которой Исполнитель подписал Договор. Подписывая Договор, Исполнитель подтверждает, что подписывает его лично своей ЭЦП.');
    $B[] = array('p', '10.5. Экземпляр Договора и файл подписи хранятся в Приложении и доступны Исполнителю для скачивания в любое время.');
    $B[] = array('p', '10.6. Споры решаются путём переговоров, а при недостижении согласия — в суде по месту нахождения Заказчика по законодательству Республики Казахстан.');

    $B[] = array('h', '11. Реквизиты и подписи Сторон');
    $B[] = array('p', '**Заказчик:** ' . $ex['name'] . ', ' . $ex['idt'] . ' ' . $ex['id'] . ', адрес: ' . $ex['addr'] . ($ex['phone'] !== '' ? ', тел. ' . $ex['phone'] : '') . '.');
    $B[] = array('p', '**Исполнитель:** ' . $nm . ', ИИН ' . $iin . ($d['addr'] !== '' ? ', адрес: ' . $d['addr'] : '') . ($d['phone'] !== '' ? ', тел. ' . $d['phone'] : '') . ($d['bank'] !== '' ? ', реквизиты для выплат: ' . $d['bank'] : '') . '.');
    $B[] = array('p', '**Подпись Заказчика:** условия Договора предложены Заказчиком в Приложении PetGo.');
    $B[] = array('p', '**Подпись Исполнителя:** электронная цифровая подпись (ЭЦП) в приложении eGov mobile. Подпись хранится вместе с Договором в файле .cms; её можно проверить в сервисе проверки ЭЦП (НУЦ РК или sigex.kz).');
    /* 42.30: текст, изменённый администратором */
    return function_exists('petgo_ctx_apply') ? petgo_ctx_apply('nanny', $B, $d) : $B;
}

function petgo_nct_html($d) {
    $h = '<div class="pgnct-doc">';
    foreach (petgo_nct_blocks($d) as $b) {
        if ($b[0] === 'title') {
            $h .= '<h3>' . esc_html($b[1]) . '</h3>';
        } elseif ($b[0] === 'sub' || $b[0] === 'meta') {
            $h .= '<p class="pgnct-m">' . esc_html($b[1]) . '</p>';
        } elseif ($b[0] === 'h') {
            $h .= '<h4>' . esc_html($b[1]) . '</h4>';
        } else {
            $h .= '<p>' . petgo_ct_md($b[1]) . '</p>';
        }
    }
    return $h . '</div>';
}

function petgo_nct_pdf($d) {
    require_once __DIR__ . '/pdf.php';
    $p = new PetGo_PDF(array('title' => 'Договор возмездного оказания услуг № ' . $d['no'], 'author' => $d['ex']['name'], 'subject' => 'PetGo · ' . $d['name'], 'creator' => 'petgo.kz', 'time' => $d['ts']));
    $p->foot = 'Договор № ' . $d['no'] . ' · ' . $d['date'] . ' · petgo.kz';
    $p->page();
    $green = array(2, 76, 70);
    $mu    = array(110, 122, 119);
    foreach (petgo_nct_blocks($d) as $b) {
        if ($b[0] === 'title') {
            $p->para($b[1], array('size' => 19, 'lead' => 24, 'font' => 'sb', 'rgb' => $green, 'after' => 2));
        } elseif ($b[0] === 'sub') {
            $p->para($b[1], array('size' => 10.5, 'lead' => 15, 'rgb' => $mu, 'after' => 0));
        } elseif ($b[0] === 'meta') {
            $p->para($b[1], array('size' => 10.5, 'lead' => 15, 'rgb' => $mu, 'after' => 12));
        } elseif ($b[0] === 'h') {
            $p->gap(8);
            $p->para($b[1], array('size' => 12, 'lead' => 17, 'font' => 'sb', 'rgb' => $green, 'after' => 3, 'keep' => 30));
        } else {
            $p->para($b[1], array('size' => 9.6, 'lead' => 13.8, 'after' => 4.5));
        }
    }
    return $p->output();
}

function petgo_nct_file_url($uid, $f) {
    return add_query_arg(array('action' => 'petgo_nct_file', 'u' => (int) $uid, 'f' => $f, 'n' => wp_create_nonce('petgo_nct_file')), admin_url('admin-ajax.php'));
}

/* скачать: сама зооняня или администратор */
add_action('wp_ajax_petgo_nct_file', function () {
    $me  = get_current_user_id();
    $uid = isset($_GET['u']) ? (int) $_GET['u'] : 0;
    $f   = isset($_GET['f']) ? sanitize_key(wp_unslash($_GET['f'])) : 'pdf';
    if (!$me || !wp_verify_nonce(isset($_GET['n']) ? sanitize_text_field(wp_unslash($_GET['n'])) : '', 'petgo_nct_file') || ($uid !== $me && !(function_exists('petgo_can') && petgo_can('admin')))) {
        status_header(403);
        exit('403');
    }
    if ($f === 'sample') {
        $d = petgo_nct_data($uid, array('name' => petgo_nct_is_nanny($uid) ? petgo_nct_pname($uid) : '', 'iin' => '', 'addr' => '', 'bank' => ''));
        petgo_ct_send(petgo_nct_pdf($d), 'dogovor-nyani-obrazec.pdf', 'application/pdf');
    }
    /* 42.30: old — договор прежней редакции */
    $r = $f === 'old' ? petgo_nct_raw($uid) : petgo_nct_get($uid);
    $f = $f === 'old' ? 'pdf' : $f;
    if (!$r || !in_array($f, array('pdf', 'cms'), true) || empty($r[$f]) || !($p = petgo_ct_path($r[$f])) || !is_file($p)) {
        status_header(404);
        exit('404');
    }
    petgo_ct_send(file_get_contents($p), 'dogovor-nyani-' . preg_replace('/[^A-Za-z0-9-]/', '-', petgo_nct_translit($r['no'])) . '.' . $f, $f === 'pdf' ? 'application/pdf' : 'application/pkcs7-signature');
});

function petgo_nct_translit($s) {
    return str_replace('Н', 'N', (string) $s);
}

/* ============================================================
   ПОДПИСАНИЕ (AJAX из приложения сотрудников)
   ============================================================ */
add_action('wp_ajax_petgo_nct', function () {
    $uid = get_current_user_id();
    $out = function ($ok, $a = array()) {
        wp_send_json(array_merge(array('ok' => (bool) $ok), $a));
    };
    if (!$uid || !check_ajax_referer('petgo_nct', 'n', false)) {
        $out(false, array('msg' => 'Страница устарела. Обновите её и попробуйте ещё раз.'));
    }
    if (!petgo_nct_is_nanny($uid) || !petgo_nct_ready()) {
        $out(false, array('msg' => 'Договор пока недоступен. Напишите администратору.'));
    }
    $k = 'petgo_nct_rl_' . $uid;
    $n = (int) get_transient($k);
    if ($n > 60) {
        $out(false, array('msg' => 'Слишком много попыток. Попробуйте через час.'));
    }
    set_transient($k, $n + 1, HOUR_IN_SECONDS);
    $op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : '';

    if ($op === 'doc') {
        /* 42.21: ничего не вводится — имя из профиля, ФИО и ИИН берутся из ЭЦП eGov при подписи */
        $name = petgo_nct_pname($uid);
        $iin  = '';
        $addr = '';
        $bank = '';
        if (petgo_p('agree') !== '1') {
            $out(false, array('msg' => 'Отметьте, что прочитали договор и согласны с ним.', 'field' => 'agree'));
        }
        $d   = petgo_nct_data($uid, array('name' => $name, 'iin' => $iin, 'addr' => $addr, 'bank' => $bank));
        $pdf = petgo_nct_pdf($d);
        list($dir, $rel) = petgo_ct_dir($uid);
        file_put_contents($dir . '/nct-draft.pdf', $pdf);
        update_user_meta($uid, 'petgo_nct_draft', array('d' => $d, 'rel' => $rel . '/nct-draft.pdf', 't' => time()));
        $out(true, array(
            'b64' => base64_encode($pdf), 'sigex' => function_exists('petgo_ct_sigex') ? petgo_ct_sigex() : 'https://sigex.kz', 'no' => $d['no'],
            'title' => array('ru' => 'Договор оказания услуг с PetGo № ' . $d['no'], 'kk' => 'PetGo қызмет көрсету шарты № ' . $d['no'], 'en' => 'PetGo service contract No. ' . $d['no']),
            'meta' => array(array('name' => 'Исполнитель', 'value' => $name), array('name' => 'Дата', 'value' => $d['date'])),
        ));
    }

    if ($op === 'sign') {
        $dr  = get_user_meta($uid, 'petgo_nct_draft', true);
        if (!is_array($dr) || empty($dr['rel']) || time() - (int) $dr['t'] > 3 * HOUR_IN_SECONDS) {
            $out(false, array('msg' => 'Время подписи вышло. Нажмите «Подписать через eGov» ещё раз.'));
        }
        $der = base64_decode(preg_replace('/\s+/', '', (string) petgo_p('cms')), true);
        if ($der === false || strlen($der) < 200 || strlen($der) > 6 * 1024 * 1024) {
            $out(false, array('msg' => 'Подпись не получена. Попробуйте ещё раз.'));
        }
        $pdf = (string) @file_get_contents(petgo_ct_path($dr['rel']));
        try {
            $c = petgo_ct_cms($der);
        } catch (Exception $e) {
            $out(false, array('msg' => 'Не удалось прочитать подпись. Попробуйте ещё раз.'));
        }
        if ($pdf === '' || $c['data'] === null || !hash_equals(hash('sha256', $pdf), hash('sha256', (string) $c['data']))) {
            $out(false, array('msg' => 'Подписан другой документ. Нажмите «Подписать через eGov» ещё раз.'));
        }
        $s = $c['signer'];
        if (!$s || !petgo_ct_nuc($s['issuer'])) {
            $out(false, array('msg' => 'Подпись не от Национального удостоверяющего центра РК.'));
        }
        $at = $c['time'] ? $c['time'] : time();
        if (($s['from'] && $at < $s['from'] - 300) || ($s['to'] && $at > $s['to'] + 300)) {
            $out(false, array('msg' => 'Срок действия ЭЦП истёк. Обновите ЭЦП в eGov mobile.'));
        }
        $d   = $dr['d'];
        $iin = isset($s['subject']['2.5.4.5']) ? preg_replace('/\D/', '', $s['subject']['2.5.4.5']) : '';
        /* 42.21: ФИО и ИИН — из ЭЦП. Это должна быть ЭЦП физлица, и один ИИН — один аккаунт зооняни */
        if (!petgo_iin_ok($iin)) {
            $out(false, array('msg' => 'Не удалось прочитать ИИН из ЭЦП. Подпишите личной ЭЦП в eGov mobile.'));
        }
        foreach (get_users(array('meta_key' => 'petgo_nct', 'fields' => 'ID', 'number' => 500)) as $oth) {
            $or = get_user_meta((int) $oth, 'petgo_nct', true);
            if ((int) $oth !== (int) $uid && is_array($or) && isset($or['iin']) && $or['iin'] === $iin) {
                $out(false, array('msg' => 'Этой ЭЦП уже подписан договор в другом аккаунте PetGo. Напишите администратору.'));
            }
        }
        $fio = petgo_ct_title(trim((isset($s['subject']['2.5.4.3']) ? $s['subject']['2.5.4.3'] : '') . ' ' . (isset($s['subject']['2.5.4.42']) ? $s['subject']['2.5.4.42'] : '')));
        $d['name'] = $fio !== '' ? $fio : $d['name'];
        $d['iin']  = $iin;
        $chk = 'gost';
        if ($s['alg'] === '1.2.840.113549.1.1.1' && function_exists('openssl_cms_verify')) {
            $tmp = wp_tempnam('pgnct');
            file_put_contents($tmp, $der);
            $chk = @openssl_cms_verify($tmp, OPENSSL_CMS_NOVERIFY | OPENSSL_CMS_BINARY, null, array(), null, null, null, null, OPENSSL_ENCODING_DER) ? 'rsa' : 'bad';
            @unlink($tmp);
            if ($chk === 'bad') {
                $out(false, array('msg' => 'Подпись не прошла проверку. Попробуйте ещё раз.'));
            }
        }
        list($dir, $rel) = petgo_ct_dir($uid);
        $base = 'dogovor-nyani-' . (int) $uid . '-' . wp_date('dmy', (int) $d['ts'], petgo_tz()) . '-' . substr(hash('sha256', $pdf), 0, 8);
        file_put_contents($dir . '/' . $base . '.pdf', $pdf);
        file_put_contents($dir . '/' . $base . '.cms', $der);
        @unlink($dir . '/nct-draft.pdf');
        delete_user_meta($uid, 'petgo_nct_draft');
        $old = petgo_nct_raw($uid);
        if ($old) {
            $hist   = (array) get_user_meta($uid, 'petgo_nct_hist', true);
            $hist[] = $old;
            update_user_meta($uid, 'petgo_nct_hist', array_slice(array_filter($hist), -10));
        }
        update_user_meta($uid, 'petgo_nct', array(
            'st' => 'egov', 'at' => time(), 'no' => $d['no'], 'date' => $d['date'], 'name' => $d['name'], 'iin' => $d['iin'], 'addr' => $d['addr'], 'bank' => $d['bank'], 'ver' => $d['ver'],
            'hash' => hash('sha256', $pdf), 'pdf' => $rel . '/' . $base . '.pdf', 'cms' => $rel . '/' . $base . '.cms', 'ip' => function_exists('petgo_ip') ? petgo_ip() : '',
            'cert' => array('fio' => $fio, 'iin' => $iin, 'serial' => $s['serial'], 'issuer' => isset($s['issuer']['2.5.4.3']) ? $s['issuer']['2.5.4.3'] : '', 'from' => $s['from'], 'to' => $s['to'], 'alg' => $s['alg']),
            'stime' => $c['time'], 'chk' => $chk, 'rev' => function_exists('petgo_ctx_rev') ? petgo_ctx_rev('nanny') : 0,
        ));
        if (function_exists('petgo_audit')) {
            petgo_audit('nct_signed', 'Зооняня ' . $fio . ' подписала договор № ' . $d['no'] . ' через eGov', $uid);
        }
        if (function_exists('petgo_push_notify') && function_exists('petgo_push_users')) {
            petgo_push_notify(petgo_push_users(array('owner', 'admin')), 'Зооняня подписала договор', $fio . ' · № ' . $d['no'] . ' · ЭЦП eGov', petgo_page_url(array('pg' => 'ncontract')));
        }
        if (function_exists('petgo_bump')) {
            petgo_bump();
        }
        $out(true, array('go' => petgo_page_url(array('pg' => 'ncontract'))));
    }
    $out(false, array('msg' => 'Неизвестное действие.'));
});

/* ============================================================
   ПРИЛОЖЕНИЕ: страница «Договор» у зооняни, список у администратора
   ============================================================ */
add_filter('petgo_app_title', function ($t, $pg) {
    return $pg === 'ncontract' ? 'Договор с PetGo' : $t;
}, 10, 2);

add_filter('petgo_app_page', function ($done, $pg) {
    if ($done || $pg !== 'ncontract') {
        return $done;
    }
    $uid = get_current_user_id();
    if (function_exists('petgo_can') && petgo_can('admin') && !petgo_nct_is_nanny($uid)) {
        petgo_nct_admin_page();
    } else {
        petgo_nct_nanny_page($uid);
    }
    return true;
}, 10, 2);

function petgo_nct_ic($n) {
    return function_exists('petgo_ct_icon') ? petgo_ct_icon($n) : '';
}

function petgo_nct_done_card($uid, $r) {
    $row = function ($k, $v) {
        return '<div class="pgnct-r"><small>' . esc_html($k) . '</small><b>' . esc_html($v) . '</b></div>';
    };
    $h  = '<div class="pgc-card pgnct-done"><div class="pgnct-ok">' . (function_exists('petgo_ct_ok_svg') ? petgo_ct_ok_svg() : '') . '<b>Договор подписан</b><p class="mu">Электронной цифровой подписью в eGov mobile</p></div>';
    $h .= '<div class="pgnct-rows">' . $row('Исполнитель', !empty($r['cert']['fio']) ? $r['cert']['fio'] : $r['name']) . $row('ИИН', petgo_ct_iin_mask($r['iin'])) . $row('Номер договора', $r['no']) . $row('Подписан', wp_date('d.m.Y · H:i', (int) $r['at'], petgo_tz())) . '</div>';
    $h .= '<div class="pgnct-dl"><a class="pgc-btn" target="_blank" rel="noopener" data-ext href="' . esc_url(petgo_nct_file_url($uid, 'pdf')) . '">' . petgo_nct_ic('down') . 'Скачать договор (PDF)</a><a class="pgc-btn sec" data-ext download href="' . esc_url(petgo_nct_file_url($uid, 'cms')) . '">' . petgo_nct_ic('shield') . 'Файл подписи (.cms)</a></div></div>';
    return $h;
}

function petgo_nct_nanny_page($uid) {
    echo '<div class="pgnct">';
    if (!petgo_nct_ready()) {
        echo '<div class="pgc-card"><b>Договор скоро появится</b><p class="mu">Администратор ещё не заполнил реквизиты PetGo. Мы сообщим, когда договор можно будет подписать.</p></div></div>';
        return;
    }
    $r = petgo_nct_get($uid);
    if ($r) {
        echo petgo_nct_done_card($uid, $r) . '</div>';
        return;
    }
    $d  = petgo_nct_data($uid, array('name' => petgo_nct_pname($uid), 'iin' => '', 'addr' => '', 'bank' => ''));
    $old = petgo_nct_old($uid);
    if ($old) {
        $cx = function_exists('petgo_ctx') ? petgo_ctx('nanny') : array('note' => '');
        echo '<div class="pgc-card pgnct-upd"><b>Договор обновлён</b><p class="mu">Подпишите новую редакцию договора — до этого нельзя брать и выполнять заказы.' . ($cx['note'] !== '' ? ' Что изменилось: ' . esc_html($cx['note']) . '.' : '') . '</p><a class="pgnct-pdf" target="_blank" rel="noopener" data-ext href="' . esc_url(petgo_nct_file_url($uid, 'old')) . '">' . petgo_nct_ic('down') . 'Прежний договор от ' . esc_html(wp_date('d.m.Y', (int) $old['at'], petgo_tz())) . '</a></div><style>.pgnct-upd{box-shadow:inset 0 0 0 1.5px var(--wn,#E8A33C)}</style>';
    }
    echo '<form class="pgnct-f" data-nct-form data-n="' . esc_attr(wp_create_nonce('petgo_nct')) . '" data-aj="' . esc_attr(admin_url('admin-ajax.php')) . '" novalidate>';
    /* 42.20: вся страница — одна карточка, части разделены линией */
    echo '<div class="pgc-card pgnct-one"><div class="pgnct-hd"><span class="pgnct-ic">' . petgo_nct_ic('doc') . '</span><div><b>Договор оказания услуг с PetGo</b><small>Один раз. Без подписанного договора нельзя брать, принимать и выполнять заказы.</small></div></div>';
    echo '<div class="pgnct-sec pgnct-who"><div class="pgnct-r"><small>Исполнитель</small><b>' . esc_html($d['name']) . '</b></div><p class="mu pgnct-note">Ничего вводить не нужно: фамилия, имя, отчество и ИИН возьмутся из вашей ЭЦП в eGov mobile, когда вы подпишете договор.</p></div>';
    echo '<div class="pgnct-sec pgnct-txt"><b>Текст договора</b><p class="mu">Прочитайте договор полностью: правила работы, выплаты, ответственность.</p><div class="pgnct-box" tabindex="0">' . petgo_nct_html($d) . '</div><a class="pgnct-pdf" target="_blank" rel="noopener" data-ext href="' . esc_url(petgo_nct_file_url($uid, 'sample')) . '">' . petgo_nct_ic('down') . 'Открыть договор в PDF</a></div>';
    echo '<div class="pgnct-sec pgnct-bar"><label class="pgc-ck pgnct-agree"><input type="checkbox" name="agree" value="1"> <span>Я прочитал(а) договор полностью и согласен(на) с его условиями</span></label>';
    echo '<p class="pgnct-err" data-nct-err role="alert" hidden></p>';
    echo '<button type="button" class="pgc-btn wide lg pgnct-go" data-nct-sign>' . petgo_nct_ic('sign') . '<span>Подписать через eGov</span></button>';
    echo '<p class="mu pgnct-note">Откроется eGov mobile (на компьютере — QR-код). Подпись ЭЦП имеет такую же силу, как подпись на бумаге.</p></div></div></form>';
    echo '<div class="pgc-card pgnct-wait" data-nct-wait hidden></div>';
    echo '</div>';
}

function petgo_nct_admin_page() {
    $c = petgo_nct_cfg();
    echo '<div class="pgnct">';
    if (!petgo_nct_ready()) {
        echo '<div class="pgc-card"><b>Сначала реквизиты PetGo</b><p class="mu">Договор с зоонянями берёт реквизиты из договора с клиентами. Заполните их, и зооняни смогут подписать договор.</p><a class="pgc-btn" href="' . esc_url(petgo_page_url(array('pg' => 'contract'))) . '">Заполнить реквизиты</a></div>';
    }
    $rows = '';
    $n    = 0;
    $ok   = 0;
    foreach (function_exists('petgo_nannies') ? petgo_nannies() : array() as $u) {
        $n++;
        $r = petgo_nct_get($u->ID);
        if ($r) {
            $ok++;
        }
        $o = $r ? null : petgo_nct_old($u->ID);
        $rows .= '<div class="pgnct-li"><span class="pgnct-li-t"><b>' . esc_html($u->display_name) . '</b><small>' . ($r ? esc_html('№ ' . $r['no'] . ' · ' . wp_date('d.m.Y', (int) $r['at'], petgo_tz()) . ' · ЭЦП ' . (!empty($r['cert']['fio']) ? $r['cert']['fio'] : '') . ', ИИН ' . $r['iin']) : ($o ? esc_html('Подписан старый договор от ' . wp_date('d.m.Y', (int) $o['at'], petgo_tz()) . ' — ждём новую подпись') : 'Не подписан')) . '</small></span>'
            . ($r ? '<a class="pgc-btn sm" target="_blank" rel="noopener" data-ext href="' . esc_url(petgo_nct_file_url($u->ID, 'pdf')) . '">PDF</a><a class="pgc-btn sm sec" data-ext download href="' . esc_url(petgo_nct_file_url($u->ID, 'cms')) . '">.cms</a>' : ($o ? '<a class="pgc-btn sm sec" target="_blank" rel="noopener" data-ext href="' . esc_url(petgo_nct_file_url($u->ID, 'old')) . '">Старый PDF</a><span class="pgc-badge late">Новая редакция</span>' : '<span class="pgc-badge late">Нет договора</span>')) . '</div>';
    }
    echo '<div class="pgc-card"><b>Договоры с зоонянями</b><p class="mu">Подписано ' . (int) $ok . ' из ' . (int) $n . '. Зооняня подписывает договор у себя в приложении: «Профиль» → «Договор с PetGo», только через eGov (ЭЦП).</p><div class="pgnct-list">' . ($rows !== '' ? $rows : '<p class="mu">Зоонянь пока нет.</p>') . '</div></div>';
    echo petgo_form_open('nct_save');
    echo '<div class="pgc-card"><b>Настройки</b><div class="pgf-list"><label class="pgf-row pgnct-payrow"><span>Выплаты зооняням</span><input type="text" name="pay" maxlength="200" value="' . esc_attr($c['pay']) . '"></label></div>';
    echo '<p class="mu">Без подписанного договора зооняня не может брать, принимать и начинать заказы.</p>';
    if (petgo_nct_ready()) {
        echo '<a class="pgc-btn sec" target="_blank" rel="noopener" data-ext href="' . esc_url(petgo_nct_file_url(get_current_user_id(), 'sample')) . '">Образец договора (PDF)</a>';
    }
    echo '<button type="submit" class="pgc-btn wide">Сохранить</button></div></form>';
    if (function_exists('petgo_ctx_editor')) {
        echo petgo_ctx_editor('nanny');
    }
    echo '<div class="pgc-card"><b>Как это работает</b><ul class="pgnct-ul"><li>Договор возмездного оказания услуг (гражданско-правовой, глава 33 ГК РК) — не трудовой: зооняня сама выбирает часы в графике.</li><li>Зооняня вводит ФИО, ИИН и адрес, читает договор, ставит галочку и подписывает ЭЦП в eGov mobile.</li><li>Сайт проверяет: подписан именно этот договор, ЭЦП выдана НУЦ РК и действует, ИИН в ЭЦП совпадает с ИИН в договоре.</li><li>PDF и файл подписи .cms хранятся в закрытой папке; скачать их могут только зооняня и администратор.</li></ul></div>';
    echo '</div>';
}

add_action('admin_post_petgo_nct_save', function () {
    petgo_guard('admin');
    $pay = mb_substr(trim(sanitize_text_field((string) petgo_p('pay'))), 0, 200);
    update_option('petgo_nct', array('req' => '1', 'pay' => $pay !== '' ? $pay : petgo_nct_cfg()['pay']), false);
    petgo_flash('Сохранено');
    petgo_back('ncontract');
});

/* настройки администратора: строка «Договор с зоонянями» */
add_filter('petgo_settings_rows', function ($rows) {
    if (function_exists('petgo_can') && petgo_can('admin')) {
        $rows[] = array('icon' => 'reviews', 'title' => 'Договор с зоонянями', 'sub' => 'Подписание только через eGov (ЭЦП)', 'url' => petgo_page_url(array('pg' => 'ncontract')));
    }
    return $rows;
});

/* у зооняни сверху — «Подпишите договор», пока не подписан */
add_action('petgo_app_top', function () {
    $uid = get_current_user_id();
    if (!petgo_nct_ready() || !petgo_nct_is_nanny($uid) || petgo_nct_get($uid) || (isset($_GET['pg']) && $_GET['pg'] === 'ncontract')) {
        return;
    }
    $upd = petgo_nct_old($uid);
    echo '<a class="pgc-card pgnct-call" href="' . esc_url(petgo_page_url(array('pg' => 'ncontract'))) . '"><span class="pgnct-ic">' . petgo_nct_ic('doc') . '</span><span class="pgnct-call-t"><b>' . ($upd ? 'Договор обновлён — подпишите новую редакцию' : 'Подпишите договор с PetGo') . '</b><small>' . esc_html('Без договора нельзя брать, принимать и выполнять заказы. Подписание через eGov — 2 минуты.') . '</small></span><span class="pgc-btn sm">Открыть</span></a>';
}, 4);

/* в карточке сотрудника у администратора — договор зооняни */
add_filter('petgo_staff_card_extra', function ($h, $u) {
    if (!$u || !petgo_nct_is_nanny($u->ID)) {
        return $h;
    }
    $r = petgo_nct_get($u->ID);
    return $h . '<div class="pgc-note pgnct-line">' . ($r
        ? '<span class="pgc-badge ok">Договор подписан</span> <small class="mu">ЭЦП eGov · ' . esc_html(wp_date('d.m.Y', (int) $r['at'], petgo_tz()) . ' · № ' . $r['no']) . '</small> <a href="' . esc_url(petgo_nct_file_url($u->ID, 'pdf')) . '" target="_blank" rel="noopener" data-ext>PDF</a> · <a href="' . esc_url(petgo_nct_file_url($u->ID, 'cms')) . '" data-ext download>.cms</a>'
        : (petgo_nct_old($u->ID) ? '<span class="pgc-badge late">Подписан старый договор — ждём новую подпись</span>' : '<span class="pgc-badge late">Договор не подписан</span>')) . '</div>';
}, 20, 2);

/* стили и скрипт подписи — в приложении сотрудников */
add_filter('petgo_head_extra', function ($h) {
    $v = defined('PETGO_CLIENT_VER') ? PETGO_CLIENT_VER : '1';
    return $h . '<link rel="stylesheet" href="' . esc_url(plugins_url('assets/nct.css', PETGO_CLIENT_FILE) . '?ver=' . $v) . '"><script src="' . esc_url(plugins_url('assets/nct.js', PETGO_CLIENT_FILE) . '?ver=' . $v) . '" defer></script>';
});

/* у зооняни в «Профиле» — строка «Договор с PetGo» (подписан — скачать) */
add_action('petgo_app_top', function () {
    $uid = get_current_user_id();
    if (!isset($_GET['pg']) || $_GET['pg'] !== 'me' || !petgo_nct_is_nanny($uid) || !($r = petgo_nct_get($uid))) {
        return;
    }
    echo '<a class="pgc-card pgnct-call ok" href="' . esc_url(petgo_page_url(array('pg' => 'ncontract'))) . '"><span class="pgnct-ic">' . petgo_nct_ic('doc') . '</span><span class="pgnct-call-t"><b>Договор с PetGo</b><small>' . esc_html('Подписан через eGov · ' . wp_date('d.m.Y', (int) $r['at'], petgo_tz()) . ' · № ' . $r['no']) . '</small></span><span class="pgc-btn sm sec">Открыть</span></a>';
}, 5);

/* 42.19: начать заказ («Я на месте», QR, «Забрал») без договора нельзя — проверка до основного обработчика */
foreach (array('arrive', 'pick') as $petgo_nct_a) {
    add_action('admin_post_petgo_' . $petgo_nct_a, function () {
        $uid = get_current_user_id();
        $oid = isset($_POST['order']) ? (int) $_POST['order'] : 0;
        if (petgo_nct_block($uid) && $oid && petgo_o($oid, 'status') === 'assigned') {
            petgo_flash('Сначала подпишите договор с PetGo (через eGov) — без него выполнять заказы нельзя', false);
            petgo_back('ncontract');
        }
    }, 1);
}

/* блок вместо кнопок заказа, пока договор не подписан */
function petgo_nct_gate_html() {
    return '<div class="pgc-card pgnct-gate"><span class="pgnct-ic">' . petgo_nct_ic('doc') . '</span><div><b>Сначала подпишите договор</b><p class="mu">Без договора с PetGo нельзя принять и выполнять заказ. Подписание через eGov — 2 минуты.</p><a class="pgc-btn wide" href="' . esc_url(petgo_page_url(array('pg' => 'ncontract'))) . '">Подписать договор</a></div></div>';
}
