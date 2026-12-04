<?php
/**
 * Консоль WordPress → Oscar Clinic → Личный кабинет: amoCRM, SMS, напоминания, шаблоны, журнал SMS.
 * Только администратор.
 */
defined( 'ABSPATH' ) || exit;

class OCC_Admin {

	public static function init() {
		add_action( 'admin_menu', function () {
			$parent = class_exists( 'OC_Admin_App' ) ? 'oscar-clinic' : 'options-general.php';
			add_submenu_page( $parent, 'Личный кабинет', 'Личный кабинет', 'manage_options', 'oscar-clinic-cabinet', array( __CLASS__, 'page' ) );
		}, 20 );
	}

	private static function post( $key, $default = '' ) {
		return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $default; // phpcs:ignore
	}

	private static function handle() {
		if ( empty( $_POST['occ_action'] ) || ! check_admin_referer( 'occ_settings' ) ) {
			return '';
		}
		$s   = OCC_Settings::get();
		$act = sanitize_key( self::post( 'occ_action' ) );

		if ( 'save' === $act ) {
			foreach ( array( 'enabled', 'site_button', 'doctor_app', 'ai', 'demo_codes' ) as $k ) {
				$s[ $k ] = ! empty( $_POST[ $k ] ); // phpcs:ignore
			}
			$s['consent_url'] = esc_url_raw( self::post( 'consent_url' ) );
			foreach ( OC_Data::CITIES as $c ) {
				$s['review_links'][ $c ] = esc_url_raw( self::post( 'review_' . $c ) );
			}
			$app = (array) self::post( 'app', array() );
			foreach ( array( 'ios_url', 'android_url' ) as $k ) {
				$s['app'][ $k ] = esc_url_raw( isset( $app[ $k ] ) ? $app[ $k ] : '' );
			}
			foreach ( array( 'android_package', 'ios_bundle' ) as $k ) {
				$s['app'][ $k ] = preg_replace( '/[^a-zA-Z0-9_.]/', '', isset( $app[ $k ] ) ? $app[ $k ] : '' );
			}
			$s['app']['android_sha256'] = preg_replace( '/[^A-Fa-f0-9:,\s]/', '', isset( $app['android_sha256'] ) ? $app['android_sha256'] : '' );
			$s['app']['apple_team']     = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', isset( $app['apple_team'] ) ? $app['apple_team'] : '' ) );
			$amo = (array) self::post( 'amo', array() );
			$s['amo']['domain'] = sanitize_text_field( isset( $amo['domain'] ) ? $amo['domain'] : '' );
			if ( isset( $amo['token'] ) && '' !== trim( $amo['token'] ) && false === strpos( $amo['token'], '•' ) ) {
				$s['amo']['token'] = trim( sanitize_textarea_field( $amo['token'] ) );
			}
			foreach ( array( 'f_date', 'f_doctor', 'f_city', 'f_service', 'pipeline', 'status' ) as $k ) {
				$s['amo'][ $k ] = isset( $amo[ $k ] ) ? (int) $amo[ $k ] : 0;
			}
			foreach ( array( 'confirmed', 'done' ) as $k ) {
				$s['amo'][ $k ] = array_map( 'intval', isset( $amo[ $k ] ) ? (array) $amo[ $k ] : array() );
			}
			$s['amo']['push_new']   = ! empty( $amo['push_new'] );
			$s['amo']['note_login'] = ! empty( $amo['note_login'] );
			if ( ! $s['amo']['hook_secret'] ) {
				$s['amo']['hook_secret'] = wp_generate_password( 24, false, false );
			}
			$sms = (array) self::post( 'sms', array() );
			$s['sms']['provider'] = in_array( isset( $sms['provider'] ) ? $sms['provider'] : '', array( 'log', 'mobizon', 'smsc' ), true ) ? $sms['provider'] : 'log';
			foreach ( array( 'key', 'login', 'sender' ) as $k ) {
				$s['sms'][ $k ] = sanitize_text_field( isset( $sms[ $k ] ) ? $sms[ $k ] : '' );
			}
			if ( isset( $sms['password'] ) && '' !== $sms['password'] && false === strpos( $sms['password'], '•' ) ) {
				$s['sms']['password'] = (string) $sms['password'];
			}
			$s['sms']['night'] = ! empty( $sms['night'] );
			$rm = (array) self::post( 'remind', array() );
			foreach ( array( 'day_before', 'review', 'control', 'birthday', 'doctor_reply' ) as $k ) {
				$s['remind'][ $k ] = ! empty( $rm[ $k ] );
			}
			$s['remind']['hours_before'] = max( 0, min( 12, (int) ( isset( $rm['hours_before'] ) ? $rm['hours_before'] : 0 ) ) );
			$s['remind']['review_delay'] = max( 1, min( 48, (int) ( isset( $rm['review_delay'] ) ? $rm['review_delay'] : 3 ) ) );
			$s['remind']['recall']       = max( 0, min( 36, (int) ( isset( $rm['recall'] ) ? $rm['recall'] : 0 ) ) );
			$s['remind']['wellbeing']    = implode( ',', array_filter( array_map( 'intval', explode( ',', (string) ( isset( $rm['wellbeing'] ) ? $rm['wellbeing'] : '' ) ) ) ) );
			foreach ( (array) self::post( 'tpl', array() ) as $k => $v ) {
				if ( isset( $s['tpl'][ $k ] ) ) {
					$s['tpl'][ $k ] = sanitize_textarea_field( $v );
				}
			}
			OCC_Settings::save( $s );
			delete_transient( 'occ_amo_pipes' );
			return '<div class="notice notice-success"><p>Сохранено.</p></div>';
		}

		if ( 'sms_test' === $act ) {
			$ph = OCC_DB::phone( self::post( 'test_phone' ) );
			if ( ! $ph ) {
				return '<div class="notice notice-error"><p>Укажите телефон.</p></div>';
			}
			$res = OCC_SMS::provider_send( $ph, 'OSCAR CLINIC: проверка SMS из личного кабинета.' );
			return '<div class="notice ' . ( $res['ok'] ? 'notice-success' : 'notice-error' ) . '"><p>' . esc_html( ( $res['ok'] ? 'Отправлено' : 'Ошибка' ) . ' (' . $res['via'] . '): ' . $res['msg'] ) . '</p></div>';
		}

		if ( 'amo_probe' === $act ) {
			$res = OCC_Amo::probe();
			if ( is_wp_error( $res ) ) {
				return '<div class="notice notice-error"><p>' . esc_html( $res->get_error_message() ) . '</p></div>';
			}
			update_option( 'occ_amo_probe', $res, false );
			return '<div class="notice notice-success"><p>amoCRM подключена: <b>' . esc_html( $res['account'] ) . '</b>. Поля и воронки загружены — выберите их ниже и сохраните.</p></div>';
		}

		if ( 'run_cron' === $act ) {
			OCC_Cron::hourly();
			OCC_SMS::process_queue( 100 );
			return '<div class="notice notice-success"><p>Напоминания проверены, очередь SMS обработана.</p></div>';
		}
		return '';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$msg   = self::handle();
		$s     = OCC_Settings::get();
		$probe = get_option( 'occ_amo_probe', array() );
		$a     = $s['amo'];
		$hook  = $a['hook_secret'] ? add_query_arg( 'secret', $a['hook_secret'], rest_url( 'occ/v1/amo/hook' ) ) : '';
		$chk   = function ( $name, $on, $label ) {
			printf( '<label style="display:block;margin:4px 0"><input type="checkbox" name="%s" value="1" %s> %s</label>', esc_attr( $name ), checked( $on, true, false ), wp_kses_post( $label ) );
		};
		$fsel = function ( $name, $val ) use ( $probe ) {
			echo '<select name="' . esc_attr( $name ) . '"><option value="0">— не выбрано —</option>';
			foreach ( (array) ( isset( $probe['fields'] ) ? $probe['fields'] : array() ) as $f ) {
				printf( '<option value="%d" %s>%s (%s)</option>', (int) $f['id'], selected( (int) $val, (int) $f['id'], false ), esc_html( $f['name'] ), esc_html( $f['type'] ) );
			}
			echo '</select>';
			if ( empty( $probe['fields'] ) ) {
				echo ' <input type="number" name="' . esc_attr( $name ) . '" value="' . (int) $val . '" style="width:120px" placeholder="ID поля">';
			}
		};
		$statuses = array();
		foreach ( (array) ( isset( $probe['pipelines'] ) ? $probe['pipelines'] : array() ) as $p ) {
			foreach ( $p['statuses'] as $st ) {
				$statuses[] = array( 'pipe' => $p['id'], 'id' => $st['id'], 'name' => $p['name'] . ' → ' . $st['name'] );
			}
		}
		?>
<div class="wrap" style="max-width:980px">
	<h1>Oscar Clinic — Личный кабинет <small style="font-size:13px;color:#888">v<?php echo esc_html( OCC_VERSION ); ?></small></h1>
	<?php echo $msg; // phpcs:ignore ?>
	<p style="font-size:14px">
		Кабинет пациента: <a href="<?php echo esc_url( OCC_Pages::url( 'kabinet' ) ); ?>" target="_blank"><code><?php echo esc_html( OCC_Pages::url( 'kabinet' ) ); ?></code></a> ·
		Приложение врача и регистратуры: <a href="<?php echo esc_url( OCC_Pages::url( 'doctor' ) ); ?>" target="_blank"><code><?php echo esc_html( OCC_Pages::url( 'doctor' ) ); ?></code></a>
	</p>
	<form method="post">
		<?php wp_nonce_field( 'occ_settings' ); ?>
		<input type="hidden" name="occ_action" value="save">

		<h2>Основное</h2>
		<?php
		$chk( 'enabled', $s['enabled'], 'Кабинет включён (вход пациентов, напоминания)' );
		$chk( 'site_button', $s['site_button'], 'Кнопка «Кабинет» в шапке сайта' );
		$chk( 'doctor_app', $s['doctor_app'], 'Врачи открывают отдельное приложение <code>/doctor/</code> (а не админку сайта)' );
		$chk( 'ai', $s['ai'], 'Личный ИИ «Оскар» в кабинете (нужен плагин Oscar Clinic AI с ключом)' );
		$chk( 'demo_codes', $s['demo_codes'], 'Пока SMS не подключены — показывать код входа на экране (для демонстрации; при подключении Mobizon/SMSC не действует)' );
		?>
		<p>Политика конфиденциальности (ссылка в согласии): <input type="url" name="consent_url" value="<?php echo esc_attr( $s['consent_url'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_privacy_policy_url() ); ?>"></p>
		<p>Отзыв на картах (довольным пациентам, оценка 5★):<br>
			<?php foreach ( OC_Data::CITIES as $c ) : ?>
				<?php echo esc_html( 'almaty' === $c ? 'Алматы' : 'Шымкент' ); ?>: <input type="url" name="review_<?php echo esc_attr( $c ); ?>" value="<?php echo esc_attr( $s['review_links'][ $c ] ); ?>" class="regular-text" placeholder="https://2gis.kz/…/tab/reviews"><br>
			<?php endforeach; ?>
		</p>

		<h2>Мобильное приложение (App Store и Google Play)</h2>
		<p class="description">Приложение открывает этот же кабинет. Ссылки на магазины появятся в кабинете и в шапке сайта, когда вы их заполните. Как выпустить приложение — в README проекта <code>oscar-clinic-app</code>.</p>
		<p>App Store: <input type="url" name="app[ios_url]" value="<?php echo esc_attr( $s['app']['ios_url'] ); ?>" class="regular-text" placeholder="https://apps.apple.com/kz/app/…"></p>
		<p>Google Play: <input type="url" name="app[android_url]" value="<?php echo esc_attr( $s['app']['android_url'] ); ?>" class="regular-text" placeholder="https://play.google.com/store/apps/details?id=kz.oscarclinic.app"></p>
		<p>Android package: <input name="app[android_package]" value="<?php echo esc_attr( $s['app']['android_package'] ); ?>" class="regular-text"> · SHA‑256 ключа подписи: <input name="app[android_sha256]" value="<?php echo esc_attr( $s['app']['android_sha256'] ); ?>" class="large-text" placeholder="AA:BB:…"></p>
		<p>iOS Bundle ID: <input name="app[ios_bundle]" value="<?php echo esc_attr( $s['app']['ios_bundle'] ); ?>" class="regular-text"> · Apple Team ID: <input name="app[apple_team]" value="<?php echo esc_attr( $s['app']['apple_team'] ); ?>" style="width:140px"></p>
		<p class="description">Файлы для привязки домена: <code><?php echo esc_html( home_url( '/.well-known/assetlinks.json' ) ); ?></code> и <code><?php echo esc_html( home_url( '/.well-known/apple-app-site-association' ) ); ?></code> — плагин отдаёт их сам.</p>

		<h2>amoCRM</h2>
		<p style="color:#555">amoCRM → Настройки → Интеграции → «Создать интеграцию» (внешняя) → вкладка «Ключи и доступы» → <b>Долгосрочный токен</b>. Права: доступ к данным аккаунта. Существующая связка WPForms → amoCRM не меняется.</p>
		<table class="form-table">
			<tr><th>Адрес amoCRM</th><td><input name="amo[domain]" value="<?php echo esc_attr( $a['domain'] ); ?>" class="regular-text" placeholder="oscarclinic.amocrm.ru"></td></tr>
			<tr><th>Долгосрочный токен</th><td><textarea name="amo[token]" rows="2" class="large-text" placeholder="<?php echo $a['token'] ? '•••••• сохранён (вставьте новый, чтобы заменить)' : 'eyJ0eXAiOiJKV1Qi…'; ?>"></textarea></td></tr>
			<tr><th>Поле «Дата и время записи»</th><td><?php $fsel( 'amo[f_date]', $a['f_date'] ); ?><p class="description">В кабинете показываются сделки, где заполнено это поле. Если поле не выбрано — все сделки пациента.</p></td></tr>
			<tr><th>Поле «Врач»</th><td><?php $fsel( 'amo[f_doctor]', $a['f_doctor'] ); ?><p class="description">Врач находится по фамилии.</p></td></tr>
			<tr><th>Поле «Филиал»</th><td><?php $fsel( 'amo[f_city]', $a['f_city'] ); ?></td></tr>
			<tr><th>Поле «Услуга»</th><td><?php $fsel( 'amo[f_service]', $a['f_service'] ); ?></td></tr>
			<tr><th>Заявки из кабинета</th><td>
				<select name="amo[status]" onchange="this.form['amo[pipeline]'].value=this.selectedOptions[0].dataset.pipe||0"><option value="0">— первый этап основной воронки —</option>
					<?php foreach ( $statuses as $st ) : ?>
						<option value="<?php echo (int) $st['id']; ?>" data-pipe="<?php echo (int) $st['pipe']; ?>" <?php selected( (int) $a['status'], (int) $st['id'] ); ?>><?php echo esc_html( $st['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="hidden" name="amo[pipeline]" value="<?php echo (int) $a['pipeline']; ?>">
				<?php $chk( 'amo[push_new]', $a['push_new'], 'Создавать сделку, когда пациент записывается из кабинета' ); ?>
				<?php $chk( 'amo[note_login]', $a['note_login'], 'Примечание в контакт, когда пациент регистрируется' ); ?>
			</td></tr>
			<?php if ( $statuses ) : ?>
			<tr><th>Этапы «Запись подтверждена»</th><td style="columns:2"><?php foreach ( $statuses as $st ) { printf( '<label style="display:block;margin:4px 0"><input type="checkbox" name="amo[confirmed][]" value="%d" %s> %s</label>', (int) $st['id'], checked( in_array( (int) $st['id'], array_map( 'intval', (array) $a['confirmed'] ), true ), true, false ), esc_html( $st['name'] ) ); } ?></td></tr>
			<tr><th>Этапы «Приём состоялся»</th><td style="columns:2"><?php foreach ( $statuses as $st ) { printf( '<label style="display:block;margin:4px 0"><input type="checkbox" name="amo[done][]" value="%d" %s> %s</label>', (int) $st['id'], checked( in_array( (int) $st['id'], array_map( 'intval', (array) $a['done'] ), true ), true, false ), esc_html( $st['name'] ) ); } ?><p class="description">«Успешно реализовано» и «Закрыто и не реализовано» учитываются автоматически.</p></td></tr>
			<?php endif; ?>
			<?php if ( $hook ) : ?>
			<tr><th>Вебхук</th><td><input readonly value="<?php echo esc_attr( $hook ); ?>" class="large-text" onclick="this.select()"><p class="description">amoCRM → Настройки → Интеграции → Web hooks: вставьте адрес, события «Сделка изменена» и «У сделки сменился этап». Без вебхука записи обновляются раз в час и при входе пациента.</p></td></tr>
			<?php endif; ?>
		</table>
		<?php if ( $err = get_option( 'occ_amo_error' ) ) : ?><p style="color:#b32d2e">Последняя ошибка amoCRM: <?php echo esc_html( $err ); ?></p><?php endif; ?>

		<h2>SMS</h2>
		<table class="form-table">
			<tr><th>Сервис</th><td>
				<select name="sms[provider]">
					<option value="log" <?php selected( $s['sms']['provider'], 'log' ); ?>>Не отправлять — только журнал (демо)</option>
					<option value="mobizon" <?php selected( $s['sms']['provider'], 'mobizon' ); ?>>Mobizon.kz</option>
					<option value="smsc" <?php selected( $s['sms']['provider'], 'smsc' ); ?>>SMSC.kz</option>
				</select></td></tr>
			<tr><th>Mobizon: API‑ключ</th><td><input name="sms[key]" value="<?php echo esc_attr( $s['sms']['key'] ); ?>" class="regular-text"></td></tr>
			<tr><th>SMSC: логин / пароль</th><td><input name="sms[login]" value="<?php echo esc_attr( $s['sms']['login'] ); ?>"> <input name="sms[password]" type="password" placeholder="<?php echo $s['sms']['password'] ? '•••••• сохранён' : ''; ?>"></td></tr>
			<tr><th>Имя отправителя</th><td><input name="sms[sender]" value="<?php echo esc_attr( $s['sms']['sender'] ); ?>" placeholder="OSCARCLINIC"><p class="description">Если согласовано с сервисом (иначе пусто).</p></td></tr>
			<tr><th></th><td><?php $chk( 'sms[night]', $s['sms']['night'], 'Не отправлять с 22:00 до 09:00 (кроме кода входа)' ); ?></td></tr>
		</table>

		<h2>Напоминания и возврат пациентов</h2>
		<table class="form-table">
			<tr><th>О записи</th><td><?php $chk( 'remind[day_before]', $s['remind']['day_before'], 'Накануне (после 10:00)' ); ?>
				За <input type="number" name="remind[hours_before]" value="<?php echo (int) $s['remind']['hours_before']; ?>" min="0" max="12" style="width:60px"> ч до приёма (0 — не отправлять)</td></tr>
			<tr><th>Оценка приёма</th><td><?php $chk( 'remind[review]', $s['remind']['review'], 'Попросить оценить приём' ); ?> через <input type="number" name="remind[review_delay]" value="<?php echo (int) $s['remind']['review_delay']; ?>" min="1" max="48" style="width:60px"> ч. Оценка 1–3★ сразу видна руководству и врачу, 5★ — пациенту предлагается оставить отзыв в 2ГИС/Google.</td></tr>
			<tr><th>После операции</th><td>Спросить о самочувствии на дни: <input name="remind[wellbeing]" value="<?php echo esc_attr( $s['remind']['wellbeing'] ); ?>" style="width:120px"> (врач отмечает «операция» в осмотре)</td></tr>
			<tr><th>Повторные визиты</th><td><?php $chk( 'remind[control]', $s['remind']['control'], 'За 3 дня до контрольного осмотра (дату ставит врач)' ); ?>
				«Давно не были»: через <input type="number" name="remind[recall]" value="<?php echo (int) $s['remind']['recall']; ?>" min="0" max="36" style="width:60px"> мес. без визита (0 — выкл.)
				<?php $chk( 'remind[birthday]', $s['remind']['birthday'], 'Поздравление с днём рождения' ); ?>
				<?php $chk( 'remind[doctor_reply]', $s['remind']['doctor_reply'], 'SMS, когда врач или регистратура ответили в чате' ); ?></td></tr>
		</table>

		<h2>Тексты SMS</h2>
		<p class="description">Подстановки: {name} {date} {time} {doctor} {address} {link} {code}. Одна SMS — до 70 символов кириллицей, длиннее — несколько частей.</p>
		<table class="form-table">
			<?php
			$names = array( 'otp' => 'Код входа', 'day_before' => 'Накануне', 'hours_before' => 'За N часов', 'review' => 'Оценка приёма', 'wellbeing' => 'Самочувствие', 'control' => 'Контроль', 'recall' => 'Давно не были', 'birthday' => 'День рождения', 'doctor_reply' => 'Ответ в чате' );
			foreach ( $names as $k => $label ) :
				?>
				<tr><th><?php echo esc_html( $label ); ?></th><td><textarea name="tpl[<?php echo esc_attr( $k ); ?>]" rows="2" class="large-text"><?php echo esc_textarea( $s['tpl'][ $k ] ); ?></textarea></td></tr>
			<?php endforeach; ?>
		</table>
		<?php submit_button( 'Сохранить' ); ?>
	</form>

	<div style="display:flex;gap:12px;flex-wrap:wrap">
		<form method="post"><?php wp_nonce_field( 'occ_settings' ); ?><input type="hidden" name="occ_action" value="amo_probe"><button class="button">Проверить amoCRM и загрузить поля</button></form>
		<form method="post"><?php wp_nonce_field( 'occ_settings' ); ?><input type="hidden" name="occ_action" value="sms_test"><input name="test_phone" placeholder="+7 7__ ___ __ __"> <button class="button">Тестовая SMS</button></form>
		<form method="post"><?php wp_nonce_field( 'occ_settings' ); ?><input type="hidden" name="occ_action" value="run_cron"><button class="button">Проверить напоминания сейчас</button></form>
	</div>

	<h2>Журнал SMS (последние 60)</h2>
	<table class="widefat striped" style="font-size:12px">
		<thead><tr><th>Когда</th><th>Телефон</th><th>Тип</th><th>Текст</th><th>Статус</th></tr></thead>
		<tbody>
		<?php foreach ( OCC_SMS::log_rows( 60 ) as $row ) : ?>
			<tr><td><?php echo esc_html( $row['created'] ); ?></td><td><?php echo esc_html( OCC_DB::phone_fmt( $row['phone'] ) ); ?></td><td><?php echo esc_html( $row['kind'] ); ?></td>
				<td><?php echo esc_html( 'otp' === $row['kind'] ? preg_replace( '/\d{4}/', '••••', $row['body'] ) : $row['body'] ); ?></td>
				<td><?php echo esc_html( $row['status'] . ( $row['resp'] ? ' — ' . $row['resp'] : '' ) ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
		<?php
	}
}
