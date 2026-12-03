<?php
/**
 * Личный ИИ «Оскар» в кабинете. Тот же мозг, что на сайте (плагин Oscar Clinic AI: ключи, модели,
 * база знаний клиники), плюс данные пациента: записи, осмотры, назначения, анкета, самочувствие.
 */
defined( 'ABSPATH' ) || exit;

class OCC_AI {

	public static function available() {
		$s = OCC_Settings::get();
		return ! empty( $s['ai'] ) && class_exists( 'OC_AI' ) && OC_AI::has_key();
	}

	/** Всё, что ИИ знает о пациенте (только его собственные данные). */
	public static function patient_block( $p ) {
		$out   = array();
		$out[] = '=== ПАЦИЕНТ (авторизован в личном кабинете, это его собственные данные) ===';
		$out[] = 'Имя: ' . $p['name'];
		if ( $p['birth'] ) {
			$out[] = 'Возраст: ' . date_diff( date_create( $p['birth'] ), date_create( 'today' ) )->y . ' лет (дата рождения ' . wp_date( 'd.m.Y', strtotime( $p['birth'] ) ) . ')';
		}
		$out[] = 'Филиал: ' . OC_Data::t( OCC_Settings::city_cfg( $p['city'] )['name'], 'ru' );
		$out[] = 'Пациент с ' . wp_date( 'd.m.Y', strtotime( $p['created'] ) );

		$names = array( 'planned' => 'запланирована', 'confirmed' => 'подтверждена', 'arrived' => 'пациент в клинике', 'done' => 'состоялась', 'canceled' => 'отменена', 'noshow' => 'не пришёл' );
		$visits = OCC_DB::visits( $p['id'], 20 );
		if ( $visits ) {
			$out[] = '';
			$out[] = '## Записи на приём';
			foreach ( $visits as $v ) {
				$out[] = '- ' . ( $v['starts'] ? wp_date( 'd.m.Y H:i', strtotime( $v['starts'] ) ) : 'дата уточняется' )
					. ( $v['upcoming'] ? ' (ПРЕДСТОИТ)' : '' )
					. ': ' . ( $v['service'] ? $v['service'] : 'приём' )
					. ( $v['doctor_name'] ? ', врач ' . $v['doctor_name'] : '' )
					. ( $v['city'] ? ', ' . OC_Data::t( OCC_Settings::city_cfg( $v['city'] )['name'], 'ru' ) : '' )
					. ', статус: ' . ( isset( $names[ $v['status'] ] ) ? $names[ $v['status'] ] : $v['status'] )
					. ( $v['surgery'] ? ', операция' : '' );
			}
		} else {
			$out[] = 'Записей на приём пока нет.';
		}

		$recs = OCC_DB::records( $p['id'], true );
		if ( $recs ) {
			$out[] = '';
			$out[] = '## Заключения и назначения врачей (из медкарты)';
			foreach ( array_slice( $recs, 0, 8 ) as $r ) {
				$d     = $r['data'];
				$line  = '- ' . wp_date( 'd.m.Y', strtotime( $r['created'] ) ) . ( $r['doctor_name'] ? ', ' . $r['doctor_name'] : '' ) . ':';
				$parts = array();
				if ( ! empty( $d['va_od'] ) || ! empty( $d['va_os'] ) ) {
					$parts[] = 'острота зрения OD ' . ( isset( $d['va_od'] ) ? $d['va_od'] : '—' ) . ', OS ' . ( isset( $d['va_os'] ) ? $d['va_os'] : '—' );
				}
				if ( ! empty( $d['iop_od'] ) || ! empty( $d['iop_os'] ) ) {
					$parts[] = 'ВГД OD ' . ( isset( $d['iop_od'] ) ? $d['iop_od'] : '—' ) . ', OS ' . ( isset( $d['iop_os'] ) ? $d['iop_os'] : '—' ) . ' мм рт. ст.';
				}
				foreach ( array( 'diagnosis' => 'диагноз', 'conclusion' => 'заключение', 'recommend' => 'рекомендации' ) as $k => $label ) {
					if ( ! empty( $d[ $k ] ) ) {
						$parts[] = $label . ': ' . str_replace( "\n", '; ', $d[ $k ] );
					}
				}
				if ( ! empty( $d['drops'] ) && is_array( $d['drops'] ) ) {
					$dr = array();
					foreach ( $d['drops'] as $x ) {
						$dr[] = $x['name'] . ( ! empty( $x['eye'] ) ? ' (' . $x['eye'] . ')' : '' ) . ( ! empty( $x['times'] ) ? ' ' . $x['times'] . ' р/день' : '' ) . ( ! empty( $x['days'] ) ? ' ' . $x['days'] . ' дн.' : '' ) . ( ! empty( $x['note'] ) ? ' — ' . $x['note'] : '' );
					}
					$parts[] = 'назначения: ' . implode( '; ', $dr );
				}
				if ( $r['control_date'] ) {
					$parts[] = 'контрольный осмотр: ' . wp_date( 'd.m.Y', strtotime( $r['control_date'] ) );
				}
				$out[] = $line . ' ' . implode( '. ', $parts );
			}
		}

		$mc = OCC_DB::medcard( $p['id'] );
		$mc = array_filter( $mc, function ( $v ) { return '' !== $v && null !== $v && array() !== $v && false !== $v; } );
		if ( $mc ) {
			$labels = OCC_Rest::medcard_labels();
			$out[]  = '';
			$out[]  = '## Анкета здоровья (заполнил пациент)';
			foreach ( $mc as $k => $v ) {
				$out[] = '- ' . ( isset( $labels[ $k ] ) ? $labels[ $k ] : $k ) . ': ' . ( true === $v ? 'да' : ( is_array( $v ) ? implode( ', ', $v ) : $v ) );
			}
		}

		$fb = array_slice( array_filter( OCC_DB::feedback_of_patient( $p['id'] ), function ( $f ) { return 'wellbeing' === $f['kind']; } ), 0, 3 );
		if ( $fb ) {
			$out[] = '';
			$out[] = '## Самочувствие после операции (ответы пациента)';
			foreach ( $fb as $f ) {
				$d     = $f['data'];
				$out[] = '- ' . wp_date( 'd.m.Y', strtotime( $f['created'] ) ) . ': боль ' . ( isset( $d['pain'] ) ? $d['pain'] : '?' ) . '/10, зрение — ' . ( isset( $d['vision'] ) ? $d['vision'] : '?' ) . ( ! empty( $d['comment'] ) ? ', «' . $d['comment'] . '»' : '' );
			}
		}
		$am = array_slice( array_filter( OCC_DB::feedback_of_patient( $p['id'] ), function ( $f ) { return 'amsler' === $f['kind']; } ), 0, 1 );
		if ( $am ) {
			$f      = reset( $am );
			$out[]  = '';
			$out[]  = '## Самопроверка сеткой Амслера (дома, не диагноз)';
			$out[]  = '- ' . wp_date( 'd.m.Y', strtotime( $f['created'] ) ) . ': ' . ( $f['alert'] ? 'пациент отметил искажения — врач уведомлён, нужен очный осмотр' : 'искажений не отмечено' );
		}
		$log = OCC_DB::drops_log( $p );
		if ( $log ) {
			$days  = array_slice( $log, -7, 7, true );
			$out[] = '';
			$out[] = '## Дневник капель (отметки пациента за последние дни)';
			foreach ( $days as $d => $marks ) {
				$out[] = '- ' . wp_date( 'd.m', strtotime( $d ) ) . ': отмечено закапываний — ' . array_sum( array_map( 'intval', (array) $marks ) );
			}
		}
		return implode( "\n", $out );
	}

	public static function rules( $p, $lang ) {
		return "\n\n=== РЕЖИМ ЛИЧНОГО КАБИНЕТА (важнее правил выше, если они противоречат) ===\n"
			. "- Ты общаешься с авторизованным пациентом в его личном кабинете. Обращайся по имени ({$p['name']}). Можно и нужно опираться на его записи, заключения, назначения и анкету ниже — это его данные, он имеет право их знать.\n"
			. "- Помогай понять заключения и назначения простыми словами, напоминай схему закапывания и даты (ближайшая запись, контрольный осмотр), подсказывай подготовку к предстоящему визиту или операции.\n"
			. "- Никогда не меняй, не отменяй и не оспаривай назначения врача, не ставь новых диагнозов. Если пациент сомневается в лечении или есть ухудшение — посоветуй написать своему врачу в кабинете (раздел «Врач») и добавь в САМЫЙ КОНЕЦ метку [[DOCTOR]].\n"
			. "- Если пациент хочет перенести или отменить запись — скажи, что передашь просьбу администратору, и добавь в конец метку [[RESCHEDULE]]. Если хочет новую запись — метку [[BOOK]] (заявка из кабинета уйдёт в клинику с его данными, телефон спрашивать не нужно).\n"
			. "- Признаки опасности после операции (сильная боль, резкое ухудшение зрения, вспышки/«занавеска», гной, травма) — срочно позвонить в клинику, а при угрозе — 103/112, и метка [[EMERGENCY]] только при прямой угрозе здоровью сейчас.\n"
			. "- Не называй внутренние статусы CRM и служебные поля. Если каких‑то данных нет в кабинете — так и скажи.\n\n"
			. self::patient_block( $p );
	}

	/** @return array|WP_Error {reply, book, doctor, reschedule, emergency} */
	public static function ask( $p, $messages, $lang ) {
		$city = in_array( $p['city'], OC_Data::CITIES, true ) ? $p['city'] : 'almaty';
		$body = OC_AI::chat_body( $messages, $city, $lang );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		$body['systemInstruction']['parts'][0]['text'] .= self::rules( $p, $lang );
		$res = OC_AI::request( $body, $city );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$text       = (string) $res['text'];
		$doctor     = false !== strpos( $text, '[[DOCTOR]]' ) || false !== strpos( $text, '[[MANAGER]]' );
		$reschedule = false !== strpos( $text, '[[RESCHEDULE]]' );
		$text       = str_replace( array( '[[DOCTOR]]', '[[RESCHEDULE]]' ), '', $text );
		$out        = OC_AI::finish( $text, $res['json'] );
		if ( is_wp_error( $out ) ) {
			return $out;
		}
		if ( ! empty( $out['abuse'] ) ) {
			$out['reply'] = 'kz' === $lang ? 'Бұл сұраққа жауап бере алмаймын. Клиника туралы сұрақтарға қуана көмектесемін.' : 'На этот вопрос я не могу ответить. С радостью помогу по вопросам клиники и вашего лечения.';
		}
		$out['doctor']     = $doctor && empty( $out['emergency'] );
		$out['reschedule'] = $reschedule && empty( $out['emergency'] );
		unset( $out['manager'], $out['abuse'] );
		return $out;
	}
}
