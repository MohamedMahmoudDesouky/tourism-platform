<?php
defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return;
}
?>
<section class="ts-comments">
	<?php if ( have_comments() ) : ?>
		<h2><?php printf( esc_html( _n( '%d comment', '%d comments', get_comments_number(), 'travel-starter' ) ), (int) get_comments_number() ); ?></h2>
		<ol class="ts-comments__list"><?php wp_list_comments( array( 'style' => 'ol', 'avatar_size' => 48 ) ); ?></ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
