<?php
/**
 * 42.24: открытка-приглашение ко дню рождения (из плагина «Birthday Date Invite»).
 *  — открытка:  /?petgo=bday&k=<ключ открытки>
 *  — редактор:  /?petgo=bday-edit&k=<ключ редактора> — тексты, дата, время, место, кнопки; видно, открыли ли открытку и нажали ли «Да».
 * Ключи в коде не хранятся — только их SHA-256. Ключ открытки выводится из ключа редактора (HMAC), поэтому редактор показывает ссылку на открытку.
 */
if (!defined('ABSPATH')) {
    exit;
}

define('PETGO_BDAY_EDIT_HASH', '632f75c3901e7f659caff8889e5f096c008e6c2142c1822e35ea00a996010feb');
define('PETGO_BDAY_VIEW_HASH', '64ad521b2d8239a79ec71a5f2d1739f62144958d83c973991ea03836fb1c4b34');

function petgo_bday_defaults() {
    return array(
        'page_title'   => 'Для тебя ♡',
        'letter'       => 'для тебя ♡',
        'tap'          => 'нажми, чтобы открыть',
        'title'        => 'С днём рождения, Арай! ♡',
        'text'         => "В честь твоего дня рождения хочу пригласить тебя на свидание. Этот конверт содержит приглашение на один вечер, который, возможно, станет нашим любимым воспоминанием.\n\nБуду рада, если ты разделишь его со мной 💗",
        'sign'         => '',
        'yes'          => 'Да 💗',
        'no'           => 'Нет',
        'date'         => '',
        'time'         => '',
        'place'        => '',
        'map'          => '',
        'note'         => '',
        'details_when' => 'after',
        'countdown'    => 1,
        'done_title'   => 'Маленький ответ ♡',
        'done_big'     => 'УРААААААА! ❤️',
        'done_text'    => 'Адрес и время скину позже 💗',
        'yes_texts'    => "Почему нет? Нажми Да 😭🙏🏻\nНу пожалуйста 🥺\nНажми на Да!\nЯ буду грустить 😿\nНу Даааа 💞\nКнопка «Нет» сломалась, жми Да\nТы же хочешь 😏\nПоследний шанс 😭\nЯ испеку тортик 🎂\nНу скажи Да ❤️\nДАААА 💗",
        'no_texts'     => "Нет\nТочно нет?\nПодумай ещё\nНе поймаешь\nНе-а\nОй\nМимо!\nПопробуй ещё",
        'theme'        => 'light',
    );
}

function petgo_bday_get() {
    $o = get_option('petgo_bday', array());
    return array_merge(petgo_bday_defaults(), is_array($o) ? $o : array());
}

function petgo_bday_stats() {
    $s = get_option('petgo_bday_stats', array());
    return array_merge(array('first_open' => 0, 'last_open' => 0, 'opens' => 0, 'yes_at' => 0, 'no_clicks' => 0), is_array($s) ? $s : array());
}

function petgo_bday_key_ok($k, $hash) {
    $k = (string) $k;
    return $k !== '' && strlen($k) <= 64 && hash_equals($hash, hash('sha256', $k));
}

function petgo_bday_view_key($edit_key) {
    return substr(hash_hmac('sha256', 'view', (string) $edit_key), 0, 16);
}

function petgo_bday_url($page, $k) {
    return add_query_arg(array('petgo' => $page, 'k' => $k), home_url('/'));
}

function petgo_bday_headers() {
    nocache_headers();
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
}

function petgo_bday_bad() {
    status_header(403);
    petgo_bday_headers();
    echo '<!DOCTYPE html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ссылка неверная</title><body style="font:18px system-ui;display:grid;place-items:center;height:90vh;text-align:center;color:#4a2340">Ссылка неверная или устарела.</body></html>';
    exit;
}

/* сохранить из формы редактора */
function petgo_bday_save($in) {
    $d   = petgo_bday_defaults();
    $out = array();
    $line = array('page_title' => 80, 'letter' => 40, 'tap' => 60, 'title' => 120, 'sign' => 80, 'yes' => 40, 'no' => 40, 'place' => 200, 'note' => 200, 'done_title' => 120, 'done_big' => 80);
    foreach ($line as $f => $max) {
        $v = isset($in[$f]) ? sanitize_text_field(wp_unslash($in[$f])) : $d[$f];
        $out[$f] = function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
    }
    foreach (array('text' => 3000, 'done_text' => 2000, 'yes_texts' => 2000, 'no_texts' => 1000) as $f => $max) {
        $v = isset($in[$f]) ? sanitize_textarea_field(wp_unslash($in[$f])) : $d[$f];
        $out[$f] = function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
    }
    $date = isset($in['date']) ? trim((string) wp_unslash($in['date'])) : '';
    $out['date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
    $time = isset($in['time']) ? trim((string) wp_unslash($in['time'])) : '';
    $out['time'] = preg_match('/^\d{2}:\d{2}$/', $time) ? $time : '';
    $map = isset($in['map']) ? esc_url_raw(trim((string) wp_unslash($in['map'])), array('http', 'https')) : '';
    $out['map'] = $map;
    $dw = isset($in['details_when']) ? (string) $in['details_when'] : 'after';
    $out['details_when'] = in_array($dw, array('before', 'after', 'both'), true) ? $dw : 'after';
    $out['countdown'] = empty($in['countdown']) ? 0 : 1;
    $out['theme'] = (isset($in['theme']) && $in['theme'] === 'dark') ? 'dark' : 'light';
    update_option('petgo_bday', $out, false);
}

add_action('parse_request', function ($wp) {
    $page = isset($_GET['petgo']) ? sanitize_key(wp_unslash($_GET['petgo'])) : '';
    if ($page !== 'bday' && $page !== 'bday-edit') {
        return;
    }
    $k = isset($_GET['k']) ? preg_replace('/[^a-f0-9]/', '', strtolower((string) wp_unslash($_GET['k']))) : '';

    /* ---------- открытка ---------- */
    if ($page === 'bday') {
        if (!petgo_bday_key_ok($k, PETGO_BDAY_VIEW_HASH)) {
            petgo_bday_bad();
        }
        $st = petgo_bday_stats();
        $preview = !empty($_GET['preview']); /* просмотр из редактора — не считаем */
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$preview && isset($_POST['bday_answer']) && $_POST['bday_answer'] === 'yes') {
                if (!$st['yes_at']) {
                    $st['yes_at'] = time();
                }
                $st['no_clicks'] = max((int) $st['no_clicks'], min(999, absint(isset($_POST['no_clicks']) ? $_POST['no_clicks'] : 0)));
                update_option('petgo_bday_stats', $st, false);
            }
            status_header(204);
            exit;
        }
        if (!$preview) {
            $st['opens'] = (int) $st['opens'] + 1;
            if (!$st['first_open']) {
                $st['first_open'] = time();
            }
            $st['last_open'] = time();
            update_option('petgo_bday_stats', $st, false);
        }

        $c = petgo_bday_get();
        $split = function ($t) {
            return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $t))));
        };
        $cfg = $c;
        $cfg['yes_texts'] = $split($c['yes_texts']);
        $cfg['no_texts']  = $split($c['no_texts']);
        $cfg['countdown'] = (int) $c['countdown'];
        $html = (string) file_get_contents(dirname(__DIR__) . '/bday/invite.html');
        $json = wp_json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        $html = str_replace('__BDAY_CFG__', $json, $html);
        $html = str_replace('<title>Для тебя ♡</title>', '<title>' . esc_html($c['page_title']) . '</title>', $html);
        status_header(200);
        petgo_bday_headers();
        echo $html;
        exit;
    }

    /* ---------- редактор (Акос) ---------- */
    if (!petgo_bday_key_ok($k, PETGO_BDAY_EDIT_HASH)) {
        petgo_bday_bad();
    }
    $self = petgo_bday_url('bday-edit', $k);
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['bday_reset_stats'])) {
            delete_option('petgo_bday_stats');
            wp_safe_redirect(add_query_arg('saved', 'stats', $self), 303);
            exit;
        }
        if (isset($_POST['bday_defaults'])) {
            delete_option('petgo_bday');
            wp_safe_redirect(add_query_arg('saved', 'reset', $self), 303);
            exit;
        }
        petgo_bday_save($_POST);
        wp_safe_redirect(add_query_arg('saved', '1', $self), 303);
        exit;
    }
    status_header(200);
    petgo_bday_headers();
    echo petgo_bday_editor_html(petgo_bday_get(), petgo_bday_stats(), $self, petgo_bday_url('bday', petgo_bday_view_key($k)));
    exit;
}, 0);

function petgo_bday_editor_html($c, $st, $self, $view) {
    $e  = function ($v) { return esc_attr($v); };
    $tz = wp_timezone();
    $dt = function ($ts) use ($tz) {
        return $ts ? wp_date('j F, H:i', (int) $ts, $tz) : '';
    };
    $saved = isset($_GET['saved']) ? sanitize_key(wp_unslash($_GET['saved'])) : '';
    $msg = $saved === '1' ? 'Сохранено ✓ Открытка уже обновилась.' : ($saved === 'reset' ? 'Вернули исходные тексты.' : ($saved === 'stats' ? 'Статистика очищена.' : ''));
    if ($st['yes_at']) {
        $status = '💗 Арай нажала «Да» — ' . $dt($st['yes_at']) . ($st['no_clicks'] ? ' (до этого ловила «Нет» ' . (int) $st['no_clicks'] . ' раз 😄)' : '');
    } elseif ($st['first_open']) {
        $status = '👀 Открытку открыли ' . (int) $st['opens'] . ' раз(а), последний раз — ' . $dt($st['last_open']) . '. Ответа «Да» пока нет.';
    } else {
        $status = '✉️ Открытку ещё не открывали.';
    }
    $f = function ($name, $label, $hint = '', $type = 'text', $attrs = '') use ($c, $e) {
        return '<label><span>' . esc_html($label) . '</span><input type="' . $type . '" name="' . $name . '" value="' . $e($c[$name]) . '" ' . $attrs . '>' . ($hint ? '<small>' . esc_html($hint) . '</small>' : '') . '</label>';
    };
    $t = function ($name, $label, $rows, $hint = '') use ($c) {
        return '<label><span>' . esc_html($label) . '</span><textarea name="' . $name . '" rows="' . (int) $rows . '">' . esc_textarea($c[$name]) . '</textarea>' . ($hint ? '<small>' . esc_html($hint) . '</small>' : '') . '</label>';
    };
    $sel = function ($name, $opts) use ($c) {
        $h = '<select name="' . $name . '">';
        foreach ($opts as $v => $l) {
            $h .= '<option value="' . esc_attr($v) . '"' . selected($c[$name], $v, false) . '>' . esc_html($l) . '</option>';
        }
        return $h . '</select>';
    };
    ob_start();
    ?><!DOCTYPE html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><meta name="robots" content="noindex,nofollow">
<title>Редактор открытки ♡</title>
<style>
*{box-sizing:border-box}body{margin:0;font:16px/1.45 system-ui,-apple-system,Segoe UI,sans-serif;color:#4a2340;background:linear-gradient(160deg,#ffd6ea,#f3d2ff) fixed}
.w{max-width:720px;margin:0 auto;padding:18px 14px 110px}
h1{font-size:26px;margin:6px 0 4px}h1+p{margin:0 0 14px;opacity:.8}
.box{background:#fff;border-radius:20px;padding:16px;margin:0 0 14px;box-shadow:0 8px 24px #b0306a1f}
.box h2{font-size:18px;margin:0 0 10px;color:#e8336f}
.st{font-weight:600}
.msg{background:#e8f8ee;color:#1d6b3b;border-radius:14px;padding:10px 14px;margin:0 0 14px;font-weight:600}
.link{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.link input{flex:1 1 260px;font:14px ui-monospace,monospace;padding:10px;border:2px solid #f6b3cf;border-radius:12px;background:#fff8fb}
.btn{border:0;border-radius:999px;padding:11px 18px;font:700 15px system-ui;cursor:pointer;background:#e8336f;color:#fff;text-decoration:none;display:inline-block}
.btn.g{background:#f6e3ee;color:#7a3a5d}
label{display:block;margin:0 0 12px}label span{display:block;font-weight:700;margin:0 0 4px;font-size:14px}
input,textarea,select{width:100%;font:16px system-ui;padding:10px 12px;border:2px solid #f0cfe0;border-radius:12px;background:#fffafc;color:#4a2340}
input:focus,textarea:focus,select:focus{outline:none;border-color:#e8336f}
small{display:block;opacity:.65;margin-top:3px;font-size:13px}
.two{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.chk{display:flex;gap:8px;align-items:center;font-weight:700}.chk input{width:auto}
.bar{position:fixed;left:0;right:0;bottom:0;background:#fffffff2;backdrop-filter:blur(8px);padding:12px 14px calc(12px + env(safe-area-inset-bottom));display:flex;gap:10px;justify-content:center;box-shadow:0 -6px 20px #b0306a22}
.bar .btn{flex:1;max-width:260px;text-align:center}
.mini{display:flex;gap:8px;flex-wrap:wrap}.mini button{font-size:13px;padding:8px 12px}
</style></head><body><div class="w">
<h1>Редактор открытки ♡</h1>
<p>Здесь можно поменять всё, что видит Арай. Нажмите «Сохранить» — открытка обновится сразу.</p>
<?php if ($msg) { echo '<div class="msg">' . esc_html($msg) . '</div>'; } ?>
<div class="box"><h2>Ответ Арай</h2><div class="st"><?php echo esc_html($status); ?></div></div>
<div class="box"><h2>Ссылка для Арай</h2>
<div class="link"><input id="vl" readonly value="<?php echo esc_attr($view); ?>" onclick="this.select()"><button type="button" class="btn" onclick="var i=document.getElementById('vl');i.select();(navigator.clipboard?navigator.clipboard.writeText(i.value):Promise.reject()).then(()=>this.textContent='Скопировано ✓').catch(()=>{document.execCommand('copy');this.textContent='Скопировано ✓'})">Копировать</button><a class="btn g" href="<?php echo esc_url(add_query_arg('preview', '1', $view)); ?>" target="_blank" rel="noopener noreferrer">Посмотреть</a></div>
<small>Эту ссылку отправьте имениннице. «Посмотреть» отсюда не считается как её просмотр. Ссылку на этот редактор никому не давайте.</small></div>

<form method="post" action="<?php echo esc_url($self); ?>" id="f">
<div class="box"><h2>Конверт</h2>
<?php echo $f('letter', 'Надпись на письме в конверте'); echo $f('tap', 'Подсказка под конвертом'); echo $f('page_title', 'Название вкладки браузера'); ?>
</div>
<div class="box"><h2>Приглашение</h2>
<?php echo $f('title', 'Заголовок'); echo $t('text', 'Текст', 7, 'Пустая строка — новый абзац.'); echo $f('sign', 'Подпись внизу (необязательно)', 'Например: «Твоя Акос»'); ?>
<div class="two"><?php echo $f('yes', 'Кнопка «Да»'); echo $f('no', 'Кнопка «Нет»'); ?></div>
</div>
<div class="box"><h2>Когда и где</h2>
<div class="two"><?php echo $f('date', 'Дата', '', 'date'); echo $f('time', 'Время', '', 'time'); ?></div>
<?php echo $f('place', 'Место / адрес', 'Например: ресторан «…», ул. Абая 10'); echo $f('map', 'Ссылка на карту (2ГИС / Google / Яндекс)', '', 'url', 'placeholder="https://2gis.kz/…"'); echo $f('note', 'Ещё (дресс-код, что взять и т.п.)'); ?>
<label><span>Когда показывать дату и место</span><?php echo $sel('details_when', array('after' => 'После нажатия «Да» (сюрприз)', 'before' => 'Сразу в приглашении', 'both' => 'И в приглашении, и после «Да»')); ?></label>
<label class="chk"><input type="checkbox" name="countdown" value="1" <?php checked((int) $c['countdown'], 1); ?>> Показывать обратный отсчёт до встречи</label>
</div>
<div class="box"><h2>После «Да»</h2>
<?php echo $f('done_title', 'Заголовок'); echo $f('done_big', 'Большая надпись'); echo $t('done_text', 'Текст', 4); ?>
</div>
<div class="box"><h2>Шутки на кнопках</h2>
<?php echo $t('yes_texts', 'Что пишет кнопка «Да», когда ловят «Нет»', 6, 'Каждая фраза с новой строки.'); echo $t('no_texts', 'Что пишет убегающая кнопка «Нет»', 5, 'Каждая фраза с новой строки.'); ?>
</div>
<div class="box"><h2>Оформление</h2>
<label><span>Фон</span><?php echo $sel('theme', array('light' => 'Розовый светлый', 'dark' => 'Ночной (тёмный)')); ?></label>
</div>
<div class="bar"><button class="btn" type="submit">Сохранить</button><a class="btn g" href="<?php echo esc_url(add_query_arg('preview', '1', $view)); ?>" target="_blank" rel="noopener noreferrer">Открыть открытку</a></div>
</form>
<div class="box"><h2>Дополнительно</h2><div class="mini">
<form method="post" action="<?php echo esc_url($self); ?>" onsubmit="return confirm('Вернуть исходные тексты? Ваши изменения пропадут.')"><button class="btn g" name="bday_defaults" value="1">Вернуть исходные тексты</button></form>
<form method="post" action="<?php echo esc_url($self); ?>" onsubmit="return confirm('Очистить статистику открытий и ответ?')"><button class="btn g" name="bday_reset_stats" value="1">Очистить ответ и просмотры</button></form>
</div></div>
</div></body></html>
<?php
    return ob_get_clean();
}
