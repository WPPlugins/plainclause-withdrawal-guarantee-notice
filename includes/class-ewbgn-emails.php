<?php
/**
 * Registers the acknowledgement and admin emails with WooCommerce.
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email wiring. The emails can be edited under WooCommerce > Settings > Emails.
 */
class EWBGN_Emails {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register' ) );
		add_action( 'ewbgn_send_withdrawal_emails', array( __CLASS__, 'send' ) );
	}

	/**
	 * Adds our email classes.
	 *
	 * @param array $emails Email classes.
	 * @return array
	 */
	public static function register( $emails ) {
		require_once EWBGN_DIR . 'includes/emails/class-ewbgn-email-customer-ack.php';
		require_once EWBGN_DIR . 'includes/emails/class-ewbgn-email-admin-notice.php';
		$emails['EWBGN_Email_Customer_Ack'] = new EWBGN_Email_Customer_Ack();
		$emails['EWBGN_Email_Admin_Notice'] = new EWBGN_Email_Admin_Notice();
		return $emails;
	}

	/**
	 * Sends both emails for a statement.
	 *
	 * @param int $request_id Statement ID.
	 */
	public static function send( $request_id ) {
		$emails = WC()->mailer()->get_emails();
		foreach ( array( 'EWBGN_Email_Customer_Ack', 'EWBGN_Email_Admin_Notice' ) as $class ) {
			if ( isset( $emails[ $class ] ) ) {
				$emails[ $class ]->trigger( $request_id );
			}
		}
	}
}
