<?php
/**
 * New withdrawal statement (HTML, to the shop).
 *
 * @package EWBGN
 * @var array    $statement     Statement data.
 * @var string   $email_heading Heading.
 * @var WC_Email $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
$ewbgn_order = $statement['order_id'] ? wc_get_order( (int) $statement['order_id'] ) : false;
?>
<p>
	<?php
	/* translators: %s: date and time of submission */
	echo esc_html( sprintf( __( 'A consumer confirmed a withdrawal on %s.', 'plainclause-withdrawal-guarantee-notice' ), $statement['submitted_local'] ) );
	?>
</p>
<?php EWBGN_Withdrawal::render_statement_table( $statement ); ?>
<p>
	<?php
	if ( $ewbgn_order ) {
		echo '<a href="' . esc_url( $ewbgn_order->get_edit_order_url() ) . '">' . esc_html__( 'Open the order', 'plainclause-withdrawal-guarantee-notice' ) . '</a>';
	} else {
		esc_html_e( 'The order number and email did not match an order automatically. Please check it manually.', 'plainclause-withdrawal-guarantee-notice' );
	}
	?>
</p>
<?php if ( 'no' === $statement['in_period'] ) : ?>
<p><strong><?php esc_html_e( 'This statement arrived after the withdrawal period configured in the plugin. Check the delivery date before you reply.', 'plainclause-withdrawal-guarantee-notice' ); ?></strong></p>
<?php endif; ?>
<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
