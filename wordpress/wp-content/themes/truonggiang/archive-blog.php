<?php
/**
 * Blog archive at /blog/: blog entries only, newest first. Posts are listed on the Posts page.
 *
 * @package truonggiang
 */

get_header();
?>

<section class="container container--md page-intro">
	<h1 class="page-title"><span class="text-gradient"><?php esc_html_e( 'Blog', 'truonggiang' ); ?></span>.</h1>
	<p class="page-lead"><?php esc_html_e( 'Ghi chép — thoughts on code, career and life.', 'truonggiang' ); ?></p>
</section>

<section class="container container--md page-section">
	<?php get_template_part( 'template-parts/post-list' ); ?>
</section>

<?php
get_footer();
