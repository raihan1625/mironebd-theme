<?php
/**
 * Search results template.
 *
 * @package MirOne_BD
 */

get_header();
?>
<main class="site-main container">
	<header class="archive-header">
		<h1 class="archive-title">
			<?php
			/* translators: %s: search query */
			printf( esc_html__( 'Search Results for: %s', 'custom-theme' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
			?>
		</h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<?php if ( class_exists( 'WooCommerce' ) && 'product' === get_query_var( 'post_type' ) ) : ?>
			<?php
			// Product searches render as real WooCommerce product cards.
			woocommerce_product_loop_start();
			while ( have_posts() ) :
				the_post();
				wc_get_template_part( 'content', 'product' );
			endwhile;
			woocommerce_product_loop_end();
			?>
		<?php else : ?>
			<div class="posts-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', get_post_type() );
				endwhile;
				?>
			</div>
		<?php endif; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</main>
<?php
get_footer();
