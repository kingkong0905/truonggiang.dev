<?php
/**
 * All projects, at /projects/.
 *
 * @package truonggiang
 */

get_header();
?>

<section class="container container--md page-intro">
	<h1 class="page-title"><?php esc_html_e( "Things I've", 'truonggiang' ); ?> <span class="text-gradient"><?php esc_html_e( 'built', 'truonggiang' ); ?></span>.</h1>
</section>

<section class="container page-section">
	<?php if ( have_posts() ) : ?>
		<div class="project-grid">
			<?php
			$position = 0;
			while ( have_posts() ) :
				the_post();
				$tags   = get_the_terms( get_the_ID(), 'project_tag' );
				$tags   = is_array( $tags ) ? $tags : array();
				$offset = ( 1 === $position % 2 ) ? ' is-offset' : '';
				$position++;
				?>
				<a class="brutal-card project-card<?php echo esc_attr( $offset ); ?>" href="<?php the_permalink(); ?>"<?php echo truonggiang_track_attrs( 'select_item', 'view_project', 'projects_archive', get_the_ID(), get_the_title(), 'project' ); ?>>
					<span class="project-card__index mono"><?php echo esc_html( sprintf( '%02d', $position ) ); ?></span>
					<h2 class="project-card__title"><?php the_title(); ?></h2>
					<?php if ( has_excerpt() ) : ?>
						<p class="project-card__desc"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
					<?php endif; ?>
					<?php if ( $tags ) : ?>
						<ul class="chip-list project-card__tags">
							<?php foreach ( $tags as $tag ) : ?>
								<li class="chip chip--outline"><?php echo esc_html( $tag->name ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<span class="project-card__more">
						<?php esc_html_e( 'View project', 'truonggiang' ); ?>
						<?php truonggiang_icon( 'arrow-up-right' ); ?>
					</span>
				</a>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p class="muted"><?php esc_html_e( 'No projects yet.', 'truonggiang' ); ?></p>
	<?php endif; ?>
</section>

<?php
get_footer();
