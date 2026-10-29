<?php
/**
 * Storage and admin list of withdrawal statements.
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Withdrawal statements are stored as a private custom post type.
 */
class EWBGN_Requests {

	const POST_TYPE = 'ewbgn_request';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_ewbgn_mark_processed', array( __CLASS__, 'mark_processed' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'meta_box' ) );
	}

	/**
	 * Registers the post type, shown under the WooCommerce menu.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Withdrawals', 'plainclause-withdrawal-guarantee-notice' ),
					'singular_name' => __( 'Withdrawal statement', 'plainclause-withdrawal-guarantee-notice' ),
					'menu_name'     => __( 'Withdrawals', 'plainclause-withdrawal-guarantee-notice' ),
					'all_items'     => __( 'Withdrawals', 'plainclause-withdrawal-guarantee-notice' ),
					'edit_item'     => __( 'Withdrawal statement', 'plainclause-withdrawal-guarantee-notice' ),
					'search_items'  => __( 'Search withdrawals', 'plainclause-withdrawal-guarantee-notice' ),
					'not_found'     => __( 'No withdrawal statements yet.', 'plainclause-withdrawal-guarantee-notice' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'woocommerce',
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array(
					'create_posts'       => 'do_not_allow',
					'edit_post'          => 'manage_woocommerce',
					'read_post'          => 'manage_woocommerce',
					'delete_post'        => 'manage_woocommerce',
					'edit_posts'         => 'manage_woocommerce',
					'edit_others_posts'  => 'manage_woocommerce',
					'delete_posts'       => 'manage_woocommerce',
					'publish_posts'      => 'manage_woocommerce',
					'read_private_posts' => 'manage_woocommerce',
				),
				'map_meta_cap'    => false,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	/**
	 * Saves a statement.
	 *
	 * @param array $data name, email, order_ref, order_id, items, comment, in_period ('yes'|'no'|'unknown').
	 * @return int Post ID or 0.
	 */
	public static function create( array $data ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				/* translators: 1: customer name, 2: order reference */
				'post_title'  => sprintf( __( '%1$s – order %2$s', 'plainclause-withdrawal-guarantee-notice' ), $data['name'], $data['order_ref'] ),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return 0;
		}
		$fields = array( 'name', 'email', 'order_ref', 'order_id', 'items', 'comment', 'in_period' );
		foreach ( $fields as $field ) {
			update_post_meta( $post_id, '_ewbgn_' . $field, isset( $data[ $field ] ) ? $data[ $field ] : '' );
		}
		update_post_meta( $post_id, '_ewbgn_submitted_gmt', gmdate( 'Y-m-d H:i:s' ) );
		update_post_meta( $post_id, '_ewbgn_status', 'received' );
		return (int) $post_id;
	}

	/**
	 * Reads a statement as an array.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function get( $post_id ) {
		$out = array( 'id' => (int) $post_id );
		foreach ( array( 'name', 'email', 'order_ref', 'order_id', 'items', 'comment', 'in_period', 'submitted_gmt', 'status' ) as $field ) {
			$out[ $field ] = (string) get_post_meta( $post_id, '_ewbgn_' . $field, true );
		}
		$out['submitted_local'] = $out['submitted_gmt'] ? get_date_from_gmt( $out['submitted_gmt'], 'Y-m-d H:i:s T' ) : '';
		return $out;
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		return array(
			'cb'              => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'title'           => __( 'Statement', 'plainclause-withdrawal-guarantee-notice' ),
			'ewbgn_order'     => __( 'Order', 'plainclause-withdrawal-guarantee-notice' ),
			'ewbgn_email'     => __( 'Email', 'plainclause-withdrawal-guarantee-notice' ),
			'ewbgn_submitted' => __( 'Submitted', 'plainclause-withdrawal-guarantee-notice' ),
			'ewbgn_in_period' => __( 'Within period', 'plainclause-withdrawal-guarantee-notice' ),
			'ewbgn_status'    => __( 'Status', 'plainclause-withdrawal-guarantee-notice' ),
		);
	}

	/**
	 * Renders a list table cell.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function column( $column, $post_id ) {
		$r = self::get( $post_id );
		switch ( $column ) {
			case 'ewbgn_order':
				$order = $r['order_id'] ? wc_get_order( (int) $r['order_id'] ) : false;
				if ( $order ) {
					echo '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>';
				} else {
					echo esc_html( $r['order_ref'] ) . ' <span class="description">(' . esc_html__( 'not matched', 'plainclause-withdrawal-guarantee-notice' ) . ')</span>';
				}
				break;
			case 'ewbgn_email':
				echo esc_html( $r['email'] );
				break;
			case 'ewbgn_submitted':
				echo esc_html( $r['submitted_local'] );
				break;
			case 'ewbgn_in_period':
				$labels = array(
					'yes'     => __( 'Yes', 'plainclause-withdrawal-guarantee-notice' ),
					'no'      => __( 'No – check', 'plainclause-withdrawal-guarantee-notice' ),
					'unknown' => __( 'Unknown', 'plainclause-withdrawal-guarantee-notice' ),
				);
				echo esc_html( isset( $labels[ $r['in_period'] ] ) ? $labels[ $r['in_period'] ] : $labels['unknown'] );
				break;
			case 'ewbgn_status':
				echo 'processed' === $r['status'] ? esc_html__( 'Processed', 'plainclause-withdrawal-guarantee-notice' ) : '<strong>' . esc_html__( 'New', 'plainclause-withdrawal-guarantee-notice' ) . '</strong>';
				break;
		}
	}

	/**
	 * Adds "Mark processed" and removes quick edit.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( self::POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		if ( 'processed' !== get_post_meta( $post->ID, '_ewbgn_status', true ) ) {
			$url                        = wp_nonce_url( admin_url( 'admin-post.php?action=ewbgn_mark_processed&post=' . $post->ID ), 'ewbgn_mark_processed_' . $post->ID );
			$actions['ewbgn_processed'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Mark processed', 'plainclause-withdrawal-guarantee-notice' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Handles "Mark processed".
	 */
	public static function mark_processed() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'ewbgn_mark_processed_' . $post_id );
		if ( ! current_user_can( 'manage_woocommerce' ) || self::POST_TYPE !== get_post_type( $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'plainclause-withdrawal-guarantee-notice' ) );
		}
		update_post_meta( $post_id, '_ewbgn_status', 'processed' );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . self::POST_TYPE ) );
		exit;
	}

	/**
	 * Read-only details box on the edit screen.
	 */
	public static function meta_box() {
		add_meta_box( 'ewbgn_details', __( 'Statement details', 'plainclause-withdrawal-guarantee-notice' ), array( __CLASS__, 'render_meta_box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Renders the details box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_meta_box( $post ) {
		$r    = self::get( $post->ID );
		$rows = array(
			__( 'Name', 'plainclause-withdrawal-guarantee-notice' )         => $r['name'],
			__( 'Email', 'plainclause-withdrawal-guarantee-notice' )        => $r['email'],
			__( 'Order', 'plainclause-withdrawal-guarantee-notice' )        => $r['order_ref'],
			__( 'Items', 'plainclause-withdrawal-guarantee-notice' )        => $r['items'],
			__( 'Comment', 'plainclause-withdrawal-guarantee-notice' )      => $r['comment'],
			__( 'Submitted', 'plainclause-withdrawal-guarantee-notice' )    => $r['submitted_local'],
		);
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:160px">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $value ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
