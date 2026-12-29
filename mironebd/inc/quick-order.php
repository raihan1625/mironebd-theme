<?php
/**
 * Quick Order module — one-click COD order form on product pages.
 * Separate module so a merchant can customize/white-label the order flow
 * without touching template files. Toggle + text via Customizer.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether quick order is enabled.
 */
function custom_theme_quick_order_enabled() {
	return class_exists( 'WooCommerce' ) && get_theme_mod( 'mironebd_quick_order', true );
}

/**
 * Whether a known tracking plugin is active. When one is, the theme's own
 * fbq/gtag events must stay silent or every Quick Order double-counts
 * (browser event without event_id never dedupes against the plugin's CAPI).
 * Detection is limited to known plugins — the Customizer toggle remains
 * the manual kill-switch for anything not listed.
 *
 * @return bool
 */
function custom_theme_tracking_plugin_active() {
	static $active = null;
	if ( null !== $active ) {
		return $active;
	}
	$active = defined( 'PYS_FREE_VERSION' ) || defined( 'PYS_PRO_VERSION' )
		|| defined( 'GTM4WP_VERSION' ) || class_exists( 'WC_Facebookcommerce' );
	if ( ! $active ) {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( function_exists( 'is_plugin_active' ) ) {
			$plugins = array(
				'pixelyoursite/pixelyoursite.php',
				'pixelyoursite-pro/pixelyoursite-pro.php',
				'facebook-for-woocommerce/facebook-for-woocommerce.php',
				'duracelltomi-google-tag-manager/duracelltomi-google-tag-manager-for-wordpress.php',
			);
			foreach ( $plugins as $plugin ) {
				if ( is_plugin_active( $plugin ) ) {
					$active = true;
					break;
				}
			}
		}
	}
	return $active;
}

/**
 * Configured delivery zones for the quick-order form — slug => label/amount.
 * A zero-amount zone still renders (free delivery is a real choice); the
 * whole field hides only when every rate is 0 — that is the off switch.
 *
 * @return array
 */
function custom_theme_qo_delivery_options() {
	$opts = array(
		'in'  => array(
			'label'  => get_theme_mod( 'mironebd_qo_dc_in_label', __( 'Inside Dhaka', 'custom-theme' ) ),
			'amount' => absint( get_theme_mod( 'mironebd_qo_dc_in', 60 ) ),
		),
		'out' => array(
			'label'  => get_theme_mod( 'mironebd_qo_dc_out_label', __( 'Outside Dhaka', 'custom-theme' ) ),
			'amount' => absint( get_theme_mod( 'mironebd_qo_dc_out', 120 ) ),
		),
	);
	if ( ! array_filter( wp_list_pluck( $opts, 'amount' ) ) ) {
		return array();
	}
	return $opts;
}

/**
 * Quick-order error text — reason-aware and Customizer-editable.
 *
 * @param string $reason 'variation' when the product option was not
 *                       chosen; anything else = field validation.
 * @return string
 */
function custom_theme_qo_error_message( $reason = '' ) {
	if ( 'busy' === $reason ) {
		$msg = get_theme_mod( 'mironebd_qo_error_busy', __( 'Too many order attempts — please wait a few minutes and try again.', 'custom-theme' ) );
		// A throttled real buyer needs a human route out — offer the
		// store phone instead of a dead end.
		$ph  = trim( (string) get_theme_mod( 'mironebd_phone_1', '' ) );
		if ( '' !== $ph && false === strpos( $msg, $ph ) ) {
			$msg .= ' ' . sprintf(
				/* translators: %s: store phone number */
				__( 'Or call %s to order by phone.', 'custom-theme' ),
				$ph
			);
		}
		return $msg;
	}
	if ( 'reload' === $reason ) {
		return get_theme_mod( 'mironebd_qo_error_reload', __( 'Please reload this page and try your order again.', 'custom-theme' ) );
	}
	if ( 'variation' === $reason ) {
		return get_theme_mod( 'mironebd_qo_error_variation', __( 'Please choose a product option (color/size) before placing your order.', 'custom-theme' ) );
	}
	if ( 'coupon' === $reason ) {
		return get_theme_mod( 'mironebd_qo_error_coupon', __( 'That offer code belongs to a different mobile number — use the number you spun the wheel with, or remove the code below and order anyway.', 'custom-theme' ) );
	}
	return get_theme_mod( 'mironebd_qo_error', __( 'Order could not be placed. Please check your name, a valid 11-digit mobile number, and a full delivery address (at least 15 characters — include house/road/area/district), then try again.', 'custom-theme' ) );
}

/**
 * Render the quick-order button + inline form on single product pages.
 */
function custom_theme_quick_order_button() {
	if ( ! custom_theme_quick_order_enabled() || ! is_product() ) {
		return;
	}
	global $product;
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}
	?>
	<div class="quick-order" id="quickOrder">
		<button type="button" class="btn btn-primary quick-order-toggle" id="quickOrderToggle">
			<?php echo esc_html( get_theme_mod( 'mironebd_qo_btn_text', __( 'Quick Order — Cash on Delivery', 'custom-theme' ) ) ); ?>
		</button>
		<?php
		// After a validation error the redirect reloads the page — keep the
		// form OPEN and pre-fill the submitted values so only the bad field
		// needs fixing. qo_reason carries which message to show.
		$qo_error   = isset( $_GET['qo'] ) && 'error' === $_GET['qo']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$qo_reason  = isset( $_GET['qo_reason'] ) ? sanitize_key( wp_unslash( $_GET['qo_reason'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$qo_prefill = array();
		if ( $qo_error && function_exists( 'WC' ) && WC()->session ) {
			$qo_prefill = (array) WC()->session->get( 'ct_qo_prefill', array() );
			WC()->session->set( 'ct_qo_prefill', null );
		}
		$qo_track = ( function_exists( 'custom_theme_trk_enabled' ) && custom_theme_trk_enabled() )
			|| ( (bool) get_theme_mod( 'mironebd_qo_events', true ) && ! custom_theme_tracking_plugin_active() );
		// 'server' = CAPI owns the Meta ATC/IC events — browser stays quiet
		// so each action counts once. 'browser' = pixel-only fallback.
		$qo_trk_mode = function_exists( 'custom_theme_trk_capi_active' ) && custom_theme_trk_capi_active() ? 'server' : 'browser';
		?>
		<form class="quick-order-form" id="quickOrderForm" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"<?php echo $qo_error ? '' : ' hidden'; ?>
			data-err-variation="<?php echo esc_attr( custom_theme_qo_error_message( 'variation' ) ); ?>"
			<?php if ( $qo_track ) : ?>
			data-track="1"
			data-trk-mode="<?php echo esc_attr( $qo_trk_mode ); ?>"
			data-pid="<?php echo esc_attr( $product->get_id() ); ?>"
			data-price="<?php echo esc_attr( $product->get_price() ); ?>"
			data-currency="<?php echo esc_attr( get_woocommerce_currency() ); ?>"
			data-name="<?php echo esc_attr( $product->get_name() ); ?>"
			<?php endif; ?>>
			<?php if ( $qo_error ) : ?>
				<p class="qo-error"><?php echo esc_html( custom_theme_qo_error_message( $qo_reason ) ); ?></p>
				<?php if ( 'coupon' === $qo_reason ) : ?>
					<button type="button" class="qo-drop-code" id="qoDropCode"><?php echo esc_html( get_theme_mod( 'mironebd_qo_drop_code', __( 'Remove the offer code', 'custom-theme' ) ) ); ?></button>
				<?php endif; ?>
			<?php endif; ?>
			<h4 class="qo-title"><?php echo esc_html( get_theme_mod( 'mironebd_qo_title', __( 'Quick Order', 'custom-theme' ) ) ); ?></h4>
			<p class="qo-product">
				<strong><?php echo esc_html( $product->get_name() ); ?></strong> —
				<?php echo wp_kses_post( $product->get_price_html() ); ?>
			</p>
			<input type="text" name="qo_name" placeholder="<?php esc_attr_e( 'Your Name *', 'custom-theme' ); ?>" value="<?php echo esc_attr( isset( $qo_prefill['name'] ) ? $qo_prefill['name'] : '' ); ?>" required>
			<input type="tel" name="qo_phone" placeholder="<?php esc_attr_e( 'Mobile Number (01XXXXXXXXX) *', 'custom-theme' ); ?>" value="<?php echo esc_attr( isset( $qo_prefill['phone'] ) ? $qo_prefill['phone'] : '' ); ?>" pattern="01[3-9][0-9]{8}" required>
			<?php if ( get_theme_mod( 'mironebd_qo_email', true ) ) : ?>
			<input type="email" name="qo_email" placeholder="<?php esc_attr_e( 'Email (optional)', 'custom-theme' ); ?>" value="<?php echo esc_attr( isset( $qo_prefill['email'] ) ? $qo_prefill['email'] : '' ); ?>">
			<?php endif; ?>
			<textarea name="qo_address" placeholder="<?php echo esc_attr( get_theme_mod( 'mironebd_qo_addr_ph', __( 'Full Delivery Address *', 'custom-theme' ) ) ); ?>" rows="3" required><?php echo esc_textarea( isset( $qo_prefill['address'] ) ? $qo_prefill['address'] : '' ); ?></textarea>
			<input type="text" name="qo_note" placeholder="<?php esc_attr_e( 'Order note (optional)', 'custom-theme' ); ?>" value="<?php echo esc_attr( isset( $qo_prefill['note'] ) ? $qo_prefill['note'] : '' ); ?>">
			<?php
			$qo_dc     = custom_theme_qo_delivery_options();
			$qo_dc_sel = isset( $qo_prefill['dc_zone'] ) ? $qo_prefill['dc_zone'] : 'out';
			if ( $qo_dc ) :
				?>
			<div class="qo-delivery">
				<span class="qo-dc-title"><?php echo esc_html( get_theme_mod( 'mironebd_qo_dc_label', __( 'Delivery charge', 'custom-theme' ) ) ); ?></span>
				<?php foreach ( $qo_dc as $zone => $d ) : ?>
				<label><input type="radio" name="qo_dc_zone" value="<?php echo esc_attr( $zone ); ?>"<?php checked( $qo_dc_sel, $zone ); ?> required> <?php echo esc_html( $d['label'] ); ?> — <?php echo $d['amount'] > 0 ? wp_kses_post( wc_price( $d['amount'] ) ) : esc_html__( 'Free', 'custom-theme' ); ?></label>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<input type="hidden" name="action" value="custom_theme_quick_order">
			<input type="hidden" name="product_id" value="<?php echo esc_attr( $product->get_id() ); ?>">
			<input type="hidden" name="qo_qty" id="qoQty" value="1">
			<?php if ( function_exists( 'custom_theme_attribution_fields' ) ) { custom_theme_attribution_fields(); } ?>
			<input type="text" name="qo_website" class="qo-hp" tabindex="-1" autocomplete="off">
			<input type="hidden" name="ct_ts" class="ct-ts" value="">
			<input type="hidden" name="ct_lead_id" class="ct-lead-id" value="">
			<input type="hidden" name="qo_coupon" id="qoCoupon" value="">
			<button type="submit" class="btn btn-primary qo-submit"><?php esc_html_e( 'Confirm Order', 'custom-theme' ); ?></button>
		</form>
	</div>
	<?php
}
add_action( 'woocommerce_after_add_to_cart_form', 'custom_theme_quick_order_button', 30 );

/**
 * Handle quick order submission → create a real WC order (COD).
 */
function custom_theme_quick_order_submit() {
	if ( ! custom_theme_quick_order_enabled() ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$ref = wp_get_referer() ? wp_get_referer() : home_url( '/' );

	// No nonce — LiteSpeed serves cached pages with expired ones, and this
	// endpoint only creates an order for the visitor themselves (no privilege
	// to forge). Honeypot + server validation stay as the spam gate.

	// Honeypot — bots fill this.
	if ( ! empty( $_POST['qo_website'] ) ) {
		wp_safe_redirect( $ref );
		exit;
	}

	// Honeypot stays a silent bounce — it only ever catches bots. The
	// layers a real visitor can trip (rate limit on a shared CGNAT IP,
	// a stale cached page missing ct_ts) run after $qo_fail exists so
	// they get a visible message and their typed values back instead of
	// a form that appears to "do nothing".
	if ( ! empty( $_POST['qo_website'] ) ) {
		wp_safe_redirect( $ref );
		exit;
	}

	$name    = isset( $_POST['qo_name'] ) ? sanitize_text_field( wp_unslash( $_POST['qo_name'] ) ) : '';
	$phone   = isset( $_POST['qo_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['qo_phone'] ) ) : '';
	$email   = isset( $_POST['qo_email'] ) ? sanitize_email( wp_unslash( $_POST['qo_email'] ) ) : '';
	$address = isset( $_POST['qo_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['qo_address'] ) ) : '';
	$note    = isset( $_POST['qo_note'] ) ? sanitize_text_field( wp_unslash( $_POST['qo_note'] ) ) : '';
	$pid     = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$qty     = isset( $_POST['qo_qty'] ) ? max( 1, absint( $_POST['qo_qty'] ) ) : 1;
	$dc_zone = isset( $_POST['qo_dc_zone'] ) ? sanitize_key( wp_unslash( $_POST['qo_dc_zone'] ) ) : '';
	$qo_coupon = isset( $_POST['qo_coupon'] ) ? sanitize_text_field( wp_unslash( $_POST['qo_coupon'] ) ) : '';

	// On any validation failure: stash typed values so the reopened form
	// shows them back, then bounce with the error flag. A guest without a
	// session cookie gets no session save at all — start the session first
	// or the prefill silently dies and the form comes back empty.
	$qo_fail = function ( $reason = 'fields' ) use ( $ref, $name, $phone, $email, $address, $note, $dc_zone ) {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set_customer_session_cookie( true );
			WC()->session->set(
				'ct_qo_prefill',
				array(
					'name'    => $name,
					'phone'   => $phone,
					'email'   => $email,
					'address' => $address,
					'note'    => $note,
					'dc_zone' => $dc_zone,
				)
			);
		}
		wp_safe_redirect( add_query_arg( array( 'qo' => 'error', 'qo_reason' => $reason ), $ref ) );
		exit;
	};

	// Anti-bot layers (inc/order-guard.php) — visible failure path with
	// prefill, not a silent bounce (see honeypot note above). The flood
	// cap counts every submit; the human-scale limit below runs only
	// after field validation, so retries fixing a bad field are free.
	if ( custom_theme_guard_flood_limited() ) {
		custom_theme_guard_bump_blocked();
		$qo_fail( 'busy' );
	}
	if ( ! custom_theme_guard_js_token_ok() ) {
		custom_theme_guard_bump_blocked();
		$qo_fail( 'reload' );
	}
	// Junk patterns (repeated-digit phone, letter-less name) — the generic
	// field message fits; no need to leak which layer caught it.
	if ( custom_theme_guard_junk( $name, $phone ) ) {
		custom_theme_guard_bump_blocked();
		$qo_fail();
	}

	// Address just needs enough real characters to be a usable delivery
	// address — 15+ non-whitespace chars. Count characters (Bangla-aware),
	// not words: comma-packed addresses must not under-count.
	$addr_len = function_exists( 'mb_strlen' )
		? mb_strlen( preg_replace( '/\s+/u', '', $address ) )
		: strlen( preg_replace( '/\s+/u', '', $address ) );

	if ( '' === $name || ! preg_match( '/^01[3-9][0-9]{8}$/', $phone ) || $addr_len < 15 || ! $pid ) {
		$qo_fail();
	}

	// When delivery zones are configured, a posted zone must match one of
	// them — a missing/tampered value silently under/over-charges the order.
	$dc_opts = custom_theme_qo_delivery_options();
	if ( $dc_opts && ! isset( $dc_opts[ $dc_zone ] ) ) {
		$qo_fail();
	}

	// Wheel coupon phone binding — the code belongs to the number typed
	// at spin time. Accepting it here would drop the discount silently at
	// apply-time, so bounce visibly: the buyer fixes the number or drops
	// the code, instead of paying full price believing they got the offer.
	if ( '' !== $qo_coupon && function_exists( 'custom_theme_wheel_enabled' ) && custom_theme_wheel_enabled() && function_exists( 'ct_wheel_coupon' ) ) {
		$qo_cpn = ct_wheel_coupon( $qo_coupon );
		if ( $qo_cpn ) {
			$qo_bound = (string) $qo_cpn->get_meta( '_ct_sw_phone' );
			if ( '' !== $qo_bound ) {
				$qo_norm = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $phone ) : $phone;
				if ( $qo_norm !== $qo_bound ) {
					$qo_fail( 'coupon' );
				}
			}
		}
	}

	$product = wc_get_product( $pid );
	if ( ! $product || ! $product->is_purchasable() ) {
		wp_safe_redirect( $ref );
		exit;
	}

	// Variable product — the chosen variation must be present and belong to
	// this parent, otherwise the order silently books the default product.
	// Fails with its own reason so the error can name the real problem.
	$order_product = $product;
	$order_args    = array();
	$vid           = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
	if ( $product->is_type( 'variable' ) ) {
		if ( ! $vid ) {
			$qo_fail( 'variation' );
		}
		$variation = wc_get_product( $vid );
		if ( ! $variation || ! $variation->is_type( 'variation' ) || (int) $variation->get_parent_id() !== (int) $product->get_id() || ! $variation->is_purchasable() ) {
			$qo_fail( 'variation' );
		}
		$order_product = $variation;
		$attrs         = array();
		foreach ( $_POST as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( 0 === strpos( $k, 'attribute_' ) && '' !== $v ) {
				$attrs[ sanitize_title( wp_unslash( $k ) ) ] = sanitize_text_field( wp_unslash( $v ) );
			}
		}
		if ( $attrs ) {
			$order_args['variation'] = $attrs;
		}
	}

	// Valid-attempt rate limit — counted only now that field validation
	// passed, so a real buyer fixing a short address never burns it.
	if ( custom_theme_guard_rate_limited() ) {
		custom_theme_guard_bump_blocked();
		$qo_fail( 'busy' );
	}

	// Phone+product duplicate window — same phone ordering the same product
	// again within the configured hours is a resubmit, not a new order.
	// Redirect to the existing order's thankyou: idempotent, no second
	// order, no second tracking event.
	$qo_dup = custom_theme_guard_recent_order( $phone, array_filter( array( $pid, $vid ) ) );
	if ( $qo_dup ) {
		custom_theme_guard_bump_blocked();
		// The resubmitter's pending lead is a converted customer — close
		// it so the abandoned list stops offering a callback on them.
		if ( function_exists( 'custom_theme_abandoned_mark_by_phone' ) ) {
			custom_theme_abandoned_mark_by_phone( $phone );
		}
		wp_safe_redirect( $qo_dup->get_checkout_order_received_url() );
		exit;
	}

	// Purchase-hold flags — deterministic bot signatures only visible in
	// the submit request (posted lead id, live counters). Held submits
	// skip the parity ATC + IC below AND stamp _ct_purchase_hold so the
	// Purchase event is withheld too — Meta sees nothing from a bot.
	$ct_lead = isset( $_POST['ct_lead_id'] ) ? sanitize_key( wp_unslash( $_POST['ct_lead_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$holds   = array();
	if ( ! preg_match( '/^[a-z0-9]{16,64}$/', $ct_lead ) ) {
		$holds[] = 'no_lead_id';
	}
	if ( function_exists( 'custom_theme_guard_flood_count' )
		&& custom_theme_guard_flood_count() >= max( 6, absint( get_theme_mod( 'mironebd_guard_ip_max', 5 ) ) * 2 ) ) {
		$holds[] = 'flood_ip';
	}
	if ( function_exists( 'custom_theme_abandoned_phone_posters' ) ) {
		$np = function_exists( 'custom_theme_courier_normalize_phone' ) ? custom_theme_courier_normalize_phone( $phone ) : '';
		if ( '' !== $np && custom_theme_abandoned_phone_posters( $np ) >= 3 ) {
			$holds[] = 'abd_flood';
		}
	}
	// Cross-IP burst — every per-IP layer above misses a distributed flood;
	// this product-scoped counter is the only signal that sees it.
	if ( function_exists( 'custom_theme_guard_burst_check' ) && custom_theme_guard_burst_check( $pid ) ) {
		$holds[] = 'burst_pid';
	}

	// Tracking parity with a normal checkout. admin-post.php never loads the
	// cart, so woocommerce_add_to_cart (AddToCart / CAPI pipelines) would
	// otherwise never fire for a quick order. Boot the cart, add the item so
	// the hook sees a real cart key, then remove it — the order is the cart.
	// Held submits skip the whole block — a bot's ATC/IC poisons Meta's
	// funnel learning the same way its Purchase would.
	if ( ! $holds ) {
		if ( function_exists( 'wc_load_cart' ) && ! WC()->cart ) {
			wc_load_cart();
		}
		if ( WC()->cart ) {
			$qo_cart_key = WC()->cart->add_to_cart(
				$pid,
				$qty,
				$vid,
				isset( $order_args['variation'] ) ? $order_args['variation'] : array()
			);
			if ( $qo_cart_key ) {
				WC()->cart->remove_cart_item( $qo_cart_key );
			}
		}

		// CAPI InitiateCheckout — admin-post is uncached, so the server event
		// fires once with the visitor's real IP/UA/cookies attached.
		if ( function_exists( 'custom_theme_trk_qo_initiate' ) ) {
			custom_theme_trk_qo_initiate( $order_product, $qty );
		}
	}

	$order = wc_create_order();
	$order->add_product( $order_product, $qty, $order_args );

	$addr = array(
		'first_name' => $name,
		'phone'      => $phone,
		'email'      => $email,
		'address_1'  => $address,
		'country'    => 'BD',
	);
	$order->set_address( $addr, 'billing' );
	$order->set_address( $addr, 'shipping' );

	// Delivery charge rides in as a real shipping line so the total,
	// invoice, emails and admin screens all show it like a WC checkout.
	if ( $dc_opts ) {
		$ship = new WC_Order_Item_Shipping();
		$ship->set_method_title(
			sprintf(
				'%s (%s)',
				get_theme_mod( 'mironebd_qo_dc_label', __( 'Delivery charge', 'custom-theme' ) ),
				$dc_opts[ $dc_zone ]['label']
			)
		);
		$ship->set_method_id( 'flat_rate' );
		$ship->set_total( (string) $dc_opts[ $dc_zone ]['amount'] );
		$order->add_item( $ship );
	}

	// Spin-wheel coupon — applies the win onto the order (discount,
	// free-delivery shipping zero, or free-gift line). Never blocks the
	// order; a rejected code just leaves a note.
	if ( '' !== $qo_coupon && function_exists( 'custom_theme_wheel_apply_order' ) ) {
		custom_theme_wheel_apply_order( $order, $qo_coupon, $phone );
	}

	if ( $note ) {
		$order->add_order_note(
			/* translators: %s: customer note */
			sprintf( __( 'Quick order note: %s', 'custom-theme' ), $note )
		);
	}

	$gateways = WC()->payment_gateways->get_available_payment_gateways();
	if ( isset( $gateways['cod'] ) ) {
		$order->set_payment_method( $gateways['cod'] );
	} else {
		$order->set_payment_method_title( __( 'Cash on Delivery (Quick Order)', 'custom-theme' ) );
	}

	$order->update_meta_data( '_order_source', 'quick_order' );

	// Computed above — the submit-request signals are stamped so
	// tracking.php withholds the Purchase event while the meta is set;
	// the stored _ct_purchase_event_id lets a later verified push reuse
	// the same ID.
	if ( $holds ) {
		$order->update_meta_data( '_ct_purchase_hold', implode( ',', $holds ) );
		$order->add_order_note( 'Purchase event held — suspected bot (' . implode( ', ', $holds ) . ').' );
	}

	// Audit trail — joins the order to its abandoned-lead history
	// (wp_ct_abandoned.session_key) and makes hold verification a query:
	// orders lacking this meta lacking _ct_purchase_hold = leaks (expect 0).
	if ( '' !== $ct_lead ) {
		$order->update_meta_data( '_ct_lead_id', $ct_lead );
	}

	if ( function_exists( 'custom_theme_capture_attribution' ) ) {
		custom_theme_capture_attribution( $order );
	}

	// admin-post.php runs in admin context, so Woo tags the order origin
	// "Web admin" — wrong: a storefront customer placed it. Rewrite it
	// truthfully: captured utm_source when present, else Direct.
	$order->delete_meta_data( '_wc_order_attribution_source_type' );
	$qo_utm_source = (string) $order->get_meta( '_utm_source' );
	$order->update_meta_data( '_wc_order_attribution_source_type', '' !== $qo_utm_source ? 'utm' : 'typein' );
	if ( '' !== $qo_utm_source ) {
		$order->update_meta_data( '_wc_order_attribution_utm_source', $qo_utm_source );
	}

	$order->calculate_totals();
	$order->update_status( 'processing', __( 'Quick order (COD form)', 'custom-theme' ) );

	// Fire the hook a real checkout produces — abandoned-capture conversion
	// rides it (custom_theme_abandoned_convert), and server-side tracking
	// plugins (Purchase / CAPI) treat the quick order like a checkout order.
	do_action( 'woocommerce_checkout_order_processed', $order->get_id(), array(), $order );

	// Send the buyer to the real order-received page — fires woocommerce_thankyou
	// so the Meta/GA4 Purchase event tracks COD quick orders too.
	wp_safe_redirect( $order->get_checkout_order_received_url() );
	exit;
}
add_action( 'admin_post_custom_theme_quick_order', 'custom_theme_quick_order_submit' );
add_action( 'admin_post_nopriv_custom_theme_quick_order', 'custom_theme_quick_order_submit' );

/**
 * Quick-order error notice — same reason-aware text as the inline banner.
 */
function custom_theme_quick_order_notice() {
	if ( isset( $_GET['qo'] ) && 'error' === $_GET['qo'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$reason = isset( $_GET['qo_reason'] ) ? sanitize_key( wp_unslash( $_GET['qo_reason'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wc_print_notice( custom_theme_qo_error_message( $reason ), 'error' );
	}
}
add_action( 'woocommerce_before_single_product', 'custom_theme_quick_order_notice', 5 );

/**
 * Purchase event on the order-received page for quick orders — fires the
 * same fbq / gtag / dataLayer calls a pasted pixel would on a normal
 * checkout. Skips non-quick orders so it never duplicates a plugin's own
 * Purchase tracking on regular checkouts.
 *
 * @param int $order_id Order id.
 */
function custom_theme_qo_purchase_event( $order_id ) {
	// Two modes: the native tracking module (inc/tracking.php) fires for
	// EVERY order — the browser half of the deduped CAPI pair. The legacy
	// mironebd_qo_events path stays QO-only for merchants using a pasted
	// pixel without the module.
	$trk = function_exists( 'custom_theme_trk_enabled' ) && custom_theme_trk_enabled();
	if ( ! $trk && ( ! get_theme_mod( 'mironebd_qo_events', true ) || custom_theme_tracking_plugin_active() ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order || ( ! $trk && 'quick_order' !== (string) $order->get_meta( '_order_source' ) ) ) {
		return;
	}
	// Once-guard — an order-received reload must not re-fire Purchase. The
	// deterministic eventID below gives Meta a dedupe key as a second line
	// of defense.
	if ( $order->get_meta( '_ct_qo_purchase_fired' ) ) {
		return;
	}
	// Held orders (submit-time bot signature) must not reach Meta through
	// the pixel either — a fired Purchase can never be retracted.
	if ( $order->get_meta( '_ct_purchase_hold' ) ) {
		return;
	}
	$items = array();
	foreach ( $order->get_items( 'line_item' ) as $item ) {
		$qty = max( 1, (int) $item->get_quantity() );
		$cid = (string) ( $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id() );
		// Match the server event's content_id scheme (ID vs catalog SKU).
		if ( $trk && function_exists( 'custom_theme_trk_content_id' ) ) {
			$p = $item->get_product();
			if ( $p ) {
				$cid = custom_theme_trk_content_id( $p );
			}
		}
		$items[] = array(
			'id'    => $cid,
			'qty'   => $qty,
			'price' => round( (float) $item->get_total() / $qty, 2 ),
		);
	}
	if ( ! $items ) {
		return;
	}
	// The module already stored ct-purchase-{id} at order creation — reuse
	// it so the browser event dedupes against the CAPI copy Meta received.
	$event_id = (string) $order->get_meta( '_ct_purchase_event_id' );
	if ( '' === $event_id ) {
		$event_id = $trk ? 'ct-purchase-' . $order->get_id() : 'qo-purchase-' . $order->get_order_number();
	}
	$order->update_meta_data( '_ct_qo_purchase_fired', 1 );
	$order->update_meta_data( '_ct_purchase_event_id', $event_id );
	$order->save();
	$payload = array(
		'orderId'  => (string) $order->get_order_number(),
		'eventId'  => $event_id,
		'value'    => (float) $order->get_total(),
		'currency' => (string) $order->get_currency(),
		'items'    => $items,
	);
	?>
	<script>
	(function () {
		var d = <?php echo wp_json_encode( $payload ); ?>;
		var ids = d.items.map(function (i) { return i.id; });
		var ga = d.items.map(function (i) { return { item_id: i.id, quantity: i.qty, price: i.price }; });
		try {
			if (window.fbq) { window.fbq('track', 'Purchase', { content_ids: ids, content_type: 'product', value: d.value, currency: d.currency }, { eventID: d.eventId }); }
			if (window.gtag) { window.gtag('event', 'purchase', { transaction_id: d.orderId, event_id: d.eventId, value: d.value, currency: d.currency, items: ga }); }
			if (window.dataLayer) { window.dataLayer.push({ event: 'purchase', event_id: d.eventId, ecommerce: { transaction_id: d.orderId, value: d.value, currency: d.currency, items: ga } }); }
		} catch (e) { /* pixel blocked — order already placed */ }
	})();
	</script>
	<?php
}
add_action( 'woocommerce_thankyou', 'custom_theme_qo_purchase_event' );
