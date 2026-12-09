<?php
/**
 * GDPR: personal data exporter / eraser and privacy policy text.
 *
 * @package Conformo_Withdrawal_Button
 */

defined( 'ABSPATH' ) || exit;

class Conformo_Lite_Privacy {

	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
	}

	public static function register_exporter( $exporters ) {
		$exporters['conformo'] = array(
			'exporter_friendly_name' => __( 'Withdrawal requests (Conformo)', 'conformo-withdrawal-button' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['conformo'] = array(
			'eraser_friendly_name' => __( 'Withdrawal requests (Conformo)', 'conformo-withdrawal-button' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	protected static function rows( $email ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}conformo_withdrawal WHERE email = %s ORDER BY id", $email ), ARRAY_A );
	}

	public static function export( $email ) {
		$items = array();
		foreach ( self::rows( $email ) as $r ) {
			$items[] = array(
				'group_id'    => 'conformo-withdrawals',
				'group_label' => __( 'Withdrawal requests', 'conformo-withdrawal-button' ),
				'item_id'     => 'conformo-withdrawal-' . $r['id'],
				'data'        => array(
					array( 'name' => __( 'Date', 'conformo-withdrawal-button' ), 'value' => $r['date_add'] . ' UTC' ),
					array( 'name' => __( 'Order', 'conformo-withdrawal-button' ), 'value' => $r['order_number'] ),
					array( 'name' => __( 'Name', 'conformo-withdrawal-button' ), 'value' => $r['firstname'] . ' ' . $r['lastname'] ),
					array( 'name' => __( 'Email', 'conformo-withdrawal-button' ), 'value' => $r['email'] ),
					array( 'name' => __( 'Products concerned', 'conformo-withdrawal-button' ), 'value' => (string) $r['products'] ),
					array( 'name' => __( 'Message', 'conformo-withdrawal-button' ), 'value' => (string) $r['message'] ),
					array( 'name' => __( 'IP address', 'conformo-withdrawal-button' ), 'value' => $r['ip'] ),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => true,
		);
	}

	/** Requests are legal evidence: free text and IP are removed, the request itself is kept. */
	public static function erase( $email ) {
		global $wpdb;
		$n = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}conformo_withdrawal SET message = '', ip = '' WHERE email = %s", $email ) );
		return array(
			'items_removed'  => $n > 0,
			'items_retained' => $n > 0,
			'messages'       => $n > 0 ? array( __( 'Withdrawal requests are kept as legal evidence of the exercise of the right of withdrawal; the message and IP address were deleted.', 'conformo-withdrawal-button' ) ) : array(),
			'done'           => true,
		);
	}

	public static function policy_text() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'Conformo',
				'<p>' . esc_html__( 'When you send a withdrawal request, we collect your name, email address, order number, the products concerned, your optional message and your IP address (anti-abuse protection). This data is used only to process your request and is kept as proof for the legal limitation period.', 'conformo-withdrawal-button' ) . '</p>'
			);
		}
	}
}
