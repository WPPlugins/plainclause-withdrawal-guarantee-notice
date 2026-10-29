<?php
/**
 * Settings tab under WooCommerce > Settings.
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and reads the plugin settings.
 */
class EWBGN_Settings {

	const TAB = 'ewbgn';

	/**
	 * EU languages in which Regulation (EU) 2025/1960 is published (EUR-Lex language codes).
	 *
	 * @var string[]
	 */
	const EU_LANGUAGES = array( 'BG', 'ES', 'CS', 'DA', 'DE', 'ET', 'EL', 'EN', 'FR', 'GA', 'HR', 'IT', 'LV', 'LT', 'HU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SL', 'FI', 'SV' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB, array( __CLASS__, 'render' ) );
		add_action( 'woocommerce_update_options_' . self::TAB, array( __CLASS__, 'save' ) );
		add_action( 'woocommerce_admin_field_ewbgn_media', array( __CLASS__, 'render_media_field' ) );
		add_action( 'woocommerce_admin_field_ewbgn_sources', array( __CLASS__, 'render_sources_field' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'ewbgn_withdrawal_enabled'  => 'yes',
			'ewbgn_withdrawal_page_id'  => 0,
			'ewbgn_withdrawal_days'     => 14,
			'ewbgn_period_start'        => 'completed',
			'ewbgn_button_label'        => '',
			'ewbgn_confirm_label'       => '',
			'ewbgn_footer_link'         => 'yes',
			'ewbgn_myaccount_button'    => 'yes',
			'ewbgn_email_link'          => 'yes',
			'ewbgn_require_order_match' => 'no',
			'ewbgn_notice_enabled'      => 'no',
			'ewbgn_notice_image_id'     => 0,
			'ewbgn_notice_display'      => 'thumbnail',
			'ewbgn_notice_thumb_width'  => 140,
			'ewbgn_notice_locations'    => array( 'product', 'checkout' ),
			'ewbgn_delete_data'         => 'no',
		);
	}

	/**
	 * Reads a setting with its default.
	 *
	 * @param string $key Option name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		return get_option( $key, $default );
	}

	/**
	 * Whether a yes/no setting is on.
	 *
	 * @param string $key Option name.
	 * @return bool
	 */
	public static function is_on( $key ) {
		return 'yes' === self::get( $key );
	}

	/**
	 * Label of the withdrawal function (Art. 11a(1) CRD).
	 *
	 * @return string
	 */
	public static function button_label() {
		$label = trim( (string) self::get( 'ewbgn_button_label' ) );
		return '' !== $label ? $label : __( 'Withdraw from contract here', 'plainclause-withdrawal-guarantee-notice' );
	}

	/**
	 * Label of the confirmation function (Art. 11a(3) CRD).
	 *
	 * @return string
	 */
	public static function confirm_label() {
		$label = trim( (string) self::get( 'ewbgn_confirm_label' ) );
		return '' !== $label ? $label : __( 'Confirm withdrawal', 'plainclause-withdrawal-guarantee-notice' );
	}

	/**
	 * URL of the withdrawal page, or empty string.
	 *
	 * @return string
	 */
	public static function withdrawal_url() {
		$page_id = (int) self::get( 'ewbgn_withdrawal_page_id' );
		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			return '';
		}
		return (string) get_permalink( $page_id );
	}

	/**
	 * Adds the settings tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'EU Withdrawal & Guarantee', 'plainclause-withdrawal-guarantee-notice' );
		return $tabs;
	}

	/**
	 * One-line pointer to the optional Pro add-on (hidden once Pro is installed).
	 *
	 * @return string
	 */
	public static function pro_hint() {
		if ( function_exists( 'ewbgn_pro_is_active' ) ) {
			return '';
		}
		return ' <a href="' . esc_url( EWBGN_PRO_CHECKOUT ) . '" target="_blank" rel="noopener">' . esc_html__( 'Optional Pro add-on: all 24 official notices included, shown in each visitor\'s language.', 'plainclause-withdrawal-guarantee-notice' ) . '</a>';
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	public static function fields() {
		$d = self::defaults();
		return array(
			array(
				'title' => __( 'Online withdrawal function', 'plainclause-withdrawal-guarantee-notice' ),
				'type'  => 'title',
				'desc'  => __( 'Lets consumers withdraw from an online contract with a labelled button, a short statement and a "confirm withdrawal" step, then emails them an acknowledgement of receipt with the content, date and time of their statement (Article 11a of Directive 2011/83/EU, applicable from 19 June 2026). This plugin is a tool, not legal advice: check the wording your country requires.', 'plainclause-withdrawal-guarantee-notice' ),
				'id'    => 'ewbgn_withdrawal_section',
			),
			array(
				'title'   => __( 'Enable', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'    => __( 'Enable the online withdrawal function', 'plainclause-withdrawal-guarantee-notice' ),
				'id'      => 'ewbgn_withdrawal_enabled',
				'type'    => 'checkbox',
				'default' => $d['ewbgn_withdrawal_enabled'],
			),
			array(
				'title'    => __( 'Withdrawal page', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'     => __( 'Page that contains the [ewbgn_withdrawal_form] shortcode. Created automatically on activation.', 'plainclause-withdrawal-guarantee-notice' ),
				'id'       => 'ewbgn_withdrawal_page_id',
				'type'     => 'single_select_page',
				'class'    => 'wc-enhanced-select-nostd',
				'css'      => 'min-width:300px;',
				'desc_tip' => true,
			),
			array(
				'title'             => __( 'Withdrawal period (days)', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'              => __( 'Used to show eligible orders and to flag late statements. Statements are always accepted and recorded.', 'plainclause-withdrawal-guarantee-notice' ),
				'id'                => 'ewbgn_withdrawal_days',
				'type'              => 'number',
				'default'           => $d['ewbgn_withdrawal_days'],
				'custom_attributes' => array(
					'min'  => 1,
					'step' => 1,
				),
				'desc_tip'          => true,
			),
			array(
				'title'    => __( 'Period starts from', 'plainclause-withdrawal-guarantee-notice' ),
				'id'       => 'ewbgn_period_start',
				'type'     => 'select',
				'default'  => $d['ewbgn_period_start'],
				'options'  => array(
					'completed' => __( 'Order completed date (falls back to the order date)', 'plainclause-withdrawal-guarantee-notice' ),
					'created'   => __( 'Order date', 'plainclause-withdrawal-guarantee-notice' ),
				),
				'desc'     => __( 'For goods the period usually starts on delivery; "completed" is the closest WooCommerce date.', 'plainclause-withdrawal-guarantee-notice' ),
				'desc_tip' => true,
			),
			array(
				'title'       => __( 'Button label', 'plainclause-withdrawal-guarantee-notice' ),
				'id'          => 'ewbgn_button_label',
				'type'        => 'text',
				'placeholder' => __( 'Withdraw from contract here', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'        => __( 'Leave empty to use the translated default. Some countries prescribe exact wording.', 'plainclause-withdrawal-guarantee-notice' ),
				'desc_tip'    => true,
			),
			array(
				'title'       => __( 'Confirmation label', 'plainclause-withdrawal-guarantee-notice' ),
				'id'          => 'ewbgn_confirm_label',
				'type'        => 'text',
				'placeholder' => __( 'Confirm withdrawal', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'        => __( 'Leave empty to use the translated default.', 'plainclause-withdrawal-guarantee-notice' ),
				'desc_tip'    => true,
			),
			array(
				'title'         => __( 'Where to show the button', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'          => __( 'Link in the site footer', 'plainclause-withdrawal-guarantee-notice' ),
				'id'            => 'ewbgn_footer_link',
				'type'          => 'checkbox',
				'default'       => $d['ewbgn_footer_link'],
				'checkboxgroup' => 'start',
			),
			array(
				'desc'          => __( 'Button on eligible orders in My Account', 'plainclause-withdrawal-guarantee-notice' ),
				'id'            => 'ewbgn_myaccount_button',
				'type'          => 'checkbox',
				'default'       => $d['ewbgn_myaccount_button'],
				'checkboxgroup' => '',
			),
			array(
				'desc'          => __( 'Link in customer order emails', 'plainclause-withdrawal-guarantee-notice' ),
				'id'            => 'ewbgn_email_link',
				'type'          => 'checkbox',
				'default'       => $d['ewbgn_email_link'],
				'checkboxgroup' => 'end',
			),
			array(
				'title'   => __( 'Order matching', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'    => __( 'Reject statements that do not match an order number and billing email (not recommended: a typo would block a valid withdrawal)', 'plainclause-withdrawal-guarantee-notice' ),
				'id'      => 'ewbgn_require_order_match',
				'type'    => 'checkbox',
				'default' => $d['ewbgn_require_order_match'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ewbgn_withdrawal_section',
			),
			array(
				'title' => __( 'Harmonised notice on the legal guarantee', 'plainclause-withdrawal-guarantee-notice' ),
				'type'  => 'title',
				'desc'  => __( 'Since 27 September 2026 traders must inform consumers about the legal guarantee of conformity using the harmonised notice set out in Annex I of Commission Implementing Regulation (EU) 2025/1960. The notice must not be edited and must be shown in colour online. Save the official image for your language from the links below, upload it to the Media Library and select it here.', 'plainclause-withdrawal-guarantee-notice' ) . self::pro_hint(),
				'id'    => 'ewbgn_notice_section',
			),
			array(
				'type' => 'ewbgn_sources',
				'id'   => 'ewbgn_notice_sources',
			),
			array(
				'title'   => __( 'Enable', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'    => __( 'Show the harmonised notice', 'plainclause-withdrawal-guarantee-notice' ),
				'id'      => 'ewbgn_notice_enabled',
				'type'    => 'checkbox',
				'default' => $d['ewbgn_notice_enabled'],
			),
			array(
				'title' => __( 'Notice image', 'plainclause-withdrawal-guarantee-notice' ),
				'id'    => 'ewbgn_notice_image_id',
				'type'  => 'ewbgn_media',
			),
			array(
				'title'   => __( 'Display', 'plainclause-withdrawal-guarantee-notice' ),
				'id'      => 'ewbgn_notice_display',
				'type'    => 'select',
				'default' => $d['ewbgn_notice_display'],
				'options' => array(
					'thumbnail' => __( 'Thumbnail that opens the full notice', 'plainclause-withdrawal-guarantee-notice' ),
					'full'      => __( 'Full notice', 'plainclause-withdrawal-guarantee-notice' ),
					'link'      => __( 'Text link that opens the full notice', 'plainclause-withdrawal-guarantee-notice' ),
				),
			),
			array(
				'title'             => __( 'Thumbnail width (px)', 'plainclause-withdrawal-guarantee-notice' ),
				'id'                => 'ewbgn_notice_thumb_width',
				'type'              => 'number',
				'default'           => $d['ewbgn_notice_thumb_width'],
				'custom_attributes' => array(
					'min'  => 60,
					'step' => 10,
				),
			),
			array(
				'title'   => __( 'Show on', 'plainclause-withdrawal-guarantee-notice' ),
				'id'      => 'ewbgn_notice_locations',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'default' => $d['ewbgn_notice_locations'],
				'options' => array(
					'product'  => __( 'Product pages', 'plainclause-withdrawal-guarantee-notice' ),
					'cart'     => __( 'Cart', 'plainclause-withdrawal-guarantee-notice' ),
					'checkout' => __( 'Checkout', 'plainclause-withdrawal-guarantee-notice' ),
					'footer'   => __( 'Site footer (text link)', 'plainclause-withdrawal-guarantee-notice' ),
				),
				'desc'    => __( 'You can also place it anywhere with the [ewbgn_guarantee_notice] shortcode.', 'plainclause-withdrawal-guarantee-notice' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ewbgn_notice_section',
			),
			array(
				'title' => __( 'Data', 'plainclause-withdrawal-guarantee-notice' ),
				'type'  => 'title',
				'id'    => 'ewbgn_data_section',
			),
			array(
				'title'   => __( 'Uninstall', 'plainclause-withdrawal-guarantee-notice' ),
				'desc'    => __( 'Delete settings and recorded withdrawal statements when the plugin is deleted (keep them if you may need them as evidence)', 'plainclause-withdrawal-guarantee-notice' ),
				'id'      => 'ewbgn_delete_data',
				'type'    => 'checkbox',
				'default' => $d['ewbgn_delete_data'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ewbgn_data_section',
			),
		);
	}

	/**
	 * Renders the tab.
	 */
	public static function render() {
		woocommerce_admin_fields( self::fields() );
	}

	/**
	 * Saves the tab.
	 */
	public static function save() {
		woocommerce_update_options( self::fields() );
		// The custom media field is not handled by woocommerce_update_options(); WooCommerce has verified the nonce at this point.
		if ( isset( $_POST['ewbgn_notice_image_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_option( 'ewbgn_notice_image_id', absint( wp_unslash( $_POST['ewbgn_notice_image_id'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
	}

	/**
	 * Media picker field.
	 *
	 * @param array $value Field definition.
	 */
	public static function render_media_field( $value ) {
		$image_id = absint( self::get( 'ewbgn_notice_image_id' ) );
		$src      = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><label for="ewbgn_notice_image_id"><?php echo esc_html( $value['title'] ); ?></label></th>
			<td class="forminp">
				<input type="hidden" id="ewbgn_notice_image_id" name="ewbgn_notice_image_id" value="<?php echo esc_attr( (string) $image_id ); ?>" />
				<img id="ewbgn_notice_preview" src="<?php echo esc_url( (string) $src ); ?>" alt="" style="max-width:160px;height:auto;display:<?php echo $src ? 'block' : 'none'; ?>;margin-bottom:8px;" />
				<button type="button" class="button" id="ewbgn_notice_select"><?php esc_html_e( 'Select image', 'plainclause-withdrawal-guarantee-notice' ); ?></button>
				<button type="button" class="button-link-delete" id="ewbgn_notice_remove" style="margin-left:8px;<?php echo $image_id ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Remove', 'plainclause-withdrawal-guarantee-notice' ); ?></button>
			</td>
		</tr>
		<?php
	}

	/**
	 * List of official language versions of Regulation (EU) 2025/1960.
	 */
	public static function render_sources_field() {
		$links = array();
		foreach ( self::EU_LANGUAGES as $lang ) {
			$url     = 'https://eur-lex.europa.eu/legal-content/' . $lang . '/TXT/HTML/?uri=OJ:L_202501960';
			$links[] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $lang ) . '</a>';
		}
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php esc_html_e( 'Official notice (Annex I)', 'plainclause-withdrawal-guarantee-notice' ); ?></th>
			<td class="forminp">
				<p>
				<?php
				echo wp_kses(
					implode( ' · ', $links ),
					array(
						'a' => array(
							'href'   => array(),
							'target' => array(),
							'rel'    => array(),
						),
					)
				);
				?>
					</p>
				<p class="description"><?php esc_html_e( 'Open your language, scroll to Annex I, right-click the colour notice and save it. Source: © European Union, EUR-Lex.', 'plainclause-withdrawal-guarantee-notice' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Loads the media picker on the settings tab.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		if ( 'woocommerce_page_wc-settings' !== $hook ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab check.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( self::TAB !== $tab ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'ewbgn-admin', EWBGN_URL . 'assets/js/ewbgn-admin.js', array( 'jquery' ), EWBGN_VERSION, true );
		wp_localize_script(
			'ewbgn-admin',
			'ewbgnAdmin',
			array(
				'title'  => __( 'Select the harmonised notice image', 'plainclause-withdrawal-guarantee-notice' ),
				'button' => __( 'Use this image', 'plainclause-withdrawal-guarantee-notice' ),
			)
		);
	}
}
