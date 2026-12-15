<?php
/**
 * Site header. Opens <main>, which footer.php closes.
 *
 * @package truonggiang
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php // Marks the page as scripted. The intro loader is hidden in CSS without this class. Runs before paint. ?>
	<script>document.documentElement.classList.add('js');</script>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<?php // Without a Site Icon, the favicon files from the site root are the fallback. With one, wp_head() prints its icon tags instead. ?>
	<?php if ( ! has_site_icon() ) : ?>
		<link rel="icon" type="image/x-icon" href="<?php echo esc_url( home_url( '/favicon.ico' ) ); ?>">
		<link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( home_url( '/favicon-32x32.png' ) ); ?>">
		<link rel="icon" type="image/png" sizes="16x16" href="<?php echo esc_url( home_url( '/favicon-16x16.png' ) ); ?>">
		<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( home_url( '/apple-touch-icon.png' ) ); ?>">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'ai-backdrop' ); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'truonggiang' ); ?></a>

<?php get_template_part( 'template-parts/loader' ); ?>

<header class="site-header">
	<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php truonggiang_coffee_mark(); ?>
		<span><?php bloginfo( 'name' ); ?></span>
	</a>

	<nav class="site-nav" aria-label="<?php esc_attr_e( 'Primary menu', 'truonggiang' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'primary-menu',
				'fallback_cb'    => 'truonggiang_fallback_menu',
			)
		);
		?>
	</nav>
</header>

<main id="content" class="site-main">
