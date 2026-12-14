<?php
/**
 * Single page template.
 *
 * @package truonggiang
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'container container--sm article page-section' ); ?>>
		<h1 class="article__title"><?php the_title(); ?></h1>
		<div class="article__content entry-content">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
