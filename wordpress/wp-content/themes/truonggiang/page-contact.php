<?php
/**
 * Template Name: Contact
 *
 * Use it on a page under Page Attributes > Template. The channels come from Appearance > Customize > Profile and contact.
 *
 * @package truonggiang
 */

get_header();
?>

<section class="container container--md page-intro page-section">
	<h1 class="page-title"><?php esc_html_e( "Let's work", 'truonggiang' ); ?> <span class="text-gradient"><?php esc_html_e( 'together', 'truonggiang' ); ?></span>.</h1>
	<p class="page-lead"><?php esc_html_e( "I'm open to full-time software engineering roles. The fastest way to reach me is email.", 'truonggiang' ); ?></p>

	<div class="contact-grid">
		<?php foreach ( truonggiang_contact_channels() as $channel ) : ?>
			<?php
			$is_external = 0 === strpos( $channel['href'], 'http' );
			?>
			<a class="brutal-card contact-card" href="<?php echo esc_url( $channel['href'] ); ?>"<?php echo $is_external ? ' target="_blank" rel="noopener noreferrer"' : ''; ?><?php echo truonggiang_track_attrs( 'cta_click', $channel['key'], 'contact_page' ); ?>>
				<span class="contact-card__label mono"><?php echo esc_html( $channel['label'] ); ?></span>
				<p class="contact-card__value"><?php echo esc_html( $channel['value'] ); ?><?php echo $is_external ? ' ↗' : ''; ?></p>
			</a>
		<?php endforeach; ?>
	</div>

	<?php while ( have_posts() ) : the_post(); ?>
		<?php if ( get_the_content() ) : ?>
			<div class="entry-content contact__content">
				<?php the_content(); ?>
			</div>
		<?php endif; ?>
	<?php endwhile; ?>
</section>

<?php
get_footer();
