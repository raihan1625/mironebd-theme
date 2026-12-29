<?php
/**
 * Empty state.
 *
 * @package MirOne_BD
 */

?>
<div class="no-results">
	<h2><?php esc_html_e( 'Nothing Found', 'custom-theme' ); ?></h2>
	<p><?php esc_html_e( 'Sorry, nothing matched your request. Try searching with different keywords.', 'custom-theme' ); ?></p>
	<?php get_search_form(); ?>
</div>
