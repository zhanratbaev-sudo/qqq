<?php
/**
 * Фильтр нецензурной лексики: русский, казахский, английский (и мат латиницей).
 * Нормализация: регистр, ё→е, латинские двойники → кириллица, растянутые буквы (бляяя → бля),
 * разделители внутри слова (х.у.й, п и з д а). Обычные слова не задеваются: есік, небо, хулиган, страхуй, вебинар.
 * Дополнительные слова администратор добавляет в Настройки → ALASHLAW — Қауым.
 */
defined( 'ABSPATH' ) || exit;

class ALC_Filter {

	/** Корни, с которых начинается слово (после возможной приставки). */
	private static $starts = array(
		// русский
		'хуй', 'хуе', 'хуё', 'хуя', 'хуи', 'хую', 'пизд', 'пезд', 'бляд', 'блят', 'бля', 'бляха-муха', 'мудак', 'мудил', 'мудозв', 'гандон', 'пидор', 'пидар', 'пидр', 'залуп', 'шлюх', 'говн', 'дерьм', 'ебл', 'ебан', 'ебат', 'ебуч', 'ебну', 'ебло', 'ёб', 'еба', 'ебу', 'ебн', 'уеб', 'сучк', 'сучар', 'манда', 'дрочи', 'дроч', 'выблядок', 'хер',
		// казахский
		'сікт', 'сігей', 'сігем', 'сігіп', 'сігу', 'сікем', 'сікке', 'амың', 'амыңд', 'амыңн', 'көтің', 'көтіңе', 'көтіңд', 'жезөкше', 'шешеңд', 'шешеңн', 'қотақ', 'қотағ', 'анаңды', 'анаңның',
		// английский и мат латиницей
		'fuck', 'fuk', 'fck', 'motherf', 'shit', 'bitch', 'cunt', 'asshole', 'arsehole', 'dickhead', 'whore', 'slut', 'bastard', 'nigger', 'nigga', 'blyat', 'blyad', 'pizd', 'pidor', 'pidar', 'nahui', 'nahuy', 'huy', 'hui', 'ebat', 'yebat', 'eblan', 'suka', 'sukа', 'mudak', 'zaebal', 'sikt', 'sigey',
	);
	/** Слова целиком (короткие, иначе задели бы обычные слова). */
	private static $whole = array( 'сік', 'ам', 'көт', 'сука', 'суки', 'суке', 'суку', 'сукой', 'сучье', 'хрен', 'хер', 'херня', 'херов', 'ass', 'dick', 'fag', 'faggot', 'wtf', 'stfu' );
	/** Русские приставки перед корнем (заебал, нахуй, отъебись, долбоёб). */
	private static $prefix = '(?:за|вы|на|у|по|от|отъ|съ|с|до|раз|рас|пере|при|под|подъ|об|объ|въ|в|недо|долбо|ни|о|про|при|из|изъ|наи)?';
	/** Не трогать (содержат похожие куски). */
	private static $allow = array( 'вебинар', 'веб', 'хулиган', 'хурма', 'худо', 'хуже', 'херсон', 'небо', 'себе', 'ребен', 'ребён', 'страху', 'есік', 'хербал', 'хербер', 'ассамблея', 'assess', 'class', 'pass', 'mass', 'bass', 'dickens', 'shitake', 'scunthorpe', 'cocktail', 'suka-', 'анализ', 'команд', 'хорошо', 'сугубо', 'мандарин', 'мандат', 'команда', 'ебро', 'херувим', 'мандал', 'хербари' );

	private static function norm( $s ) {
		$s = mb_strtolower( (string) $s );
		$s = str_replace( array( 'ё', "\u{200B}", "\u{200C}", "\u{200D}", "\u{00AD}" ), array( 'е', '', '', '', '' ), $s );
		return $s;
	}
	/** Латинские двойники → кириллица (для слов, где есть кириллица). */
	private static function cyr( $w ) {
		if ( ! preg_match( '/[а-яәіңғүұқөһ]/u', $w ) ) {
			return $w;
		}
		return strtr( $w, array( 'a' => 'а', 'e' => 'е', 'o' => 'о', 'p' => 'р', 'c' => 'с', 'x' => 'х', 'y' => 'у', 'k' => 'к', 'm' => 'м', 't' => 'т', 'h' => 'н', 'b' => 'в', '3' => 'з', '0' => 'о', '6' => 'б', '@' => 'а' ) );
	}
	private static function squeeze( $w ) {
		return preg_replace( '/(.)\1{2,}/u', '$1', $w ); // бляяяя → бля, fuuuck → fuck
	}
	private static function allowed( $w ) {
		foreach ( self::$allow as $a ) {
			if ( 0 === mb_strpos( $w, $a ) ) {
				return true;
			}
		}
		return false;
	}
	private static function word_bad( $w, $extra ) {
		if ( '' === $w || self::allowed( $w ) ) {
			return false;
		}
		if ( in_array( $w, self::$whole, true ) || in_array( $w, $extra, true ) ) {
			return true;
		}
		foreach ( array_merge( self::$starts, $extra ) as $st ) {
			$st = self::norm( $st );
			if ( '' === $st ) {
				continue;
			}
			if ( 0 === mb_strpos( $w, $st ) ) {
				return true;
			}
		}
		/* русский корень после приставки: заебал, нахуй, похуй, отъебись, долбоеб */
		if ( preg_match( '/^' . self::$prefix . '(?:ху[йеяию]|е[бп](?:[алнуиыко]|$)|пизд|бляд)/u', $w ) && ! self::allowed( $w ) ) {
			return true;
		}
		if ( preg_match( '/(?:долбо|дол6о)е[бп]|ебанут|охуе|охуи|пизд/u', $w ) ) {
			return true;
		}
		return false;
	}

	/**
	 * @return string[] найденные запрещённые слова (пусто — текст чистый)
	 */
	public static function check( $text ) {
		$s     = get_option( 'alashlaw_community', array() );
		$extra = array_values( array_filter( array_map( array( __CLASS__, 'norm' ), preg_split( '/[\s,;]+/u', isset( $s['words'] ) ? (string) $s['words'] : '' ) ) ) );
		$t     = self::norm( $text );
		$bad   = array();
		foreach ( preg_split( '/[^\p{L}\p{N}@*$-]+/u', $t, -1, PREG_SPLIT_NO_EMPTY ) as $raw ) {
			$w = self::squeeze( self::cyr( str_replace( array( '*', '$', '-' ), array( '', 's', '' ), $raw ) ) );
			if ( self::word_bad( $w, $extra ) ) {
				$bad[] = $raw;
			}
		}
		/* слова, разбитые точками или пробелами: «х.у.й», «п и з д а» */
		$joined = preg_replace( '/(?<=\b\p{L})[\s._*-]+(?=\p{L}\b)/u', '', $t );
		if ( $joined !== $t ) {
			foreach ( preg_split( '/[^\p{L}\p{N}]+/u', $joined, -1, PREG_SPLIT_NO_EMPTY ) as $raw ) {
				$w = self::squeeze( self::cyr( $raw ) );
				if ( mb_strlen( $w ) >= 3 && self::word_bad( $w, $extra ) && ! in_array( $raw, $bad, true ) ) {
					$bad[] = $raw;
				}
			}
		}
		return array_values( array_unique( $bad ) );
	}
}
