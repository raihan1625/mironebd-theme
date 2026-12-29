<?php
/**
 * Theme Customizer: every brand element editable via Appearance > Customize.
 * Defaults mirror the live mironebd.com site so the theme looks identical
 * out-of-the-box, and can be white-labeled on any future site.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize a text field, keeping HTML out.
 */
function custom_theme_sanitize_text( $value ) {
	return sanitize_text_field( $value );
}

/**
 * Sanitize checkbox.
 */
function custom_theme_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * Register Customizer settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function custom_theme_customize_register( $wp_customize ) {

	$wp_customize->get_setting( 'blogname' )->transport         = 'postMessage';
	$wp_customize->get_setting( 'blogdescription' )->transport  = 'postMessage';

	/*
	|----------------------------------------------------------------------
	| Panel: Site Identity / Header
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_topbar',
		array(
			'title'    => __( 'Top Bar & Header', 'custom-theme' ),
			'priority' => 25,
		)
	);

	$wp_customize->add_setting(
		'mironebd_topbar_text',
		array(
			'default'           => __( 'FREE SHIPPING FOR ALL ORDERS OF 5000TK', 'custom-theme' ),
			'sanitize_callback' => 'custom_theme_sanitize_text',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'mironebd_topbar_text',
		array(
			'label'   => __( 'Top bar notice text', 'custom-theme' ),
			'section' => 'custom_theme_topbar',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mironebd_sticky_header',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_sticky_header',
		array(
			'label'   => __( 'Sticky header on scroll', 'custom-theme' ),
			'section' => 'custom_theme_topbar',
			'type'    => 'checkbox',
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: Contact Info
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_contact',
		array(
			'title'    => __( 'Contact Info', 'custom-theme' ),
			'priority' => 26,
		)
	);

	$contact_fields = array(
		'mironebd_phone_1' => array( __( 'Phone 1', 'custom-theme' ), '' ),
		'mironebd_phone_2' => array( __( 'Phone 2', 'custom-theme' ), '' ),
		'mironebd_email'   => array( __( 'Email', 'custom-theme' ), '' ),
		'mironebd_address' => array( __( 'Address', 'custom-theme' ), '' ),
	);
	foreach ( $contact_fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $field[1],
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $field[0],
				'section' => 'custom_theme_contact',
				'type'    => ( 'mironebd_address' === $id ) ? 'textarea' : 'text',
			)
		);
	}

	/*
	|----------------------------------------------------------------------
	| Section: Social Links
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_social',
		array(
			'title'    => __( 'Social Links', 'custom-theme' ),
			'priority' => 27,
		)
	);

	$social_fields = array(
		'mironebd_facebook'  => array( __( 'Facebook URL', 'custom-theme' ), '' ),
		'mironebd_instagram' => array( __( 'Instagram URL', 'custom-theme' ), '' ),
		'mironebd_tiktok'    => array( __( 'TikTok URL', 'custom-theme' ), '' ),
		'mironebd_youtube'   => array( __( 'YouTube URL', 'custom-theme' ), '' ),
	);
	foreach ( $social_fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $field[1],
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $field[0],
				'section' => 'custom_theme_social',
				'type'    => 'url',
			)
		);
	}

	/*
	|----------------------------------------------------------------------
	| Section: Colors
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_setting(
		'mironebd_primary_color',
		array(
			'default'           => '#ff9b05',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mironebd_primary_color',
			array(
				'label'   => __( 'Primary color (brand accent)', 'custom-theme' ),
				'section' => 'colors',
			)
		)
	);

	$wp_customize->add_setting(
		'mironebd_secondary_color',
		array(
			'default'           => '#1a1a1a',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mironebd_secondary_color',
			array(
				'label'   => __( 'Dark color (topbar / footer / buttons)', 'custom-theme' ),
				'section' => 'colors',
			)
		)
	);

	$more_colors = array(
		'mironebd_text_color'     => array( __( 'Body text color', 'custom-theme' ), '#333333' ),
		'mironebd_sale_color'     => array( __( 'Sale badge color', 'custom-theme' ), '#d5222b' ),
		'mironebd_btn_bg'         => array( __( 'Button background', 'custom-theme' ), '#1a1a1a' ),
		'mironebd_btn_text'       => array( __( 'Button text color', 'custom-theme' ), '#ffffff' ),
		'mironebd_footer_bg'      => array( __( 'Footer background', 'custom-theme' ), '#1a1a1a' ),
		'mironebd_footer_text'    => array( __( 'Footer text color', 'custom-theme' ), '#b3b3b3' ),
	);
	foreach ( $more_colors as $id => $c ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $c[1],
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$id,
				array(
					'label'   => $c[0],
					'section' => 'colors',
				)
			)
		);
	}

	/*
	|----------------------------------------------------------------------
	| Section: Typography & Layout
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_typography',
		array(
			'title'    => __( 'Typography & Layout', 'custom-theme' ),
			'priority' => 24,
		)
	);

	$wp_customize->add_setting(
		'mironebd_font_family',
		array(
			'default'           => 'poppins',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_font_family',
		array(
			'label'   => __( 'Font family', 'custom-theme' ),
			'section' => 'custom_theme_typography',
			'type'    => 'select',
			'choices' => array(
				'poppins'       => 'Poppins (default)',
				'inter'         => 'Inter',
				'roboto'        => 'Roboto',
				'hind-siliguri' => 'Hind Siliguri (Bangla)',
				'noto-bengali'  => 'Noto Sans Bengali',
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_base_font_size',
		array(
			'default'           => 14,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_base_font_size',
		array(
			'label'       => __( 'Base font size (px)', 'custom-theme' ),
			'section'     => 'custom_theme_typography',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 12, 'max' => 18 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_container_width',
		array(
			'default'           => 1300,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_container_width',
		array(
			'label'       => __( 'Site container width (px)', 'custom-theme' ),
			'section'     => 'custom_theme_typography',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1100, 'max' => 1900, 'step' => 20 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_full_width',
		array(
			'default'           => false,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_full_width',
		array(
			'label'       => __( 'Full-width layout', 'custom-theme' ),
			'description' => __( 'Removes the side gaps — the site stretches to the screen edge (container width is then ignored).', 'custom-theme' ),
			'section'     => 'custom_theme_typography',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_border_radius',
		array(
			'default'           => 6,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_border_radius',
		array(
			'label'       => __( 'Corner radius (px) — cards, buttons, inputs', 'custom-theme' ),
			'section'     => 'custom_theme_typography',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 20 ),
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: Hero Slider (3 slides)
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_hero',
		array(
			'title'    => __( 'Hero Slider', 'custom-theme' ),
			'priority' => 28,
		)
	);

	$slide_defaults = array(
		1 => array(
			'image'    => 'https://mironebd.com/wp-content/uploads/2025/02/IMG_2731-768x389.jpg',
			'title'    => __( 'Premium Bags & Accessories', 'custom-theme' ),
			'subtitle' => __( 'Shop the MirOne collection', 'custom-theme' ),
			'btn_text' => __( 'Shop Now', 'custom-theme' ),
			'btn_link' => '/shop/',
		),
		2 => array(
			'image'    => 'https://mironebd.com/wp-content/uploads/2025/02/MO-3.1-768x512.jpg',
			'title'    => __( 'You Are Unique', 'custom-theme' ),
			'subtitle' => __( 'Leather goods, crafted for you', 'custom-theme' ),
			'btn_text' => __( 'Explore', 'custom-theme' ),
			'btn_link' => '/product-category/leather-wallet/',
		),
		3 => array(
			'image'    => '',
			'title'    => '',
			'subtitle' => '',
			'btn_text' => __( 'Shop Now', 'custom-theme' ),
			'btn_link' => '/shop/',
		),
	);

	foreach ( $slide_defaults as $i => $slide ) {
		$wp_customize->add_setting(
			"mironebd_hero_{$i}_image",
			array(
				'default'           => $slide['image'],
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Image_Control(
				$wp_customize,
				"mironebd_hero_{$i}_image",
				array(
					/* translators: %d: slide number */
					'label'   => sprintf( __( 'Slide %d — Image', 'custom-theme' ), $i ),
					'section' => 'custom_theme_hero',
				)
			)
		);

		foreach ( array( 'title', 'subtitle', 'btn_text', 'btn_link' ) as $key ) {
			$labels = array(
				'title'    => __( 'Heading', 'custom-theme' ),
				'subtitle' => __( 'Sub-heading', 'custom-theme' ),
				'btn_text' => __( 'Button text', 'custom-theme' ),
				'btn_link' => __( 'Button link (URL)', 'custom-theme' ),
			);
			$wp_customize->add_setting(
				"mironebd_hero_{$i}_{$key}",
				array(
					'default'           => $slide[ $key ],
					'sanitize_callback' => ( 'btn_link' === $key ) ? 'esc_url_raw' : 'custom_theme_sanitize_text',
				)
			);
			$wp_customize->add_control(
				"mironebd_hero_{$i}_{$key}",
				array(
					/* translators: 1: slide number, 2: field label */
					'label'   => sprintf( __( 'Slide %1$d — %2$s', 'custom-theme' ), $i, $labels[ $key ] ),
					'section' => 'custom_theme_hero',
					'type'    => ( 'btn_link' === $key ) ? 'url' : 'text',
				)
			);
		}
	}

	/*
	|----------------------------------------------------------------------
	| Section: Homepage Sections (headings + toggles)
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_homepage',
		array(
			'title'    => __( 'Homepage Sections', 'custom-theme' ),
			'priority' => 29,
		)
	);

	$wp_customize->add_setting(
		'mironebd_home_default',
		array(
			'default'           => 'auto',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_home_default',
		array(
			'label'       => __( 'Homepage content source', 'custom-theme' ),
			'description' => __( 'Auto: Elementor/block content if the homepage page has any, otherwise built-in sections. Built-in: always theme sections. Content: always page content.', 'custom-theme' ),
			'section'     => 'custom_theme_homepage',
			'type'        => 'select',
			'choices'     => array(
				'auto'    => __( 'Auto (recommended)', 'custom-theme' ),
				'builtin' => __( 'Built-in sections only', 'custom-theme' ),
				'content' => __( 'Page content only', 'custom-theme' ),
			),
		)
	);

	$sections = array(
		'cats'     => array( __( 'Category grid heading', 'custom-theme' ), __( 'Shop by Category', 'custom-theme' ) ),
		'featured' => array( __( 'Featured products heading', 'custom-theme' ), __( 'Featured Products', 'custom-theme' ) ),
		'new'      => array( __( 'New arrivals heading', 'custom-theme' ), __( 'New Arrivals', 'custom-theme' ) ),
		'sale'     => array( __( 'Sale products heading', 'custom-theme' ), __( 'Best Deals', 'custom-theme' ) ),
	);
	foreach ( $sections as $key => $s ) {
		$wp_customize->add_setting(
			"mironebd_section_{$key}_title",
			array(
				'default'           => $s[1],
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			"mironebd_section_{$key}_title",
			array(
				'label'   => $s[0],
				'section' => 'custom_theme_homepage',
				'type'    => 'text',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_section_products_count',
		array(
			'default'           => 8,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_section_products_count',
		array(
			'label'       => __( 'Products per section', 'custom-theme' ),
			'section'     => 'custom_theme_homepage',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 4, 'max' => 24, 'step' => 4 ),
		)
	);

	$promo_fields = array(
		'mironebd_promo_title' => array( __( 'Promo strip — title', 'custom-theme' ), __( 'Free shipping on orders over ৳5,000', 'custom-theme' ) ),
		'mironebd_promo_text'  => array( __( 'Promo strip — sub text', 'custom-theme' ), __( 'Cash on delivery available all over Bangladesh', 'custom-theme' ) ),
		'mironebd_promo_btn'   => array( __( 'Promo strip — button text', 'custom-theme' ), __( 'Shop Now', 'custom-theme' ) ),
		'mironebd_promo_link'  => array( __( 'Promo strip — button link', 'custom-theme' ), '/shop/' ),
	);
	foreach ( $promo_fields as $id => $p ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $p[1],
				'sanitize_callback' => ( 'mironebd_promo_link' === $id ) ? 'esc_url_raw' : 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $p[0],
				'section' => 'custom_theme_homepage',
				'type'    => ( 'mironebd_promo_link' === $id ) ? 'url' : 'text',
			)
		);
	}

	/*
	|----------------------------------------------------------------------
	| Section: Payment & Trust
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_payment',
		array(
			'title'    => __( 'Payment & Trust', 'custom-theme' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'mironebd_payment_image',
		array(
			'default'           => 'https://mironebd.com/wp-content/uploads/2025/08/Group-95-1-1300x231.png',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'mironebd_payment_image',
			array(
				'label'       => __( 'Payment methods strip image', 'custom-theme' ),
				'description' => __( 'Upload your gateway badge image (e.g. bKash/Nagad/EPS strip). Leave empty to hide.', 'custom-theme' ),
				'section'     => 'custom_theme_payment',
			)
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: Shop & Catalog
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_shop',
		array(
			'title'    => __( 'Shop & Catalog', 'custom-theme' ),
			'priority' => 31,
		)
	);

	$wp_customize->add_setting(
		'mironebd_shop_sidebar',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_shop_sidebar',
		array(
			'label'       => __( 'Show shop sidebar (filters)', 'custom-theme' ),
			'description' => __( 'Widgets: Appearance > Widgets > Shop Sidebar', 'custom-theme' ),
			'section'     => 'custom_theme_shop',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_subcat_cards',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_subcat_cards',
		array(
			'label'       => __( 'Sub-category cards on category pages', 'custom-theme' ),
			'description' => __( 'When a category has children, show large cards first.', 'custom-theme' ),
			'section'     => 'custom_theme_shop',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_buy_now_text',
		array(
			'default'           => __( 'Buy Now', 'custom-theme' ),
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_buy_now_text',
		array(
			'label'   => __( '"Buy Now" button text', 'custom-theme' ),
			'section' => 'custom_theme_shop',
			'type'    => 'text',
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: Quick Order (COD)
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_quick_order',
		array(
			'title'    => __( 'Quick Order (COD)', 'custom-theme' ),
			'priority' => 32,
		)
	);

	$wp_customize->add_setting(
		'mironebd_quick_order',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_quick_order',
		array(
			'label'       => __( 'Enable Quick Order form', 'custom-theme' ),
			'description' => __( 'Adds a simple COD order form on every product page.', 'custom-theme' ),
			'section'     => 'custom_theme_quick_order',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_qo_email',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_qo_email',
		array(
			'label'       => __( 'Optional email field', 'custom-theme' ),
			'description' => __( 'Lets buyers leave an email — feeds Meta event match quality and order emails.', 'custom-theme' ),
			'section'     => 'custom_theme_quick_order',
			'type'        => 'checkbox',
		)
	);

	$qo_fields = array(
		'mironebd_qo_btn_text' => array( __( 'Button text', 'custom-theme' ), __( 'Quick Order — Cash on Delivery', 'custom-theme' ) ),
		'mironebd_qo_title'    => array( __( 'Form heading', 'custom-theme' ), __( 'Quick Order', 'custom-theme' ) ),
		'mironebd_qo_success'  => array( __( 'Success message', 'custom-theme' ), __( 'Order received! We will call you shortly to confirm.', 'custom-theme' ) ),
		'mironebd_qo_addr_ph' => array( __( 'Address placeholder (write customer instructions here)', 'custom-theme' ), __( 'Full Delivery Address *', 'custom-theme' ) ),
		'mironebd_qo_dc_label' => array( __( 'Delivery charge label', 'custom-theme' ), __( 'Delivery charge', 'custom-theme' ) ),
		'mironebd_qo_dc_in_label' => array( __( 'Inside-Dhaka option label', 'custom-theme' ), __( 'Inside Dhaka', 'custom-theme' ) ),
		'mironebd_qo_dc_out_label' => array( __( 'Outside-Dhaka option label', 'custom-theme' ), __( 'Outside Dhaka', 'custom-theme' ) ),
	);
	foreach ( $qo_fields as $id => $f ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $f[1],
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $f[0],
				'section' => 'custom_theme_quick_order',
				'type'    => 'text',
			)
		);
	}

	$qo_dc_amounts = array(
		'mironebd_qo_dc_in'  => array( __( 'Delivery charge — inside Dhaka (৳)', 'custom-theme' ), 60 ),
		'mironebd_qo_dc_out' => array( __( 'Delivery charge — outside Dhaka (৳)', 'custom-theme' ), 120 ),
	);
	foreach ( $qo_dc_amounts as $id => $f ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $f[1],
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $f[0],
				'description' => __( 'Set both to 0 to hide the delivery options from the form.', 'custom-theme' ),
				'section'     => 'custom_theme_quick_order',
				'type'        => 'number',
			)
		);
	}

	$qo_errors = array(
		'mironebd_qo_error'           => array(
			__( 'Error message — missing/invalid details', 'custom-theme' ),
			__( 'Order could not be placed. Please check your name, a valid 11-digit mobile number, and a full delivery address (at least 15 characters — include house/road/area/district), then try again.', 'custom-theme' ),
		),
		'mironebd_qo_error_variation' => array(
			__( 'Error message — product option not chosen', 'custom-theme' ),
			__( 'Please choose a product option (color/size) before placing your order.', 'custom-theme' ),
		),
		'mironebd_qo_error_busy'      => array(
			__( 'Error message — too many attempts', 'custom-theme' ),
			__( 'Too many order attempts — please wait a few minutes and try again.', 'custom-theme' ),
		),
		'mironebd_qo_error_reload'    => array(
			__( 'Error message — stale page reload', 'custom-theme' ),
			__( 'Please reload this page and try your order again.', 'custom-theme' ),
		),
		'mironebd_qo_error_coupon'    => array(
			__( 'Error message — offer code phone mismatch', 'custom-theme' ),
			__( 'That offer code belongs to a different mobile number — use the number you spun the wheel with, or remove the code below and order anyway.', 'custom-theme' ),
		),
	);
	$wp_customize->add_setting(
		'mironebd_qo_drop_code',
		array(
			'default'           => __( 'Remove the offer code', 'custom-theme' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mironebd_qo_drop_code',
		array(
			'label'       => __( 'Remove-offer button label', 'custom-theme' ),
			'description' => __( 'Shown under the coupon error so a buyer can order without the wheel code.', 'custom-theme' ),
			'section'     => 'custom_theme_quick_order',
			'type'        => 'text',
		)
	);
	foreach ( $qo_errors as $id => $f ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $f[1],
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $f[0],
				'section' => 'custom_theme_quick_order',
				'type'    => 'textarea',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_qo_events',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_qo_events',
		array(
			'label'       => __( 'Fire tracking events for Quick Orders', 'custom-theme' ),
			'description' => __( 'Sends AddToCart + InitiateCheckout on form submit and Purchase on the thank-you page (Meta Pixel / GA4 / GTM). Auto-disabled while a known tracking plugin (PixelYourSite, Facebook for WooCommerce, GTM4WP) is active — turn OFF manually for any other tracker, or orders count twice.', 'custom-theme' ),
			'section'     => 'custom_theme_quick_order',
			'type'        => 'checkbox',
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: Checkout
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_checkout',
		array(
			'title'    => __( 'Checkout', 'custom-theme' ),
			'priority' => 33,
		)
	);

	$wp_customize->add_setting(
		'mironebd_co_layout',
		array(
			'default'           => 'two-column',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_co_layout',
		array(
			'label'   => __( 'Checkout layout', 'custom-theme' ),
			'section' => 'custom_theme_checkout',
			'type'    => 'select',
			'choices' => array(
				'two-column' => __( 'Two column (billing left, order right)', 'custom-theme' ),
				'stacked'    => __( 'Single column stacked', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_co_place_order',
		array(
			'default'           => __( 'Place Order', 'custom-theme' ),
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_co_place_order',
		array(
			'label'   => __( 'Place order button text', 'custom-theme' ),
			'section' => 'custom_theme_checkout',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'cf_bd_phone',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'cf_bd_phone',
		array(
			'label'       => __( 'Validate BD mobile number', 'custom-theme' ),
			'description' => __( 'Billing phone must be a valid 11-digit BD number (013–019) — blocks fake COD orders.', 'custom-theme' ),
			'section'     => 'custom_theme_checkout',
			'type'        => 'checkbox',
		)
	);
	$wp_customize->add_setting(
		'cf_ship_to_billing',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'cf_ship_to_billing',
		array(
			'label'       => __( 'Ship to billing address only', 'custom-theme' ),
			'description' => __( 'Hides the separate shipping-address section — fixes "Please enter an address" errors for COD stores.', 'custom-theme' ),
			'section'     => 'custom_theme_checkout',
			'type'        => 'checkbox',
		)
	);
	$wp_customize->add_setting(
		'cf_abandoned',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'cf_abandoned',
		array(
			'label'       => __( 'Capture abandoned checkouts', 'custom-theme' ),
			'description' => __( 'Save typed-but-unplaced checkout details under WooCommerce > Abandoned.', 'custom-theme' ),
			'section'     => 'custom_theme_checkout',
			'type'        => 'checkbox',
		)
	);
	$wp_customize->add_setting(
		'cf_edit_cart',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'cf_edit_cart',
		array(
			'label'   => __( 'Editable cart on checkout (qty + remove)', 'custom-theme' ),
			'section' => 'custom_theme_checkout',
			'type'    => 'checkbox',
		)
	);
	$wp_customize->add_setting(
		'cf_show_thumbs',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'cf_show_thumbs',
		array(
			'label'   => __( 'Show product images in order review', 'custom-theme' ),
			'section' => 'custom_theme_checkout',
			'type'    => 'checkbox',
		)
	);
	$wp_customize->add_setting(
		'cf_thumb_size',
		array(
			'default'           => 48,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'cf_thumb_size',
		array(
			'label'   => __( 'Order review image size (px)', 'custom-theme' ),
			'section' => 'custom_theme_checkout',
			'type'    => 'number',
		)
	);

	$wp_customize->add_setting(
		'mironebd_show_order_attribution',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'mironebd_show_order_attribution',
		array(
			'label'       => __( 'Show ad attribution on order screen', 'custom-theme' ),
			'description' => __( 'Uncheck to hide the UTM/fbclid block on the admin order page — the data stays saved either way.', 'custom-theme' ),
			'section'     => 'custom_theme_checkout',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'cf_order_statuses',
		array(
			'default'           => function_exists( 'ct_order_statuses_seed' ) ? ct_order_statuses_seed() : '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'cf_order_statuses',
		array(
			'label'       => __( 'Custom order statuses', 'custom-theme' ),
			'description' => __( 'One per line: slug | Label | #color — e.g. phone-call-done | Phone call done | #2ecc71. Easier: use WooCommerce → Order Statuses for a click-to-edit table. Clearing all lines re-seeds.', 'custom-theme' ),
			'section'     => 'custom_theme_checkout',
			'type'        => 'textarea',
			'input_attrs' => array( 'rows' => 10 ),
		)
	);

	// Per-field matrix — every checkout field: visibility + label + placeholder.
	if ( function_exists( 'custom_theme_checkout_field_map' ) ) {
		foreach ( custom_theme_checkout_field_map() as $key => $conf ) {
			list( , $default_vis, $label ) = $conf;

			$wp_customize->add_setting(
				"cf_{$key}_vis",
				array(
					'default'           => $default_vis,
					'sanitize_callback' => 'custom_theme_sanitize_text',
				)
			);
			$wp_customize->add_control(
				"cf_{$key}_vis",
				array(
					/* translators: %s: field label */
					'label'   => sprintf( __( 'Field: %s', 'custom-theme' ), $label ),
					'section' => 'custom_theme_checkout',
					'type'    => 'select',
					'choices' => array(
						'default'  => __( 'Default', 'custom-theme' ),
						'required' => __( 'Required', 'custom-theme' ),
						'optional' => __( 'Optional', 'custom-theme' ),
						'hidden'   => __( 'Hidden', 'custom-theme' ),
					),
				)
			);

			$wp_customize->add_setting(
				"cf_{$key}_label",
				array(
					'default'           => '',
					'sanitize_callback' => 'custom_theme_sanitize_text',
				)
			);
			$wp_customize->add_control(
				"cf_{$key}_label",
				array(
					/* translators: %s: field label */
					'label'       => sprintf( __( '%s — custom label', 'custom-theme' ), $label ),
					'description' => __( 'Leave empty to use the built-in label.', 'custom-theme' ),
					'section'     => 'custom_theme_checkout',
					'type'        => 'text',
				)
			);

			$wp_customize->add_setting(
				"cf_{$key}_ph",
				array(
					'default'           => '',
					'sanitize_callback' => 'custom_theme_sanitize_text',
				)
			);
			$wp_customize->add_control(
				"cf_{$key}_ph",
				array(
					/* translators: %s: field label */
					'label'   => sprintf( __( '%s — placeholder', 'custom-theme' ), $label ),
					'section' => 'custom_theme_checkout',
					'type'    => 'text',
				)
			);

			$wp_customize->add_setting(
				"cf_{$key}_width",
				array(
					'default'           => 'default',
					'sanitize_callback' => 'custom_theme_sanitize_text',
				)
			);
			$wp_customize->add_control(
				"cf_{$key}_width",
				array(
					/* translators: %s: field label */
					'label'   => sprintf( __( '%s — width', 'custom-theme' ), $label ),
					'section' => 'custom_theme_checkout',
					'type'    => 'select',
					'choices' => array(
						'default' => __( 'Default width', 'custom-theme' ),
						'wide'    => __( 'Full width', 'custom-theme' ),
						'first'   => __( 'Half — left', 'custom-theme' ),
						'last'    => __( 'Half — right', 'custom-theme' ),
					),
				)
			);
		}
	}

	/*
	|----------------------------------------------------------------------
	| Section: Product Cards (shop grid)
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_cards',
		array(
			'title'    => __( 'Product Cards', 'custom-theme' ),
			'priority' => 34,
		)
	);

	$card_controls = array(
		'mironebd_card_title_size' => array( __( 'Card title size (px)', 'custom-theme' ), 14, 12, 20 ),
		'mironebd_card_price_size' => array( __( 'Card price size (px)', 'custom-theme' ), 15, 12, 24 ),
	);
	foreach ( $card_controls as $id => $c ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $c[1],
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $c[0],
				'section'     => 'custom_theme_cards',
				'type'        => 'number',
				'input_attrs' => array( 'min' => $c[2], 'max' => $c[3] ),
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_card_price_color',
		array(
			'default'           => '#1a1a1a',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mironebd_card_price_color',
			array(
				'label'   => __( 'Card price color', 'custom-theme' ),
				'section' => 'custom_theme_cards',
			)
		)
	);

	$wp_customize->add_setting(
		'mironebd_card_ratio',
		array(
			'default'           => 'square',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_card_ratio',
		array(
			'label'   => __( 'Card image ratio', 'custom-theme' ),
			'section' => 'custom_theme_cards',
			'type'    => 'select',
			'choices' => array(
				'square'    => __( 'Square (1:1)', 'custom-theme' ),
				'portrait'  => __( 'Portrait (3:4)', 'custom-theme' ),
				'landscape' => __( 'Landscape (4:3)', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_card_border_color',
		array(
			'default'           => '#e6e6e6',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mironebd_card_border_color',
			array(
				'label'       => __( 'Card & box border color', 'custom-theme' ),
				'description' => __( 'Border of every card-style element — product cards, category cards, blog cards, sidebar widgets, feature/trust/description boxes, review screenshots and the order form.', 'custom-theme' ),
				'section'     => 'custom_theme_cards',
			)
		)
	);

	$wp_customize->add_setting(
		'mironebd_card_show_rating',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_card_show_rating',
		array(
			'label'   => __( 'Show star rating on cards', 'custom-theme' ),
			'section' => 'custom_theme_cards',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_card_show_sale',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_card_show_sale',
		array(
			'label'       => __( 'Show sale badge on cards', 'custom-theme' ),
			'description' => __( 'The "-N%" / "Sale!" tag on card corners. Off removes it from shop, related and Top Products cards — the single product page keeps its own badge.', 'custom-theme' ),
			'section'     => 'custom_theme_cards',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_buy_now',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_buy_now',
		array(
			'label'   => __( 'Show "Buy Now" button (cards + product page)', 'custom-theme' ),
			'section' => 'custom_theme_cards',
			'type'    => 'checkbox',
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: Single Product
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_product',
		array(
			'title'    => __( 'Single Product Page', 'custom-theme' ),
			'priority' => 35,
		)
	);

	$sp_controls = array(
		'mironebd_sp_title_size' => array( __( 'Product title size (px)', 'custom-theme' ), 26, 18, 40 ),
		'mironebd_sp_price_size' => array( __( 'Price size (px)', 'custom-theme' ), 24, 16, 36 ),
	);
	foreach ( $sp_controls as $id => $c ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $c[1],
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $c[0],
				'section'     => 'custom_theme_product',
				'type'        => 'number',
				'input_attrs' => array( 'min' => $c[2], 'max' => $c[3] ),
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_sp_price_color',
		array(
			'default'           => '#1a1a1a',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mironebd_sp_price_color',
			array(
				'label'   => __( 'Price color', 'custom-theme' ),
				'section' => 'custom_theme_product',
			)
		)
	);

	$sp_toggles = array(
		'mironebd_sp_show_sku'         => __( 'Show SKU', 'custom-theme' ),
		'mironebd_sp_show_cats'        => __( 'Show categories', 'custom-theme' ),
		'mironebd_tab_description'     => __( 'Description tab', 'custom-theme' ),
		'mironebd_tab_additional'      => __( 'Additional information tab', 'custom-theme' ),
		'mironebd_tab_reviews'         => __( 'Reviews tab', 'custom-theme' ),
		'mironebd_sp_sticky_atc'       => __( 'Sticky Add to Cart bar (mobile)', 'custom-theme' ),
		'mironebd_sp_trust_badges'     => __( 'Trust badges under buy buttons', 'custom-theme' ),
		'mironebd_sp_save_bar'         => __( 'Savings bar (X% OFF + You save) on sale products', 'custom-theme' ),
		'mironebd_mt_hide_product'     => __( 'Hide mobile bottom bar (Home/Shop/Cart/Account) on product pages', 'custom-theme' ),
	);
	foreach ( $sp_toggles as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => true,
				'sanitize_callback' => 'custom_theme_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'custom_theme_product',
				'type'    => 'checkbox',
			)
		);
	}

	/* Gallery zoom + lightbox default OFF — magnifier and the top-right
	   trigger icon stay hidden unless the merchant opts in. */
	$sp_optin_toggles = array(
		'mironebd_sp_gallery_zoom'     => __( 'Gallery zoom (magnifier on hover)', 'custom-theme' ),
		'mironebd_sp_gallery_lightbox' => __( 'Gallery lightbox (fullscreen icon)', 'custom-theme' ),
	);
	foreach ( $sp_optin_toggles as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => false,
				'sanitize_callback' => 'custom_theme_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'custom_theme_product',
				'type'    => 'checkbox',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_breadcrumb',
		array(
			'default'           => 'show',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_breadcrumb',
		array(
			'label'   => __( 'Breadcrumb (Home / Category / Product path)', 'custom-theme' ),
			'section' => 'custom_theme_product',
			'type'    => 'select',
			'choices' => array(
				'show'         => __( 'Show everywhere', 'custom-theme' ),
				'hide_product' => __( 'Hide on product page', 'custom-theme' ),
				'hide_all'     => __( 'Hide everywhere', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_gallery_layout',
		array(
			'default'           => 'below',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_gallery_layout',
		array(
			'label'   => __( 'Gallery thumbnails position', 'custom-theme' ),
			'section' => 'custom_theme_product',
			'type'    => 'select',
			'choices' => array(
				'below' => __( 'Below the main image', 'custom-theme' ),
				'left'  => __( 'Left side column', 'custom-theme' ),
				'right' => __( 'Right side column', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_sp_price_hook',
		array(
			'default'           => '',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_sp_price_hook',
		array(
			'label'       => __( 'Price hook text (beside the price)', 'custom-theme' ),
			'description' => __( 'Short offer line shown right next to the price on every product — e.g. "Big Blast", "New Arrival". Plain text only. Per-product text in the Landing Content box overrides this.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'text',
		)
	);

	/* Price hook styling — size, colors, tilt and font variant. */
	$wp_customize->add_setting(
		'mironebd_sp_price_hook_size',
		array(
			'default'           => 14,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_sp_price_hook_size',
		array(
			'label'       => __( 'Price hook font size (px)', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 11, 'max' => 26 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_sp_price_hook_color',
		array(
			'default'           => '#d5222b',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mironebd_sp_price_hook_color',
			array(
				'label'   => __( 'Price hook text color', 'custom-theme' ),
				'section' => 'custom_theme_product',
			)
		)
	);

	$wp_customize->add_setting(
		'mironebd_sp_price_hook_bg',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mironebd_sp_price_hook_bg',
			array(
				'label'       => __( 'Price hook background (optional)', 'custom-theme' ),
				'description' => __( 'Leave empty for plain text; pick a color for a rounded sticker look.', 'custom-theme' ),
				'section'     => 'custom_theme_product',
			)
		)
	);

	$wp_customize->add_setting(
		'mironebd_sp_price_hook_rotate',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_sp_price_hook_rotate',
		array(
			'label'       => __( 'Price hook tilt (degrees, 0–20)', 'custom-theme' ),
			'description' => __( 'Tilts the sticker for a slanted offer look. Negative is not supported — the tilt leans left.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 20 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_sp_price_hook_style',
		array(
			'default'           => 'bold',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_sp_price_hook_style',
		array(
			'label'   => __( 'Price hook font style', 'custom-theme' ),
			'section' => 'custom_theme_product',
			'type'    => 'select',
			'choices' => array(
				'normal'      => __( 'Normal', 'custom-theme' ),
				'bold'        => __( 'Bold', 'custom-theme' ),
				'italic'      => __( 'Italic', 'custom-theme' ),
				'bold-italic' => __( 'Bold Italic', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_sp_save_label',
		array(
			'default'           => __( 'You save', 'custom-theme' ),
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_sp_save_label',
		array(
			'label'       => __( 'Savings bar label (before the amount)', 'custom-theme' ),
			'description' => __( 'Text shown before the saved amount in the "You save" bar under the price.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'text',
		)
	);

	/* Gallery sizing knobs — thumb size drives the below row and the side
	   column through the --ct-gth-w variable; main width narrows the image
	   column on desktop. */
	$wp_customize->add_setting(
		'mironebd_gallery_thumb_size',
		array(
			'default'           => 84,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_gallery_thumb_size',
		array(
			'label'       => __( 'Gallery thumbnail size (px)', 'custom-theme' ),
			'description' => __( 'Thumb size below the image, or the side-column width when a side layout is selected.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 60, 'max' => 160 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_gallery_main_width',
		array(
			'default'           => 44,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_gallery_main_width',
		array(
			'label'       => __( 'Main image width (%, desktop)', 'custom-theme' ),
			'description' => __( 'Share of the product row the image column takes on desktop — smaller numbers leave more room for the summary.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 30, 'max' => 60 ),
		)
	);

	/* Thumb row controls — the default row is a hidden-scrollbar horizontal
	   strip sized by the px knob above. Per-row count switches thumbs to a
	   share of the row width; "show all" wraps them into a visible grid.
	   Both apply to the "Below" layout only — side columns keep their own
	   scroll column. */
	$wp_customize->add_setting(
		'mironebd_gallery_thumbs_row',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_gallery_thumbs_row',
		array(
			'label'       => __( 'Thumbnails per row (below layout)', 'custom-theme' ),
			'description' => __( 'How many thumbs sit side by side — 0 keeps the fixed px size above. On small phones thumbs never shrink below tap size; the row scrolls again then.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 8 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_gallery_thumbs_wrap',
		array(
			'default'           => false,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_gallery_thumbs_wrap',
		array(
			'label'       => __( 'Show all thumbnails (wrap to rows)', 'custom-theme' ),
			'description' => __( 'Lays every gallery thumbnail out in rows instead of the hidden-scroll strip — combine with "Thumbnails per row" for a clean grid.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_gallery_main_ratio',
		array(
			'default'           => 'original',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_gallery_main_ratio',
		array(
			'label'       => __( 'Gallery image shape', 'custom-theme' ),
			'description' => __( 'Crops the main image and thumbs to one shape — "Original" keeps each photo as uploaded.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'select',
			'choices'     => array(
				'original'  => __( 'Original ratio', 'custom-theme' ),
				'square'    => __( 'Square (1:1)', 'custom-theme' ),
				'portrait'  => __( 'Portrait (3:4)', 'custom-theme' ),
				'landscape' => __( 'Landscape (4:3)', 'custom-theme' ),
			),
		)
	);

	$badge_defaults = array(
		'mironebd_sp_badge_1' => __( 'Cash on Delivery available', 'custom-theme' ),
		'mironebd_sp_badge_2' => __( 'Fast delivery — Inside & Outside Dhaka', 'custom-theme' ),
		'mironebd_sp_badge_3' => __( '100% authentic product', 'custom-theme' ),
	);
	foreach ( $badge_defaults as $id => $def ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $def,
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				/* translators: %d: badge number */
				'label'   => sprintf( __( 'Trust badge %d text', 'custom-theme' ), (int) substr( $id, -1 ) ),
				'section' => 'custom_theme_product',
				'type'    => 'text',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_related_count',
		array(
			'default'           => 4,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_related_count',
		array(
			'label'       => __( 'Related products count', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 8 ),
		)
	);

	// Category list is guarded — the Customizer must still load with
	// WooCommerce deactivated.
	$related_choices = array(
		''    => __( 'Same categories + tags as the product (WooCommerce default)', 'custom-theme' ),
		'own' => __( 'Product&#8217;s own categories only — ignore tags', 'custom-theme' ),
	);
	if ( taxonomy_exists( 'product_cat' ) ) {
		$related_terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $related_terms ) ) {
			foreach ( $related_terms as $related_term ) {
				$related_choices[ (string) $related_term->term_id ] = sprintf(
					/* translators: %s: product category name */
					__( 'Pin to: %s', 'custom-theme' ),
					$related_term->name
				);
			}
		}
	}
	$wp_customize->add_setting(
		'mironebd_related_cat',
		array(
			'default'           => '',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_related_cat',
		array(
			'label'       => __( 'Related products category', 'custom-theme' ),
			'description' => __( 'Controls which products appear in the Related section on every product page.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'select',
			'choices'     => $related_choices,
		)
	);

	$wp_customize->add_setting(
		'mironebd_related_hide',
		array(
			'default'           => false,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_related_hide',
		array(
			'label'       => __( 'Hide the Related products section', 'custom-theme' ),
			'description' => __( 'Removes "Related products" from every product page — useful when the Top Products grid replaces it.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'checkbox',
		)
	);

	/* Compact description preview — scroll box + expand button. */
	$wp_customize->add_setting(
		'mironebd_dp_compact',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_dp_compact',
		array(
			'label'       => __( 'Compact description preview box', 'custom-theme' ),
			'description' => __( 'Shows the description inside a small scrollable box instead of its full length — keeps the sections below it in view.', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_dp_tab_label',
		array(
			'default'           => '',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_dp_tab_label',
		array(
			'label'       => __( 'Description tab label', 'custom-theme' ),
			'description' => __( 'Renames the "Description" tab (desktop tabs and mobile accordion). Empty = keep "Description".', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'text',
		)
	);

	$dp_labels = array(
		'mironebd_dp_more_label' => array( __( 'Expand button label', 'custom-theme' ), __( 'Read full description', 'custom-theme' ) ),
		'mironebd_dp_less_label' => array( __( 'Collapse button label', 'custom-theme' ), __( 'Show less', 'custom-theme' ) ),
	);
	foreach ( $dp_labels as $id => $c ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $c[1],
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $c[0],
				'section' => 'custom_theme_product',
				'type'    => 'text',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_dp_height',
		array(
			'default'           => 180,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_dp_height',
		array(
			'label'       => __( 'Description preview height (px)', 'custom-theme' ),
			'section'     => 'custom_theme_product',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 80, 'max' => 600 ),
		)
	);

	/* Buy-area colors — empty = follow the theme default (Add to Cart
	   primary orange, Buy Now dark, badges light grey). Filled values
	   print as scoped overrides in the customizer CSS block. */
	$buy_area_colors = array(
		'mironebd_sp_atc_bg'       => __( 'Add to Cart button background', 'custom-theme' ),
		'mironebd_sp_atc_text'     => __( 'Add to Cart button text color', 'custom-theme' ),
		'mironebd_sp_atc_hover'    => __( 'Add to Cart hover background', 'custom-theme' ),
		'mironebd_sp_buy_bg'       => __( 'Buy Now button background', 'custom-theme' ),
		'mironebd_sp_buy_hover'    => __( 'Buy Now hover background', 'custom-theme' ),
		'mironebd_sp_badge_bg'     => __( 'Trust badges box background', 'custom-theme' ),
		'mironebd_sp_badge_border' => __( 'Trust badges border color', 'custom-theme' ),
		'mironebd_sp_badge_text'   => __( 'Trust badges text color', 'custom-theme' ),
		'mironebd_sp_badge_tick'   => __( 'Trust badges checkmark color', 'custom-theme' ),
	);
	foreach ( $buy_area_colors as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$id,
				array(
					'label'       => $label,
					'description' => __( 'Leave empty for the theme default.', 'custom-theme' ),
					'section'     => 'custom_theme_product',
				)
			)
		);
	}

	/*
	|----------------------------------------------------------------------
	| Section: Product Landing (conversion layer on product pages)
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_product_landing',
		array(
			'title'       => __( 'Product Landing', 'custom-theme' ),
			'priority'    => 36,
			'description' => __( 'Landing-page elements on product pages. Review screenshots and key features are uploaded per product on its edit screen.', 'custom-theme' ),
		)
	);

	$pl_toggles = array(
		'mironebd_pl_reviews'        => __( 'Review screenshots carousel', 'custom-theme' ),
		'mironebd_pl_variation_buttons' => __( 'Variation buttons (color/size as tappable pills)', 'custom-theme' ),
		'mironebd_pl_features'       => __( 'Key features checklist', 'custom-theme' ),
		'mironebd_pl_repeat_cta'     => __( 'Order button under the reviews', 'custom-theme' ),
		'mironebd_pl_delivery_chip'  => __( 'Delivery charge chip under buy buttons', 'custom-theme' ),
		'mironebd_pl_video'          => __( 'Product video card (YouTube URL set on the product edit screen)', 'custom-theme' ),
		'mironebd_pl_accordion_tabs' => __( 'Tabs become accordions on mobile', 'custom-theme' ),
		'mironebd_form_polish'       => __( 'Touch-friendly forms (bigger inputs, chip-style delivery choice)', 'custom-theme' ),
	);
	foreach ( $pl_toggles as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => true,
				'sanitize_callback' => 'custom_theme_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'custom_theme_product_landing',
				'type'    => 'checkbox',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_pl_sticky_mode',
		array(
			'default'           => 'atc',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_pl_sticky_mode',
		array(
			'label'       => __( 'Sticky mobile bar button', 'custom-theme' ),
			'description' => __( 'Add to Cart = taps the real cart button. Quick Order = scrolls to and opens the COD order form.', 'custom-theme' ),
			'section'     => 'custom_theme_product_landing',
			'type'        => 'select',
			'choices'     => array(
				'atc' => __( 'Add to Cart', 'custom-theme' ),
				'qo'  => __( 'Quick Order (COD-first)', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_pl_video_pos',
		array(
			'default'           => 'summary',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_pl_video_pos',
		array(
			'label'       => __( 'Video chip position', 'custom-theme' ),
			'description' => __( 'Where the video chip sits when a YouTube URL is set on the product. Tap opens a drawer player.', 'custom-theme' ),
			'section'     => 'custom_theme_product_landing',
			'type'        => 'select',
			'choices'     => array(
				'summary' => __( 'Under the buy buttons', 'custom-theme' ),
				'gallery' => __( 'Below the image gallery', 'custom-theme' ),
			),
		)
	);

	$pl_texts = array(
		'mironebd_pl_feat_title' => array( __( 'Key features heading', 'custom-theme' ), __( 'Key Features', 'custom-theme' ) ),
		'mironebd_pl_rev_title' => array( __( 'Reviews section heading', 'custom-theme' ), __( 'Customer Reviews', 'custom-theme' ) ),
		'mironebd_pl_cta_text'  => array( __( 'Order button text (reviews + sticky bar)', 'custom-theme' ), __( 'Order Now', 'custom-theme' ) ),
		'mironebd_pl_video_label' => array( __( 'Video chip label', 'custom-theme' ), __( 'Watch product video', 'custom-theme' ) ),
		'mironebd_pl_video_sub'   => array( __( 'Video chip sub-label', 'custom-theme' ), __( 'Tap to play', 'custom-theme' ) ),
	);
	foreach ( $pl_texts as $id => $c ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $c[1],
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $c[0],
				'section' => 'custom_theme_product_landing',
				'type'    => 'text',
			)
		);
	}

	/*
	|----------------------------------------------------------------------
	| Section: Top Products Gallery (curated grid on every product page)
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_top_products',
		array(
			'title'       => __( 'Top Products Gallery', 'custom-theme' ),
			'priority'    => 37,
			'description' => __( 'A hand-picked product grid shown on every product page. Pick and order products under WooCommerce → Top Products, or paste IDs below.', 'custom-theme' ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_enable',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_enable',
		array(
			'label'   => __( 'Show the Top Products grid', 'custom-theme' ),
			'section' => 'custom_theme_top_products',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_title',
		array(
			'default'           => __( 'Top Products', 'custom-theme' ),
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_title',
		array(
			'label'   => __( 'Section heading', 'custom-theme' ),
			'section' => 'custom_theme_top_products',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_position',
		array(
			'default'           => 'above_related',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_position',
		array(
			'label'   => __( 'Position on the product page', 'custom-theme' ),
			'section' => 'custom_theme_top_products',
			'type'    => 'select',
			'choices' => array(
				'below_summary'  => __( 'Right under the product (before description tabs)', 'custom-theme' ),
				'above_related'  => __( 'After the tabs, before Related products', 'custom-theme' ),
				'below_related'  => __( 'Below Related products', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_limit',
		array(
			'default'           => 8,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_limit',
		array(
			'label'       => __( 'Maximum products shown', 'custom-theme' ),
			'description' => __( 'No upper cap — shows at most as many products as you have picked. Images lazy-load and the list comes from one cached query, so high counts stay light; keep it lean anyway for fast landing pages.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_columns',
		array(
			'default'           => 4,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_columns',
		array(
			'label'   => __( 'Columns (desktop)', 'custom-theme' ),
			'section' => 'custom_theme_top_products',
			'type'    => 'select',
			'choices' => array(
				2 => __( '2 columns', 'custom-theme' ),
				3 => __( '3 columns', 'custom-theme' ),
				4 => __( '4 columns', 'custom-theme' ),
			),
		)
	);

	/* Card look controls — scoped to the Top Products grid only
	   (.ct-top-picks), so shop/related cards stay untouched. Fixes the
	   cramped mobile preview: column count, title clamp for equal
	   heights, image ratio, button visibility and gap. */
	$wp_customize->add_setting(
		'mironebd_tp_cols_mobile',
		array(
			'default'           => 2,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_cols_mobile',
		array(
			'label'       => __( 'Columns on mobile', 'custom-theme' ),
			'description' => __( 'Grid columns below 768px — applies to the Top Products grid only.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'select',
			'choices'     => array(
				1 => __( '1 column', 'custom-theme' ),
				2 => __( '2 columns', 'custom-theme' ),
				3 => __( '3 columns', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_card_title',
		array(
			'default'           => 14,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_card_title',
		array(
			'label'       => __( 'Card title size in this grid (px)', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 11, 'max' => 20 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_title_lines',
		array(
			'default'           => '2',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_title_lines',
		array(
			'label'       => __( 'Card title maximum lines', 'custom-theme' ),
			'description' => __( 'Clamps long titles so every card keeps the same height — fixes uneven rows.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'select',
			'choices'     => array(
				'1'    => __( '1 line', 'custom-theme' ),
				'2'    => __( '2 lines', 'custom-theme' ),
				'3'    => __( '3 lines', 'custom-theme' ),
				'none' => __( 'No limit', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_card_price',
		array(
			'default'           => 15,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_card_price',
		array(
			'label'       => __( 'Card price size in this grid (px)', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 11, 'max' => 24 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_img_ratio',
		array(
			'default'           => 'inherit',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_img_ratio',
		array(
			'label'       => __( 'Card image shape in this grid', 'custom-theme' ),
			'description' => __( '"Same as shop cards" follows the Product Cards image ratio setting.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'select',
			'choices'     => array(
				'inherit'   => __( 'Same as shop cards', 'custom-theme' ),
				'square'    => __( 'Square (1:1)', 'custom-theme' ),
				'portrait'  => __( 'Portrait (3:4)', 'custom-theme' ),
				'landscape' => __( 'Landscape (4:3)', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_card_buttons',
		array(
			'default'           => 'both',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_card_buttons',
		array(
			'label'       => __( 'Buttons on grid cards', 'custom-theme' ),
			'description' => __( 'Hiding buttons declutters small mobile cards — the whole card already links to the product.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'select',
			'choices'     => array(
				'both' => __( 'Add to Cart + Buy Now', 'custom-theme' ),
				'cart' => __( 'Add to Cart only', 'custom-theme' ),
				'none' => __( 'No buttons', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_btn_pos',
		array(
			'default'           => 'bottom',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_btn_pos',
		array(
			'label'       => __( 'Button position on grid cards', 'custom-theme' ),
			'description' => __( '"Under the price" removes the empty gap between price and buttons on shorter cards; the leftover space moves to the card bottom where it reads as padding.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'select',
			'choices'     => array(
				'bottom'  => __( 'Aligned at card bottom (equal heights)', 'custom-theme' ),
				'compact' => __( 'Right under the price (compact)', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_price_line',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_price_line',
		array(
			'label'       => __( 'Old + sale price on one line', 'custom-theme' ),
			'description' => __( 'Shows the crossed-out and sale price side by side instead of stacked — saves a full line of card height.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_gap',
		array(
			'default'           => 16,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_gap',
		array(
			'label'       => __( 'Space between cards (px)', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 8, 'max' => 30 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_hide_oos',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_hide_oos',
		array(
			'label'       => __( 'Hide out-of-stock picks', 'custom-theme' ),
			'description' => __( 'Stocked-out picks are hidden but stay on the list — they return automatically when restocked.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_tp_products',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'mironebd_tp_products',
		array(
			'label'       => __( 'Picked product IDs', 'custom-theme' ),
			'description' => __( 'One product ID per line, in display order. Edits the same list as WooCommerce → Top Products.', 'custom-theme' ),
			'section'     => 'custom_theme_top_products',
			'type'        => 'textarea',
		)
	);


	/*
	 * Spin Wheel — lucky-offer wheel minting one-time coupons.
	 * Prize rows also edit via the WooCommerce → Spin Wheel table page;
	 * both write the same cf_wheel_prizes theme_mod.
	 */
	$wp_customize->add_section(
		'custom_theme_wheel',
		array(
			'title'       => __( 'Spin Wheel', 'custom-theme' ),
			'priority'    => 38,
			'description' => __( 'Fortune-wheel popup on the storefront. Result is picked server-side and mints a one-time coupon that works in Quick Order and classic checkout.', 'custom-theme' ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_enabled',
		array(
			'default'           => false,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_enabled',
		array(
			'label'   => __( 'Enable the spin wheel', 'custom-theme' ),
			'section' => 'custom_theme_wheel',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_pages',
		array(
			'default'           => 'product_only',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_pages',
		array(
			'label'   => __( 'Show the wheel on', 'custom-theme' ),
			'section' => 'custom_theme_wheel',
			'type'    => 'select',
			'choices' => array(
				'product_only' => __( 'Product pages only', 'custom-theme' ),
				'catalog'      => __( 'Product + shop/archive pages', 'custom-theme' ),
				'all'          => __( 'Everywhere', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_trigger',
		array(
			'default'           => 'delay',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_trigger',
		array(
			'label'   => __( 'Auto-open trigger', 'custom-theme' ),
			'section' => 'custom_theme_wheel',
			'type'    => 'select',
			'choices' => array(
				'delay'     => __( 'After a delay', 'custom-theme' ),
				'scroll'    => __( 'On scroll', 'custom-theme' ),
				'immediate' => __( 'Immediately', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_delay',
		array(
			'default'           => 4,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_delay',
		array(
			'label'       => __( 'Delay seconds / scroll percent', 'custom-theme' ),
			'description' => __( 'Delay trigger: seconds before auto-open. Scroll trigger: page percent scrolled before auto-open.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 100 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_close_policy',
		array(
			'default'           => 'session',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_close_policy',
		array(
			'label'       => __( 'After a visitor closes the wheel', 'custom-theme' ),
			'description' => __( 'The launcher icon and hint bubble still work either way — this only controls the auto-open.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'select',
			'choices'     => array(
				'session' => __( 'Snooze auto-open for this visit (recommended)', 'custom-theme' ),
				'nudge'   => __( 'Auto-open again on every page', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_respin_days',
		array(
			'default'           => 7,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_respin_days',
		array(
			'label'       => __( 'Re-spin lock (days)', 'custom-theme' ),
			'description' => __( 'One spin per phone/lead for this many days.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_respin_minutes',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_respin_minutes',
		array(
			'label'       => __( 'Re-spin lock (minutes override)', 'custom-theme' ),
			'description' => __( '0 = use the days value above. Set minutes for fine-grained control or testing, e.g. 2.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_phone_gate',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_phone_gate',
		array(
			'label'       => __( 'Ask mobile number before spinning', 'custom-theme' ),
			'description' => __( 'Binds the coupon to that number — a shared code will not apply for a different phone.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_phone_strict',
		array(
			'default'           => false,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_phone_strict',
		array(
			'label'       => __( 'Block checkout on phone mismatch', 'custom-theme' ),
			'description' => __( 'Off: the coupon is silently removed and the order proceeds. On: checkout stops with an error.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_expiry_hours',
		array(
			'default'           => 72,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_expiry_hours',
		array(
			'label'       => __( 'Coupon expiry (hours)', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_tier_threshold',
		array(
			'default'           => 1500,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_tier_threshold',
		array(
			'label'       => __( 'Price-tier threshold ৳', 'custom-theme' ),
			'description' => __( 'Products at or above this price see "high" tier prizes; cheaper ones see "low" tier prizes.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_spin_max',
		array(
			'default'           => 5,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_spin_max',
		array(
			'label'       => __( 'Max spins per IP / day', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0 ),
		)
	);

	$wp_customize->add_setting(
		'cf_wheel_prizes',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'cf_wheel_prizes',
		array(
			'label'       => __( 'Prizes', 'custom-theme' ),
			'description' => __( 'One per line: slug | Label | type | value | weight | color | tier | min_spend | text_color | active | cap | expiry_h — last four optional. Types: percent, fixed, free_ship, gift (value = product id), none. Easier: WooCommerce → Spin Wheel for a table editor.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'textarea',
			'input_attrs' => array( 'rows' => 8 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_lose_enabled',
		array(
			'default'           => false,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_lose_enabled',
		array(
			'label'       => __( 'Show "No prize" slices', 'custom-theme' ),
			'description' => __( 'Off (default): every spin wins something — none-type slices are hidden. On: try-again slices appear on the wheel.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_gift_enabled',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_gift_enabled',
		array(
			'label'       => __( 'Enable gift prizes', 'custom-theme' ),
			'description' => __( 'Off: all gift-type slices are hidden from the wheel.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_apply_mode',
		array(
			'default'           => 'smart',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_apply_mode',
		array(
			'label'       => __( 'Apply-at-checkout behavior', 'custom-theme' ),
			'description' => __( 'Smart: add the context product only when the cart is empty — a buyer wanting another product keeps the coupon. Always: always add it. Never: never add.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'select',
			'choices'     => array(
				'smart'  => __( 'Smart (recommended)', 'custom-theme' ),
				'always' => __( 'Always add product', 'custom-theme' ),
				'never'  => __( 'Never add product', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_wheel_confetti',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_confetti',
		array(
			'label'   => __( 'Win confetti burst', 'custom-theme' ),
			'section' => 'custom_theme_wheel',
			'type'    => 'checkbox',
		)
	);

	// Wheel colors — emitted as --ct-sw-* CSS vars in the footer shell.
	$wheel_colors = array(
		'mironebd_wheel_c_launch'  => array( __( 'Launcher button color', 'custom-theme' ), '#ff9b05' ),
		'mironebd_wheel_c_modal'   => array( __( 'Modal background', 'custom-theme' ), '#ffffff' ),
		'mironebd_wheel_c_title'   => array( __( 'Modal title color', 'custom-theme' ), '#1a1a1a' ),
		'mironebd_wheel_c_hub'     => array( __( 'SPIN hub color', 'custom-theme' ), '#ff9b05' ),
		'mironebd_wheel_c_pointer' => array( __( 'Pointer color', 'custom-theme' ), '#d5222b' ),
		'mironebd_wheel_c_border'  => array( __( 'Wheel border color', 'custom-theme' ), '#1a1a1a' ),
	);
	foreach ( $wheel_colors as $wid => $wdef ) {
		$wp_customize->add_setting(
			$wid,
			array(
				'default'           => $wdef[1],
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$wid,
				array(
					'label'   => $wdef[0],
					'section' => 'custom_theme_wheel',
				)
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_wheel_label_size',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_label_size',
		array(
			'label'       => __( 'Slice label font size (px)', 'custom-theme' ),
			'description' => __( '0 = default (11px desktop / 10px mobile). Bigger text may clip on long Bangla labels — keep them short.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 30 ),
		)
	);

	// Launcher hint bubble — smart-timed nudge beside the wheel icon.
	$wp_customize->add_setting(
		'mironebd_wheel_hint',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_hint',
		array(
			'label'   => __( 'Show hint bubble on the wheel icon', 'custom-theme' ),
			'section' => 'custom_theme_wheel',
			'type'    => 'checkbox',
		)
	);

	$hint_nums = array(
		'mironebd_wheel_hint_delay' => array( __( 'Hint delay (seconds)', 'custom-theme' ), 3 ),
		'mironebd_wheel_hint_secs'  => array( __( 'Hint visible (seconds)', 'custom-theme' ), 6 ),
		'mironebd_wheel_hint_times' => array( __( 'Hint max shows per session', 'custom-theme' ), 2 ),
	);
	foreach ( $hint_nums as $wid => $wdef ) {
		$wp_customize->add_setting(
			$wid,
			array(
				'default'           => $wdef[1],
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			$wid,
			array(
				'label'       => $wdef[0],
				'section'     => 'custom_theme_wheel',
				'type'        => 'number',
				'input_attrs' => array( 'min' => 0, 'max' => 120 ),
			)
		);
	}

	// Returning-winner reminder — customers who won but never ordered.
	$wp_customize->add_setting(
		'mironebd_wheel_remind_enabled',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_wheel_remind_enabled',
		array(
			'label'       => __( 'Remind returning winners', 'custom-theme' ),
			'description' => __( 'When a visitor with an unused wheel coupon comes back, remind them the offer is still active.', 'custom-theme' ),
			'section'     => 'custom_theme_wheel',
			'type'        => 'checkbox',
		)
	);

	$rem_nums = array(
		'mironebd_wheel_remind_delay'  => array( __( 'Reminder delay (seconds)', 'custom-theme' ), 8 ),
		'mironebd_wheel_remind_snooze' => array( __( '"Later" snooze (hours)', 'custom-theme' ), 24 ),
	);
	foreach ( $rem_nums as $wid => $wdef ) {
		$wp_customize->add_setting(
			$wid,
			array(
				'default'           => $wdef[1],
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			$wid,
			array(
				'label'       => $wdef[0],
				'section'     => 'custom_theme_wheel',
				'type'        => 'number',
				'input_attrs' => array( 'min' => 0, 'max' => 720 ),
			)
		);
	}

	// Wheel texts — one control each, all merchant-editable.
	$wheel_texts = array(
		'mironebd_wheel_title'       => array( __( 'Wheel heading', 'custom-theme' ), __( 'Spin & Win!', 'custom-theme' ) ),
		'mironebd_wheel_subtitle'    => array( __( 'Wheel subtitle', 'custom-theme' ), __( 'Try your luck — win an instant offer', 'custom-theme' ) ),
		'mironebd_wheel_spin_text'   => array( __( 'Spin button text', 'custom-theme' ), __( 'SPIN', 'custom-theme' ) ),
		'mironebd_wheel_phone_ph'    => array( __( 'Phone field placeholder', 'custom-theme' ), __( 'Mobile number (01XXXXXXXXX)', 'custom-theme' ) ),
		'mironebd_wheel_win_title'   => array( __( 'Win heading', 'custom-theme' ), __( 'Congratulations!', 'custom-theme' ) ),
		'mironebd_wheel_lose_title'  => array( __( 'No-prize heading', 'custom-theme' ), __( 'No luck this time', 'custom-theme' ) ),
		'mironebd_wheel_lose_text'   => array( __( 'No-prize text', 'custom-theme' ), __( 'Try again after a few days.', 'custom-theme' ) ),
		'mironebd_wheel_copy_text'   => array( __( 'Copy button text', 'custom-theme' ), __( 'Copy', 'custom-theme' ) ),
		'mironebd_wheel_copied_text' => array( __( 'Copied confirmation', 'custom-theme' ), __( 'Copied!', 'custom-theme' ) ),
		'mironebd_wheel_apply_text'  => array( __( 'Apply-at-checkout button', 'custom-theme' ), __( 'Apply at Checkout', 'custom-theme' ) ),
		'mironebd_wheel_qo_text'     => array( __( 'Quick Order button', 'custom-theme' ), __( 'Use in Quick Order', 'custom-theme' ) ),
		'mironebd_wheel_expiry_pre'  => array( __( 'Expiry prefix', 'custom-theme' ), __( 'Valid for', 'custom-theme' ) ),
		'mironebd_wheel_spun_text'   => array( __( 'Already-played message', 'custom-theme' ), __( 'You have already played — check your coupon below or come back later.', 'custom-theme' ) ),
		'mironebd_wheel_error'       => array( __( 'Generic error text', 'custom-theme' ), __( 'Something went wrong — please reload and try again.', 'custom-theme' ) ),
		'mironebd_wheel_busy_text'   => array( __( 'Rate-limit message', 'custom-theme' ), __( 'Too many attempts from this network — please try again later.', 'custom-theme' ) ),
		'mironebd_wheel_phone_err'   => array( __( 'Phone error text', 'custom-theme' ), __( 'Please enter a valid 11-digit mobile number.', 'custom-theme' ) ),
		'mironebd_wheel_limit_text'  => array( __( 'Offer limit text (win + reminder)', 'custom-theme' ), '' ),
		'mironebd_wheel_hint_text'   => array( __( 'Hint bubble text', 'custom-theme' ), __( 'Spin to win a gift!', 'custom-theme' ) ),
		'mironebd_wheel_hint_rtext'  => array( __( 'Hint text for returning winners', 'custom-theme' ), __( 'Your offer is still active!', 'custom-theme' ) ),
		'mironebd_wheel_remind_title' => array( __( 'Reminder heading', 'custom-theme' ), __( 'Your offer is still active!', 'custom-theme' ) ),
		'mironebd_wheel_remind_sub'  => array( __( 'Reminder subtext', 'custom-theme' ), __( 'You won this earlier — it is still yours to use.', 'custom-theme' ) ),
		'mironebd_wheel_remind_use_text' => array( __( 'Reminder Quick Order button', 'custom-theme' ), __( 'Use in Quick Order', 'custom-theme' ) ),
		'mironebd_wheel_remind_apply_text' => array( __( 'Reminder checkout button', 'custom-theme' ), __( 'Apply at Checkout', 'custom-theme' ) ),
		'mironebd_wheel_remind_copy' => array( __( 'Reminder copy button', 'custom-theme' ), __( 'Copy', 'custom-theme' ) ),
		'mironebd_wheel_remind_dismiss' => array( __( 'Reminder dismiss text', 'custom-theme' ), __( 'Later', 'custom-theme' ) ),
		'mironebd_wheel_remind_validity' => array( __( 'Reminder validity prefix', 'custom-theme' ), __( 'Valid for', 'custom-theme' ) ),
	);
	foreach ( $wheel_texts as $wid => $wdef ) {
		$wp_customize->add_setting(
			$wid,
			array(
				'default'           => $wdef[1],
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$wid,
			array(
				'label'   => $wdef[0],
				'section' => 'custom_theme_wheel',
				'type'    => 'text',
			)
		);
	}

	/*
	 * Auto Reviews — per-product review section under the product
	 * summary. Each product's own lines live in its "Auto Reviews" meta
	 * box; short lists are topped up from the pools below, seeded by the
	 * product id so every product shows a different (stable) set.
	 */
	$wp_customize->add_section(
		'custom_theme_auto_reviews',
		array(
			'title'       => __( 'Auto Reviews', 'custom-theme' ),
			'priority'    => 39,
			'description' => __( 'Review cards rendered under each product. Write a product\'s own reviews in its "Auto Reviews" meta box; the global pools below fill products with fewer reviews than the fill count.', 'custom-theme' ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_enabled',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_enabled',
		array(
			'label'   => __( 'Show auto reviews on product pages', 'custom-theme' ),
			'section' => 'custom_theme_auto_reviews',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_title',
		array(
			'default'           => __( 'Customer Reviews', 'custom-theme' ),
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_title',
		array(
			'label'   => __( 'Section heading', 'custom-theme' ),
			'section' => 'custom_theme_auto_reviews',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_display',
		array(
			'default'           => 'drawer',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_display',
		array(
			'label'       => __( 'Review display style', 'custom-theme' ),
			'description' => __( 'Bottom sheet: a compact rating bar opens the reviews in a slide-up preview (pull down to close). Inline: the full review grid renders under the product.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'select',
			'choices'     => array(
				'drawer' => __( 'Bottom sheet preview', 'custom-theme' ),
				'inline' => __( 'Inline section', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_min_fill',
		array(
			'default'           => 4,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_min_fill',
		array(
			'label'       => __( 'Minimum reviews per product', 'custom-theme' ),
			'description' => __( 'A product with fewer of its own lines gets topped up from the generated pool to reach this count.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1, 'max' => 20 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_days',
		array(
			'default'           => 60,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_days',
		array(
			'label'       => __( 'Generated review age window (days)', 'custom-theme' ),
			'description' => __( 'Generated reviews carry dates spread within the last N days.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_salt',
		array(
			'default'           => '1',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_salt',
		array(
			'label'       => __( 'Shuffle salt', 'custom-theme' ),
			'description' => __( 'Change this to reshuffle which generated reviews land on which products. Any text works.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_variant',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_variant',
		array(
			'label'       => __( 'Show a variant line on variable products', 'custom-theme' ),
			'description' => __( 'A seeded attribute pick renders as "Variant: X" under the review.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_verified',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_verified',
		array(
			'label'   => __( 'Show "Verified Purchase" badge', 'custom-theme' ),
			'section' => 'custom_theme_auto_reviews',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_bn_date',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_bn_date',
		array(
			'label'       => __( 'Bangla digits in dates and counts', 'custom-theme' ),
			'description' => __( 'Renders ১৫ নভেম্বর instead of 15 November.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_names',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_names',
		array(
			'label'       => __( 'Reviewer name pool', 'custom-theme' ),
			'description' => __( 'One name per line. Empty uses the built-in ~80% Banglish/English + ~20% Bangla pool.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'textarea',
			'input_attrs' => array( 'rows' => 8 ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_ar_texts',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_texts',
		array(
			'label'       => __( 'Review text pool', 'custom-theme' ),
			'description' => __( 'One per line: rating | text — e.g. 5 | Product ta khub valo. Placeholders: {product}, {variant}. Keep rating digits ASCII. Empty uses the built-in ~80% Banglish/English + ~20% Bangla pool.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'textarea',
			'input_attrs' => array( 'rows' => 10 ),
		)
	);

	/*
	 * Write-a-review — verified customer submissions. The buyer's order
	 * phone is checked against real orders; every accepted review waits
	 * for manual approval in Comments.
	 */
	$wp_customize->add_setting(
		'mironebd_ar_wr_enabled',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_ar_wr_enabled',
		array(
			'label'       => __( '"Write a review" button (verified customers)', 'custom-theme' ),
			'description' => __( 'Opens a modal on the product page. The buyer\'s order phone is verified against real orders; approved reviews show on top of the section and in the Reviews tab.', 'custom-theme' ),
			'section'     => 'custom_theme_auto_reviews',
			'type'        => 'checkbox',
		)
	);

	$rr_texts = array(
		'mironebd_ar_wr_btn'     => array( __( 'Button label', 'custom-theme' ), __( 'Write a review', 'custom-theme' ) ),
		'mironebd_ar_wr_title'   => array( __( 'Modal heading', 'custom-theme' ), __( 'Write a review', 'custom-theme' ) ),
		'mironebd_ar_wr_hint'    => array( __( 'Phone step hint', 'custom-theme' ), __( 'Enter the mobile number you ordered with.', 'custom-theme' ) ),
		'mironebd_ar_wr_verify'  => array( __( 'Verify button', 'custom-theme' ), __( 'Verify number', 'custom-theme' ) ),
		'mironebd_ar_wr_nomatch' => array( __( 'No-order error', 'custom-theme' ), __( 'No order found with this number — only verified customers can review.', 'custom-theme' ) ),
		'mironebd_ar_wr_text_ph' => array( __( 'Review field placeholder', 'custom-theme' ), __( 'Write your experience *', 'custom-theme' ) ),
		'mironebd_ar_wr_submit'  => array( __( 'Submit button', 'custom-theme' ), __( 'Submit review', 'custom-theme' ) ),
		'mironebd_ar_wr_success' => array( __( 'Success message', 'custom-theme' ), __( 'Thank you! Your review is awaiting moderation.', 'custom-theme' ) ),
	);
	foreach ( $rr_texts as $wid => $wdef ) {
		$wp_customize->add_setting(
			$wid,
			array(
				'default'           => $wdef[1],
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$wid,
			array(
				'label'   => $wdef[0],
				'section' => 'custom_theme_auto_reviews',
				'type'    => 'text',
			)
		);
	}

	/*
	 * Marketing & Tracking — paste Meta Pixel / GA4 / any head snippet.
	 * Admin-only (Customizer requires manage_options), so raw output is safe.
	 */
	$wp_customize->add_section(
		'custom_theme_marketing',
		array(
			'title'    => __( 'Marketing & Tracking', 'custom-theme' ),
			'priority' => 40,
		)
	);
	$wp_customize->add_setting(
		'ct_head_code',
		array(
			'default'           => '',
			'sanitize_callback' => 'custom_theme_sanitize_raw',
		)
	);
	$wp_customize->add_control(
		'ct_head_code',
		array(
			'label'       => __( 'Header scripts (Meta Pixel, GA4, etc.)', 'custom-theme' ),
			'description' => __( 'Paste the full tracking snippet — it prints inside <head> on every page. If you fill the Meta Pixel ID field below, remove any pasted pixel from here — double init counts every PageView twice.', 'custom-theme' ),
			'section'     => 'custom_theme_marketing',
			'type'        => 'textarea',
		)
	);

	/*
	 * Native tracking — replaces a plugin like PixelYourSite. Structured
	 * IDs instead of pasted snippets: Meta Pixel + Conversions API, GA4 or
	 * a GTM container. Auto-silent while a tracking plugin is active.
	 */
	$wp_customize->add_setting(
		'mironebd_trk_enabled',
		array(
			'default'           => false,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_trk_enabled',
		array(
			'label'       => __( 'Enable built-in tracking', 'custom-theme' ),
			'description' => __( 'Fires Meta Pixel + Conversions API, GA4 and GTM events from the theme — no tracking plugin needed. Automatically paused while PixelYourSite, Facebook for WooCommerce or GTM4WP is active, so events never double-count.', 'custom-theme' ),
			'section'     => 'custom_theme_marketing',
			'type'        => 'checkbox',
		)
	);

	$trk_fields = array(
		'mironebd_trk_pixel_id'   => array(
			__( 'Meta Pixel ID', 'custom-theme' ),
			__( 'Digits only — from Events Manager > Data sources. Prints the pixel on every page.', 'custom-theme' ),
		),
		'mironebd_trk_capi_token' => array(
			__( 'Meta CAPI access token', 'custom-theme' ),
			__( 'Events Manager > Settings > Conversions API > Generate access token. Enables server-side AddToCart / InitiateCheckout / Purchase.', 'custom-theme' ),
		),
		'mironebd_trk_capi_test'  => array(
			__( 'CAPI test event code', 'custom-theme' ),
			__( 'Paste a test_event_code from Events Manager > Test events while verifying, then clear it. Leave empty for live data.', 'custom-theme' ),
		),
		'mironebd_trk_ga4_id'     => array(
			__( 'GA4 Measurement ID', 'custom-theme' ),
			__( 'Looks like G-XXXXXXXXXX. Skipped when a GTM container is set — attach GA4 inside GTM instead.', 'custom-theme' ),
		),
		'mironebd_trk_gtm_id'     => array(
			__( 'GTM Container ID', 'custom-theme' ),
			__( 'Looks like GTM-XXXXXXX. Loads the container; manage any Google tags inside GTM.', 'custom-theme' ),
		),
	);
	foreach ( $trk_fields as $id => $f ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $f[0],
				'description' => $f[1],
				'section'     => 'custom_theme_marketing',
				'type'        => 'text',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_trk_content_id',
		array(
			'default'           => 'id',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_trk_content_id',
		array(
			'label'       => __( 'Event product identifier', 'custom-theme' ),
			'description' => __( 'Must match your Meta catalog feed identifier, or dynamic/retargeting ads break. Check what your feed uses before switching.', 'custom-theme' ),
			'section'     => 'custom_theme_marketing',
			'type'        => 'select',
			'choices'     => array(
				'id'  => __( 'Product / Variation ID', 'custom-theme' ),
				'sku' => __( 'SKU', 'custom-theme' ),
			),
		)
	);

	$wp_customize->add_setting(
		'mironebd_trk_intent',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_trk_intent',
		array(
			'label'       => __( 'Intent events (Meta)', 'custom-theme' ),
			'description' => __( 'Fire Meta AddToCart when an engaged visitor taps an order button (10s+ on page plus an interaction — casual taps are filtered out) and InitiateCheckout once a real name + mobile number appear in the order form. Deduplicates against real add-to-cart and checkout events — one signal per session per day.', 'custom-theme' ),
			'section'     => 'custom_theme_marketing',
			'type'        => 'checkbox',
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: Fake Order Guard — anti-bot layers for order endpoints
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_guard',
		array(
			'title'       => __( 'Fake Order Guard', 'custom-theme' ),
			'priority'    => 41,
			'description' => __( 'Bot-order protection for Quick Order and the standard checkout — IP rate limit, JS check, junk patterns and a duplicate phone+product window. Blocked attempts are counted on the WooCommerce > Order Statuses page.', 'custom-theme' ),
		)
	);

	$guard_numbers = array(
		'mironebd_guard_ip_max'       => array(
			__( 'Max order attempts per IP', 'custom-theme' ),
			5,
			__( 'Submissions that pass field validation allowed per IP inside the window below — invalid retries do not count (the flood cap covers those). Set 0 to disable. Many Bangladeshi mobile users share an IP — keep this at 3 or higher.', 'custom-theme' ),
		),
		'mironebd_guard_flood_max'    => array(
			__( 'Flood cap per IP', 'custom-theme' ),
			20,
			__( 'Raw submissions per IP in the same window — counts EVERY attempt including invalid ones, so bot floods are still cut off while real buyers retry freely.', 'custom-theme' ),
		),
		'mironebd_guard_ip_window'    => array(
			__( 'Rate limit window (minutes)', 'custom-theme' ),
			60,
			__( 'Time span the per-IP counter covers.', 'custom-theme' ),
		),
		'mironebd_guard_phone_hours'  => array(
			__( 'Duplicate phone+product window (hours)', 'custom-theme' ),
			6,
			__( 'Same mobile number ordering the same product inside this window is treated as a resubmit — no second order is created. Set 0 to disable.', 'custom-theme' ),
		),
		'mironebd_guard_burst_max'    => array(
			__( 'Product burst flag (orders per window)', 'custom-theme' ),
			12,
			__( 'This many valid order submits for the SAME product inside the burst window — counted across ALL visitors, not per IP — flags the rest as suspected bots: the order is still created but its Purchase event is withheld from Meta. Catches distributed bot floods that dodge the per-IP caps. Set 0 to disable.', 'custom-theme' ),
		),
		'mironebd_guard_burst_win'    => array(
			__( 'Burst window (minutes)', 'custom-theme' ),
			10,
			__( 'Short span the product burst counter covers — bot bursts land in seconds/minutes, unlike real sales spread over the day.', 'custom-theme' ),
		),
	);
	foreach ( $guard_numbers as $id => $f ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $f[1],
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $f[0],
				'description' => $f[2],
				'section'     => 'custom_theme_guard',
				'type'        => 'number',
				'input_attrs' => array( 'min' => 0 ),
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_guard_jstoken',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_guard_jstoken',
		array(
			'label'       => __( 'Require JavaScript on order forms', 'custom-theme' ),
			'description' => __( 'Rejects order posts from scripts that never ran the page — catches most automated spam. Visitors with JavaScript fully disabled cannot order while this is on.', 'custom-theme' ),
			'section'     => 'custom_theme_guard',
			'type'        => 'checkbox',
		)
	);

	/*
	|----------------------------------------------------------------------
	| Section: SEO & Search — organic ranking prerequisites
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_seo',
		array(
			'title'       => __( 'SEO & Search', 'custom-theme' ),
			'priority'    => 42,
			'description' => __( 'Google organic-ranking groundwork: Search Console verification, meta descriptions, social share cards and structured data. WooCommerce already outputs product schema and WP core already serves an XML sitemap.', 'custom-theme' ),
		)
	);

	$wp_customize->add_setting(
		'mironebd_seo_gsc',
		array(
			'default'           => '',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_seo_gsc',
		array(
			'label'       => __( 'Google Search Console verification', 'custom-theme' ),
			'description' => __( 'Paste the HTML-tag verification token or the whole <meta> tag from Search Console. Required to submit your sitemap and see search performance.', 'custom-theme' ),
			'section'     => 'custom_theme_seo',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'mironebd_seo_home_desc',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'mironebd_seo_home_desc',
		array(
			'label'       => __( 'Front page meta description', 'custom-theme' ),
			'description' => __( 'What Google shows under your homepage result. ~155 chars, say what you sell — e.g. "Men\u2019s leather bags, wallets & accessories in Bangladesh. Cash on delivery nationwide." Empty = uses the site tagline.', 'custom-theme' ),
			'section'     => 'custom_theme_seo',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'mironebd_seo_home_title',
		array(
			'default'           => '',
			'sanitize_callback' => 'custom_theme_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'mironebd_seo_home_title',
		array(
			'label'       => __( 'Front page title tag (optional)', 'custom-theme' ),
			'description' => __( 'Overrides the homepage browser/search title — e.g. "MirOne – Men\u2019s Bags & Accessories in Bangladesh". Empty = default "Site Title – Tagline".', 'custom-theme' ),
			'section'     => 'custom_theme_seo',
			'type'        => 'text',
		)
	);

	$seo_toggles = array(
		'mironebd_seo_desc'   => __( 'Meta descriptions', 'custom-theme' ),
		'mironebd_seo_og'     => __( 'Social share cards (Open Graph / Twitter)', 'custom-theme' ),
		'mironebd_seo_schema' => __( 'Structured data (Organization + search box)', 'custom-theme' ),
	);
	foreach ( $seo_toggles as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => true,
				'sanitize_callback' => 'custom_theme_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'custom_theme_seo',
				'type'    => 'checkbox',
			)
		);
	}

	/*
	|----------------------------------------------------------------------
	| Section: Courier Check — delivery success ratio per phone
	|----------------------------------------------------------------------
	*/
	$wp_customize->add_section(
		'custom_theme_courier',
		array(
			'title'       => __( 'Courier Check', 'custom-theme' ),
			'priority'    => 43,
			'description' => __( 'See a customer\'s delivery success ratio before confirming a COD order. Get the API key + secret from your courier merchant portal (Steadfast: portal Settings > API). Check any number under WooCommerce > Courier Check.', 'custom-theme' ),
		)
	);

	$courier_fields = array(
		'mironebd_courier_steadfast_key'    => array(
			__( 'Steadfast API key', 'custom-theme' ),
			__( 'From the Steadfast merchant portal API settings.', 'custom-theme' ),
		),
		'mironebd_courier_steadfast_secret' => array(
			__( 'Steadfast API secret', 'custom-theme' ),
			__( 'Keep it private — it is stored in the WordPress database and never printed on the site.', 'custom-theme' ),
		),
	);
	foreach ( $courier_fields as $id => $f ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => 'custom_theme_sanitize_text',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $f[0],
				'description' => $f[1],
				'section'     => 'custom_theme_courier',
				'type'        => 'text',
			)
		);
	}

	$wp_customize->add_setting(
		'mironebd_courier_column',
		array(
			'default'           => true,
			'sanitize_callback' => 'custom_theme_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'mironebd_courier_column',
		array(
			'label'       => __( '"Delivery record" column on the orders list', 'custom-theme' ),
			'description' => __( 'Shows the cached ratio, or a one-click Check button — the API is only called when you ask, so the list stays fast.', 'custom-theme' ),
			'section'     => 'custom_theme_courier',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'mironebd_courier_cache_hours',
		array(
			'default'           => 24,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'mironebd_courier_cache_hours',
		array(
			'label'       => __( 'Result cache (hours)', 'custom-theme' ),
			'description' => __( 'How long a phone\'s ratio is reused before a fresh API call. Minimum 1.', 'custom-theme' ),
			'section'     => 'custom_theme_courier',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 1 ),
		)
	);
}
add_action( 'customize_register', 'custom_theme_customize_register' );

/**
 * Passthrough sanitizer for the tracking-code textarea — only reachable by
 * admins via the Customizer; stripping tags would break pixel snippets.
 */
function custom_theme_sanitize_raw( $value ) {
	return $value;
}

/**
 * Print the tracking snippet in <head>.
 */
function custom_theme_head_code() {
	// Merchant-pasted pixels fire the live ID — keep them off dev copies
	// the same way the native module stays silent there.
	if ( function_exists( 'custom_theme_trk_local_env' ) && custom_theme_trk_local_env() ) {
		return;
	}
	$code = get_theme_mod( 'ct_head_code', '' );
	if ( '' !== trim( $code ) ) {
		echo $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'wp_head', 'custom_theme_head_code', 5 );

/**
 * Output customizer-driven CSS variables — runs last in wp_head so it wins
 * over the enqueued stylesheet.
 */
function custom_theme_customizer_css() {
	$primary   = get_theme_mod( 'mironebd_primary_color', '#ff9b05' );
	$secondary = get_theme_mod( 'mironebd_secondary_color', '#1a1a1a' );
	$text      = get_theme_mod( 'mironebd_text_color', '#333333' );
	$sale      = get_theme_mod( 'mironebd_sale_color', '#d5222b' );
	$btn_bg    = get_theme_mod( 'mironebd_btn_bg', '#1a1a1a' );
	$btn_text  = get_theme_mod( 'mironebd_btn_text', '#ffffff' );
	$foot_bg   = get_theme_mod( 'mironebd_footer_bg', '#1a1a1a' );
	$foot_txt  = get_theme_mod( 'mironebd_footer_text', '#b3b3b3' );
	$radius    = (int) get_theme_mod( 'mironebd_border_radius', 6 );
	$container = (int) get_theme_mod( 'mironebd_container_width', 1300 );
	$base_size = (int) get_theme_mod( 'mironebd_base_font_size', 14 );

	$card_t    = (int) get_theme_mod( 'mironebd_card_title_size', 14 );
	$card_p    = (int) get_theme_mod( 'mironebd_card_price_size', 15 );
	$card_pc   = get_theme_mod( 'mironebd_card_price_color', '#1a1a1a' );
	$card_bc   = get_theme_mod( 'mironebd_card_border_color', '#e6e6e6' );
	$ratios    = array( 'square' => '1 / 1', 'portrait' => '3 / 4', 'landscape' => '4 / 3' );
	$ratio_key = get_theme_mod( 'mironebd_card_ratio', 'square' );
	$card_r    = isset( $ratios[ $ratio_key ] ) ? $ratios[ $ratio_key ] : '1 / 1';
	$sp_t      = (int) get_theme_mod( 'mironebd_sp_title_size', 26 );
	$sp_p      = (int) get_theme_mod( 'mironebd_sp_price_size', 24 );
	$sp_pc     = get_theme_mod( 'mironebd_sp_price_color', '#1a1a1a' );

	$hook_size   = (int) get_theme_mod( 'mironebd_sp_price_hook_size', 14 );
	$hook_color  = get_theme_mod( 'mironebd_sp_price_hook_color', '#d5222b' );
	$hook_bg     = get_theme_mod( 'mironebd_sp_price_hook_bg', '' );
	$hook_rotate = (int) get_theme_mod( 'mironebd_sp_price_hook_rotate', 0 );
	$hook_style  = get_theme_mod( 'mironebd_sp_price_hook_style', 'bold' );
	$hook_decls  = 'font-size:' . $hook_size . 'px;color:' . esc_attr( $hook_color ) . ';';
	if ( $hook_bg ) {
		$hook_decls .= 'background:' . esc_attr( $hook_bg ) . ';padding:2px 10px;border-radius:999px;';
	}
	if ( $hook_rotate ) {
		$hook_decls .= 'transform:rotate(-' . $hook_rotate . 'deg);';
	}
	$hook_decls .= in_array( $hook_style, array( 'bold', 'bold-italic' ), true ) ? 'font-weight:700;' : 'font-weight:400;';
	$hook_decls .= in_array( $hook_style, array( 'italic', 'bold-italic' ), true ) ? 'font-style:italic;' : 'font-style:normal;';

	$gth_w   = min( 160, max( 60, (int) get_theme_mod( 'mironebd_gallery_thumb_size', 84 ) ) );
	$gmain_w = min( 60, max( 30, (int) get_theme_mod( 'mironebd_gallery_main_width', 44 ) ) );
	$dp_h    = min( 600, max( 80, (int) get_theme_mod( 'mironebd_dp_height', 180 ) ) );

	$gth_row  = min( 8, max( 0, (int) get_theme_mod( 'mironebd_gallery_thumbs_row', 0 ) ) );
	$gth_wrap = (bool) get_theme_mod( 'mironebd_gallery_thumbs_wrap', false );
	$gratio_k = get_theme_mod( 'mironebd_gallery_main_ratio', 'original' );
	$gratio   = isset( $ratios[ $gratio_k ] ) ? $ratios[ $gratio_k ] : '';

	/* Top Products grid card look — scoped to .ct-top-picks. */
	$tp_cols   = min( 3, max( 1, (int) get_theme_mod( 'mironebd_tp_cols_mobile', 2 ) ) );
	$tp_title  = min( 20, max( 11, (int) get_theme_mod( 'mironebd_tp_card_title', 14 ) ) );
	$tp_price  = min( 24, max( 11, (int) get_theme_mod( 'mironebd_tp_card_price', 15 ) ) );
	$tp_gap    = min( 30, max( 8, (int) get_theme_mod( 'mironebd_tp_gap', 16 ) ) );
	$tp_lines  = get_theme_mod( 'mironebd_tp_title_lines', '2' );
	$tp_lines  = in_array( $tp_lines, array( '1', '2', '3' ), true ) ? (int) $tp_lines : 0;
	$tp_ratio  = get_theme_mod( 'mironebd_tp_img_ratio', 'inherit' );
	$tp_btns   = get_theme_mod( 'mironebd_tp_card_buttons', 'both' );
	$tp_btnpos = get_theme_mod( 'mironebd_tp_btn_pos', 'bottom' );
	$tp_pline  = (bool) get_theme_mod( 'mironebd_tp_price_line', true );

	/* Buy-area colors — empty means "theme default", so each declaration
	   is emitted only when the merchant picked a color. */
	$atc_bg       = get_theme_mod( 'mironebd_sp_atc_bg', '' );
	$atc_text     = get_theme_mod( 'mironebd_sp_atc_text', '' );
	$atc_hover    = get_theme_mod( 'mironebd_sp_atc_hover', '' );
	$buy_bg       = get_theme_mod( 'mironebd_sp_buy_bg', '' );
	$buy_hover    = get_theme_mod( 'mironebd_sp_buy_hover', '' );
	$badge_bg     = get_theme_mod( 'mironebd_sp_badge_bg', '' );
	$badge_border = get_theme_mod( 'mironebd_sp_badge_border', '' );
	$badge_text   = get_theme_mod( 'mironebd_sp_badge_text', '' );
	$badge_tick   = get_theme_mod( 'mironebd_sp_badge_tick', '' );

	$atc_decls = '';
	if ( $atc_bg ) {
		$atc_decls .= 'background:' . esc_attr( $atc_bg ) . ' !important;';
	}
	if ( $atc_text ) {
		$atc_decls .= 'color:' . esc_attr( $atc_text ) . ' !important;';
	}
	$badge_box_decls = '';
	if ( $badge_bg ) {
		$badge_box_decls .= 'background:' . esc_attr( $badge_bg ) . ';';
	}
	if ( $badge_border ) {
		$badge_box_decls .= 'border-color:' . esc_attr( $badge_border ) . ';';
	}

	$fonts = array(
		'poppins'       => '"Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans Bengali", "Nirmala UI", sans-serif',
		'inter'         => '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans Bengali", "Nirmala UI", sans-serif',
		'roboto'        => '"Roboto", -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans Bengali", "Nirmala UI", sans-serif',
		'hind-siliguri' => '"Hind Siliguri", "Segoe UI", Roboto, "Noto Sans Bengali", "Nirmala UI", sans-serif',
		'noto-bengali'  => '"Noto Sans Bengali", "Hind Siliguri", "Segoe UI", Roboto, "Nirmala UI", sans-serif',
	);
	$font_key = get_theme_mod( 'mironebd_font_family', 'poppins' );
	$font     = isset( $fonts[ $font_key ] ) ? $fonts[ $font_key ] : $fonts['poppins'];
	?>
	<style id="custom-theme-vars">
		:root {
			--ct-primary: <?php echo esc_attr( $primary ); ?>;
			--ct-dark: <?php echo esc_attr( $secondary ); ?>;
			--ct-text: <?php echo esc_attr( $text ); ?>;
			--ct-sale: <?php echo esc_attr( $sale ); ?>;
			--ct-radius: <?php echo esc_attr( $radius ); ?>px;
			--ct-font: <?php echo $font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
		}
		.container { max-width: <?php echo get_theme_mod( 'mironebd_full_width', false ) ? 'none' : esc_attr( $container ) . 'px'; ?>; }
		body { font-size: <?php echo esc_attr( $base_size ); ?>px; }
		.btn, .button, button.button,
		.woocommerce a.button, .woocommerce button.button, .woocommerce input.button {
			background: <?php echo esc_attr( $btn_bg ); ?>;
			color: <?php echo esc_attr( $btn_text ); ?>;
		}
		.footer-main { background: <?php echo esc_attr( $foot_bg ); ?>; }
		.footer-main, .footer-contact li, .footer-contact a,
		.footer-menu li a { color: <?php echo esc_attr( $foot_txt ); ?>; }
		.woocommerce ul.products li.product .woocommerce-loop-product__title,
		.woocommerce ul.products li.product h2 { font-size: <?php echo esc_attr( $card_t ); ?>px !important; }
		.woocommerce ul.products li.product .price { font-size: <?php echo esc_attr( $card_p ); ?>px !important; color: <?php echo esc_attr( $card_pc ); ?>; }
		.woocommerce ul.products li.product img { aspect-ratio: <?php echo esc_attr( $card_r ); ?>; }
		.woocommerce ul.products li.product,
		.cat-card, .subcat-card, .post-card,
		.shop-sidebar .widget,
		.ct-features-wrap, .ct-trust-badges,
		.ct-desc-body, .ct-desc-toggle,
		.ct-acc-header, .ct-carousel-slide a,
		.quick-order-form { border-color: <?php echo esc_attr( $card_bc ); ?>; }
		.single-product .summary .product_title { font-size: <?php echo esc_attr( $sp_t ); ?>px; }
		.single-product .price,
		.single-product .price .woocommerce-Price-amount,
		.single-product .price .amount,
		.single-product .price ins .woocommerce-Price-amount,
		.woocommerce div.product p.price,
		.woocommerce div.product span.price { font-size: <?php echo esc_attr( $sp_p ); ?>px !important; color: <?php echo esc_attr( $sp_pc ); ?>; }
		.single-product .price del .woocommerce-Price-amount,
		.single-product .price del .amount { font-size: <?php echo esc_attr( max( 12, $sp_p - 8 ) ); ?>px !important; }
		.single-product .ct-price-hook { <?php echo $hook_decls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> }
		body.single-product { --ct-gth-w: <?php echo esc_attr( $gth_w ); ?>px; --ct-dp-h: <?php echo esc_attr( $dp_h ); ?>px; }
		@media (min-width: 769px) {
			body.single-product div.product div.images { width: <?php echo esc_attr( $gmain_w ); ?>%; }
			body.single-product div.product .ct-video-card.ct-vpos-gallery { width: <?php echo esc_attr( $gmain_w ); ?>%; }
		}
		<?php if ( $gth_row ) : ?>
		body.single-product div.product div.images:not(.ct-gallery-left):not(.ct-gallery-right) .flex-control-thumbs li {
			width: max(44px, calc((100% - <?php echo esc_attr( ( $gth_row - 1 ) * 8 ); ?>px) / <?php echo esc_attr( $gth_row ); ?>));
			flex: 0 0 max(44px, calc((100% - <?php echo esc_attr( ( $gth_row - 1 ) * 8 ); ?>px) / <?php echo esc_attr( $gth_row ); ?>));
		}
		<?php endif; ?>
		<?php if ( $gth_wrap ) : ?>
		body.single-product div.product div.images:not(.ct-gallery-left):not(.ct-gallery-right) .flex-control-thumbs { flex-wrap: wrap; overflow-x: visible; }
		<?php endif; ?>
		<?php if ( $gratio ) : ?>
		body.single-product div.product .woocommerce-product-gallery__image img { aspect-ratio: <?php echo esc_attr( $gratio ); ?>; object-fit: cover; }
		body.single-product div.product div.images .flex-control-thumbs img { aspect-ratio: <?php echo esc_attr( $gratio ); ?>; object-fit: cover; width: 100%; height: auto; }
		<?php endif; ?>
		/* Top Products grid card look — scoped so shop/related cards are untouched. */
		.ct-top-picks ul.products { gap: <?php echo esc_attr( $tp_gap ); ?>px; }
		.ct-top-picks li.product .woocommerce-loop-product__title,
		.ct-top-picks li.product h2 {
			font-size: <?php echo esc_attr( $tp_title ); ?>px !important;
			<?php if ( $tp_lines ) : ?>
			display: -webkit-box;
			-webkit-line-clamp: <?php echo esc_attr( $tp_lines ); ?>;
			-webkit-box-orient: vertical;
			overflow: hidden;
			min-height: calc(<?php echo esc_attr( $tp_lines ); ?> * 1.4em);
			<?php endif; ?>
		}
		.ct-top-picks li.product .price { font-size: <?php echo esc_attr( $tp_price ); ?>px !important; }
		<?php if ( 'inherit' !== $tp_ratio && isset( $ratios[ $tp_ratio ] ) ) : ?>
		.ct-top-picks li.product img { aspect-ratio: <?php echo esc_attr( $ratios[ $tp_ratio ] ); ?>; }
		<?php endif; ?>
		<?php if ( 'cart' === $tp_btns ) : ?>
		.ct-top-picks li.product .buy-now-btn { display: none; }
		<?php elseif ( 'none' === $tp_btns ) : ?>
		.ct-top-picks li.product .button { display: none; }
		<?php endif; ?>
		<?php if ( 'compact' === $tp_btnpos ) : ?>
		/* Equal specificity with the main.css margin-top:auto rule — later
		   position in <head> wins, so the dead space above the button dies. */
		.ct-top-picks ul.products li.product .button { margin-top: 8px; }
		<?php endif; ?>
		<?php if ( $tp_pline ) : ?>
		.ct-top-picks li.product .price del,
		.ct-top-picks li.product .price ins { display: inline-block !important; }
		<?php endif; ?>
		@media (max-width: 768px) {
			.ct-top-picks ul.products { grid-template-columns: repeat(<?php echo esc_attr( $tp_cols ); ?>, 1fr) !important; }
		}
		/* Buy-area colors — each rule prints only when the merchant picked a color. */
		<?php if ( $atc_decls ) : ?>
		.single-product .single_add_to_cart_button { <?php echo $atc_decls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> }
		<?php endif; ?>
		<?php if ( $atc_hover ) : ?>
		.single-product .single_add_to_cart_button:hover { background: <?php echo esc_attr( $atc_hover ); ?> !important; }
		<?php endif; ?>
		<?php if ( $buy_bg ) : ?>
		.single-product .single_buy_now { background: <?php echo esc_attr( $buy_bg ); ?> !important; }
		<?php endif; ?>
		<?php if ( $buy_hover ) : ?>
		.single-product .single_buy_now:hover { background: <?php echo esc_attr( $buy_hover ); ?> !important; }
		<?php endif; ?>
		<?php if ( $badge_box_decls ) : ?>
		.ct-trust-badges { <?php echo $badge_box_decls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> }
		<?php endif; ?>
		<?php if ( $badge_text ) : ?>
		.ct-trust-badges li { color: <?php echo esc_attr( $badge_text ); ?>; }
		<?php endif; ?>
		<?php if ( $badge_tick ) : ?>
		.ct-badge-tick { color: <?php echo esc_attr( $badge_tick ); ?>; }
		<?php endif; ?>
		.hide-cats-meta .product_meta .posted_in { display: none; }
	</style>
	<?php
}
add_action( 'wp_head', 'custom_theme_customizer_css', 99 );
