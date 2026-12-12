<?php
/**
 * Theme setup for truonggiang.dev.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
 * Load the theme stylesheet.
 *
 * The version is the file's modified time, not a fixed number. The cache config keeps CSS in browsers for a year,
 * so a fixed version would hide later edits from returning visitors.
 */
function truonggiang_enqueue_assets() {
	$stylesheet = get_stylesheet_directory() . '/style.css';

	wp_enqueue_style(
		'truonggiang-style',
		get_stylesheet_uri(),
		array(),
		(string) filemtime( $stylesheet )
	);
}
add_action( 'wp_enqueue_scripts', 'truonggiang_enqueue_assets' );
