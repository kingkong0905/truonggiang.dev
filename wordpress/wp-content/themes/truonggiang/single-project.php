<?php
/**
 * One project: its images, overview, role, tech stack, highlights and the conceptual flow.
 *
 * @package truonggiang
 */

get_header();

while ( have_posts() ) :
	the_post();

	$post_id    = get_the_ID();
	$category   = get_post_meta( $post_id, 'project_category', true );
	$role       = trim( (string) get_post_meta( $post_id, 'project_role', true ) );
	$images     = truonggiang_project_images( $post_id );
	$highlights = truonggiang_lines( get_post_meta( $post_id, 'project_highlights', true ) );
	$flow       = truonggiang_lines( get_post_meta( $post_id, 'project_flow', true ) );
	$tags       = get_the_terms( $post_id, 'project_tag' );
	$tags       = is_array( $tags ) ? $tags : array();
	$stack      = truonggiang_project_tech_stack( $post_id );
	if ( ! $stack ) {
		// Projects without a tech stack yet show their tags there instead.
		$stack = wp_list_pluck( $tags, 'name' );
	}
	$next       = get_adjacent_post( false, '', false );
	$archive    = get_post_type_archive_link( 'project' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'project' ); ?>>
		<div class="container page-section project__top">
			<a class="back-link mono" href="<?php echo esc_url( (string) $archive ); ?>">← <?php esc_html_e( 'All projects', 'truonggiang' ); ?></a>

			<header class="project__header">
				<?php if ( $category ) : ?>
					<p class="kicker project__category"><?php echo esc_html( $category ); ?></p>
				<?php endif; ?>
				<h1 class="project__title"><span class="text-gradient"><?php the_title(); ?></span></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="project__lead"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
				<?php endif; ?>
				<?php if ( $tags ) : ?>
					<ul class="chip-list project__tags">
						<?php foreach ( $tags as $tag ) : ?>
							<li class="chip chip--card"><?php echo esc_html( $tag->name ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</header>

			<?php if ( $images ) : ?>
				<div class="project__gallery">
					<?php foreach ( $images as $image_id ) : ?>
						<?php $alt = (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ); ?>
						<figure class="project__image">
							<?php echo wp_get_attachment_image( $image_id, 'large', false, array( 'alt' => '' !== $alt ? $alt : get_the_title( $post_id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its output. ?>
						</figure>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="project__body">
				<div class="project__content entry-content">
					<?php the_content(); ?>
				</div>

				<aside class="project__aside">
					<?php if ( $highlights ) : ?>
						<h2 class="aside-title"><?php esc_html_e( 'Design highlights', 'truonggiang' ); ?></h2>
						<ul class="check-list">
							<?php foreach ( $highlights as $highlight ) : ?>
								<li><?php truonggiang_icon( 'check' ); ?><span><?php echo esc_html( $highlight ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( '' !== $role ) : ?>
						<div class="aside-block">
							<p class="kicker"><?php esc_html_e( 'My role', 'truonggiang' ); ?></p>
							<p class="aside-block__text"><?php echo esc_html( $role ); ?></p>
						</div>
					<?php endif; ?>

					<?php if ( $stack ) : ?>
						<div class="aside-block">
							<p class="kicker"><?php esc_html_e( 'Tech stack', 'truonggiang' ); ?></p>
							<ul class="chip-list project__stack">
								<?php foreach ( $stack as $tech ) : ?>
									<li class="chip chip--card"><?php echo esc_html( $tech ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>

		<?php if ( $flow ) : ?>
			<section class="flow">
				<div class="container">
					<h2 class="flow__title"><?php truonggiang_icon( 'layers' ); ?> <?php esc_html_e( 'Conceptual flow', 'truonggiang' ); ?></h2>
					<ol class="flow__steps">
						<?php foreach ( $flow as $index => $step ) : ?>
							<li class="flow__step">
								<span class="flow__num mono"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
								<span class="flow__label"><?php echo esc_html( $step ); ?></span>
								<?php if ( $index < count( $flow ) - 1 ) : ?>
									<span class="flow__arrow"><?php truonggiang_icon( 'arrow-right' ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			</section>
		<?php endif; ?>

		<nav class="container project__nav" aria-label="<?php esc_attr_e( 'Project navigation', 'truonggiang' ); ?>">
			<a class="brutal-btn" href="<?php echo esc_url( (string) $archive ); ?>">← <?php esc_html_e( 'All projects', 'truonggiang' ); ?></a>
			<?php if ( $next ) : ?>
				<a class="project__next" href="<?php echo esc_url( get_permalink( $next ) ); ?>">
					<?php esc_html_e( 'Next:', 'truonggiang' ); ?> <?php echo esc_html( get_the_title( $next ) ); ?>
					<?php truonggiang_icon( 'arrow-right' ); ?>
				</a>
			<?php endif; ?>
		</nav>
	</article>
	<?php
endwhile;

get_footer();
