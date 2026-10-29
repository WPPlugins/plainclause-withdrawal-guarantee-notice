<?php
/**
 * Withdrawal acknowledgement (plain text).
 *
 * @package EWBGN
 * @var array    $statement     Statement data.
 * @var string   $email_heading Heading.
 * @var WC_Email $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: customer name */
echo esc_html( sprintf( __( 'Hello %s,', 'plainclause-withdrawal-guarantee-notice' ), $statement['name'] ) ) . "\n\n";
/* translators: %s: date and time of submission */
echo esc_html( sprintf( __( 'This confirms that we received your withdrawal statement on %s. Its content:', 'plainclause-withdrawal-guarantee-notice' ), $statement['submitted_local'] ) ) . "\n\n";
echo esc_html__( 'I hereby withdraw from my contract for the following order:', 'plainclause-withdrawal-guarantee-notice' ) . "\n";
echo esc_html__( 'Name', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['name'] ) . "\n";
echo esc_html__( 'Order', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['order_ref'] ) . "\n";
echo esc_html__( 'Email', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['email'] ) . "\n";
if ( '' !== $statement['items'] ) {
	echo esc_html__( 'Items', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['items'] ) . "\n";
}
echo "\n" . esc_html__( 'We will contact you about the next steps, such as returning the goods and your refund.', 'plainclause-withdrawal-guarantee-notice' ) . "\n\n";
if ( $email->get_additional_content() ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $email->get_additional_content() ) ) ) . "\n\n";
}
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
