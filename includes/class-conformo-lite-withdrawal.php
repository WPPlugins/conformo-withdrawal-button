<?php
/**
 * Withdrawal button (Directive (EU) 2023/2673, art. 11a of Directive 2011/83/EU).
 *
 * @package Conformo_Withdrawal_Button
 */

defined( 'ABSPATH' ) || exit;

class Conformo_Lite_Withdrawal {

	/** @var string form | confirm | done */
	protected static $step = 'form';
	/** @var array */
	protected static $data = array();
	/** @var array */
	protected static $errors = array();
	/** @var array */
	protected static $done = array();

	public static function init() {
		add_shortcode( 'conformo_withdrawal', array( __CLASS__, 'shortcode' ) );
		if ( ! conformo_lite_opt( 'wd_enabled', 1 ) ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'process' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer_link' ) );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'order_action' ), 10, 2 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'order_detail_link' ) );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'dashboard_link' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function page_url( $order_id = 0 ) {
		$page_id = (int) get_option( 'conformo_withdrawal_page' );
		$url     = $page_id ? get_permalink( $page_id ) : home_url( '/' );
		return $order_id ? add_query_arg( 'order_id', (int) $order_id, $url ) : $url;
	}

	public static function assets() {
		wp_enqueue_style( 'conformo-front', CONFORMO_LITE_URL . 'assets/css/front.css', array(), CONFORMO_LITE_VERSION );
	}

	/* ---------------------------------------------------------------
	 * Links
	 * ------------------------------------------------------------- */

	public static function footer_link() {
		if ( ! conformo_lite_opt( 'wd_footer', 1 ) ) {
			return;
		}
		echo '<p class="conformo-footer-link"><a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Withdraw from the contract here', 'conformo-withdrawal-button' ) . '</a></p>';
	}

	public static function order_action( $actions, $order ) {
		if ( $order instanceof WC_Order && self::is_order_eligible( $order ) ) {
			$actions['conformo_withdraw'] = array(
				'url'  => self::page_url( $order->get_id() ),
				'name' => __( 'Withdraw', 'conformo-withdrawal-button' ),
			);
		}
		return $actions;
	}

	public static function order_detail_link( $order ) {
		if ( ! $order instanceof WC_Order || ! is_account_page() || ! self::is_order_eligible( $order ) ) {
			return;
		}
		echo '<p class="conformo-order-link"><a class="button" href="' . esc_url( self::page_url( $order->get_id() ) ) . '">' . esc_html__( 'Withdraw from the contract here', 'conformo-withdrawal-button' ) . '</a></p>';
	}

	public static function dashboard_link() {
		echo '<p class="conformo-account-link"><a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Withdraw from the contract here', 'conformo-withdrawal-button' ) . '</a></p>';
	}

	protected static function is_order_eligible( WC_Order $order ) {
		if ( in_array( $order->get_status(), array( 'cancelled', 'failed', 'pending', 'refunded', 'checkout-draft' ), true ) ) {
			return false;
		}
		$created = $order->get_date_created();
		// Delivery can take time: keep orders placed within the period + 60 days.
		$limit = time() - ( (int) conformo_lite_opt( 'wd_days', 14 ) + 60 ) * DAY_IN_SECONDS;
		return $created && $created->getTimestamp() >= $limit;
	}

	protected static function eligible_orders() {
		if ( ! is_user_logged_in() ) {
			return array();
		}
		$orders = wc_get_orders(
			array(
				'customer_id' => get_current_user_id(),
				'limit'       => 50,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		$out = array();
		foreach ( $orders as $order ) {
			if ( $order instanceof WC_Order && self::is_order_eligible( $order ) ) {
				$out[ $order->get_id() ] = sprintf(
					/* translators: 1: order number, 2: date, 3: total */
					__( 'Order #%1$s – %2$s – %3$s', 'conformo-withdrawal-button' ),
					$order->get_order_number(),
					wc_format_datetime( $order->get_date_created() ),
					wp_strip_all_tags( $order->get_formatted_order_total() )
				);
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------
	 * Form processing (two steps, then confirmation)
	 * ------------------------------------------------------------- */

	public static function process() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['conformo_wd'] ) ) {
			// Prefill from "My account > Orders".
			if ( isset( $_GET['order_id'] ) && is_user_logged_in() ) {
				$order = wc_get_order( absint( $_GET['order_id'] ) );
				if ( $order && (int) $order->get_customer_id() === get_current_user_id() ) {
					self::$data['order_id'] = $order->get_id();
				}
			}
			return;
		}

		if ( isset( $_POST['conformo_back'] ) ) {
			self::$data = self::read_form( false );
			return;
		}

		// Nonce check for every visitor (logged in or guest). If a page cache served an expired
		// token, the form is shown again with the entered data and a fresh token (POST responses
		// are not cached), so the customer only has to submit once more.
		$nonce = isset( $_POST['_conformo_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_conformo_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'conformo_withdrawal' ) ) {
			self::$data     = self::read_form( false );
			self::$errors[] = __( 'Your session has expired. Please check your details and submit the form again.', 'conformo-withdrawal-button' );
			return;
		}
		// Honeypot: bots fill it, humans do not.
		if ( ! empty( $_POST['conformo_website'] ) ) {
			self::$errors[] = __( 'An error occurred. Please try again or contact us by email.', 'conformo-withdrawal-button' );
			return;
		}

		$data       = self::read_form( true );
		self::$data = $data;
		if ( self::$errors ) {
			return;
		}

		if ( isset( $_POST['conformo_confirm'] ) ) {
			if ( self::is_rate_limited( $data['email'] ) ) {
				self::$errors[] = __( 'Too many requests. Please try again in an hour or contact us by email.', 'conformo-withdrawal-button' );
				return;
			}
			self::save( $data );
		} else {
			self::$step = 'confirm';
		}
	}

	protected static function field( $name, $max = 200 ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in process().
		$v = isset( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : '';
		return mb_substr( trim( $v ), 0, $max );
	}

	protected static function read_form( $validate ) {
		$data = array(
			'firstname'     => self::field( 'firstname', 100 ),
			'lastname'      => self::field( 'lastname', 100 ),
			'email'         => sanitize_email( self::field( 'email', 190 ) ),
			'order_id'      => absint( self::field( 'order_id', 20 ) ),
			'order_number'  => strtoupper( ltrim( self::field( 'order_number', 64 ), '#' ) ),
			'products'      => self::field( 'products', 2000 ),
			'received_date' => self::field( 'received_date', 10 ),
			'message'       => self::field( 'message', 2000 ),
			'verified'      => 0,
		);

		$user = wp_get_current_user();
		if ( $user && $user->ID ) {
			$data['email'] = $user->user_email;
			if ( '' === $data['firstname'] ) {
				$data['firstname'] = $user->first_name;
			}
			if ( '' === $data['lastname'] ) {
				$data['lastname'] = $user->last_name;
			}
		}

		if ( ! $validate ) {
			return $data;
		}

		if ( '' === $data['firstname'] ) {
			self::$errors[] = __( 'Please enter your first name.', 'conformo-withdrawal-button' );
		}
		if ( '' === $data['lastname'] ) {
			self::$errors[] = __( 'Please enter your last name.', 'conformo-withdrawal-button' );
		}
		if ( ! is_email( $data['email'] ) ) {
			self::$errors[] = __( 'Please enter a valid email address.', 'conformo-withdrawal-button' );
		}
		if ( '' !== $data['received_date'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data['received_date'] ) ) {
			self::$errors[] = __( 'The delivery date is not valid.', 'conformo-withdrawal-button' );
		}

		// Identify the contract: an order of the logged-in customer, or order number + billing email.
		$found = null;
		if ( $user && $user->ID && $data['order_id'] ) {
			$order = wc_get_order( $data['order_id'] );
			if ( $order && (int) $order->get_customer_id() === (int) $user->ID ) {
				$found = $order;
			}
		}
		if ( ! $found && '' !== $data['order_number'] ) {
			$found = self::find_order( $data['order_number'], $data['email'] );
		}
		if ( $found ) {
			$data['order_id']     = $found->get_id();
			$data['order_number'] = (string) $found->get_order_number();
			$data['verified']     = 1;
		} else {
			$data['order_id'] = 0;
		}

		if ( ! $data['order_id'] && '' === $data['order_number'] ) {
			self::$errors[] = __( 'Please select your order or enter its number.', 'conformo-withdrawal-button' );
		}

		return $data;
	}

	/** Order number + billing email must match. */
	protected static function find_order( $number, $email ) {
		if ( ! is_email( $email ) ) {
			return null;
		}
		$email   = strtolower( $email );
		$matches = function ( $order ) use ( $number, $email ) {
			return $order instanceof WC_Order
				&& strtoupper( (string) $order->get_order_number() ) === $number
				&& strtolower( (string) $order->get_billing_email() ) === $email;
		};
		// Default numbering: the order number is the order ID.
		if ( ctype_digit( $number ) ) {
			$order = wc_get_order( absint( $number ) );
			if ( $matches( $order ) ) {
				return $order;
			}
		}
		// Custom numbering plugins: look through this customer's orders ("customer" accepts a billing email).
		$orders = wc_get_orders(
			array(
				'customer' => $email,
				'limit'    => 100,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		);
		foreach ( $orders as $order ) {
			if ( $matches( $order ) ) {
				return $order;
			}
		}
		return null;
	}

	/** At most 5 requests per hour per IP address and per email address. */
	protected static function is_rate_limited( $email ) {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS );
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}conformo_withdrawal WHERE date_add > %s AND (ip = %s OR email = %s)",
				$since,
				self::ip(),
				$email
			)
		);
		return $count >= 5;
	}

	protected static function ip() {
		$ip = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		return substr( (string) $ip, 0, 45 );
	}

	protected static function save( array $data ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$ok  = $wpdb->insert(
			$wpdb->prefix . 'conformo_withdrawal',
			array(
				'order_id'      => (int) $data['order_id'],
				'order_number'  => $data['order_number'],
				'customer_id'   => get_current_user_id(),
				'verified'      => (int) $data['verified'],
				'status'        => 'new',
				'firstname'     => $data['firstname'],
				'lastname'      => $data['lastname'],
				'email'         => $data['email'],
				'products'      => $data['products'],
				'received_date' => '' !== $data['received_date'] ? $data['received_date'] : null,
				'message'       => $data['message'],
				'ip'            => self::ip(),
				'date_add'      => $now,
			)
		);
		if ( ! $ok ) {
			self::$errors[] = __( 'An error occurred. Please try again or contact us by email.', 'conformo-withdrawal-button' );
			return;
		}
		$id   = (int) $wpdb->insert_id;
		$date = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $now . ' UTC' ) );

		if ( $data['verified'] && $data['order_id'] ) {
			$order = wc_get_order( $data['order_id'] );
			if ( $order ) {
				/* translators: 1: request number, 2: date and time */
				$order->add_order_note( sprintf( __( 'Withdrawal request #%1$d received on %2$s (Conformo).', 'conformo-withdrawal-button' ), $id, $date ) );
			}
		}

		$sent = self::send_emails( $id, $data, $date );

		self::$done = array(
			'id'        => $id,
			'number'    => $data['order_number'],
			'date'      => $date,
			'email'     => $data['email'],
			'mail_sent' => $sent,
		);
		self::$step = 'done';
	}

	protected static function send_emails( $id, array $data, $date ) {
		$mailer = WC()->mailer();
		$rows   = array(
			__( 'Request number', 'conformo-withdrawal-button' ) => '#' . $id,
			__( 'Date and time', 'conformo-withdrawal-button' )  => $date,
			__( 'Name', 'conformo-withdrawal-button' )           => $data['firstname'] . ' ' . $data['lastname'],
			__( 'Email', 'conformo-withdrawal-button' )          => $data['email'],
			__( 'Order', 'conformo-withdrawal-button' )          => $data['order_number'],
		);
		$extra  = array(
			__( 'Products concerned', 'conformo-withdrawal-button' ) => '' !== $data['products'] ? $data['products'] : '-',
			__( 'Delivery date', 'conformo-withdrawal-button' )      => '' !== $data['received_date'] ? date_i18n( get_option( 'date_format' ), strtotime( $data['received_date'] ) ) : '-',
			__( 'Message', 'conformo-withdrawal-button' )            => '' !== $data['message'] ? $data['message'] : '-',
		);

		// Customer acknowledgement. Unverified requests: never echo free text to an arbitrary address (anti-spam).
		$customer_rows = $data['verified'] ? array_merge( $rows, $extra ) : $rows;
		$body          = '<p>' . esc_html(
			sprintf(
				/* translators: %s: first name */
				__( 'Hello %s,', 'conformo-withdrawal-button' ),
				$data['firstname']
			)
		) . '</p><p>' . esc_html__( 'We confirm that we have received your withdrawal request. This email is your acknowledgement of receipt on a durable medium.', 'conformo-withdrawal-button' ) . '</p>'
			. self::table( $customer_rows )
			. '<p>' . esc_html__( 'We will contact you about the return of the products and the refund.', 'conformo-withdrawal-button' ) . '</p>';
		$sent          = $mailer->send(
			$data['email'],
			__( 'Acknowledgement of your withdrawal request', 'conformo-withdrawal-button' ),
			$mailer->wrap_message( __( 'Withdrawal request received', 'conformo-withdrawal-button' ), $body )
		);

		// Copy to the merchant.
		$merchant = conformo_lite_opt( 'wd_email', get_option( 'admin_email' ) );
		if ( is_email( $merchant ) ) {
			$verified = $data['verified'] ? __( 'Yes', 'conformo-withdrawal-button' ) : __( 'No – check the order manually', 'conformo-withdrawal-button' );
			$body     = self::table( array_merge( $rows, array( __( 'Order verified', 'conformo-withdrawal-button' ) => $verified ), $extra ) )
				. '<p><a href="' . esc_url( admin_url( 'admin.php?page=conformo-withdrawals&view=' . $id ) ) . '">' . esc_html__( 'Open the request', 'conformo-withdrawal-button' ) . '</a></p>';
			$mailer->send(
				$merchant,
				/* translators: %s: order number */
				sprintf( __( 'New withdrawal request – order %s', 'conformo-withdrawal-button' ), $data['order_number'] ),
				$mailer->wrap_message( __( 'New withdrawal request', 'conformo-withdrawal-button' ), $body ),
				"Content-Type: text/html\r\nReply-To: " . $data['email'] . "\r\n"
			);
		}

		return (bool) $sent;
	}

	protected static function table( array $rows ) {
		$html = '<table cellspacing="0" cellpadding="6" border="1" style="border-collapse:collapse;width:100%;margin-bottom:16px">';
		foreach ( $rows as $label => $value ) {
			$html .= '<tr><th style="text-align:left;width:40%">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( (string) $value ) ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	/* ---------------------------------------------------------------
	 * Front page
	 * ------------------------------------------------------------- */

	public static function shortcode() {
		if ( ! conformo_lite_opt( 'wd_enabled', 1 ) ) {
			return '';
		}
		$user = wp_get_current_user();
		$form = wp_parse_args(
			self::$data,
			array(
				'firstname'     => $user->ID ? $user->first_name : '',
				'lastname'      => $user->ID ? $user->last_name : '',
				'email'         => $user->ID ? $user->user_email : '',
				'order_id'      => 0,
				'order_number'  => '',
				'products'      => '',
				'received_date' => '',
				'message'       => '',
			)
		);
		$vars = array(
			'step'      => self::$step,
			'form'      => $form,
			'errors'    => self::$errors,
			'done'      => self::$done,
			'orders'    => self::eligible_orders(),
			'logged'    => (bool) $user->ID,
			'days'      => (int) conformo_lite_opt( 'wd_days', 14 ),
			'login_url' => wc_get_page_permalink( 'myaccount' ),
		);
		ob_start();
		self::render( $vars );
		return ob_get_clean();
	}

	protected static function render( array $v ) {
		$f = $v['form'];
		echo '<div class="conformo-wd">';

		if ( 'done' === $v['step'] ) {
			$d = $v['done'];
			echo '<div class="woocommerce-message conformo-wd__done" role="status"><p><strong>' . esc_html__( 'Your withdrawal request has been recorded.', 'conformo-withdrawal-button' ) . '</strong></p><p>';
			/* translators: 1: request number, 2: order number, 3: date and time */
			echo esc_html( sprintf( __( 'Request #%1$d for order %2$s, sent on %3$s.', 'conformo-withdrawal-button' ), $d['id'], $d['number'], $d['date'] ) ) . '</p><p>';
			if ( $d['mail_sent'] ) {
				/* translators: %s: email address */
				echo esc_html( sprintf( __( 'An acknowledgement of receipt has been sent to %s.', 'conformo-withdrawal-button' ), $d['email'] ) );
			} else {
				esc_html_e( 'The acknowledgement email could not be sent. Please keep this page (print or screenshot) as proof of your request.', 'conformo-withdrawal-button' );
			}
			echo '</p></div></div>';
			return;
		}

		if ( $v['errors'] ) {
			echo '<ul class="woocommerce-error" role="alert">';
			foreach ( $v['errors'] as $e ) {
				echo '<li>' . esc_html( $e ) . '</li>';
			}
			echo '</ul>';
		}

		echo '<form method="post" class="conformo-wd__form" novalidate>';
		wp_nonce_field( 'conformo_withdrawal', '_conformo_nonce' );
		echo '<input type="hidden" name="conformo_wd" value="1">';
		echo '<div class="conformo-hp" aria-hidden="true"><label>Website <input type="text" name="conformo_website" value="" tabindex="-1" autocomplete="off"></label></div>';

		if ( 'confirm' === $v['step'] ) {
			echo '<h2>' . esc_html__( 'Check and confirm your withdrawal', 'conformo-withdrawal-button' ) . '</h2>';
			$order_label = $f['order_id'] && isset( $v['orders'][ $f['order_id'] ] ) ? $v['orders'][ $f['order_id'] ] : $f['order_number'];
			$rows        = array(
				__( 'Name', 'conformo-withdrawal-button' )               => $f['firstname'] . ' ' . $f['lastname'],
				__( 'Email', 'conformo-withdrawal-button' )              => $f['email'],
				__( 'Order', 'conformo-withdrawal-button' )              => $order_label,
				__( 'Products concerned', 'conformo-withdrawal-button' ) => '' !== $f['products'] ? $f['products'] : __( 'The whole order', 'conformo-withdrawal-button' ),
			);
			if ( '' !== $f['received_date'] ) {
				$rows[ __( 'Delivery date', 'conformo-withdrawal-button' ) ] = date_i18n( get_option( 'date_format' ), strtotime( $f['received_date'] ) );
			}
			echo '<table class="shop_table conformo-wd__summary">';
			foreach ( $rows as $label => $value ) {
				echo '<tr><th>' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $value ) ) . '</td></tr>';
			}
			echo '</table>';
			foreach ( $f as $k => $val ) {
				if ( 'verified' !== $k ) {
					echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $val ) . '">';
				}
			}
			echo '<p>' . esc_html__( 'By clicking the button below, you notify us that you withdraw from the contract for the products listed above.', 'conformo-withdrawal-button' ) . '</p>';
			echo '<p class="conformo-wd__actions"><button type="submit" name="conformo_back" value="1" class="button conformo-wd__back">' . esc_html__( 'Edit', 'conformo-withdrawal-button' ) . '</button> ';
			echo '<button type="submit" name="conformo_confirm" value="1" class="button alt conformo-wd__confirm">' . esc_html__( 'Confirm withdrawal', 'conformo-withdrawal-button' ) . '</button></p>';
			echo '</form></div>';
			return;
		}

		/* translators: %d: number of days */
		echo '<p>' . esc_html( sprintf( __( 'You can withdraw from your purchase within %d days of receiving the products, without giving any reason. Fill in this form, then confirm.', 'conformo-withdrawal-button' ), $v['days'] ) ) . '</p>';
		if ( ! $v['logged'] ) {
			echo '<p class="conformo-wd__login">' . esc_html__( 'Have an account?', 'conformo-withdrawal-button' ) . ' <a href="' . esc_url( $v['login_url'] ) . '">' . esc_html__( 'Log in to select your order.', 'conformo-withdrawal-button' ) . '</a></p>';
		}

		self::input( 'firstname', __( 'First name', 'conformo-withdrawal-button' ), $f['firstname'], 'text', true, 'given-name' );
		self::input( 'lastname', __( 'Last name', 'conformo-withdrawal-button' ), $f['lastname'], 'text', true, 'family-name' );
		self::input( 'email', __( 'Email address', 'conformo-withdrawal-button' ), $f['email'], 'email', true, 'email', $v['logged'] );

		if ( $v['orders'] ) {
			echo '<p class="form-row form-row-wide"><label for="conformo-order">' . esc_html__( 'Order', 'conformo-withdrawal-button' ) . ' <abbr class="required" title="' . esc_attr__( 'required', 'conformo-withdrawal-button' ) . '">*</abbr></label>';
			echo '<select id="conformo-order" name="order_id">';
			foreach ( $v['orders'] as $id => $label ) {
				echo '<option value="' . esc_attr( $id ) . '"' . selected( (int) $f['order_id'], (int) $id, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select></p>';
		} else {
			self::input( 'order_number', __( 'Order number', 'conformo-withdrawal-button' ), $f['order_number'], 'text', true, 'off' );
		}

		echo '<p class="form-row form-row-wide"><label for="conformo-products">' . esc_html__( 'Products concerned (leave empty for the whole order)', 'conformo-withdrawal-button' ) . '</label>';
		echo '<textarea id="conformo-products" name="products" rows="3" class="input-text">' . esc_textarea( $f['products'] ) . '</textarea></p>';
		self::input( 'received_date', __( 'Delivery date (optional)', 'conformo-withdrawal-button' ), $f['received_date'], 'date', false, 'off' );
		echo '<p class="form-row form-row-wide"><label for="conformo-message">' . esc_html__( 'Message (optional)', 'conformo-withdrawal-button' ) . '</label>';
		echo '<textarea id="conformo-message" name="message" rows="3" class="input-text">' . esc_textarea( $f['message'] ) . '</textarea></p>';

		echo '<p><button type="submit" name="conformo_submit" value="1" class="button alt">' . esc_html__( 'Continue', 'conformo-withdrawal-button' ) . '</button></p>';
		echo '<p class="conformo-wd__privacy"><small>' . esc_html__( 'Your data is used only to process your withdrawal request and kept as proof for the legal period.', 'conformo-withdrawal-button' ) . '</small></p>';
		echo '</form></div>';
	}

	protected static function input( $name, $label, $value, $type, $required, $autocomplete, $readonly = false ) {
		$id = 'conformo-' . $name;
		echo '<p class="form-row form-row-wide"><label for="' . esc_attr( $id ) . '">' . esc_html( $label );
		if ( $required ) {
			echo ' <abbr class="required" title="' . esc_attr__( 'required', 'conformo-withdrawal-button' ) . '">*</abbr>';
		}
		echo '</label><input class="input-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" autocomplete="' . esc_attr( $autocomplete ) . '"' . ( $required ? ' required aria-required="true"' : '' ) . ( $readonly ? ' readonly' : '' ) . '></p>';
	}
}
