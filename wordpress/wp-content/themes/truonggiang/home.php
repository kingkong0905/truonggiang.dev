<?php
/**
 * Posts page: lists only posts. Used when a page is set as "Posts page" under Settings > Reading. Blog entries are at /blog/.
 *
 * @package truonggiang
 */

get_header();
?>

<section class="container container--md page-intro">
	<h1 class="page-title"><span class="text-gradient"><?php esc_html_e( 'Posts', 'truonggiang' ); ?></span>.</h1>
	<p class="page-lead"><?php esc_html_e( 'Ghi chép — thoughts on code, career and life.', 'truonggiang' ); ?></p>
</section>

<section class="container container--md page-section">
	<?php get_template_part( 'template-parts/post-list' ); ?>
</section>

<?php
get_footer();
