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
	<?php // Marks the page as scripted and skips the intro on later pages of the same visit. Runs before paint. ?>
	<script>(function(d){d.classList.add('js');try{if(sessionStorage.getItem('truonggiang-intro')){d.classList.add('intro-seen');}}catch(e){}})(document.documentElement);</script>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/images/favicon.ico' ) ); ?>" sizes="any">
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
