<?php
/**
 * Installation: requests table, default settings, withdrawal page.
 *
 * Table and option names are shared with the full Conformo plugin so that
 * upgrading keeps all requests and settings.
 *
 * @package Conformo_Withdrawal_Button
 */

defined( 'ABSPATH' ) || exit;

class Conformo_Lite_Install {

	const DB_VERSION = '1';

	public static function activate() {
		self::create_table();
		self::default_settings();
		self::create_withdrawal_page();
		update_option( 'conformo_lite_db_version', self::DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'conformo_lite_db_version' ) !== self::DB_VERSION ) {
			self::activate();
		}
	}

	public static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$wpdb->prefix}conformo_withdrawal (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				order_number varchar(64) NOT NULL DEFAULT '',
				customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
				verified tinyint(1) NOT NULL DEFAULT 0,
				status varchar(20) NOT NULL DEFAULT 'new',
				firstname varchar(100) NOT NULL DEFAULT '',
				lastname varchar(100) NOT NULL DEFAULT '',
				email varchar(190) NOT NULL DEFAULT '',
				products text NULL,
				received_date date NULL,
				message text NULL,
				ip varchar(45) NOT NULL DEFAULT '',
				date_add datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY email (email),
				KEY order_id (order_id),
				KEY date_add (date_add)
			) $charset;"
		);
	}

	public static function default_settings() {
		$current  = get_option( 'conformo_settings', array() );
		$defaults = array(
			'wd_enabled'  => 1,
			'wd_email'    => get_option( 'admin_email' ),
			'wd_footer'   => 1,
			'wd_days'     => 14,
			'delete_data' => 0,
		);
		update_option( 'conformo_settings', array_merge( $defaults, is_array( $current ) ? $current : array() ) );
	}

	public static function create_withdrawal_page() {
		$page_id = (int) get_option( 'conformo_withdrawal_page' );
		if ( $page_id && get_post_status( $page_id ) ) {
			return;
		}
		$fr      = 0 === strpos( get_locale(), 'fr' );
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $fr ? 'Rétractation' : 'Withdrawal',
				'post_name'    => $fr ? 'retractation' : 'withdrawal',
				'post_content' => '<!-- wp:shortcode -->[conformo_withdrawal]<!-- /wp:shortcode -->',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'conformo_withdrawal_page', (int) $page_id );
		}
	}
}
