<?php
/**
 * Homepage template — Elementor-aware.
 *
 * How it decides what to render:
 *  - "auto"   (default): page built with Elementor/block content → that content;
 *              empty page → built-in sections below.
 *  - "builtin": always show the theme's built-in sections (slider, categories,
 *              product rows) and ignore page content.
 *  - "content": always show the page content only.
 *
 * The built-in sections call the_content-aware markup but are NOT rendered
 * when the page is managed in Elementor, so nothing is duplicated.
 *
 * @package MirOne_BD
 */

get_header();

$mode        = get_theme_mod( 'mironebd_home_default', 'auto' );
$page_id     = (int) get_queried_object_id();
$el_data     = $page_id ? get_post_meta( $page_id, '_elementor_data', true ) : '';
$raw_content = $page_id ? trim( (string) get_post_field( 'post_content', $page_id ) ) : '';
$is_preview  = isset( $_GET['elementor-preview'] ) || isset( $_GET['preview_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$has_builder_content = ! empty( $el_data ) || '' !== $raw_content || $is_preview;

$render_content = ( 'content' === $mode )
	|| ( 'auto' === $mode && $has_builder_content );

$count  = (int) get_theme_mod( 'mironebd_section_products_count', 8 );
$has_wc = class_exists( 'WooCommerce' );
?>

<main class="site-main front-page">

	<?php if ( $render_content ) : ?>
		<!-- Page content (Elementor / block editor) -->
		<div class="front-content">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
		</div>

	<?php else : ?>
		<!-- Built-in default sections -->

		<!-- Hero slider -->
		<section class="hero-slider" id="heroSlider">
			<div class="hero-slides">
				<?php
				$has_slide = false;
				for ( $i = 1; $i <= 3; $i++ ) :
					$img      = get_theme_mod( "mironebd_hero_{$i}_image" );
					$title    = get_theme_mod( "mironebd_hero_{$i}_title" );
					$subtitle = get_theme_mod( "mironebd_hero_{$i}_subtitle" );
					$btn_text = get_theme_mod( "mironebd_hero_{$i}_btn_text", __( 'Shop Now', 'custom-theme' ) );
					$btn_link = get_theme_mod( "mironebd_hero_{$i}_btn_link", '/shop/' );
					if ( ! $img && ! $title ) {
						continue;
					}
					$has_slide = true;
					?>
					<div class="hero-slide<?php echo 1 === $i ? ' active' : ''; ?>" data-slide="<?php echo esc_attr( $i ); ?>">
						<?php if ( $img ) : ?>
							<div class="hero-slide-bg" style="background-image:url('<?php echo esc_url( $img ); ?>')"></div>
						<?php endif; ?>
						<div class="container hero-slide-inner">
							<?php if ( $title ) : ?>
								<h2 class="hero-title"><?php echo esc_html( $title ); ?></h2>
							<?php endif; ?>
							<?php if ( $subtitle ) : ?>
								<p class="hero-subtitle"><?php echo esc_html( $subtitle ); ?></p>
							<?php endif; ?>
							<?php if ( $btn_text && $btn_link ) : ?>
								<a href="<?php echo esc_url( $btn_link ); ?>" class="btn btn-primary hero-btn"><?php echo esc_html( $btn_text ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				<?php endfor; ?>

				<?php if ( ! $has_slide ) : ?>
					<div class="hero-slide active">
						<div class="container hero-slide-inner">
							<h2 class="hero-title"><?php bloginfo( 'name' ); ?></h2>
							<p class="hero-subtitle"><?php bloginfo( 'description' ); ?></p>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<button class="hero-nav hero-prev" aria-label="<?php esc_attr_e( 'Previous slide', 'custom-theme' ); ?>">&#8249;</button>
			<button class="hero-nav hero-next" aria-label="<?php esc_attr_e( 'Next slide', 'custom-theme' ); ?>">&#8250;</button>
			<div class="hero-dots" id="heroDots"></div>
		</section>

		<?php if ( $has_wc ) : ?>
			<!-- Category cards -->
			<section class="home-section section-cats">
				<div class="container">
					<?php mironebd_section_title( get_theme_mod( 'mironebd_section_cats_title', __( 'Shop by Category', 'custom-theme' ) ), wc_get_page_permalink( 'shop' ) ); ?>
					<?php mironebd_category_cards( array( 'number' => 8 ) ); ?>
				</div>
			</section>

			<!-- Featured products -->
			<section class="home-section section-featured">
				<div class="container">
					<?php mironebd_section_title( get_theme_mod( 'mironebd_section_featured_title', __( 'Featured Products', 'custom-theme' ) ), wc_get_page_permalink( 'shop' ) ); ?>
					<?php echo do_shortcode( '[products columns="4" limit="' . $count . '" visibility="featured" orderby="date" order="DESC"]' ); ?>
				</div>
			</section>

			<!-- Promo strip -->
			<section class="home-promo">
				<div class="container promo-inner">
					<div class="promo-text">
						<h3><?php echo esc_html( get_theme_mod( 'mironebd_promo_title', __( 'Free shipping on orders over ৳5,000', 'custom-theme' ) ) ); ?></h3>
						<p><?php echo esc_html( get_theme_mod( 'mironebd_promo_text', __( 'Cash on delivery available all over Bangladesh', 'custom-theme' ) ) ); ?></p>
					</div>
					<a href="<?php echo esc_url( get_theme_mod( 'mironebd_promo_link', wc_get_page_permalink( 'shop' ) ) ); ?>" class="btn btn-light">
						<?php echo esc_html( get_theme_mod( 'mironebd_promo_btn', __( 'Shop Now', 'custom-theme' ) ) ); ?>
					</a>
				</div>
			</section>

			<!-- New arrivals -->
			<section class="home-section section-new">
				<div class="container">
					<?php mironebd_section_title( get_theme_mod( 'mironebd_section_new_title', __( 'New Arrivals', 'custom-theme' ) ), wc_get_page_permalink( 'shop' ) ); ?>
					<?php echo do_shortcode( '[products columns="4" limit="' . $count . '" orderby="date" order="DESC"]' ); ?>
				</div>
			</section>

			<!-- Sale products -->
			<section class="home-section section-sale">
				<div class="container">
					<?php mironebd_section_title( get_theme_mod( 'mironebd_section_sale_title', __( 'Best Deals', 'custom-theme' ) ), wc_get_page_permalink( 'shop' ) ); ?>
					<?php echo do_shortcode( '[sale_products columns="4" limit="' . $count . '"]' ); ?>
				</div>
			</section>
		<?php else : ?>
			<section class="home-section">
				<div class="container">
					<p class="wc-missing-notice"><?php esc_html_e( 'Install WooCommerce to display products here.', 'custom-theme' ); ?></p>
				</div>
			</section>
		<?php endif; ?>
	<?php endif; ?>

</main>
<?php
get_footer();
