<?php
/**
 * Template helper functions and menu fallbacks.
 *
 * @package MirOne_BD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fallback main menu (product categories, mirroring original site nav).
 */
function mironebd_main_menu_fallback() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		echo '<ul class="main-menu"><li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'custom-theme' ) . '</a></li></ul>';
		return;
	}
	$slugs = array( 'mens-bags', 'leather-belt', 'leather-wallet', 'mens-ornaments', 'clothing-wear', 'imported-skincare', 'watch' );
	echo '<ul class="main-menu">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'custom-theme' ) . '</a></li>';
	foreach ( $slugs as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term ) {
			echo '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></li>';
		}
	}
	echo '</ul>';
}

/**
 * Fallback footer quick links.
 */
function mironebd_footer_fallback() {
	echo '<ul class="footer-menu">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'custom-theme' ) . '</a></li>';
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		echo '<li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Shop', 'custom-theme' ) . '</a></li>';
		echo '<li><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'My Account', 'custom-theme' ) . '</a></li>';
		echo '<li><a href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'Cart', 'custom-theme' ) . '</a></li>';
		echo '<li><a href="' . esc_url( wc_get_checkout_url() ) . '">' . esc_html__( 'Checkout', 'custom-theme' ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Fallback footer customer service links.
 */
function mironebd_footer_service_fallback() {
	$pages = array( 'privacy-policy', 'terms-and-conditions', 'refund_returns', 'contact' );
	echo '<ul class="footer-menu">';
	foreach ( $pages as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			echo '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
		}
	}
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		echo '<li><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Track Order', 'custom-theme' ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Section heading markup for homepage.
 */
function mironebd_section_title( $title, $link = '' ) {
	?>
	<div class="section-head">
		<h2 class="section-title"><?php echo esc_html( $title ); ?></h2>
		<?php if ( $link ) : ?>
			<a href="<?php echo esc_url( $link ); ?>" class="section-link">
				<?php esc_html_e( 'View All', 'custom-theme' ); ?>
				<?php echo mironebd_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Render a product category card grid (mirrors homepage category showcase).
 *
 * @param array $args Query args for wp_list / get_terms.
 */
function mironebd_category_cards( $args = array() ) {
	$defaults = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'number'     => 8,
	);
	$terms = get_terms( wp_parse_args( $args, $defaults ) );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return;
	}
	?>
	<div class="cat-cards">
		<?php
		foreach ( $terms as $term ) :
			$thumb_id = get_term_meta( $term->term_id, 'thumbnail_id', true );
			$img      = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium' ) : '';
			$count    = $term->count;
			?>
			<a href="<?php echo esc_url( get_term_link( $term ) ); ?>" class="cat-card">
				<span class="cat-card-img">
					<?php if ( $img ) : ?>
						<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $term->name ); ?>" loading="lazy">
					<?php else : ?>
						<span class="cat-card-placeholder"><?php echo mironebd_icon( 'shop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<?php endif; ?>
				</span>
				<span class="cat-card-name"><?php echo esc_html( $term->name ); ?></span>
				<span class="cat-card-count">
					<?php
					/* translators: %d: product count */
					printf( esc_html( _n( '%d product', '%d products', $count, 'custom-theme' ) ), esc_html( $count ) );
					?>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
	<?php
}
