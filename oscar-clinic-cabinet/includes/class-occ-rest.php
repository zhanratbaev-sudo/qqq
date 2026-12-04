<?php
/**
 * REST кабинета пациента: /wp-json/occ/v1/…
 * Пациент видит и меняет только свои данные.
 */
defined( 'ABSPATH' ) || exit;

class OCC_Rest {

	const NS = 'occ/v1';

	/** Тред «Регистратура» — сообщения администраторам клиники, а не конкретному врачу. */
	const CLINIC = 'clinic';

	public static function routes() {
		$pub = '__return_true';
		$pat = array( __CLASS__, 'is_patient' );

		register_rest_route( self::NS, '/auth/code', array( 'methods' => 'POST', 'callback' => array( 'OCC_Auth', 'request_code' ), 'permission_callback' => $pub ) );
		register_rest_route( self::NS, '/auth/verify', array( 'methods' => 'POST', 'callback' => array( 'OCC_Auth', 'verify_code' ), 'permission_callback' => $pub ) );
		register_rest_route( self::NS, '/auth/register', array( 'methods' => 'POST', 'callback' => array( 'OCC_Auth', 'register' ), 'permission_callback' => $pub ) );
		register_rest_route( self::NS, '/auth/logout', array( 'methods' => 'POST', 'callback' => function () { wp_logout(); return array( 'ok' => true ); }, 'permission_callback' => 'is_user_logged_in' ) );
		register_rest_route( self::NS, '/amo/hook', array( 'methods' => 'POST', 'callback' => array( 'OCC_Amo', 'hook' ), 'permission_callback' => $pub ) );

		register_rest_route( self::NS, '/me', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'me' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/poll', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'poll' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/profile', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'profile' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/medcard', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'medcard' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/qr', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'qr' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/book', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'book' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/visit/(?P<id>\d+)/request', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'visit_request' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/messages/(?P<doctor>[a-zA-Z0-9_-]+)', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'thread' ), 'permission_callback' => $pat ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'send' ), 'permission_callback' => $pat ),
		) );
		register_rest_route( self::NS, '/me/feedback', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'feedback' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/delete', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'delete_account' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/drops', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'drops' ), 'permission_callback' => $pat ) );
		register_rest_route( self::NS, '/me/ai', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'ai' ), 'permission_callback' => $pat ) );
	}

	public static function is_patient() {
		return (bool) OCC_Auth::patient();
	}

	private static function lang( $r = null ) {
		$p = OCC_Auth::patient();
		if ( $r && in_array( $r['lang'], array( 'ru', 'kz' ), true ) ) {
			return $r['lang'];
		}
		return $p && 'kz' === $p['lang'] ? 'kz' : 'ru';
	}

	/* ------------------------------------------------------------------ *
	 * Анкета здоровья: поля (одна схема для кабинета, врача и ИИ)
	 * ------------------------------------------------------------------ */

	public static function medcard_schema() {
		return array(
			array( 'k' => 'complaints', 't' => 'text', 'ru' => 'Что беспокоит сейчас', 'kz' => 'Қазір не мазалайды' ),
			array( 'k' => 'glasses', 't' => 'select', 'ru' => 'Коррекция зрения', 'kz' => 'Көруді түзету', 'o' => array(
				array( 'v' => 'none', 'ru' => 'Не ношу', 'kz' => 'Тақпаймын' ),
				array( 'v' => 'glasses', 'ru' => 'Очки', 'kz' => 'Көзілдірік' ),
				array( 'v' => 'lenses', 'ru' => 'Контактные линзы', 'kz' => 'Линзалар' ),
				array( 'v' => 'both', 'ru' => 'Очки и линзы', 'kz' => 'Көзілдірік және линзалар' ),
			) ),
			array( 'k' => 'glasses_power', 't' => 'line', 'ru' => 'Диоптрии (если знаете)', 'kz' => 'Диоптрия (білсеңіз)' ),
			array( 'k' => 'eye_surgery', 't' => 'text', 'ru' => 'Операции и лазер на глазах ранее', 'kz' => 'Бұрын көзге жасалған операциялар' ),
			array( 'k' => 'eye_injury', 't' => 'line', 'ru' => 'Травмы глаз', 'kz' => 'Көз жарақаттары' ),
			array( 'k' => 'family', 't' => 'line', 'ru' => 'Глаукома, катаракта и др. у родственников', 'kz' => 'Туыстарда глаукома, катаракта т.б.' ),
			array( 'k' => 'chronic', 't' => 'multi', 'ru' => 'Хронические заболевания', 'kz' => 'Созылмалы аурулар', 'o' => array(
				array( 'v' => 'diabetes', 'ru' => 'Сахарный диабет', 'kz' => 'Қант диабеті' ),
				array( 'v' => 'hypertension', 'ru' => 'Гипертония', 'kz' => 'Гипертония' ),
				array( 'v' => 'heart', 'ru' => 'Болезни сердца', 'kz' => 'Жүрек аурулары' ),
				array( 'v' => 'asthma', 'ru' => 'Астма', 'kz' => 'Демікпе' ),
				array( 'v' => 'thyroid', 'ru' => 'Щитовидная железа', 'kz' => 'Қалқанша без' ),
				array( 'v' => 'autoimmune', 'ru' => 'Аутоиммунные', 'kz' => 'Аутоиммундық' ),
			) ),
			array( 'k' => 'allergy', 't' => 'line', 'ru' => 'Аллергия (лекарства, капли, анестезия)', 'kz' => 'Аллергия (дәрі, тамшы, анестезия)' ),
			array( 'k' => 'meds', 't' => 'line', 'ru' => 'Лекарства, которые принимаете постоянно', 'kz' => 'Тұрақты қабылдайтын дәрілер' ),
			array( 'k' => 'thinners', 't' => 'bool', 'ru' => 'Принимаю препараты, разжижающие кровь', 'kz' => 'Қанды сұйылтатын дәрі ішемін' ),
			array( 'k' => 'pregnancy', 't' => 'bool', 'ru' => 'Беременность или кормление грудью', 'kz' => 'Жүктілік немесе емізу' ),
			array( 'k' => 'screen', 't' => 'select', 'ru' => 'Часов за экраном в день', 'kz' => 'Күніне экран алдында', 'o' => array(
				array( 'v' => 'lt2', 'ru' => 'До 2 часов', 'kz' => '2 сағатқа дейін' ),
				array( 'v' => '2-5', 'ru' => '2–5 часов', 'kz' => '2–5 сағат' ),
				array( 'v' => '5-8', 'ru' => '5–8 часов', 'kz' => '5–8 сағат' ),
				array( 'v' => 'gt8', 'ru' => 'Больше 8 часов', 'kz' => '8 сағаттан көп' ),
			) ),
			array( 'k' => 'sos', 't' => 'line', 'ru' => 'Контакт на экстренный случай (имя, телефон)', 'kz' => 'Төтенше жағдайға байланыс (аты, телефоны)' ),
		);
	}

	public static function medcard_labels() {
		$out = array();
		foreach ( self::medcard_schema() as $f ) {
			$out[ $f['k'] ] = $f['ru'];
		}
		return $out;
	}

	private static function clean_medcard( $in ) {
		$out = array();
		foreach ( self::medcard_schema() as $f ) {
			$k = $f['k'];
			if ( ! isset( $in[ $k ] ) ) {
				continue;
			}
			switch ( $f['t'] ) {
				case 'bool':
					$out[ $k ] = (bool) $in[ $k ];
					break;
				case 'multi':
					$allowed   = wp_list_pluck( $f['o'], 'v' );
					$out[ $k ] = array_values( array_intersect( (array) $in[ $k ], $allowed ) );
					break;
				case 'text':
					$out[ $k ] = mb_substr( sanitize_textarea_field( (string) $in[ $k ] ), 0, 1500 );
					break;
				default:
					$out[ $k ] = mb_substr( sanitize_text_field( (string) $in[ $k ] ), 0, 300 );
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ *
	 * Главный ответ кабинета
	 * ------------------------------------------------------------------ */

	public static function me() {
		$p = OCC_Auth::patient();
		OCC_Amo::sync_patient( $p ); // ближайшие записи из amoCRM (раз в 5 минут)
		OCC_DB::update_patient( $p['id'], array( 'last_seen' => OCC_DB::now() ) );
		$lang = self::lang();
		$s    = OCC_Settings::get();
		$site = OC_Data::settings();

		$cities = array();
		foreach ( OC_Data::CITIES as $c ) {
			$cfg          = $site['cities'][ $c ];
			$cities[ $c ] = array(
				'name'     => OC_Data::t( $cfg['name'], $lang ),
				'address'  => OC_Data::t( $cfg['address'], $lang ),
				'phones'   => OC_Data::phones( $cfg ),
				'whatsapp' => preg_replace( '/\D+/', '', $cfg['whatsapp'] ),
				'map'      => $cfg['map_link'],
				'hours'    => OC_Data::t( $cfg['hours'], $lang ),
				'review'   => isset( $s['review_links'][ $c ] ) ? $s['review_links'][ $c ] : '',
			);
		}

		$services = array();
		foreach ( OC_Data::get( 'services' ) as $sv ) {
			if ( isset( $sv['visible'] ) && ! $sv['visible'] ) {
				continue;
			}
			$services[] = array( 'slug' => isset( $sv['slug'] ) ? $sv['slug'] : '', 'title' => OC_Data::t( $sv['title'], $lang ), 'cities' => isset( $sv['cities'] ) ? (array) $sv['cities'] : array() );
		}

		$visits  = OCC_DB::visits( $p['id'] );
		$records = OCC_DB::records( $p['id'], true );
		$fb      = OCC_DB::feedback_of_patient( $p['id'] );

		return array(
			'patient'  => OCC_DB::patient_public( $p ),
			'visits'   => $visits,
			'records'  => $records,
			'medcard'  => OCC_DB::medcard( $p['id'] ),
			'schema'   => self::medcard_schema(),
			'feedback' => $fb,
			'todo'     => self::todo( $visits, $fb ),
			'threads'  => self::threads( $p ),
			'doctors'  => array_values( array_filter( OCC_Settings::doctors( $lang ), function ( $d ) { return $d['visible']; } ) ),
			'services' => $services,
			'cities'   => $cities,
			'ai'       => OCC_AI::available(),
			'ai_name'  => OC_Data::t( $site['ai']['name'], $lang ),
			'amo'      => OCC_Amo::ready(),
			'drops'    => OCC_DB::drops_log( $p ),
			'today'    => current_time( 'Y-m-d' ),
		);
	}

	/** Что пациенту стоит сделать: оценить приём, рассказать о самочувствии после операции. */
	private static function todo( $visits, $fb ) {
		$done_reviews = array();
		$wb_dates     = array();
		foreach ( $fb as $f ) {
			if ( 'review' === $f['kind'] ) {
				$done_reviews[ $f['visit_id'] ] = true;
			} else {
				$wb_dates[ $f['visit_id'] ][] = substr( $f['created'], 0, 10 );
			}
		}
		$out   = array();
		$today = current_time( 'Y-m-d' );
		$days  = array_filter( array_map( 'intval', explode( ',', OCC_Settings::get()['remind']['wellbeing'] ) ) );
		foreach ( $visits as $v ) {
			if ( 'done' !== $v['status'] || ! $v['starts'] ) {
				continue;
			}
			$ago = (int) floor( ( strtotime( $today ) - strtotime( substr( $v['starts'], 0, 10 ) ) ) / DAY_IN_SECONDS );
			if ( $ago < 0 ) {
				continue;
			}
			if ( $v['surgery'] && $ago <= 31 && ( empty( $wb_dates[ $v['id'] ] ) || ! in_array( $today, $wb_dates[ $v['id'] ], true ) ) ) {
				foreach ( $days as $d ) {
					if ( $ago >= $d && $ago <= $d + 2 ) {
						$out[] = array( 'kind' => 'wellbeing', 'visit' => $v['id'], 'doctor_id' => $v['doctor_id'], 'day' => $ago );
						break;
					}
				}
			}
			if ( empty( $done_reviews[ $v['id'] ] ) && $ago <= 30 ) {
				$out[] = array( 'kind' => 'review', 'visit' => $v['id'], 'doctor_id' => $v['doctor_id'], 'doctor_name' => $v['doctor_name'], 'date' => $v['starts'] );
			}
		}
		return array_slice( $out, 0, 3 );
	}

	/** Чаты пациента: его врачи (по записям/осмотрам/переписке) + регистратура. */
	public static function threads( $p ) {
		global $wpdb;
		$ids = array_merge(
			(array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT doctor_id FROM ' . OCC_DB::t( 'visits' ) . " WHERE patient_id = %d AND doctor_id <> ''", $p['id'] ) ), // phpcs:ignore
			(array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT doctor_id FROM ' . OCC_DB::t( 'records' ) . " WHERE patient_id = %d AND doctor_id <> ''", $p['id'] ) ), // phpcs:ignore
			(array) $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT doctor_id FROM ' . OCC_DB::t( 'messages' ) . ' WHERE patient_id = %d', $p['id'] ) ) // phpcs:ignore
		);
		$ids  = array_values( array_unique( array_merge( array( self::CLINIC ), $ids ) ) );
		$lang = self::lang();
		$out  = array();
		foreach ( $ids as $id ) {
			$last   = $wpdb->get_row( $wpdb->prepare( 'SELECT body, sender, created FROM ' . OCC_DB::t( 'messages' ) . ' WHERE patient_id = %d AND doctor_id = %s ORDER BY id DESC LIMIT 1', $p['id'], $id ), ARRAY_A ); // phpcs:ignore
			$unread = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . OCC_DB::t( 'messages' ) . " WHERE patient_id = %d AND doctor_id = %s AND sender <> 'p' AND read_at IS NULL", $p['id'], $id ) ); // phpcs:ignore
			if ( self::CLINIC === $id ) {
				$out[] = array( 'id' => $id, 'name' => 'kz' === $lang ? 'Тіркеу орны' : 'Регистратура', 'role' => 'kz' === $lang ? 'Жазылу, ауыстыру, төлем' : 'Запись, перенос, оплата', 'photo' => '', 'last' => $last, 'unread' => $unread );
				continue;
			}
			$d = OCC_Settings::doctor( $id, $lang );
			if ( $d ) {
				$out[] = array( 'id' => $id, 'name' => $d['name'], 'role' => $d['role'], 'photo' => $d['photo'], 'last' => $last, 'unread' => $unread );
			}
		}
		return $out;
	}

	public static function poll() {
		$p = OCC_Auth::patient();
		return array( 'unread' => OCC_DB::unread_for_patient( $p['id'] ) );
	}

	public static function profile( WP_REST_Request $r ) {
		$p    = OCC_Auth::patient();
		$data = array();
		$name = trim( sanitize_text_field( (string) $r['name'] ) );
		if ( mb_strlen( $name ) >= 2 ) {
			$data['name'] = $name;
			wp_update_user( array( 'ID' => $p['user_id'], 'display_name' => $name ) );
		}
		if ( null !== $r['birth'] ) {
			$data['birth'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $r['birth'] ) ? $r['birth'] : null;
		}
		if ( in_array( $r['gender'], array( 'm', 'f', '' ), true ) ) {
			$data['gender'] = $r['gender'];
		}
		if ( in_array( $r['city'], OC_Data::CITIES, true ) ) {
			$data['city'] = $r['city'];
		}
		if ( in_array( $r['lang'], array( 'ru', 'kz' ), true ) ) {
			$data['lang'] = $r['lang'];
		}
		if ( null !== $r['sms_ok'] ) {
			$data['sms_ok'] = $r['sms_ok'] ? 1 : 0;
		}
		if ( $data ) {
			OCC_DB::update_patient( $p['id'], $data );
		}
		return array( 'patient' => OCC_DB::patient_public( OCC_DB::patient( $p['id'] ) ) );
	}

	public static function medcard( WP_REST_Request $r ) {
		$p    = OCC_Auth::patient();
		$data = self::clean_medcard( (array) $r->get_param( 'data' ) );
		OCC_DB::save_medcard( $p['id'], $data );
		return array( 'medcard' => $data );
	}

	/* ------------------------------------------------------------------ *
	 * QR для регистратуры: действует 10 минут, подписан секретом пациента
	 * ------------------------------------------------------------------ */

	public static function qr_sign( $p, $exp ) {
		return substr( hash_hmac( 'sha256', $p['id'] . '|' . $exp, $p['qr_secret'] . wp_salt( 'auth' ) ), 0, 16 );
	}

	public static function qr() {
		$p   = OCC_Auth::patient();
		$exp = time() + 10 * MINUTE_IN_SECONDS;
		return array( 'code' => 'OCC1-' . $p['id'] . '-' . $exp . '-' . self::qr_sign( $p, $exp ), 'exp' => $exp, 'ttl' => 600 );
	}

	/** @return array|null пациент по коду QR */
	public static function qr_check( $code ) {
		if ( ! preg_match( '/^OCC1-(\d+)-(\d+)-([a-f0-9]{16})$/', trim( (string) $code ), $m ) ) {
			return null;
		}
		if ( (int) $m[2] < time() ) {
			return null;
		}
		$p = OCC_DB::patient( (int) $m[1] );
		return ( $p && hash_equals( self::qr_sign( $p, (int) $m[2] ), $m[3] ) ) ? $p : null;
	}

	/* ------------------------------------------------------------------ *
	 * Запись и просьбы по записи
	 * ------------------------------------------------------------------ */

	public static function book( WP_REST_Request $r ) {
		$p    = OCC_Auth::patient();
		$lang = self::lang( $r );
		if ( get_transient( 'occ_book_' . $p['id'] ) ) {
			return new WP_Error( 'occ_wait', 'kz' === $lang ? 'Өтінім жіберілді, әкімші хабарласады' : 'Заявка уже отправлена — администратор скоро свяжется', array( 'status' => 429 ) );
		}
		$city    = in_array( $r['city'], OC_Data::CITIES, true ) ? $r['city'] : $p['city'];
		$service = mb_substr( sanitize_text_field( (string) $r['service'] ), 0, 190 );
		$doc     = OCC_Settings::doctor( sanitize_key( (string) $r['doctor'] ) );
		$when    = mb_substr( sanitize_text_field( (string) $r['when'] ), 0, 120 );
		$comment = mb_substr( sanitize_textarea_field( (string) $r['comment'] ), 0, 800 );
		$wish    = trim( implode( '. ', array_filter( array( $when ? 'Удобное время: ' . $when : '', $comment ) ) ) );

		$vid = OCC_DB::upsert_visit( array(
			'patient_id' => $p['id'],
			'doctor_id'  => $doc ? $doc['id'] : '',
			'city'       => $city,
			'service'    => $service ? $service : ( 'kz' === $lang ? 'Қабылдау' : 'Приём' ),
			'status'     => 'planned',
			'source'     => 'cab',
			'wish'       => $wish,
		) );
		$cityName = OC_Data::t( OCC_Settings::city_cfg( $city )['name'], 'ru' );
		$note     = "Заявка из личного кабинета [{$cityName}]\nПациент: {$p['name']}, " . OCC_DB::phone_fmt( $p['phone'] )
			. ( $service ? "\nУслуга: {$service}" : '' ) . ( $doc ? "\nВрач: {$doc['name']}" : '' ) . ( $wish ? "\n{$wish}" : '' );

		$amo = 0;
		if ( OCC_Amo::ready() && OCC_Settings::get()['amo']['push_new'] ) {
			$amo = OCC_Amo::create_lead( $p, 'Кабинет: ' . ( $service ? $service : 'запись' ) . ' — ' . $p['name'], $note, array( 'city' => $city ) );
			if ( ! is_wp_error( $amo ) && $amo ) {
				OCC_DB::set_visit( $vid, array( 'amo_lead' => $amo ) );
			}
		}
		// Регистратура видит заявку и в своём чате
		OCC_DB::add_message( $p['id'], self::CLINIC, 'p', '📅 ' . $note );
		set_transient( 'occ_book_' . $p['id'], 1, 2 * MINUTE_IN_SECONDS );
		return array( 'ok' => true, 'visits' => OCC_DB::visits( $p['id'] ) );
	}

	public static function visit_request( WP_REST_Request $r ) {
		$p = OCC_Auth::patient();
		$v = OCC_DB::visit( (int) $r['id'] );
		if ( ! $v || (int) $v['patient_id'] !== (int) $p['id'] ) {
			return new WP_Error( 'occ_404', 'Not found', array( 'status' => 404 ) );
		}
		$act     = 'cancel' === $r['action'] ? 'cancel' : 'reschedule';
		$comment = mb_substr( sanitize_textarea_field( (string) $r['comment'] ), 0, 500 );
		$when    = $v['starts'] ? wp_date( 'd.m.Y H:i', strtotime( $v['starts'] ) ) : '';
		$text    = ( 'cancel' === $act ? '❌ Прошу отменить запись' : '🔁 Прошу перенести запись' ) . ( $when ? ' на ' . $when : '' ) . ( $v['service'] ? ' (' . $v['service'] . ')' : '' ) . ( $comment ? '. ' . $comment : '' );
		OCC_DB::add_message( $p['id'], self::CLINIC, 'p', $text );
		OCC_DB::add_flag( $v, 'req_' . $act );
		if ( $v['amo_lead'] && OCC_Amo::ready() ) {
			OCC_Amo::api( 'POST', 'leads/' . (int) $v['amo_lead'] . '/notes', array( array( 'note_type' => 'common', 'params' => array( 'text' => 'Из личного кабинета: ' . $text ) ) ) );
		}
		return array( 'ok' => true );
	}

	/* ------------------------------------------------------------------ *
	 * Переписка
	 * ------------------------------------------------------------------ */

	private static function thread_allowed( $p, $doctor ) {
		if ( self::CLINIC === $doctor ) {
			return true;
		}
		foreach ( self::threads( $p ) as $t ) {
			if ( $t['id'] === $doctor ) {
				return true;
			}
		}
		return false;
	}

	public static function thread( WP_REST_Request $r ) {
		$p   = OCC_Auth::patient();
		$doc = sanitize_key( (string) $r['doctor'] );
		if ( ! self::thread_allowed( $p, $doc ) ) {
			return new WP_Error( 'occ_403', 'Нет доступа', array( 'status' => 403 ) );
		}
		OCC_DB::mark_read( $p['id'], $doc, 'p' );
		return array( 'messages' => OCC_DB::messages( $p['id'], $doc, (int) $r['after'] ) );
	}

	public static function send( WP_REST_Request $r ) {
		$p    = OCC_Auth::patient();
		$doc  = sanitize_key( (string) $r['doctor'] );
		$body = trim( mb_substr( sanitize_textarea_field( (string) $r['body'] ), 0, 2000 ) );
		if ( '' === $body ) {
			return new WP_Error( 'occ_bad', 'Пустое сообщение', array( 'status' => 400 ) );
		}
		if ( ! self::thread_allowed( $p, $doc ) ) {
			return new WP_Error( 'occ_403', 'Нет доступа', array( 'status' => 403 ) );
		}
		$n = (int) get_transient( 'occ_msg_rate_' . $p['id'] );
		if ( $n > 30 ) {
			return new WP_Error( 'occ_limit', 'Слишком много сообщений, подождите немного', array( 'status' => 429 ) );
		}
		set_transient( 'occ_msg_rate_' . $p['id'], $n + 1, 10 * MINUTE_IN_SECONDS );
		OCC_DB::add_message( $p['id'], $doc, 'p', $body );
		return array( 'messages' => OCC_DB::messages( $p['id'], $doc, (int) $r['after'] ) );
	}

	/* ------------------------------------------------------------------ *
	 * Отзыв о приёме / самочувствие после операции
	 * ------------------------------------------------------------------ */

	public static function feedback( WP_REST_Request $r ) {
		global $wpdb;
		$p    = OCC_Auth::patient();
		$kind = in_array( $r['kind'], array( 'wellbeing', 'amsler' ), true ) ? $r['kind'] : 'review';
		$v    = $r['visit'] ? OCC_DB::visit( (int) $r['visit'] ) : null;
		if ( $v && (int) $v['patient_id'] !== (int) $p['id'] ) {
			return new WP_Error( 'occ_403', 'Нет доступа', array( 'status' => 403 ) );
		}
		$in   = (array) $r->get_param( 'data' );
		$data = array();
		foreach ( array( 'comment', 'liked', 'improve' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$data[ $k ] = mb_substr( sanitize_textarea_field( (string) $in[ $k ] ), 0, 1500 );
			}
		}
		$alert  = 0;
		$rating = max( 0, min( 5, (int) $r['rating'] ) );
		if ( 'amsler' === $kind ) {
			// Самопроверка сеткой Амслера: по каждому глазу — искривление линий, пропавшие/размытые участки
			$bad = array();
			foreach ( array( 'od', 'os' ) as $eye ) {
				foreach ( array( 'wavy', 'missing' ) as $q ) {
					$data[ $eye . '_' . $q ] = ! empty( $in[ $eye . '_' . $q ] );
					if ( $data[ $eye . '_' . $q ] ) {
						$bad[] = ( 'od' === $eye ? 'OD' : 'OS' ) . ': ' . ( 'wavy' === $q ? 'искривление линий' : 'пятна/пропавшие участки' );
					}
				}
			}
			$alert = $bad ? 1 : 0;
		} elseif ( 'wellbeing' === $kind ) {
			$data['pain']    = max( 0, min( 10, (int) ( isset( $in['pain'] ) ? $in['pain'] : 0 ) ) );
			$data['vision']  = in_array( isset( $in['vision'] ) ? $in['vision'] : '', array( 'better', 'same', 'worse' ), true ) ? $in['vision'] : 'same';
			$data['redness'] = ! empty( $in['redness'] );
			$data['tearing'] = ! empty( $in['tearing'] );
			$data['flashes'] = ! empty( $in['flashes'] );
			$alert           = ( $data['pain'] >= 7 || 'worse' === $data['vision'] || $data['flashes'] ) ? 1 : 0;
		} else {
			if ( $rating < 1 ) {
				return new WP_Error( 'occ_bad', 'Поставьте оценку', array( 'status' => 400 ) );
			}
			$alert = $rating <= 3 ? 1 : 0; // недовольный пациент — сразу видно руководству
		}
		$wpdb->insert( OCC_DB::t( 'feedback' ), array(
			'patient_id' => $p['id'],
			'doctor_id'  => $v ? $v['doctor_id'] : ( 'amsler' === $kind ? self::last_doctor( $p['id'] ) : sanitize_key( (string) $r['doctor'] ) ),
			'visit_id'   => $v ? (int) $v['id'] : 0,
			'kind'       => $kind,
			'rating'     => $rating,
			'data'       => wp_json_encode( $data, JSON_UNESCAPED_UNICODE ),
			'alert'      => $alert,
			'created'    => OCC_DB::now(),
		) );
		if ( $alert ) {
			$doc = $v ? $v['doctor_id'] : self::last_doctor( $p['id'] );
			$txt = 'amsler' === $kind
				? '⚠️ Тест Амслера (самопроверка дома): ' . implode( '; ', $bad ) . ( ! empty( $data['comment'] ) ? '. «' . $data['comment'] . '»' : '' )
				: ( 'wellbeing' === $kind
				? '⚠️ Самочувствие после операции: боль ' . $data['pain'] . '/10, зрение ' . ( 'worse' === $data['vision'] ? 'хуже' : $data['vision'] ) . ( $data['flashes'] ? ', вспышки/пелена' : '' ) . ( ! empty( $data['comment'] ) ? '. «' . $data['comment'] . '»' : '' )
				: '⚠️ Оценка приёма ' . $rating . '/5' . ( ! empty( $data['comment'] ) ? ': «' . $data['comment'] . '»' : '' ) );
			OCC_DB::add_message( $p['id'], $doc ? $doc : self::CLINIC, 'p', $txt );
			if ( OCC_Amo::ready() ) {
				OCC_Amo::contact_note( $p, $txt );
			}
		}
		$city = in_array( $p['city'], OC_Data::CITIES, true ) ? $p['city'] : 'almaty';
		$link = OCC_Settings::get()['review_links'][ $city ];
		return array(
			'ok'       => true,
			'public'   => ( 'review' === $kind && $rating >= 5 && $link ) ? $link : '', // довольных просим оставить отзыв в 2ГИС/Google
			'feedback' => OCC_DB::feedback_of_patient( $p['id'] ),
		);
	}

	/* ------------------------------------------------------------------ *
	 * Личный ИИ
	 * ------------------------------------------------------------------ */

	public static function ai( WP_REST_Request $r ) {
		$p    = OCC_Auth::patient();
		$lang = self::lang( $r );
		if ( ! OCC_AI::available() ) {
			return new WP_Error( 'occ_ai', 'kz' === $lang ? 'ЖИ қазір қолжетімсіз' : 'ИИ сейчас недоступен', array( 'status' => 503 ) );
		}
		$n = (int) get_transient( 'occ_ai_rate_' . $p['id'] );
		if ( $n >= 40 ) {
			return new WP_Error( 'occ_limit', 'kz' === $lang ? 'Сәл күте тұрыңыз' : 'Слишком много вопросов подряд — подождите немного', array( 'status' => 429 ) );
		}
		set_transient( 'occ_ai_rate_' . $p['id'], $n + 1, 30 * MINUTE_IN_SECONDS );
		$msgs = array_slice( array_values( array_filter( (array) $r->get_param( 'messages' ), 'is_array' ) ), -14 );
		$msgs = array_map( function ( $m ) {
			return array(
				'role' => ( isset( $m['role'] ) && 'user' === $m['role'] ) ? 'user' : 'model',
				'text' => isset( $m['text'] ) ? sanitize_textarea_field( mb_substr( (string) $m['text'], 0, 1500 ) ) : '',
			);
		}, $msgs );
		$res = OCC_AI::ask( $p, $msgs, $lang );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'occ_ai', 'kz' === $lang ? 'Қазір жауап бере алмаймын. Тіркеу орнына жазыңыз.' : 'Сейчас не получается ответить. Напишите в регистратуру — вам ответят.', array( 'status' => 502 ) );
		}
		return $res;
	}

	/** Врач последнего визита — ему уходят тревожные результаты самопроверки. */
	private static function last_doctor( $pid ) {
		foreach ( OCC_DB::visits( $pid ) as $v ) {
			if ( $v['doctor_id'] && ! $v['upcoming'] ) {
				return $v['doctor_id'];
			}
		}
		return '';
	}

	/* ------------------------------------------------------------------ *
	 * Дневник капель
	 * ------------------------------------------------------------------ */

	public static function drops( WP_REST_Request $r ) {
		$p   = OCC_Auth::patient();
		$day = (string) $r['day'];
		$key = (string) $r['key'];
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) || ! preg_match( '/^r\d+-\d{1,2}$/', $key ) ) {
			return new WP_Error( 'occ_bad', 'Неверные данные', array( 'status' => 400 ) );
		}
		$today = current_time( 'Y-m-d' );
		if ( $day > $today || $day < gmdate( 'Y-m-d', strtotime( $today . ' -2 days' ) ) ) {
			return new WP_Error( 'occ_bad', 'Можно отметить только последние дни', array( 'status' => 400 ) );
		}
		return array( 'drops' => OCC_DB::drops_mark( $p, $day, $key, max( 0, min( 12, (int) $r['n'] ) ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Удаление аккаунта (требование App Store и Google Play)
	 * Удаляется вход в кабинет и то, что пациент вводил сам: анкета, дневник капель,
	 * переписка, отзывы. Медицинская документация клиники (осмотры, визиты) хранится
	 * клиникой по закону и в кабинете больше не видна.
	 * ------------------------------------------------------------------ */

	public static function delete_account( WP_REST_Request $r ) {
		global $wpdb;
		$p = OCC_Auth::patient();
		if ( 'DELETE' !== strtoupper( (string) $r['confirm'] ) ) {
			return new WP_Error( 'occ_bad', 'Нужно подтверждение', array( 'status' => 400 ) );
		}
		$pid = (int) $p['id'];
		$wpdb->delete( OCC_DB::t( 'medcard' ), array( 'patient_id' => $pid ) );
		$wpdb->delete( OCC_DB::t( 'messages' ), array( 'patient_id' => $pid ) );
		$wpdb->delete( OCC_DB::t( 'feedback' ), array( 'patient_id' => $pid ) );
		OCC_DB::update_patient( $pid, array( 'user_id' => 0, 'drops' => null, 'sms_ok' => 0, 'qr_secret' => wp_generate_password( 32, false ), 'last_seen' => null ) );
		OCC_DB::add_message( $pid, self::CLINIC, 'p', 'Пациент удалил личный кабинет (' . wp_date( 'd.m.Y H:i' ) . '). SMS‑рассылки отключены.' );
		if ( OCC_Amo::ready() ) {
			OCC_Amo::contact_note( $p, 'Пациент удалил личный кабинет. SMS‑рассылки отключены.' );
		}
		$uid = (int) $p['user_id'];
		wp_logout();
		if ( $uid && ! user_can( $uid, 'edit_posts' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $uid );
		}
		return array( 'ok' => true );
	}
}
