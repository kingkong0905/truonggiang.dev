<?php
/**
 * A list of entries: posts on the Posts page, blog entries on the Blog archive. Used by those pages, the fallback template
 * and archives.
 *
 * @package truonggiang
 */

if ( have_posts() ) :
	?>
	<div class="post-list">
		<?php
		while ( have_posts() ) :
			the_post();
			$tags  = get_the_tags();
			$tags  = is_array( $tags ) ? $tags : array();
			$video = truonggiang_blog_video_html( get_the_ID() );
			?>
			<a class="brutal-card post-card" href="<?php the_permalink(); ?>"<?php echo truonggiang_track_attrs( 'cta_click', 'view_post', 'blog_list', get_the_ID(), get_the_title(), get_post_type() ); ?>>
				<time class="post-card__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<h2 class="post-card__title"><?php the_title(); ?></h2>
				<p class="post-card__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
				<?php if ( $tags || $video ) : ?>
					<ul class="chip-list">
						<?php if ( $video ) : ?>
							<li class="chip"><?php esc_html_e( 'Video', 'truonggiang' ); ?></li>
						<?php endif; ?>
						<?php foreach ( $tags as $tag ) : ?>
							<li class="chip"><?php echo esc_html( $tag->name ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</a>
		<?php endwhile; ?>
	</div>
	<?php
	global $wp_query;
	// Without the page count, WordPress returns a link even on the last page.
	$truonggiang_next_url = get_next_posts_page_link( (int) $wp_query->max_num_pages );
	if ( $truonggiang_next_url ) :
		?>
		<nav class="load-more" aria-label="<?php esc_attr_e( 'Pagination', 'truonggiang' ); ?>">
			<a class="brutal-btn load-more__button" href="<?php echo esc_url( $truonggiang_next_url ); ?>" rel="next" data-load-more data-loading-text="<?php esc_attr_e( 'Loading…', 'truonggiang' ); ?>">
				<?php esc_html_e( 'Load more', 'truonggiang' ); ?>
			</a>
		</nav>
	<?php endif; ?>
<?php else : ?>
	<p class="muted"><?php esc_html_e( 'Nothing here yet.', 'truonggiang' ); ?></p>
<?php endif; ?>
