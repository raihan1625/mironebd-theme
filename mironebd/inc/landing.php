<?php
/**
 * Landing module:
 *  - Big sub-category cards on product_cat archives that have children
 *    (mirrors the reference /mens-bags/ landing layout).
 *  - [custom_landing] shortcode so a non-coder can drop a full landing
 *    section into ANY page (Elementor, block editor, or plain page).
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render one set of large sub-category cards for a product_cat term.
 *
 * @param int $parent_term_id Parent term (0 = top level).
 * @param int $limit          Max cards.
 */
function custom_theme_subcat_cards( $parent_term_id = 0, $limit = 12 ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $parent_term_id,
			'hide_empty' => true,
			'number'     => $limit,
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return;
	}
	?>
	<div class="subcat-cards">
		<?php
		foreach ( $terms as $term ) :
			$thumb_id = get_term_meta( $term->term_id, 'thumbnail_id', true );
			$img      = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium_large' ) : wc_placeholder_img_src( 'medium_large' );
			?>
			<a href="<?php echo esc_url( get_term_link( $term ) ); ?>" class="subcat-card">
				<span class="subcat-card-img">
					<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $term->name ); ?>" loading="lazy">
				</span>
				<span class="subcat-card-body">
					<strong class="subcat-card-name"><?php echo esc_html( $term->name ); ?></strong>
					<span class="subcat-card-count">
						<?php
						/* translators: %d: product count */
						printf( esc_html( _n( '%d product', '%d products', $term->count, 'custom-theme' ) ), esc_html( $term->count ) );
						?>
					</span>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * On a product_cat archive with children, show the big sub-category cards
 * right after the toolbar (reference site behaviour).
 */
function custom_theme_archive_subcats() {
	if ( ! is_product_category() || ! get_theme_mod( 'mironebd_subcat_cards', true ) ) {
		return;
	}
	$term = get_queried_object();
	if ( ! $term || empty( $term->term_id ) ) {
		return;
	}
	$children = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $term->term_id,
			'hide_empty' => true,
			'number'     => 1,
			'fields'     => 'ids',
		)
	);
	if ( is_wp_error( $children ) || empty( $children ) ) {
		return;
	}
	echo '<section class="archive-subcats">';
	custom_theme_subcat_cards( $term->term_id, 12 );
	echo '</section>';
}
add_action( 'woocommerce_before_shop_loop', 'custom_theme_archive_subcats', 45 );

/**
 * [custom_landing category="slug" title="..." products="8" subcats="yes"]
 *
 * Renders a full landing block: heading, child-category cards, product grid.
 * Drop it into any Elementor page or the block editor.
 */
function custom_theme_landing_shortcode( $atts ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return '';
	}
	$atts = shortcode_atts(
		array(
			'category' => '',
			'title'    => '',
			'products' => 8,
			'subcats'  => 'yes',
		),
		$atts,
		'custom_landing'
	);

	$term = null;
	if ( '' !== $atts['category'] ) {
		$term = get_term_by( 'slug', sanitize_title( $atts['category'] ), 'product_cat' );
	}

	ob_start();
	echo '<div class="custom-landing">';

	if ( $term ) {
		printf(
			'<h2 class="landing-title">%s</h2>',
			esc_html( '' !== $atts['title'] ? $atts['title'] : $term->name )
		);
		if ( 'yes' === $atts['subcats'] ) {
			custom_theme_subcat_cards( $term->term_id, 12 );
		}
		echo do_shortcode(
			sprintf(
				'[products columns="4" limit="%d" category="%s"]',
				(int) $atts['products'],
				esc_attr( $term->slug )
			)
		);
	} else {
		if ( '' !== $atts['title'] ) {
			printf( '<h2 class="landing-title">%s</h2>', esc_html( $atts['title'] ) );
		}
		custom_theme_subcat_cards( 0, 12 );
		echo do_shortcode( sprintf( '[products columns="4" limit="%d"]', (int) $atts['products'] ) );
	}

	echo '</div>';
	return ob_get_clean();
}
add_shortcode( 'custom_landing', 'custom_theme_landing_shortcode' );

/**
 * [ct_products type="featured|new|sale|top_rated|best_selling"
 *              limit="8" columns="4" title="Featured Products" link="auto"]
 *
 * A drop-in product row for Elementor / block pages — brings the built-in
 * homepage sections anywhere. Replaces WoodMart's product-grid element.
 */
function custom_theme_products_shortcode( $atts ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return '';
	}
	$atts = shortcode_atts(
		array(
			'type'    => 'featured',
			'limit'   => 8,
			'columns' => 4,
			'title'   => '',
			'link'    => 'auto',
		),
		$atts,
		'ct_products'
	);

	$map = array(
		'featured'     => array( '[products columns="%1$d" limit="%2$d" visibility="featured" orderby="date" order="DESC"]', __( 'Featured Products', 'custom-theme' ) ),
		'new'          => array( '[products columns="%1$d" limit="%2$d" orderby="date" order="DESC"]', __( 'New Arrivals', 'custom-theme' ) ),
		'sale'         => array( '[sale_products columns="%1$d" limit="%2$d"]', __( 'Best Deals', 'custom-theme' ) ),
		'top_rated'    => array( '[top_rated_products columns="%1$d" limit="%2$d"]', __( 'Top Rated', 'custom-theme' ) ),
		'best_selling' => array( '[best_selling_products columns="%1$d" limit="%2$d"]', __( 'Best Sellers', 'custom-theme' ) ),
	);
	$type  = isset( $map[ $atts['type'] ] ) ? $atts['type'] : 'featured';
	$title = '' !== $atts['title'] ? $atts['title'] : $map[ $type ][1];
	$link  = ( 'auto' === $atts['link'] ) ? wc_get_page_permalink( 'shop' ) : $atts['link'];

	ob_start();
	echo '<div class="ct-products-row">';
	if ( $title || $link ) {
		echo '<div class="section-head">';
		if ( $title ) {
			printf( '<h2 class="section-title">%s</h2>', esc_html( $title ) );
		}
		if ( $link ) {
			printf(
				'<a href="%s" class="section-link">%s %s</a>',
				esc_url( $link ),
				esc_html__( 'View All', 'custom-theme' ),
				mironebd_icon( 'arrow' )
			);
		}
		echo '</div>';
	}
	echo do_shortcode( sprintf( $map[ $type ][0], (int) $atts['columns'], (int) $atts['limit'] ) );
	echo '</div>';
	return ob_get_clean();
}
add_shortcode( 'ct_products', 'custom_theme_products_shortcode' );
