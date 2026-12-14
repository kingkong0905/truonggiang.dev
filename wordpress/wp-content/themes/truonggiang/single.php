<?php
/**
 * Single blog post.
 *
 * @package truonggiang
 */

get_header();

while ( have_posts() ) :
	the_post();
	$tags = get_the_tags();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'container container--sm article page-section' ); ?>>
		<a class="back-link mono" href="<?php echo esc_url( truonggiang_blog_url() ); ?>">← <?php esc_html_e( 'All posts', 'truonggiang' ); ?></a>

		<p class="article__date mono">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
		</p>
		<h1 class="article__title"><?php the_title(); ?></h1>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="article__image"><?php the_post_thumbnail( 'large' ); ?></div>
		<?php endif; ?>

		<div class="article__content entry-content">
			<?php the_content(); ?>
		</div>

		<?php if ( $tags ) : ?>
			<ul class="chip-list article__tags">
				<?php foreach ( $tags as $tag ) : ?>
					<li class="chip"><?php echo esc_html( $tag->name ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
