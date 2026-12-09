<?php
/**
 * Back office: settings page and register of withdrawal requests.
 *
 * @package Conformo_Withdrawal_Button
 */

defined( 'ABSPATH' ) || exit;

class Conformo_Lite_Admin {

	/** @var array */
	protected static $notices = array();

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
	}

	public static function menu() {
		global $wpdb;
		add_submenu_page( 'woocommerce', 'Conformo', 'Conformo', 'manage_woocommerce', 'conformo', array( __CLASS__, 'settings_page' ) );
		$new   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}conformo_withdrawal WHERE status = 'new'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$badge = $new ? ' <span class="awaiting-mod">' . $new . '</span>' : '';
		add_submenu_page( 'woocommerce', __( 'Withdrawals', 'conformo-withdrawal-button' ), __( 'Withdrawals', 'conformo-withdrawal-button' ) . $badge, 'manage_woocommerce', 'conformo-withdrawals', array( __CLASS__, 'withdrawals_page' ) );
	}

	protected static function notice( $msg, $type = 'success' ) {
		self::$notices[] = array( $msg, $type );
	}

	protected static function print_notices() {
		foreach ( self::$notices as $n ) {
			echo '<div class="notice notice-' . esc_attr( $n[1] ) . ' is-dismissible"><p>' . esc_html( $n[0] ) . '</p></div>';
		}
	}

	/* ---------------------------------------------------------------
	 * POST handling
	 * ------------------------------------------------------------- */

	public static function handle_post() {
		if ( empty( $_POST['conformo_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		check_admin_referer( 'conformo_admin' );
		$action = sanitize_key( wp_unslash( $_POST['conformo_action'] ) );

		if ( 'settings' === $action ) {
			self::save_settings();
		} elseif ( 'wd_status' === $action ) {
			global $wpdb;
			$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
			$status = isset( $_POST['status'] ) && 'processed' === $_POST['status'] ? 'processed' : 'new';
			$wpdb->update( $wpdb->prefix . 'conformo_withdrawal', array( 'status' => $status ), array( 'id' => $id ), array( '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::notice( __( 'Request updated.', 'conformo-withdrawal-button' ) );
		}
	}

	protected static function save_settings() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in handle_post().
		$opts  = get_option( 'conformo_settings', array() );
		$email = isset( $_POST['wd_email'] ) ? sanitize_email( wp_unslash( $_POST['wd_email'] ) ) : '';
		$days  = isset( $_POST['wd_days'] ) ? absint( $_POST['wd_days'] ) : 14;
		$error = false;
		if ( '' !== $email && ! is_email( $email ) ) {
			self::notice( __( 'The notification email address is not valid.', 'conformo-withdrawal-button' ), 'error' );
			$error = true;
		}
		if ( $days < 14 ) {
			self::notice( __( 'The withdrawal period cannot be shorter than 14 days.', 'conformo-withdrawal-button' ), 'error' );
			$error = true;
		}
		if ( $error ) {
			return;
		}
		foreach ( array( 'wd_enabled', 'wd_footer', 'delete_data' ) as $k ) {
			$opts[ $k ] = empty( $_POST[ $k ] ) ? 0 : 1;
		}
		$opts['wd_email'] = $email;
		$opts['wd_days']  = $days;
		update_option( 'conformo_settings', $opts );
		self::notice( __( 'Settings saved.', 'conformo-withdrawal-button' ) );
		// phpcs:enable
	}

	/* ---------------------------------------------------------------
	 * Settings page
	 * ------------------------------------------------------------- */

	protected static function checkbox( $name, $label, $help = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (int) conformo_lite_opt( $name ), 1, false ) . '> ' . esc_html__( 'Enabled', 'conformo-withdrawal-button' ) . '</label>';
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	protected static function text( $name, $label, $type = 'text', $help = '' ) {
		echo '<tr><th scope="row"><label for="c-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td><input class="regular-text" type="' . esc_attr( $type ) . '" id="c-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) conformo_lite_opt( $name ) ) . '">';
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function settings_page() {
		echo '<div class="wrap"><h1>Conformo – ' . esc_html__( 'EU withdrawal button', 'conformo-withdrawal-button' ) . '</h1>';
		self::print_notices();

		$page = (int) get_option( 'conformo_withdrawal_page' );
		echo '<form method="post">';
		wp_nonce_field( 'conformo_admin' );
		echo '<input type="hidden" name="conformo_action" value="settings"><table class="form-table">';
		self::checkbox( 'wd_enabled', __( 'Withdrawal function', 'conformo-withdrawal-button' ) );
		self::checkbox( 'wd_footer', __( 'Link in the footer', 'conformo-withdrawal-button' ), __( '"Withdraw from the contract here" on every page. The link is also shown in My account and on each order.', 'conformo-withdrawal-button' ) );
		self::text( 'wd_email', __( 'Notification email', 'conformo-withdrawal-button' ), 'email' );
		self::text( 'wd_days', __( 'Withdrawal period (days)', 'conformo-withdrawal-button' ), 'number', __( 'Minimum 14 days.', 'conformo-withdrawal-button' ) );
		if ( $page ) {
			echo '<tr><th scope="row">' . esc_html__( 'Withdrawal page', 'conformo-withdrawal-button' ) . '</th><td><a href="' . esc_url( get_permalink( $page ) ) . '" target="_blank">' . esc_html( get_permalink( $page ) ) . '</a> <p class="description">' . esc_html__( 'Shortcode: [conformo_withdrawal]', 'conformo-withdrawal-button' ) . '</p></td></tr>';
		}
		self::checkbox( 'delete_data', __( 'Delete all data when the plugin is deleted', 'conformo-withdrawal-button' ), __( 'Off by default: withdrawal requests are legal evidence.', 'conformo-withdrawal-button' ) );
		echo '</table>';
		submit_button();
		echo '</form>';

		self::upgrade_card();
		echo '<p class="description">' . esc_html__( 'This plugin helps merchants comply with EU law; it does not constitute legal advice.', 'conformo-withdrawal-button' ) . '</p></div>';
	}

	protected static function upgrade_card() {
		echo '<div class="card" style="max-width:720px"><h2>' . esc_html__( 'Other EU obligations for your shop', 'conformo-withdrawal-button' ) . '</h2>';
		echo '<p>' . esc_html__( 'The full Conformo plugin adds, in the same settings page:', 'conformo-withdrawal-button' ) . '</p><ul style="list-style:disc;margin-left:1.5em">';
		echo '<li>' . esc_html__( 'Product safety information (GPSR, Regulation (EU) 2023/988) on every product page', 'conformo-withdrawal-button' ) . '</li>';
		echo '<li>' . esc_html__( '30-day lowest price next to discounted prices (Omnibus Directive)', 'conformo-withdrawal-button' ) . '</li>';
		echo '<li>' . esc_html__( 'Accessibility checks and statement (European Accessibility Act)', 'conformo-withdrawal-button' ) . '</li></ul>';
		echo '<p>' . esc_html__( 'Your withdrawal requests and settings are kept when you switch.', 'conformo-withdrawal-button' ) . '</p>';
		echo '<p><a class="button button-primary" href="https://conformiteue.com/?utm_source=wporg&utm_medium=plugin&utm_campaign=lite#tarif" target="_blank" rel="noopener">' . esc_html__( 'See the full version', 'conformo-withdrawal-button' ) . '</a></p></div>';
	}

	/* ---------------------------------------------------------------
	 * Withdrawal requests
	 * ------------------------------------------------------------- */

	public static function withdrawals_page() {
		global $wpdb;
		$t = $wpdb->prefix . 'conformo_withdrawal';
		echo '<div class="wrap"><h1>' . esc_html__( 'Withdrawal requests', 'conformo-withdrawal-button' ) . '</h1>';
		self::print_notices();

		$view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $view ) {
			$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $view ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			if ( $r ) {
				self::detail( $r );
				echo '</div>';
				return;
			}
		}

		$per   = 30;
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t ORDER BY id DESC LIMIT %d OFFSET %d", $per, ( $paged - 1 ) * $per ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery

		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No withdrawal request yet.', 'conformo-withdrawal-button' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>#</th><th>' . esc_html__( 'Date', 'conformo-withdrawal-button' ) . '</th><th>' . esc_html__( 'Customer', 'conformo-withdrawal-button' ) . '</th><th>' . esc_html__( 'Order', 'conformo-withdrawal-button' ) . '</th><th>' . esc_html__( 'Verified', 'conformo-withdrawal-button' ) . '</th><th>' . esc_html__( 'Status', 'conformo-withdrawal-button' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$url = admin_url( 'admin.php?page=conformo-withdrawals&view=' . (int) $r['id'] );
			echo '<tr><td><a href="' . esc_url( $url ) . '">' . (int) $r['id'] . '</a></td><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $r['date_add'] . ' UTC' ) ) ) . '</td><td><a href="' . esc_url( $url ) . '">' . esc_html( $r['firstname'] . ' ' . $r['lastname'] ) . '</a><br><small>' . esc_html( $r['email'] ) . '</small></td><td>' . self::order_link( $r ) . '</td><td>' . ( $r['verified'] ? '✅' : '⚠️' ) . '</td><td>' . esc_html( 'processed' === $r['status'] ? __( 'Processed', 'conformo-withdrawal-button' ) : __( 'New', 'conformo-withdrawal-button' ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- order_link() escapes.
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<p>' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) ) . '</p>';
		}
		echo '</div>';
	}

	protected static function order_link( array $r ) {
		$order = $r['order_id'] ? wc_get_order( (int) $r['order_id'] ) : null;
		if ( $order ) {
			return '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>';
		}
		return esc_html( $r['order_number'] );
	}

	protected static function detail( array $r ) {
		$rows = array(
			__( 'Date and time', 'conformo-withdrawal-button' )      => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $r['date_add'] . ' UTC' ) ),
			__( 'Name', 'conformo-withdrawal-button' )               => $r['firstname'] . ' ' . $r['lastname'],
			__( 'Email', 'conformo-withdrawal-button' )              => $r['email'],
			__( 'Order verified', 'conformo-withdrawal-button' )     => $r['verified'] ? __( 'Yes', 'conformo-withdrawal-button' ) : __( 'No – check the order manually', 'conformo-withdrawal-button' ),
			__( 'Products concerned', 'conformo-withdrawal-button' ) => '' !== (string) $r['products'] ? $r['products'] : __( 'The whole order', 'conformo-withdrawal-button' ),
			__( 'Delivery date', 'conformo-withdrawal-button' )      => $r['received_date'] ? date_i18n( get_option( 'date_format' ), strtotime( $r['received_date'] ) ) : '-',
			__( 'Message', 'conformo-withdrawal-button' )            => '' !== (string) $r['message'] ? $r['message'] : '-',
			__( 'IP address', 'conformo-withdrawal-button' )         => $r['ip'],
		);
		/* translators: %d: request number */
		echo '<h2>' . esc_html( sprintf( __( 'Request #%d', 'conformo-withdrawal-button' ), $r['id'] ) ) . '</h2><table class="widefat striped" style="max-width:800px">';
		echo '<tr><th style="width:35%">' . esc_html__( 'Order', 'conformo-withdrawal-button' ) . '</th><td>' . self::order_link( $r ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( $rows as $label => $value ) {
			echo '<tr><th>' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( (string) $value ) ) . '</td></tr>';
		}
		echo '</table><form method="post" style="margin-top:1em">';
		wp_nonce_field( 'conformo_admin' );
		$next = 'processed' === $r['status'] ? 'new' : 'processed';
		echo '<input type="hidden" name="conformo_action" value="wd_status"><input type="hidden" name="id" value="' . (int) $r['id'] . '"><input type="hidden" name="status" value="' . esc_attr( $next ) . '">';
		submit_button( 'processed' === $next ? __( 'Mark as processed', 'conformo-withdrawal-button' ) : __( 'Mark as new', 'conformo-withdrawal-button' ), 'primary', 'submit', false );
		echo ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=conformo-withdrawals' ) ) . '">' . esc_html__( 'Back to the list', 'conformo-withdrawal-button' ) . '</a></form>';
	}
}
