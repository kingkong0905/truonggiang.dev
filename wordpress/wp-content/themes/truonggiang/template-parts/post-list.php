<?php
/**
 * A list of blog posts. Used by the blog page, the fallback template and archives.
 *
 * @package truonggiang
 */

if ( have_posts() ) :
	?>
	<div class="post-list">
		<?php
		while ( have_posts() ) :
			the_post();
			$tags = get_the_tags();
			?>
			<a class="brutal-card post-card" href="<?php the_permalink(); ?>"<?php echo truonggiang_track_attrs( 'cta_click', 'view_post', 'blog_list', get_the_ID(), get_the_title(), 'post' ); ?>>
				<time class="post-card__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<h2 class="post-card__title"><?php the_title(); ?></h2>
				<p class="post-card__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
				<?php if ( $tags ) : ?>
					<ul class="chip-list">
						<?php foreach ( $tags as $tag ) : ?>
							<li class="chip"><?php echo esc_html( $tag->name ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</a>
		<?php endwhile; ?>
	</div>
	<?php the_posts_pagination(); ?>
<?php else : ?>
	<p class="muted"><?php esc_html_e( 'Nothing here yet.', 'truonggiang' ); ?></p>
<?php endif; ?>
