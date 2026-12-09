<?php
/**
 * Plugin Name:       Conformo – EU Withdrawal Button for WooCommerce
 * Plugin URI:        https://conformiteue.com/bouton-retractation-woocommerce
 * Description:       Adds the online withdrawal function required by Directive (EU) 2023/2673: a "Withdraw from the contract here" link, a two-step withdrawal form, an acknowledgement email to the customer and a register of requests.
 * Version:           1.0.1
 * Author:            Conformo
 * Author URI:        https://conformiteue.com
 * Text Domain:       conformo-withdrawal-button
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'CONFORMO_LITE_VERSION', '1.0.0' );
define( 'CONFORMO_LITE_FILE', __FILE__ );
define( 'CONFORMO_LITE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin option with default. Settings are shared with the full Conformo
 * plugin so that an upgrade keeps everything.
 *
 * @param string $key     Option key without prefix.
 * @param mixed  $default Default value.
 * @return mixed
 */
function conformo_lite_opt( $key, $default = '' ) {
	$opts = get_option( 'conformo_settings', array() );
	return ( is_array( $opts ) && array_key_exists( $key, $opts ) ) ? $opts[ $key ] : $default;
}

/**
 * True when the full Conformo plugin is active: it already contains the
 * withdrawal button, so this free version stays inactive to avoid duplicates.
 *
 * @return bool
 */
function conformo_lite_full_version_active() {
	return defined( 'CONFORMO_VERSION' );
}

register_activation_hook(
	__FILE__,
	function () {
		if ( conformo_lite_full_version_active() ) {
			return;
		}
		require_once plugin_dir_path( __FILE__ ) . 'includes/class-conformo-lite-install.php';
		Conformo_Lite_Install::activate();
	}
);

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( conformo_lite_full_version_active() ) {
			add_action(
				'admin_notices',
				function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'The full Conformo plugin is active and already includes the withdrawal button. You can deactivate and delete "Conformo – EU Withdrawal Button": your requests and settings are kept.', 'conformo-withdrawal-button' ) . '</p></div>';
					}
				}
			);
			return;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Conformo – EU Withdrawal Button needs WooCommerce to be installed and active.', 'conformo-withdrawal-button' ) . '</p></div>';
				}
			);
			return;
		}

		$dir = plugin_dir_path( CONFORMO_LITE_FILE );
		require_once $dir . 'includes/class-conformo-lite-install.php';
		require_once $dir . 'includes/class-conformo-lite-withdrawal.php';
		require_once $dir . 'includes/class-conformo-lite-privacy.php';
		require_once $dir . 'includes/class-conformo-lite-admin.php';

		Conformo_Lite_Install::maybe_upgrade();
		Conformo_Lite_Withdrawal::init();
		Conformo_Lite_Privacy::init();
		Conformo_Lite_Admin::init();
	},
	5
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		if ( ! conformo_lite_full_version_active() ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=conformo' ) ) . '">' . esc_html__( 'Settings', 'conformo-withdrawal-button' ) . '</a>' );
		}
		return $links;
	}
);
