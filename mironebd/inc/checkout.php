<?php
/**
 * Checkout module — every billing/order field is hidable + editable.
 * Customize > Checkout: per-field visibility (default / optional /
 * required / hidden), custom label, custom placeholder.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editable field map: key => [ group, default visibility, default label ].
 * Used by both the Customizer (inc/customizer.php) and the filter below.
 */
function custom_theme_checkout_field_map() {
	return array(
		'billing_first_name' => array( 'billing', 'default', __( 'First name', 'custom-theme' ) ),
		'billing_last_name'  => array( 'billing', 'default', __( 'Last name', 'custom-theme' ) ),
		'billing_company'    => array( 'billing', 'hidden', __( 'Company name', 'custom-theme' ) ),
		'billing_country'    => array( 'billing', 'default', __( 'Country / Region', 'custom-theme' ) ),
		'billing_address_1'  => array( 'billing', 'default', __( 'Street address', 'custom-theme' ) ),
		'billing_address_2'  => array( 'billing', 'default', __( 'Address line 2', 'custom-theme' ) ),
		'billing_city'       => array( 'billing', 'default', __( 'Town / City', 'custom-theme' ) ),
		'billing_state'      => array( 'billing', 'default', __( 'District / City', 'custom-theme' ) ),
		'billing_postcode'   => array( 'billing', 'default', __( 'Postcode / ZIP', 'custom-theme' ) ),
		'billing_phone'      => array( 'billing', 'required', __( 'Mobile Number', 'custom-theme' ) ),
		'billing_email'      => array( 'billing', 'default', __( 'Email address', 'custom-theme' ) ),
		'order_comments'     => array( 'order', 'default', __( 'Order Notes (optional)', 'custom-theme' ) ),
	);
}

/**
 * Apply per-field visibility + label + placeholder settings.
 *
 * @param array $fields Checkout fields.
 * @return array
 */
function custom_theme_checkout_fields( $fields ) {
	foreach ( custom_theme_checkout_field_map() as $key => $conf ) {
		list( $group, , $default_label ) = $conf;

		$vis   = get_theme_mod( "cf_{$key}_vis", $conf[1] );
		$label = get_theme_mod( "cf_{$key}_label", '' );
		$ph    = get_theme_mod( "cf_{$key}_ph", '' );
		$width = get_theme_mod( "cf_{$key}_width", 'default' );

		if ( 'hidden' === $vis ) {
			unset( $fields[ $group ][ $key ] );
			continue;
		}
		if ( ! isset( $fields[ $group ][ $key ] ) ) {
			continue;
		}

		if ( 'required' === $vis ) {
			$fields[ $group ][ $key ]['required'] = true;
		} elseif ( 'optional' === $vis ) {
			$fields[ $group ][ $key ]['required'] = false;
		}

		if ( 'default' !== $width ) {
			// Merge — never replace — so WC keeps validate-required,
			// address-field and update_totals_on_change classes.
			$existing = isset( $fields[ $group ][ $key ]['class'] ) ? (array) $fields[ $group ][ $key ]['class'] : array();
			$existing = array_diff( $existing, array( 'form-row-first', 'form-row-last', 'form-row-wide' ) );
			$existing[] = 'form-row-' . $width;
			$fields[ $group ][ $key ]['class'] = array_values( $existing );
		}

		if ( '' !== $label ) {
			$fields[ $group ][ $key ]['label'] = $label;
		} else {
			$fields[ $group ][ $key ]['label'] = $default_label;
		}
		if ( '' !== $ph ) {
			$fields[ $group ][ $key ]['placeholder'] = $ph;
		}
	}
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'custom_theme_checkout_fields' );

/**
 * Guarantee billing_country in posted data — a hidden country field (or an
 * aggressive optimizer) must never blank it, since shipping-zone and
 * validation logic depend on it.
 *
 * @param array $data Posted checkout data.
 * @return array
 */
function custom_theme_checkout_posted_country( $data ) {
	if ( empty( $data['billing_country'] ) ) {
		$data['billing_country'] = 'BD';
	}
	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'custom_theme_checkout_posted_country' );

/**
 * Billing-only shipping mode (Customizer > Checkout). Forces WC to ship to
 * the billing address, which removes the separate shipping-fields section —
 * the requirement behind "Please enter an address to continue" when shipping
 * fields are never filled.
 */
function custom_theme_ship_to_billing_only( $value ) {
	if ( get_theme_mod( 'cf_ship_to_billing', true ) ) {
		return 'billing_only';
	}
	return $value;
}
add_filter( 'pre_option_woocommerce_ship_to_destination', 'custom_theme_ship_to_billing_only' );

/**
 * Place-order button text from Customizer.
 */
function custom_theme_order_button_text() {
	return get_theme_mod( 'mironebd_co_place_order', __( 'Place Order', 'custom-theme' ) );
}
add_filter( 'woocommerce_order_button_text', 'custom_theme_order_button_text' );

/**
 * Body class for checkout layout choice.
 *
 * @param array $classes Body classes.
 * @return array
 */
function custom_theme_checkout_layout_class( $classes ) {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		$classes[] = 'stacked' === get_theme_mod( 'mironebd_co_layout', 'two-column' )
			? 'checkout-stacked'
			: 'checkout-columns';
	}
	return $classes;
}
add_filter( 'body_class', 'custom_theme_checkout_layout_class' );

/**
 * Product thumbnail beside the item name in the checkout order-review table.
 * Runs only on checkout — the cart page keeps its own thumbnail column and
 * mini-cart widgets are untouched. WooCommerce defines WOOCOMMERCE_CHECKOUT
 * during update_order_review AJAX, so is_checkout() also matches there.
 */
function custom_theme_checkout_item_thumb( $name, $cart_item ) {
	if ( ! is_checkout() || ! get_theme_mod( 'cf_show_thumbs', true ) ) {
		return $name;
	}
	$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
	if ( ! $product instanceof WC_Product ) {
		return $name;
	}
	$size = (int) get_theme_mod( 'cf_thumb_size', 48 );
	return '<span class="ct-checkout-thumb">' . $product->get_image( array( $size, $size ) ) . '</span>' . $name;
}
add_filter( 'woocommerce_cart_item_name', 'custom_theme_checkout_item_thumb', 10, 2 );

/**
 * Editable cart on the checkout order review — qty input + remove link.
 * Replaces the static "× N" quantity text when the feature is enabled.
 */
function custom_theme_checkout_item_qty( $html, $cart_item, $cart_item_key ) {
	if ( ! is_checkout() || ! get_theme_mod( 'cf_edit_cart', true ) ) {
		return $html;
	}
	$qty = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
	return '<span class="ct-checkout-qtywrap">'
		. '<input type="number" class="ct-checkout-qty input-text qty" value="' . esc_attr( $qty ) . '" min="0" step="1" data-key="' . esc_attr( $cart_item_key ) . '" aria-label="' . esc_attr__( 'Quantity', 'custom-theme' ) . '">'
		. '<a href="#" class="ct-checkout-remove" data-key="' . esc_attr( $cart_item_key ) . '" aria-label="' . esc_attr__( 'Remove item', 'custom-theme' ) . '">&times;</a>'
		. '</span>';
}
add_filter( 'woocommerce_checkout_cart_item_quantity', 'custom_theme_checkout_item_qty', 10, 3 );

/**
 * AJAX: update quantity / remove an item straight from the checkout page.
 * Session-scoped only — the key must exist in the visitor's own cart.
 * No nonce (LiteSpeed-cached pages serve stale ones); cart contents are
 * low-sensitivity, session-bound data.
 */
function custom_theme_checkout_cart_update() {
	if ( ! function_exists( 'WC' ) ) {
		wp_send_json_error();
	}
	if ( ! WC()->cart ) {
		wc_load_cart();
	}
	if ( ! WC()->cart ) {
		wp_send_json_error();
	}

	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$qty = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : null;

	if ( ! isset( WC()->cart->get_cart()[ $key ] ) ) {
		wp_send_json_error();
	}

	if ( null === $qty || 0 === $qty ) {
		WC()->cart->remove_cart_item( $key );
	} else {
		WC()->cart->set_quantity( $key, $qty, true );
	}

	wp_send_json_success( array( 'count' => WC()->cart->get_cart_contents_count() ) );
}
add_action( 'wp_ajax_ct_checkout_cart', 'custom_theme_checkout_cart_update' );
add_action( 'wp_ajax_nopriv_ct_checkout_cart', 'custom_theme_checkout_cart_update' );

/**
 * Validate billing_phone as a BD mobile number (013–019 + 8 digits = 11
 * total) at checkout submit — blocks fake/wrong numbers on COD orders.
 * Only enforced when the toggle is on and the order's country is BD/empty.
 */
function custom_theme_checkout_phone_validation() {
	if ( ! get_theme_mod( 'cf_bd_phone', true ) ) {
		return;
	}
	$phone   = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$country = isset( $_POST['billing_country'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_country'] ) ) : 'BD'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( '' !== $country && 'BD' !== $country ) {
		return;
	}
	if ( ! preg_match( '/^01[3-9][0-9]{8}$/', $phone ) ) {
		wc_add_notice( __( 'Please enter a valid 11-digit Bangladeshi mobile number (e.g. 017XXXXXXXX).', 'custom-theme' ), 'error' );
	}
}
add_action( 'woocommerce_checkout_process', 'custom_theme_checkout_phone_validation' );
