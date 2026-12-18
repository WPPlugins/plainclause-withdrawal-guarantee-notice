<?php
/**
 * Plugin bootstrap.
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the modules once WooCommerce is available.
 */
final class EWBGN_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var EWBGN_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the plugin instance.
	 *
	 * @return EWBGN_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Sets up hooks.
	 */
	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		require_once EWBGN_DIR . 'includes/class-ewbgn-settings.php';
		require_once EWBGN_DIR . 'includes/class-ewbgn-requests.php';
		require_once EWBGN_DIR . 'includes/class-ewbgn-withdrawal.php';
		require_once EWBGN_DIR . 'includes/class-ewbgn-emails.php';
		require_once EWBGN_DIR . 'includes/class-ewbgn-notice.php';

		EWBGN_Settings::init();
		EWBGN_Requests::init();
		EWBGN_Withdrawal::init();
		EWBGN_Emails::init();
		EWBGN_Notice::init();

		add_filter( 'plugin_action_links_' . plugin_basename( EWBGN_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	/**
	 * Creates the withdrawal page on first activation.
	 */
	public static function activate() {
		$page_id = (int) get_option( 'ewbgn_withdrawal_page_id', 0 );
		if ( $page_id && get_post( $page_id ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Withdraw from contract', 'plainclause-withdrawal-guarantee-notice' ),
				'post_content' => '<!-- wp:shortcode -->[ewbgn_withdrawal_form]<!-- /wp:shortcode -->',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'ewbgn_withdrawal_page_id', (int) $page_id );
		}
	}

	/**
	 * Admin notice when WooCommerce is not active.
	 */
	public function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Plainclause Withdrawal & Guarantee Notice needs WooCommerce to be installed and active.', 'plainclause-withdrawal-guarantee-notice' ) . '</p></div>';
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=ewbgn' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'plainclause-withdrawal-guarantee-notice' ) . '</a>' );
		if ( ! function_exists( 'ewbgn_pro_is_active' ) ) {
			$links[] = '<a href="' . esc_url( EWBGN_PRO_CHECKOUT ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get Pro', 'plainclause-withdrawal-guarantee-notice' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Rate link under the plugin description on the Plugins screen.
	 *
	 * @param array  $meta Row meta links.
	 * @param string $file Plugin file.
	 * @return array
	 */
	public function row_meta( $meta, $file ) {
		if ( plugin_basename( EWBGN_FILE ) === $file ) {
			$meta[] = '<a href="https://wordpress.org/support/plugin/plainclause-withdrawal-guarantee-notice/reviews/#new-post" target="_blank" rel="noopener">' . esc_html__( 'Rate this plugin', 'plainclause-withdrawal-guarantee-notice' ) . '</a>';
		}
		return $meta;
	}
}
