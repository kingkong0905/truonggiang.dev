<?php
/**
 * Theme setup for truonggiang.dev. The design follows the life-work-portrait site.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/svg.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/post-types.php';
require_once get_template_directory() . '/inc/analytics.php';

/**
 * Register theme features and menus.
 */
function truonggiang_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'truonggiang' ),
		)
	);
}
add_action( 'after_setup_theme', 'truonggiang_setup' );

/**
 * Load the stylesheet, the fonts and the small script.
 *
 * The versions are the files' modified times, not fixed numbers. The cache config keeps CSS and JavaScript in
 * browsers for a year, so a fixed version would hide later edits from returning visitors.
 */
function truonggiang_enqueue_assets() {
	wp_enqueue_style(
		'truonggiang-fonts',
		'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;700&display=swap',
		array(),
		null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URL is versioned by Google.
	);

	wp_enqueue_style(
		'truonggiang-style',
		get_stylesheet_uri(),
		array( 'truonggiang-fonts' ),
		(string) filemtime( get_stylesheet_directory() . '/style.css' )
	);

	wp_enqueue_script(
		'truonggiang-theme',
		get_theme_file_uri( 'assets/js/theme.js' ),
		array(),
		(string) filemtime( get_theme_file_path( 'assets/js/theme.js' ) ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'truonggiang_enqueue_assets' );

/**
 * Flush the rewrite rules when the theme is activated, so /projects/ works straight away.
 */
add_action( 'after_switch_theme', 'flush_rewrite_rules' );
