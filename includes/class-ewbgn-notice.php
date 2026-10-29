<?php
/**
 * Displays the harmonised notice on the legal guarantee of conformity (Regulation (EU) 2025/1960, Annex I).
 *
 * The notice may not be edited, so the plugin only shows the official image the merchant selected.
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notice placements.
 */
class EWBGN_Notice {

	/**
	 * Whether the dialog markup and script are needed on this page.
	 *
	 * @var bool
	 */
	private static $needs_dialog = false;

	/**
	 * Locations already rendered in this request.
	 *
	 * @var bool[]
	 */
	private static $rendered = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'ewbgn_guarantee_notice', array( __CLASS__, 'shortcode' ) );
		if ( ! EWBGN_Settings::is_on( 'ewbgn_notice_enabled' ) || ! self::image_url() ) {
			return;
		}
		$locations = (array) EWBGN_Settings::get( 'ewbgn_notice_locations' );
		// Classic hooks and block filters can both fire on one page (block themes), so each location renders once.
		$places = array(
			'product'  => array( 'woocommerce_single_product_summary', 45, 'woocommerce/add-to-cart-form' ),
			'cart'     => array( 'woocommerce_after_cart_table', 10, 'woocommerce/cart' ),
			'checkout' => array( 'woocommerce_review_order_before_submit', 10, 'woocommerce/checkout' ),
		);
		foreach ( $places as $location => $place ) {
			if ( ! in_array( $location, $locations, true ) ) {
				continue;
			}
			add_action(
				$place[0],
				static function () use ( $location ) {
					echo self::once( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in markup().
				},
				$place[1]
			);
			add_filter(
				'render_block_' . $place[2],
				static function ( $content ) use ( $location ) {
					return $content . self::once( $location );
				}
			);
		}
		if ( in_array( 'footer', $locations, true ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'footer_link' ), 9 );
		}
		add_action( 'wp_footer', array( __CLASS__, 'dialog' ), 15 );
	}

	/**
	 * URL of the full-size notice image. Pro and translation plugins can swap it per language.
	 *
	 * @return string
	 */
	public static function image_url() {
		$id  = absint( EWBGN_Settings::get( 'ewbgn_notice_image_id' ) );
		$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
		return (string) apply_filters( 'ewbgn_notice_image_url', (string) $url, determine_locale() );
	}

	/**
	 * Alternative text for the notice.
	 *
	 * @return string
	 */
	private static function alt_text() {
		return __( 'EU harmonised notice: legal guarantee of conformity of at least two years for goods', 'plainclause-withdrawal-guarantee-notice' );
	}

	/**
	 * Notice markup for the configured display mode.
	 *
	 * @param string $mode thumbnail|full|link. Empty for the setting.
	 * @return string
	 */
	public static function markup( $mode = '' ) {
		$url = self::image_url();
		if ( '' === $url ) {
			return '';
		}
		$mode = $mode ? $mode : (string) EWBGN_Settings::get( 'ewbgn_notice_display' );
		$alt  = self::alt_text();

		if ( 'full' === $mode ) {
			return '<div class="ewbgn-notice ewbgn-notice-full"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" /></div>';
		}

		self::$needs_dialog = true;
		$label              = __( 'Legal guarantee (EU)', 'plainclause-withdrawal-guarantee-notice' );
		if ( 'link' === $mode ) {
			$inner = esc_html( $label );
		} else {
			$width = max( 60, absint( EWBGN_Settings::get( 'ewbgn_notice_thumb_width' ) ) );
			$inner = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" width="' . esc_attr( (string) $width ) . '" loading="lazy" />';
		}
		return '<div class="ewbgn-notice ewbgn-notice-' . esc_attr( $mode ) . '"><a href="' . esc_url( $url ) . '" class="ewbgn-notice-open" target="_blank" rel="noopener" aria-haspopup="dialog">' . $inner . '</a></div>';
	}

	/**
	 * Notice markup for a location, only the first time that location asks in this request.
	 *
	 * @param string $location product|cart|checkout.
	 * @return string
	 */
	public static function once( $location ) {
		if ( isset( self::$rendered[ $location ] ) ) {
			return '';
		}
		self::$rendered[ $location ] = true;
		return self::markup();
	}

	/**
	 * Shortcode: [ewbgn_guarantee_notice display="thumbnail|full|link"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'display' => '' ), $atts, 'ewbgn_guarantee_notice' );
		$mode = in_array( $atts['display'], array( 'thumbnail', 'full', 'link' ), true ) ? $atts['display'] : '';
		$html = self::markup( $mode );
		if ( '' !== $html && ! has_action( 'wp_footer', array( __CLASS__, 'dialog' ) ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'dialog' ), 15 );
		}
		return $html;
	}

	/**
	 * Footer text link.
	 */
	public static function footer_link() {
		$html = self::markup( 'link' );
		if ( '' !== $html ) {
			echo '<div class="ewbgn-footer-notice">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in markup().
		}
	}

	/**
	 * Dialog that shows the full notice in one click (falls back to opening the image).
	 */
	public static function dialog() {
		if ( ! self::$needs_dialog ) {
			return;
		}
		wp_enqueue_script( 'ewbgn-notice', EWBGN_URL . 'assets/js/ewbgn-notice.js', array(), EWBGN_VERSION, true );
		?>
		<dialog class="ewbgn-dialog" id="ewbgn-dialog" aria-label="<?php echo esc_attr( self::alt_text() ); ?>">
			<button type="button" class="ewbgn-dialog-close" aria-label="<?php esc_attr_e( 'Close', 'plainclause-withdrawal-guarantee-notice' ); ?>">&times;</button>
			<img src="<?php echo esc_url( self::image_url() ); ?>" alt="<?php echo esc_attr( self::alt_text() ); ?>" loading="lazy" />
		</dialog>
		<?php
	}
}
