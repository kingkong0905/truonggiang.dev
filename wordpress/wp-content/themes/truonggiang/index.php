<?php
/**
 * Fallback template: search results, archives and any page without a more specific template.
 *
 * @package truonggiang
 */

get_header();
?>

<section class="container container--md page-intro">
	<h1 class="page-title">
		<?php
		if ( is_search() ) {
			/* translators: %s: search query. */
			printf( esc_html__( 'Results for “%s”', 'truonggiang' ), esc_html( get_search_query() ) );
		} elseif ( is_archive() ) {
			the_archive_title();
		} else {
			esc_html_e( 'Latest posts', 'truonggiang' );
		}
		?>
	</h1>
</section>

<section class="container container--md page-section">
	<?php get_template_part( 'template-parts/post-list' ); ?>
</section>

<?php
get_footer();
