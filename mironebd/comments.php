<?php
/**
 * Comments template.
 *
 * @package MirOne_BD
 */

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			$count = get_comments_number();
			/* translators: %d: number of comments */
			printf( esc_html( _n( '%d Comment', '%d Comments', $count, 'custom-theme' ) ), esc_html( $count ) );
			?>
		</h2>
		<ol class="comment-list">
			<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true ) ); ?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'custom-theme' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>
</div>
