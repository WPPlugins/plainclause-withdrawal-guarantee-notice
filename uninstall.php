<?php
/**
 * Removes plugin data only if the merchant opted in (statements may be needed as evidence).
 *
 * @package EWBGN
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'ewbgn_delete_data', 'no' ) ) {
	return;
}

$ewbgn_ids = get_posts(
	array(
		'post_type'      => 'ewbgn_request',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $ewbgn_ids as $ewbgn_id ) {
	wp_delete_post( $ewbgn_id, true );
}

$ewbgn_options = array(
	'ewbgn_withdrawal_enabled',
	'ewbgn_withdrawal_page_id',
	'ewbgn_withdrawal_days',
	'ewbgn_period_start',
	'ewbgn_button_label',
	'ewbgn_confirm_label',
	'ewbgn_footer_link',
	'ewbgn_myaccount_button',
	'ewbgn_email_link',
	'ewbgn_require_order_match',
	'ewbgn_notice_enabled',
	'ewbgn_notice_image_id',
	'ewbgn_notice_display',
	'ewbgn_notice_thumb_width',
	'ewbgn_notice_locations',
	'ewbgn_delete_data',
	'woocommerce_ewbgn_customer_ack_settings',
	'woocommerce_ewbgn_admin_notice_settings',
);
foreach ( $ewbgn_options as $ewbgn_option ) {
	delete_option( $ewbgn_option );
}
