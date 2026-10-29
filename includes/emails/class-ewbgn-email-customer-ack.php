<?php
/**
 * Acknowledgement of receipt sent to the consumer (Article 11a(4) of Directive 2011/83/EU).
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer acknowledgement email.
 */
class EWBGN_Email_Customer_Ack extends WC_Email {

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
		$this->id             = 'ewbgn_customer_ack';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal acknowledgement', 'plainclause-withdrawal-guarantee-notice' );
		$this->description    = __( 'Sent to the consumer right after they confirm a withdrawal. It contains the statement and the date and time it was submitted.', 'plainclause-withdrawal-guarantee-notice' );
		$this->template_html  = 'emails/ewbgn-customer-ack.php';
		$this->template_plain = 'emails/plain/ewbgn-customer-ack.php';
		$this->template_base  = EWBGN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
		);
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'We received your withdrawal for order {order_number}', 'plainclause-withdrawal-guarantee-notice' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Withdrawal received', 'plainclause-withdrawal-guarantee-notice' );
	}

	/**
	 * Sends the email.
	 *
	 * @param int $request_id Statement ID.
	 */
	public function trigger( $request_id ) {
		$this->setup_locale();
		$this->statement                      = EWBGN_Requests::get( $request_id );
		$this->recipient                      = $this->statement['email'];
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
				'sent_to_admin' => false,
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
				'sent_to_admin' => false,
				'plain_text'    => true,
				'email'         => $this,
			),
			'',
			$this->template_base
		);
	}
}
