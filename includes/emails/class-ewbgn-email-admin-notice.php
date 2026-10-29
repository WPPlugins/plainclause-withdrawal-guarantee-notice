<?php
/**
 * Notification to the shop when a withdrawal statement arrives.
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin notification email.
 */
class EWBGN_Email_Admin_Notice extends WC_Email {

	/**
	 * Statement data for the templates.
	 *
	 * @var array
	 */
	public $statement = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'ewbgn_admin_notice';
		$this->title          = __( 'New withdrawal statement', 'plainclause-withdrawal-guarantee-notice' );
		$this->description    = __( 'Sent to the shop when a consumer confirms a withdrawal.', 'plainclause-withdrawal-guarantee-notice' );
		$this->template_html  = 'emails/ewbgn-admin-notice.php';
		$this->template_plain = 'emails/plain/ewbgn-admin-notice.php';
		$this->template_base  = EWBGN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
		);
		parent::__construct();
		$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
		if ( '' === trim( (string) $this->recipient ) ) {
			$this->recipient = get_option( 'admin_email' );
		}
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( '[{site_title}] Withdrawal statement for order {order_number}', 'plainclause-withdrawal-guarantee-notice' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'New withdrawal statement', 'plainclause-withdrawal-guarantee-notice' );
	}

	/**
	 * Sends the email.
	 *
	 * @param int $request_id Statement ID.
	 */
	public function trigger( $request_id ) {
		$this->setup_locale();
		$this->statement                      = EWBGN_Requests::get( $request_id );
		$this->placeholders['{order_number}'] = $this->statement['order_ref'];
		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
	}

	/**
	 * HTML content.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'statement'     => $this->statement,
				'email_heading' => $this->get_heading(),
				'sent_to_admin' => true,
				'plain_text'    => false,
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Plain text content.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'statement'     => $this->statement,
				'email_heading' => $this->get_heading(),
				'sent_to_admin' => true,
				'plain_text'    => true,
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Settings fields, with a recipient field.
	 */
	public function init_form_fields() {
		parent::init_form_fields();
		$this->form_fields = array_merge(
			array(
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'plainclause-withdrawal-guarantee-notice' ),
					'type'        => 'text',
					/* translators: %s: admin email */
					'description' => sprintf( __( 'Comma separated. Defaults to %s.', 'plainclause-withdrawal-guarantee-notice' ), esc_html( get_option( 'admin_email' ) ) ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => true,
				),
			),
			$this->form_fields
		);
	}
}
