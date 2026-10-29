<?php
/**
 * The online withdrawal function (Article 11a of Directive 2011/83/EU).
 *
 * Flow: statement form -> review with "confirm withdrawal" -> record + acknowledgement email -> receipt page.
 *
 * @package EWBGN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end withdrawal function and its placements.
 */
class EWBGN_Withdrawal {

	const PENDING_TTL = 1800;
	const RATE_LIMIT  = 10;

	/**
	 * Validation errors for the current request.
	 *
	 * @var string[]
	 */
	private static $errors = array();

	/**
	 * Submitted (sanitised) form values for re-display.
	 *
	 * @var array
	 */
	private static $values = array();

	/**
	 * Statement waiting for confirmation: array( 'token' => string, 'data' => array ).
	 *
	 * @var array|null
	 */
	private static $pending = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'ewbgn_withdrawal_form', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'ewbgn_withdrawal_button', array( __CLASS__, 'button_shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		if ( ! EWBGN_Settings::is_on( 'ewbgn_withdrawal_enabled' ) ) {
			return;
		}
		if ( EWBGN_Settings::is_on( 'ewbgn_footer_link' ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'footer_link' ) );
		}
		if ( EWBGN_Settings::is_on( 'ewbgn_myaccount_button' ) ) {
			add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'my_account_action' ), 10, 2 );
			add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'order_details_button' ) );
		}
		if ( EWBGN_Settings::is_on( 'ewbgn_email_link' ) ) {
			add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email_link' ), 20, 4 );
		}
	}

	/**
	 * Front-end styles.
	 */
	public static function enqueue() {
		wp_register_style( 'ewbgn', EWBGN_URL . 'assets/css/ewbgn.css', array(), EWBGN_VERSION );
		wp_enqueue_style( 'ewbgn' );
	}

	/**
	 * Eligible order statuses for the withdrawal function.
	 *
	 * @return string[]
	 */
	public static function eligible_statuses() {
		return (array) apply_filters( 'ewbgn_eligible_order_statuses', array( 'processing', 'completed', 'on-hold' ) );
	}

	/**
	 * End of the withdrawal period for an order (Unix timestamp), or 0 if unknown.
	 *
	 * @param WC_Order $order Order.
	 * @return int
	 */
	public static function period_end( $order ) {
		$days  = max( 1, absint( EWBGN_Settings::get( 'ewbgn_withdrawal_days' ) ) );
		$start = null;
		if ( 'completed' === EWBGN_Settings::get( 'ewbgn_period_start' ) ) {
			$start = $order->get_date_completed();
		}
		if ( ! $start ) {
			$start = $order->get_date_created();
		}
		if ( ! $start ) {
			return 0;
		}
		$end = clone $start;
		$end->setTimezone( wp_timezone() );
		$end->modify( '+' . $days . ' days' );
		$end->setTime( 23, 59, 59 );
		return (int) apply_filters( 'ewbgn_withdrawal_period_end', $end->getTimestamp(), $order );
	}

	/**
	 * Whether the withdrawal function should be offered for an order.
	 *
	 * Orders that are not completed yet are always eligible (the period has not started).
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function is_eligible( $order ) {
		if ( ! $order || ! in_array( $order->get_status(), self::eligible_statuses(), true ) ) {
			return false;
		}
		if ( $order->get_meta( '_ewbgn_request_id' ) ) {
			return false;
		}
		if ( 'completed' !== $order->get_status() && 'completed' === EWBGN_Settings::get( 'ewbgn_period_start' ) ) {
			return true;
		}
		$end = self::period_end( $order );
		return $end && time() <= $end;
	}

	/**
	 * Finds an order by the reference a consumer typed.
	 *
	 * @param string $ref Order number as typed.
	 * @return WC_Order|null
	 */
	public static function find_order( $ref ) {
		$ref = ltrim( trim( $ref ), '#' );
		if ( '' === $ref ) {
			return null;
		}
		$found = apply_filters( 'ewbgn_find_order', null, $ref );
		if ( $found instanceof WC_Order ) {
			return $found;
		}
		if ( ctype_digit( $ref ) ) {
			$order = wc_get_order( (int) $ref );
			if ( $order instanceof WC_Order && (string) $order->get_order_number() === $ref ) {
				return $order;
			}
		}
		// Sequential order number plugins store the visible number in _order_number.
		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_order_number',
						'value' => $ref,
					),
				),
			)
		);
		return ! empty( $orders ) && $orders[0] instanceof WC_Order ? $orders[0] : null;
	}

	/**
	 * Orders of the logged-in customer that can be withdrawn from.
	 *
	 * @return WC_Order[]
	 */
	public static function customer_orders() {
		if ( ! is_user_logged_in() ) {
			return array();
		}
		$orders = wc_get_orders(
			array(
				'customer_id' => get_current_user_id(),
				'status'      => array_map(
					static function ( $s ) {
						return 'wc-' . $s;
					},
					self::eligible_statuses()
				),
				'limit'       => 20,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		return array_values( array_filter( $orders, array( __CLASS__, 'is_eligible' ) ) );
	}

	/**
	 * Processes form posts before output so we can redirect after the final step.
	 */
	public static function handle_post() {
		if ( empty( $_POST['ewbgn_step'] ) || ! EWBGN_Settings::is_on( 'ewbgn_withdrawal_enabled' ) ) {
			return;
		}
		$step = sanitize_key( wp_unslash( $_POST['ewbgn_step'] ) );

		if ( 'review' === $step ) {
			if ( ! isset( $_POST['ewbgn_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ewbgn_nonce'] ) ), 'ewbgn_review' ) ) {
				self::$errors[] = __( 'Your session expired. Please check your details and continue again.', 'plainclause-withdrawal-guarantee-notice' );
			}
			self::$values = array(
				'name'      => isset( $_POST['ewbgn_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ewbgn_name'] ) ) : '',
				'email'     => isset( $_POST['ewbgn_email'] ) ? sanitize_email( wp_unslash( $_POST['ewbgn_email'] ) ) : '',
				'order_ref' => isset( $_POST['ewbgn_order'] ) ? sanitize_text_field( wp_unslash( $_POST['ewbgn_order'] ) ) : '',
				'items'     => isset( $_POST['ewbgn_items'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ewbgn_items'] ) ) : '',
			);
			$honeypot     = isset( $_POST['ewbgn_website'] ) ? sanitize_text_field( wp_unslash( $_POST['ewbgn_website'] ) ) : '';
			if ( '' !== $honeypot ) {
				self::$errors[] = __( 'Your statement could not be processed.', 'plainclause-withdrawal-guarantee-notice' );
			}
			self::validate();
			if ( empty( self::$errors ) ) {
				// Lower case so the token survives sanitize_key() on the way back.
				$token = strtolower( wp_generate_password( 24, false ) );
				$data  = self::build_statement( self::$values );
				set_transient( 'ewbgn_pending_' . $token, $data, self::PENDING_TTL );
				self::$pending = array(
					'token' => $token,
					'data'  => $data,
				);
			}
			return;
		}

		if ( 'confirm' === $step ) {
			$token = isset( $_POST['ewbgn_token'] ) ? sanitize_key( wp_unslash( $_POST['ewbgn_token'] ) ) : '';
			if ( ! isset( $_POST['ewbgn_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ewbgn_nonce'] ) ), 'ewbgn_confirm_' . $token ) ) {
				self::$errors[] = __( 'Your session expired. Please fill in the form again.', 'plainclause-withdrawal-guarantee-notice' );
				return;
			}
			$data = get_transient( 'ewbgn_pending_' . $token );
			if ( ! is_array( $data ) ) {
				self::$errors[] = __( 'Your session expired. Please fill in the form again.', 'plainclause-withdrawal-guarantee-notice' );
				return;
			}
			if ( self::rate_limited() ) {
				self::$errors[] = __( 'Too many statements were sent from your connection. Please try again later or contact us by email.', 'plainclause-withdrawal-guarantee-notice' );
				return;
			}
			delete_transient( 'ewbgn_pending_' . $token );
			$request_id = self::submit( $data );
			if ( ! $request_id ) {
				self::$errors[] = __( 'Your statement could not be saved. Please contact us by email.', 'plainclause-withdrawal-guarantee-notice' );
				return;
			}
			$url = add_query_arg(
				array(
					'ewbgn_done' => $request_id,
					'ewbgn_key'  => self::receipt_key( $request_id ),
				),
				self::current_url()
			);
			wp_safe_redirect( $url );
			exit;
		}
	}

	/**
	 * Validates the statement fields.
	 */
	private static function validate() {
		$v = self::$values;
		if ( '' === $v['name'] ) {
			self::$errors[] = __( 'Please enter your name.', 'plainclause-withdrawal-guarantee-notice' );
		}
		if ( '' === $v['email'] || ! is_email( $v['email'] ) ) {
			self::$errors[] = __( 'Please enter a valid email address for your confirmation.', 'plainclause-withdrawal-guarantee-notice' );
		}
		if ( '' === $v['order_ref'] ) {
			self::$errors[] = __( 'Please enter your order number.', 'plainclause-withdrawal-guarantee-notice' );
		}
		if ( ! empty( self::$errors ) || ! EWBGN_Settings::is_on( 'ewbgn_require_order_match' ) ) {
			return;
		}
		$order = self::find_order( $v['order_ref'] );
		if ( ! $order || ! self::order_matches( $order, $v['email'] ) ) {
			self::$errors[] = __( 'We could not find an order with this number and email address. Please check both, or contact us by email.', 'plainclause-withdrawal-guarantee-notice' );
		}
	}

	/**
	 * Whether the order belongs to the person making the statement.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $email Email typed.
	 * @return bool
	 */
	private static function order_matches( $order, $email ) {
		if ( is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() ) {
			return true;
		}
		return 0 === strcasecmp( (string) $order->get_billing_email(), (string) $email );
	}

	/**
	 * Builds the statement data, including the matched order and the period check.
	 *
	 * @param array $values Sanitised form values.
	 * @return array
	 */
	private static function build_statement( array $values ) {
		$order     = self::find_order( $values['order_ref'] );
		$matched   = $order && self::order_matches( $order, $values['email'] );
		$in_period = 'unknown';
		if ( $matched ) {
			if ( 'completed' !== $order->get_status() && 'completed' === EWBGN_Settings::get( 'ewbgn_period_start' ) ) {
				$in_period = 'yes';
			} else {
				$end       = self::period_end( $order );
				$in_period = $end ? ( time() <= $end ? 'yes' : 'no' ) : 'unknown';
			}
		}
		return array(
			'name'      => $values['name'],
			'email'     => $values['email'],
			'order_ref' => $values['order_ref'],
			'order_id'  => $matched ? $order->get_id() : 0,
			'items'     => $values['items'],
			'comment'   => '',
			'in_period' => $in_period,
		);
	}

	/**
	 * Records a confirmed statement, links it to the order and sends the emails.
	 *
	 * @param array $data Statement data.
	 * @return int Request ID.
	 */
	private static function submit( array $data ) {
		$request_id = EWBGN_Requests::create( $data );
		if ( ! $request_id ) {
			return 0;
		}
		$order = $data['order_id'] ? wc_get_order( (int) $data['order_id'] ) : null;
		if ( $order ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: date and time, 2: statement ID */
					__( 'Withdrawal statement received on %1$s via the online withdrawal function (statement #%2$d).', 'plainclause-withdrawal-guarantee-notice' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
					$request_id
				)
			);
			$order->update_meta_data( '_ewbgn_request_id', $request_id );
			$order->save();
		}
		do_action( 'ewbgn_send_withdrawal_emails', $request_id );
		do_action( 'ewbgn_withdrawal_submitted', $request_id, $order );
		return $request_id;
	}

	/**
	 * Simple per-connection rate limit on confirmed statements (IP is only kept as a salted hash for one hour).
	 *
	 * @return bool
	 */
	private static function rate_limited() {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'ewbgn_rl_' . substr( wp_hash( $ip ), 0, 20 );
		$count = (int) get_transient( $key );
		if ( $count >= (int) apply_filters( 'ewbgn_rate_limit', self::RATE_LIMIT ) ) {
			return true;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return false;
	}

	/**
	 * Key that protects the receipt page from enumeration.
	 *
	 * @param int $request_id Request ID.
	 * @return string
	 */
	private static function receipt_key( $request_id ) {
		return substr( wp_hash( 'ewbgn_receipt_' . $request_id ), 0, 16 );
	}

	/**
	 * Current page URL without our query args.
	 *
	 * @return string
	 */
	private static function current_url() {
		$page = EWBGN_Settings::withdrawal_url();
		if ( '' !== $page ) {
			return $page;
		}
		return (string) get_permalink();
	}

	/**
	 * Renders the withdrawal function.
	 *
	 * @return string
	 */
	public static function shortcode() {
		if ( ! EWBGN_Settings::is_on( 'ewbgn_withdrawal_enabled' ) ) {
			return '';
		}
		ob_start();
		echo '<div class="ewbgn-withdrawal">';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The receipt is protected by its own key.
		if ( isset( $_GET['ewbgn_done'], $_GET['ewbgn_key'] ) ) {
			$id  = absint( $_GET['ewbgn_done'] );
			$key = sanitize_key( wp_unslash( $_GET['ewbgn_key'] ) );
			if ( $id && hash_equals( self::receipt_key( $id ), $key ) && EWBGN_Requests::POST_TYPE === get_post_type( $id ) ) {
				self::render_receipt( EWBGN_Requests::get( $id ) );
				echo '</div>';
				return (string) ob_get_clean();
			}
		}
		// phpcs:enable

		if ( self::$pending ) {
			self::render_review( self::$pending['token'], self::$pending['data'] );
		} else {
			self::render_form();
		}
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Renders validation errors.
	 */
	private static function render_errors() {
		if ( empty( self::$errors ) ) {
			return;
		}
		echo '<div class="ewbgn-errors" role="alert"><ul>';
		foreach ( self::$errors as $error ) {
			echo '<li>' . esc_html( $error ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Step 1: the online withdrawal statement.
	 */
	private static function render_form() {
		$values = wp_parse_args(
			self::$values,
			array(
				'name'      => '',
				'email'     => '',
				'order_ref' => '',
				'items'     => '',
			)
		);
		$orders = self::customer_orders();
		if ( is_user_logged_in() && '' === $values['email'] ) {
			$user            = wp_get_current_user();
			$values['email'] = $user->user_email;
			$values['name']  = trim( $user->first_name . ' ' . $user->last_name );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preselection only.
		$preselect = isset( $_GET['ewbgn_order'] ) ? sanitize_text_field( wp_unslash( $_GET['ewbgn_order'] ) ) : '';
		if ( '' === $values['order_ref'] && '' !== $preselect ) {
			$values['order_ref'] = $preselect;
		}

		self::render_errors();
		?>
		<form method="post" class="ewbgn-form" novalidate>
			<p class="ewbgn-intro"><?php esc_html_e( 'Use this form to tell us that you withdraw from your contract. After you check your details, you will confirm your withdrawal and receive an acknowledgement by email.', 'plainclause-withdrawal-guarantee-notice' ); ?></p>
			<p class="ewbgn-field">
				<label for="ewbgn_name"><?php esc_html_e( 'Your name', 'plainclause-withdrawal-guarantee-notice' ); ?> <span aria-hidden="true">*</span></label>
				<input type="text" id="ewbgn_name" name="ewbgn_name" required autocomplete="name" value="<?php echo esc_attr( $values['name'] ); ?>" />
			</p>
			<p class="ewbgn-field">
				<?php if ( ! empty( $orders ) ) : ?>
					<label for="ewbgn_order"><?php esc_html_e( 'Order', 'plainclause-withdrawal-guarantee-notice' ); ?> <span aria-hidden="true">*</span></label>
					<select id="ewbgn_order" name="ewbgn_order" required>
						<?php foreach ( $orders as $order ) : ?>
							<?php $number = (string) $order->get_order_number(); ?>
							<option value="<?php echo esc_attr( $number ); ?>" <?php selected( $values['order_ref'], $number ); ?>>
								<?php
								/* translators: 1: order number, 2: order date */
								echo esc_html( sprintf( __( 'Order #%1$s of %2$s', 'plainclause-withdrawal-guarantee-notice' ), $number, wc_format_datetime( $order->get_date_created() ) ) );
								?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<label for="ewbgn_order"><?php esc_html_e( 'Order number', 'plainclause-withdrawal-guarantee-notice' ); ?> <span aria-hidden="true">*</span></label>
					<input type="text" id="ewbgn_order" name="ewbgn_order" required value="<?php echo esc_attr( $values['order_ref'] ); ?>" />
				<?php endif; ?>
			</p>
			<p class="ewbgn-field">
				<label for="ewbgn_email"><?php esc_html_e( 'Email address for your confirmation', 'plainclause-withdrawal-guarantee-notice' ); ?> <span aria-hidden="true">*</span></label>
				<input type="email" id="ewbgn_email" name="ewbgn_email" required autocomplete="email" value="<?php echo esc_attr( $values['email'] ); ?>" />
				<span class="ewbgn-hint"><?php esc_html_e( 'Use the email address of your order if you can.', 'plainclause-withdrawal-guarantee-notice' ); ?></span>
			</p>
			<p class="ewbgn-field">
				<label for="ewbgn_items"><?php esc_html_e( 'Only part of the order? List the items (optional)', 'plainclause-withdrawal-guarantee-notice' ); ?></label>
				<textarea id="ewbgn_items" name="ewbgn_items" rows="3"><?php echo esc_textarea( $values['items'] ); ?></textarea>
			</p>
			<p class="ewbgn-hp" aria-hidden="true">
				<label for="ewbgn_website"><?php esc_html_e( 'Leave this field empty', 'plainclause-withdrawal-guarantee-notice' ); ?></label>
				<input type="text" id="ewbgn_website" name="ewbgn_website" tabindex="-1" autocomplete="off" value="" />
			</p>
			<input type="hidden" name="ewbgn_step" value="review" />
			<?php wp_nonce_field( 'ewbgn_review', 'ewbgn_nonce' ); ?>
			<p><button type="submit" class="button ewbgn-button"><?php esc_html_e( 'Continue', 'plainclause-withdrawal-guarantee-notice' ); ?></button></p>
		</form>
		<?php
	}

	/**
	 * Step 2: review and "confirm withdrawal".
	 *
	 * @param string $token Pending statement token.
	 * @param array  $data  Statement data.
	 */
	private static function render_review( $token, array $data ) {
		self::render_errors();
		?>
		<form method="post" class="ewbgn-form ewbgn-review">
			<h3><?php esc_html_e( 'Check your withdrawal statement', 'plainclause-withdrawal-guarantee-notice' ); ?></h3>
			<p><?php esc_html_e( 'I hereby withdraw from my contract for the following order:', 'plainclause-withdrawal-guarantee-notice' ); ?></p>
			<?php self::render_statement_table( $data ); ?>
			<input type="hidden" name="ewbgn_step" value="confirm" />
			<input type="hidden" name="ewbgn_token" value="<?php echo esc_attr( $token ); ?>" />
			<?php wp_nonce_field( 'ewbgn_confirm_' . $token, 'ewbgn_nonce' ); ?>
			<p><button type="submit" class="button ewbgn-button ewbgn-confirm"><?php echo esc_html( EWBGN_Settings::confirm_label() ); ?></button></p>
			<p><a href="<?php echo esc_url( self::current_url() ); ?>"><?php esc_html_e( 'Change my details', 'plainclause-withdrawal-guarantee-notice' ); ?></a></p>
		</form>
		<?php
	}

	/**
	 * Receipt shown after confirmation.
	 *
	 * @param array $r Stored statement.
	 */
	private static function render_receipt( array $r ) {
		?>
		<div class="ewbgn-receipt" role="status">
			<h3><?php esc_html_e( 'Your withdrawal statement has been received', 'plainclause-withdrawal-guarantee-notice' ); ?></h3>
			<p>
				<?php
				/* translators: 1: date and time of submission, 2: email address */
				echo esc_html( sprintf( __( 'We received it on %1$s. An acknowledgement with its content has been sent to %2$s.', 'plainclause-withdrawal-guarantee-notice' ), $r['submitted_local'], $r['email'] ) );
				?>
			</p>
			<?php self::render_statement_table( $r ); ?>
		</div>
		<?php
	}

	/**
	 * Statement summary table.
	 *
	 * @param array $data Statement data.
	 */
	public static function render_statement_table( array $data ) {
		$rows = array(
			__( 'Name', 'plainclause-withdrawal-guarantee-notice' )  => $data['name'],
			__( 'Order', 'plainclause-withdrawal-guarantee-notice' ) => $data['order_ref'],
			__( 'Email', 'plainclause-withdrawal-guarantee-notice' ) => $data['email'],
		);
		if ( '' !== $data['items'] ) {
			$rows[ __( 'Items', 'plainclause-withdrawal-guarantee-notice' ) ] = $data['items'];
		}
		echo '<table class="ewbgn-statement"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $value ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Button shortcode: [ewbgn_withdrawal_button].
	 *
	 * @return string
	 */
	public static function button_shortcode() {
		$url = EWBGN_Settings::withdrawal_url();
		if ( '' === $url || ! EWBGN_Settings::is_on( 'ewbgn_withdrawal_enabled' ) ) {
			return '';
		}
		return '<a class="button ewbgn-button" href="' . esc_url( $url ) . '">' . esc_html( EWBGN_Settings::button_label() ) . '</a>';
	}

	/**
	 * Footer link, so the function is available on every page.
	 */
	public static function footer_link() {
		$url = EWBGN_Settings::withdrawal_url();
		if ( '' === $url ) {
			return;
		}
		echo '<p class="ewbgn-footer-link"><a href="' . esc_url( $url ) . '">' . esc_html( EWBGN_Settings::button_label() ) . '</a></p>';
	}

	/**
	 * Adds the button to eligible orders in My Account > Orders.
	 *
	 * @param array    $actions Actions.
	 * @param WC_Order $order   Order.
	 * @return array
	 */
	public static function my_account_action( $actions, $order ) {
		$url = EWBGN_Settings::withdrawal_url();
		if ( '' !== $url && self::is_eligible( $order ) ) {
			$actions['ewbgn_withdraw'] = array(
				'url'  => add_query_arg( 'ewbgn_order', rawurlencode( (string) $order->get_order_number() ), $url ),
				'name' => EWBGN_Settings::button_label(),
			);
		}
		return $actions;
	}

	/**
	 * Button on the order details page for eligible orders.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function order_details_button( $order ) {
		$url = EWBGN_Settings::withdrawal_url();
		if ( '' === $url || ! self::is_eligible( $order ) || ! is_account_page() ) {
			return;
		}
		$url = add_query_arg( 'ewbgn_order', rawurlencode( (string) $order->get_order_number() ), $url );
		echo '<p class="ewbgn-order-button"><a class="button ewbgn-button" href="' . esc_url( $url ) . '">' . esc_html( EWBGN_Settings::button_label() ) . '</a></p>';
	}

	/**
	 * Link in customer order emails.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Whether the email goes to the admin.
	 * @param bool     $plain_text    Plain text email.
	 * @param WC_Email $email         Email object.
	 */
	public static function email_link( $order, $sent_to_admin, $plain_text, $email = null ) {
		$ids = (array) apply_filters( 'ewbgn_email_link_ids', array( 'customer_processing_order', 'customer_completed_order', 'customer_on_hold_order' ) );
		if ( $sent_to_admin || ! $email || ! in_array( $email->id, $ids, true ) ) {
			return;
		}
		$url = EWBGN_Settings::withdrawal_url();
		if ( '' === $url ) {
			return;
		}
		$url  = add_query_arg( 'ewbgn_order', rawurlencode( (string) $order->get_order_number() ), $url );
		$text = __( 'You can withdraw from this contract online:', 'plainclause-withdrawal-guarantee-notice' );
		if ( $plain_text ) {
			echo "\n" . esc_html( $text ) . ' ' . esc_html( EWBGN_Settings::button_label() ) . ': ' . esc_url_raw( $url ) . "\n";
			return;
		}
		echo '<p class="ewbgn-email-link">' . esc_html( $text ) . ' <a href="' . esc_url( $url ) . '">' . esc_html( EWBGN_Settings::button_label() ) . '</a></p>';
	}
}
