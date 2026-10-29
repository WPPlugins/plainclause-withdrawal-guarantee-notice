<?php
/**
 * Plugin Name:       Plainclause EU Withdrawal Button & Legal Guarantee Notice for WooCommerce
 * Description:       Adds the online withdrawal function ("withdraw from contract here" + "confirm withdrawal" with an acknowledgement email) and displays the EU harmonised legal guarantee notice in your WooCommerce store.
 * Version:           1.0.3
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Plainclause
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plainclause-withdrawal-guarantee-notice
 * WC requires at least: 8.0
 * WC tested up to:   11.2
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

define( 'EWBGN_VERSION', '1.0.3' );
// Freemius checkout for the optional Pro add-on (Freemius is the seller).
define( 'EWBGN_PRO_CHECKOUT', 'https://checkout.freemius.com/plugin/42813/plan/74520/' );
define( 'EWBGN_FILE', __FILE__ );
define( 'EWBGN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EWBGN_URL', plugin_dir_url( __FILE__ ) );

require_once EWBGN_DIR . 'includes/class-ewbgn-plugin.php';

// Declare compatibility with WooCommerce High-Performance Order Storage and the cart/checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

register_activation_hook( __FILE__, array( 'EWBGN_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'EWBGN_Plugin', 'instance' ) );
