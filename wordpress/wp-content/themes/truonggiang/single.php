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
		<?php if ( 'blog' === get_post_type() ) : ?>
			<a class="back-link mono" href="<?php echo esc_url( truonggiang_blog_url() ); ?>">← <?php esc_html_e( 'All blog entries', 'truonggiang' ); ?></a>
		<?php else : ?>
			<a class="back-link mono" href="<?php echo esc_url( truonggiang_posts_url() ); ?>">← <?php esc_html_e( 'All posts', 'truonggiang' ); ?></a>
		<?php endif; ?>

		<p class="article__date mono">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
		</p>
		<h1 class="article__title"><?php the_title(); ?></h1>

		<?php /* Empty unless the entry is a Blog entry with a YouTube or TikTok link. */ ?>
		<?php echo truonggiang_blog_video_html( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The markup is escaped in truonggiang_blog_video_embed(). ?>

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
