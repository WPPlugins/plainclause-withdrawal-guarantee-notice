<?php
/**
 * Withdrawal acknowledgement (HTML). Override in yourtheme/woocommerce/emails/ewbgn-customer-ack.php.
 *
 * @package EWBGN
 * @var array    $statement     Statement data.
 * @var string   $email_heading Heading.
 * @var WC_Email $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
?>
<p>
	<?php
	/* translators: %s: customer name */
	echo esc_html( sprintf( __( 'Hello %s,', 'plainclause-withdrawal-guarantee-notice' ), $statement['name'] ) );
	?>
</p>
<p>
	<?php
	/* translators: %s: date and time of submission */
	echo esc_html( sprintf( __( 'This confirms that we received your withdrawal statement on %s. Its content:', 'plainclause-withdrawal-guarantee-notice' ), $statement['submitted_local'] ) );
	?>
</p>
<p><em><?php esc_html_e( 'I hereby withdraw from my contract for the following order:', 'plainclause-withdrawal-guarantee-notice' ); ?></em></p>
<?php EWBGN_Withdrawal::render_statement_table( $statement ); ?>
<p><?php esc_html_e( 'We will contact you about the next steps, such as returning the goods and your refund.', 'plainclause-withdrawal-guarantee-notice' ); ?></p>
<?php
if ( $email->get_additional_content() ) {
	echo wp_kses_post( wpautop( wptexturize( $email->get_additional_content() ) ) );
}
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
