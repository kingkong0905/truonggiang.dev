<?php
/**
 * 404 template.
 *
 * @package truonggiang
 */

get_header();
?>

<section class="not-found">
	<h1><?php esc_html_e( 'Page not found', 'truonggiang' ); ?></h1>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the home page', 'truonggiang' ); ?></a></p>
</section>

<?php
get_footer();
