<?php
/**
 * Single post template.
 *
 * @package MirOne_BD
 */

get_header();
?>
<main class="site-main container has-sidebar">
	<div class="content-area">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-post' ); ?>>
				<header class="entry-header">
					<h1 class="entry-title"><?php the_title(); ?></h1>
					<div class="entry-meta">
						<span class="posted-on"><?php echo esc_html( get_the_date() ); ?></span>
						<span class="byline"><?php esc_html_e( 'by', 'custom-theme' ); ?> <?php the_author(); ?></span>
						<?php if ( has_category() ) : ?>
							<span class="cat-links"><?php the_category( ', ' ); ?></span>
						<?php endif; ?>
					</div>
				</header>
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="entry-thumb"><?php the_post_thumbnail( 'large' ); ?></div>
				<?php endif; ?>
				<div class="entry-content">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'custom-theme' ),
							'after'  => '</div>',
						)
					);
					?>
				</div>
				<footer class="entry-footer"><?php the_tags( '<span class="tags-links">', ', ', '</span>' ); ?></footer>
			</article>
			<?php
			the_post_navigation(
				array(
					'prev_text' => '<span class="nav-sub">' . esc_html__( 'Previous:', 'custom-theme' ) . '</span> <span class="nav-title">%title</span>',
					'next_text' => '<span class="nav-sub">' . esc_html__( 'Next:', 'custom-theme' ) . '</span> <span class="nav-title">%title</span>',
				)
			);
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</div>
	<?php get_sidebar(); ?>
</main>
<?php
get_footer();
