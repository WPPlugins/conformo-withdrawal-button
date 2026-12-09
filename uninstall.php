<?php
/**
 * Uninstall: data is kept unless the merchant chose to delete it (legal evidence),
 * and always kept when the full Conformo plugin is installed (shared data).
 *
 * @package Conformo_Withdrawal_Button
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'conformo_lite_db_version' );

$conformo_lite_opts = get_option( 'conformo_settings', array() );
if ( empty( $conformo_lite_opts['delete_data'] ) || file_exists( WP_PLUGIN_DIR . '/conformo/conformo.php' ) ) {
	return;
}

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}conformo_withdrawal" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
$conformo_lite_page = (int) get_option( 'conformo_withdrawal_page' );
if ( $conformo_lite_page ) {
	wp_delete_post( $conformo_lite_page, true );
}
delete_option( 'conformo_settings' );
delete_option( 'conformo_withdrawal_page' );
