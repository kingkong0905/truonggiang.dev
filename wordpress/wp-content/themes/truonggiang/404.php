<?php
/**
 * 404 template.
 *
 * @package truonggiang
 */

get_header();
?>

<section class="container container--sm not-found page-section">
	<p class="kicker primary">404 · <?php esc_html_e( 'Page not found', 'truonggiang' ); ?></p>
	<h1 class="page-title not-found__title"><?php esc_html_e( 'This page', 'truonggiang' ); ?> <span class="text-gradient"><?php esc_html_e( 'is missing', 'truonggiang' ); ?></span>.</h1>
	<p class="page-lead"><?php esc_html_e( "The page you're looking for doesn't exist or has been moved.", 'truonggiang' ); ?></p>
	<div class="not-found__actions">
		<a class="brutal-btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go home', 'truonggiang' ); ?></a>
	</div>
</section>

<?php
get_footer();
