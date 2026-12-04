<?php
/**
 * Plugin Name:       ALASHLAW — SEO
 * Plugin URI:        https://alashlaw.com/
 * Description:       Базовая настройка для поисковиков (Google, Яндекс, Bing): заголовок и описание сайта, название сайта для выдачи, превью ссылок в соцсетях и мессенджерах, robots.txt и карта сайта sitemap.xml, коды подтверждения Google Search Console и Яндекс Вебмастера. Скрывает от гостей список пользователей WordPress. Работает вместе с плагином «ALASHLAW — Сайт».
 * Version:           4.3.4
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-seo
 */

defined( 'ABSPATH' ) || exit;

define( 'ALSEO_VERSION', '4.3.4' );
define( 'ALSEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALSEO_URL', plugin_dir_url( __FILE__ ) );

require_once ALSEO_DIR . 'includes/class-alseo.php';

register_activation_hook( __FILE__, array( 'ALSEO', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ALSEO', 'deactivate' ) );

ALSEO::init();

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( admin_url( 'options-general.php?page=alashlaw-seo' ) ) . '">Настройки</a>' );
	return $l;
} );
