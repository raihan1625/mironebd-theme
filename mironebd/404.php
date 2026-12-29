<?php
/**
 * 404 template.
 *
 * @package MirOne_BD
 */

get_header();
?>
<main class="site-main container">
	<div class="error-404">
		<h1 class="error-title"><?php esc_html_e( '404', 'custom-theme' ); ?></h1>
		<p class="error-text"><?php esc_html_e( 'Oops! The page you are looking for does not exist.', 'custom-theme' ); ?></p>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-primary"><?php esc_html_e( 'Back to Home', 'custom-theme' ); ?></a>
		<div class="error-search"><?php get_search_form(); ?></div>
	</div>
</main>
<?php
get_footer();
