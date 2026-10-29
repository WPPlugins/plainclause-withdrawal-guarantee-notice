<?php
/**
 * New withdrawal statement (plain text, to the shop).
 *
 * @package EWBGN
 * @var array    $statement     Statement data.
 * @var string   $email_heading Heading.
 * @var WC_Email $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: date and time of submission */
echo esc_html( sprintf( __( 'A consumer confirmed a withdrawal on %s.', 'plainclause-withdrawal-guarantee-notice' ), $statement['submitted_local'] ) ) . "\n\n";
echo esc_html__( 'Name', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['name'] ) . "\n";
echo esc_html__( 'Order', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['order_ref'] ) . "\n";
echo esc_html__( 'Email', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['email'] ) . "\n";
if ( '' !== $statement['items'] ) {
	echo esc_html__( 'Items', 'plainclause-withdrawal-guarantee-notice' ) . ': ' . esc_html( $statement['items'] ) . "\n";
}
if ( 'no' === $statement['in_period'] ) {
	echo "\n" . esc_html__( 'This statement arrived after the withdrawal period configured in the plugin. Check the delivery date before you reply.', 'plainclause-withdrawal-guarantee-notice' ) . "\n";
}
echo "\n" . wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
