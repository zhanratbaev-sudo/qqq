<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.30 РЕДАКЦИИ ДОГОВОРОВ (с клиентами и с зоонянями)
   Администратор меняет текст договора прямо в приложении (Настройки → «Договор с клиентами» / «Договор с зоонянями»).
   Шапка (стороны) и раздел «Реквизиты и подписи» собираются сами — из реквизитов и данных подписавшего.
   Кнопка «Обновить договор» выпускает новую редакцию: все, кто подписал старую, должны подписать заново
   (у клиента — карточка «Договор обновлён», у зооняни — без новой подписи нельзя брать заказы, как и без договора).
   Старые подписанные договоры не удаляются: их можно скачать.
   Формат текста: строка «## …» — заголовок раздела, каждая другая строка — пункт. **…** — жирным.
   Подстановки: клиенты — {ВЕТЕРИНАР} (пункт о ветеринаре по выбору клиента), {ФОТО} (разрешает / не разрешает);
   зооняни — {ЧАСЫ} (за сколько часов можно отказаться от заказа), {ВЫПЛАТЫ} (когда выплаты).
   ============================================================ */

function petgo_ctx_all() {
    $o = get_option('petgo_ctx', array());
    return is_array($o) ? $o : array();
}

function petgo_ctx($kind) {
    $o = petgo_ctx_all();
    $c = isset($o[$kind]) && is_array($o[$kind]) ? $o[$kind] : array();
    return array_merge(array('text' => '', 'rev' => 0, 'at' => 0, 'note' => ''), $c);
}

function petgo_ctx_set($kind, $c) {
    $o        = petgo_ctx_all();
    $o[$kind] = $c;
    update_option('petgo_ctx', $o, false);
}

/* номер текущей редакции (0 — исходная) */
function petgo_ctx_rev($kind) {
    return (int) petgo_ctx($kind)['rev'];
}

/* запись договора подписана в текущей редакции? */
function petgo_ctx_fresh($kind, $rec) {
    return is_array($rec) && (int) (isset($rec['rev']) ? $rec['rev'] : 0) >= petgo_ctx_rev($kind);
}

/* метка версии текста для записи в договор */
function petgo_ctx_ver($kind) {
    $c = petgo_ctx($kind);
    return 'r' . (int) $c['rev'] . ($c['text'] !== '' ? '-' . substr(md5($c['text']), 0, 6) : '');
}

/* встроенный текст (без шапки и реквизитов) — как основа для редактирования */
function petgo_ctx_builtin($kind) {
    static $cache = array();
    if (isset($cache[$kind])) {
        return $cache[$kind];
    }
    $GLOBALS['petgo_ctx_raw'] = true;
    if ($kind === 'client') {
        $d     = petgo_ct_data(0, '', true, true, 'egov');
        $yes   = petgo_ct_blocks($d);
        $d['vet'] = '0';
        $no    = petgo_ct_blocks($d);
        $B     = $yes;
        $vy    = $vn = '';
        foreach ($yes as $i => $b) {
            if (isset($no[$i]) && $no[$i][1] !== $b[1]) {
                $num = preg_match('/^(\d+(?:\.\d+)*\.\s*)/u', $b[1], $m) ? $m[1] : '';
                $vy  = trim(substr($b[1], strlen($num)));
                $vn  = trim(preg_replace('/^\d+(?:\.\d+)*\.\s*/u', '', $no[$i][1]));
                $B[$i][1] = $num . '{ВЕТЕРИНАР}';
            }
        }
        foreach ($B as $i => $b) {
            $B[$i][1] = str_replace('**разрешает**', '**{ФОТО}**', $b[1]);
        }
        $extra = array('vy' => $vy, 'vn' => $vn);
    } else {
        $d          = petgo_nct_data(0, array('name' => '', 'iin' => '', 'addr' => '', 'bank' => ''));
        $d['pay']   = '{ВЫПЛАТЫ}';
        $d['lead']  = 987654;
        $B          = petgo_nct_blocks($d);
        foreach ($B as $i => $b) {
            $B[$i][1] = str_replace('987654', '{ЧАСЫ}', $b[1]);
        }
        $extra = array();
    }
    unset($GLOBALS['petgo_ctx_raw']);
    list($a, $z) = petgo_ctx_span($B);
    $lines = array();
    for ($i = $a; $i < $z; $i++) {
        if ($B[$i][0] === 'h') {
            $lines[] = '';
            $lines[] = '## ' . $B[$i][1];
        } elseif ($B[$i][0] === 'p') {
            $lines[] = $B[$i][1];
        }
    }
    $cache[$kind] = array('text' => trim(implode("\n", $lines)), 'x' => $extra);
    return $cache[$kind];
}

/* где в блоках начинается редактируемый текст (после шапки) и где кончается (раздел «Реквизиты…») */
function petgo_ctx_span($B) {
    $a = 0;
    foreach ($B as $i => $b) {
        if ($b[0] === 'h') {
            $a = $i;
            break;
        }
    }
    $z = count($B);
    for ($i = count($B) - 1; $i >= 0; $i--) {
        if ($B[$i][0] === 'h') {
            if (mb_stripos($B[$i][1], 'Реквизиты') !== false) {
                $z = $i;
            }
            break;
        }
    }
    return array($a, $z);
}

/* текст для редактирования: свой или встроенный */
function petgo_ctx_text($kind) {
    $c = petgo_ctx($kind);
    return $c['text'] !== '' ? $c['text'] : petgo_ctx_builtin($kind)['text'];
}

/* заменить встроенный текст на свой (вызывается в конце petgo_ct_blocks / petgo_nct_blocks) */
function petgo_ctx_apply($kind, $B, $d) {
    if (!empty($GLOBALS['petgo_ctx_raw'])) {
        return $B;
    }
    $c = petgo_ctx($kind);
    if ($c['text'] === '') {
        return $B;
    }
    $x   = petgo_ctx_builtin($kind)['x'];
    $map = $kind === 'client'
        ? array('{ВЕТЕРИНАР}' => ($d['vet'] === '1' ? $x['vy'] : $x['vn']), '{ФОТО}' => ($d['photo'] === '1' ? 'разрешает' : 'не разрешает'))
        : array('{ЧАСЫ}' => (string) (int) $d['lead'], '{ВЫПЛАТЫ}' => (string) $d['pay']);
    $mid = array();
    foreach (preg_split('/\r\n|\r|\n/', $c['text']) as $ln) {
        $ln = trim($ln);
        if ($ln === '') {
            continue;
        }
        if (strpos($ln, '##') === 0) {
            $mid[] = array('h', trim(ltrim($ln, '#')));
        } else {
            $mid[] = array('p', strtr($ln, $map));
        }
    }
    list($a, $z) = petgo_ctx_span($B);
    return array_merge(array_slice($B, 0, $a), $mid, array_slice($B, $z));
}

/* ============================================================
   НАСТРОЙКИ: редактор текста и «Обновить договор»
   ============================================================ */
function petgo_ctx_editor($kind) {
    $c    = petgo_ctx($kind);
    $own  = $c['text'] !== '';
    $tips = $kind === 'client'
        ? '<code>{ВЕТЕРИНАР}</code> — пункт о ветеринаре (по выбору клиента), <code>{ФОТО}</code> — «разрешает» или «не разрешает» публикацию фото.'
        : '<code>{ЧАСЫ}</code> — за сколько часов зооняня может отказаться от заказа, <code>{ВЫПЛАТЫ}</code> — когда выплаты (из настройки ниже).';
    $h  = '<div class="pgc-card pgctx"><b>Текст договора</b>';
    $h .= '<p class="mu">Редакция № ' . ((int) $c['rev'] + 1) . ($c['at'] ? ' от ' . esc_html(wp_date('d.m.Y', (int) $c['at'], petgo_tz())) : '') . ($own ? ' · текст изменён вами' : ' · стандартный текст PetGo') . '.</p>';
    $h .= petgo_form_open('ctx_save') . '<input type="hidden" name="kind" value="' . esc_attr($kind) . '">';
    $h .= '<p class="mu pgctx-help">Строка, которая начинается с <code>##</code>, — заголовок раздела. Каждая другая строка — отдельный пункт. <code>**слово**</code> — жирным. Шапку (стороны договора) и раздел «Реквизиты и подписи» сайт добавляет сам из реквизитов. Подстановки: ' . $tips . '</p>';
    $h .= '<textarea name="text" class="pgctx-ta" rows="18" spellcheck="true">' . esc_textarea(petgo_ctx_text($kind)) . '</textarea>';
    $h .= '<div class="pgctx-row"><button type="submit" class="pgc-btn">Сохранить текст</button>' . ($own ? '<button type="submit" class="pgc-btn sec" name="reset" value="1" onclick="return confirm(\'Вернуть стандартный текст PetGo? Ваши правки текста удалятся.\')">Вернуть стандартный</button>' : '') . '</div>';
    $h .= '<p class="mu">Сохранённый текст сразу получают те, кто подписывает впервые. Чтобы <b>все</b> подписали заново — нажмите «Обновить договор».</p></form></div>';

    $h .= '<div class="pgc-card pgctx pgctx-up"><b>Обновить договор</b><p class="mu">Выпустит редакцию № ' . ((int) $c['rev'] + 2) . '. Все, кто подписал старую редакцию, увидят «Договор обновлён» и должны подписать заново.' . ($kind === 'nanny' ? ' Пока зооняня не подпишет новую редакцию, она не может брать и выполнять заказы.' : '') . ' Старые подписанные договоры сохраняются.</p>';
    $h .= petgo_form_open('ctx_rev') . '<input type="hidden" name="kind" value="' . esc_attr($kind) . '">';
    $h .= '<div class="pgf-list"><label class="pgf-row"><span>Что изменилось</span><input type="text" name="note" maxlength="160" placeholder="например: новые реквизиты" autocomplete="off"></label></div>';
    $h .= '<button type="submit" class="pgc-btn wide pgctx-go" onclick="return confirm(\'Все должны будут подписать договор заново. Обновить договор?\')">Обновить договор — подписать заново всем</button></form>';
    if ($c['rev'] > 0 && $c['note'] !== '') {
        $h .= '<p class="mu">Последнее обновление: ' . esc_html($c['note']) . '.</p>';
    }
    $h .= '</div>';
    return $h . '<style>.pgctx-ta{width:100%;box-sizing:border-box;min-height:340px;padding:12px 14px;border-radius:14px;border:1px solid var(--bd,rgba(0,0,0,.12));background:var(--so,#fff);color:inherit;font:14px/1.5 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;resize:vertical}.pgctx-help code,.pgctx code{font-size:12.5px;padding:1px 5px;border-radius:6px;background:var(--so,#f2f2f2)}.pgctx-row{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 6px}.pgctx-up{box-shadow:inset 0 0 0 1.5px var(--wn,#E8A33C)}.pgctx-go{margin-top:10px}</style>';
}

function petgo_ctx_back($kind) {
    petgo_back($kind === 'nanny' ? 'ncontract' : 'contract');
}

add_action('admin_post_petgo_ctx_save', function () {
    petgo_guard('admin');
    $kind = petgo_p('kind') === 'nanny' ? 'nanny' : 'client';
    $c    = petgo_ctx($kind);
    if (petgo_p('reset') === '1') {
        $c['text'] = '';
        petgo_ctx_set($kind, $c);
        petgo_flash('Возвращён стандартный текст');
        petgo_ctx_back($kind);
    }
    $t = isset($_POST['text']) && is_string($_POST['text']) ? sanitize_textarea_field(wp_unslash($_POST['text'])) : '';
    $t = trim(mb_substr(str_replace("\r", '', $t), 0, 60000));
    /* без изменений относительно стандартного — храним как «стандартный» */
    if ($t === petgo_ctx_builtin($kind)['text']) {
        $t = '';
    }
    if ($t !== '' && !preg_match('/^##/m', $t)) {
        petgo_flash('В тексте нет ни одного заголовка раздела (строка с ##)', false);
        petgo_ctx_back($kind);
    }
    $c['text'] = $t;
    petgo_ctx_set($kind, $c);
    if (function_exists('petgo_audit')) {
        petgo_audit('ctx_text', 'Изменён текст договора (' . ($kind === 'nanny' ? 'зооняни' : 'клиенты') . ')', get_current_user_id());
    }
    petgo_flash('Текст договора сохранён');
    petgo_ctx_back($kind);
});

add_action('admin_post_petgo_ctx_rev', function () {
    petgo_guard('admin');
    $kind      = petgo_p('kind') === 'nanny' ? 'nanny' : 'client';
    $c         = petgo_ctx($kind);
    $c['rev']  = (int) $c['rev'] + 1;
    $c['at']   = time();
    $c['note'] = mb_substr(trim(sanitize_text_field((string) petgo_p('note'))), 0, 160);
    petgo_ctx_set($kind, $c);
    if (function_exists('petgo_audit')) {
        petgo_audit('ctx_rev', 'Договор обновлён (' . ($kind === 'nanny' ? 'зооняни' : 'клиенты') . '), редакция № ' . ($c['rev'] + 1), get_current_user_id());
    }
    /* зооняням — уведомление сразу */
    if ($kind === 'nanny' && function_exists('petgo_push_notify') && function_exists('petgo_nannies')) {
        $ids = array();
        foreach ((array) petgo_nannies() as $u) {
            $ids[] = (int) $u->ID;
        }
        if ($ids) {
            petgo_push_notify($ids, 'Договор с PetGo обновлён', 'Подпишите новую редакцию в приложении' . ($c['note'] !== '' ? ': ' . $c['note'] : '') . '.', petgo_page_url(array('pg' => 'ncontract')));
        }
    }
    if (function_exists('petgo_bump')) {
        petgo_bump();
    }
    petgo_flash('Договор обновлён: все подпишут новую редакцию');
    petgo_ctx_back($kind);
});

/* сколько подписали текущую редакцию */
function petgo_ctx_count($kind) {
    global $wpdb;
    $rows = $wpdb->get_col($wpdb->prepare("SELECT meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s", $kind === 'nanny' ? 'petgo_nct' : 'petgo_ct'));
    $n    = array('fresh' => 0, 'old' => 0);
    foreach ((array) $rows as $v) {
        $r = maybe_unserialize($v);
        if (is_array($r) && !empty($r['st'])) {
            $n[petgo_ctx_fresh($kind, $r) ? 'fresh' : 'old']++;
        }
    }
    return $n;
}
