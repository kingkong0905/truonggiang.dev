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
require_once get_template_directory() . '/inc/blog.php';
require_once get_template_directory() . '/inc/experience.php';
require_once get_template_directory() . '/inc/analytics.php';
require_once get_template_directory() . '/inc/seo.php';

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
 * Fallback menu, shown until a menu is assigned under Appearance > Menus.
 *
 * Prints the three links the README asks for (Projects, Blog, Contact) in the same list markup as a real menu,
 * so the header looks right on a fresh install. It replaces wp_page_menu, which printed every page as an unstyled list.
 */
function truonggiang_fallback_menu() {
	$items = array(
		array(
			'label'   => __( 'Projects', 'truonggiang' ),
			'url'     => get_post_type_archive_link( 'project' ),
			'current' => is_post_type_archive( 'project' ) || is_singular( 'project' ),
		),
		array(
			'label'   => __( 'Blog', 'truonggiang' ),
			'url'     => truonggiang_blog_url(),
			'current' => is_post_type_archive( 'blog' ) || is_singular( 'blog' ),
		),
		array(
			'label'   => __( 'Contact', 'truonggiang' ),
			'url'     => truonggiang_contact_url(),
			'current' => is_page_template( 'page-contact.php' ),
		),
	);

	echo '<ul class="primary-menu">';
	foreach ( $items as $item ) {
		printf(
			'<li%s><a href="%s">%s</a></li>',
			$item['current'] ? ' class="current-menu-item"' : '',
			esc_url( (string) $item['url'] ),
			esc_html( $item['label'] )
		);
	}
	echo '</ul>';
}

/**
 * The theme's stylesheet with its header comment removed. WordPress reads the header from the file itself.
 *
 * @return string
 */
function truonggiang_theme_css() {
	$css = (string) file_get_contents( get_stylesheet_directory() . '/style.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
	return trim( (string) preg_replace( '#\A/\*.*?\*/#s', '', $css, 1 ) );
}

/**
 * Load the fonts, the stylesheet and the small scripts.
 *
 * The stylesheet is printed inline in the page head. As a separate file it would be a second request on the
 * critical path: the page cannot paint until it arrives. It is about 5 KB compressed, and it has no relative
 * URLs that would break when inlined. The scripts keep their file versions: the modified time, so later edits
 * reach returning visitors.
 */
function truonggiang_enqueue_assets() {
	wp_enqueue_style(
		'truonggiang-fonts',
		'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;700&display=swap',
		array(),
		null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URL is versioned by Google.
	);

	// A handle with no file: WordPress prints only the inline CSS below.
	wp_register_style( 'truonggiang-style', false, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Inline only, no file.
	wp_enqueue_style( 'truonggiang-style' );
	wp_add_inline_style( 'truonggiang-style', truonggiang_theme_css() );

	// Deferred: the scripts run after the page is parsed, in footer order, and do not hold up the first paint.
	wp_enqueue_script(
		'truonggiang-theme',
		get_theme_file_uri( 'assets/js/theme.js' ),
		array(),
		(string) filemtime( get_theme_file_path( 'assets/js/theme.js' ) ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);

	wp_enqueue_script(
		'truonggiang-load-more',
		get_theme_file_uri( 'assets/js/load-more.js' ),
		array(),
		(string) filemtime( get_theme_file_path( 'assets/js/load-more.js' ) ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);

	// Only the project page has a gallery to enlarge.
	if ( is_singular( 'project' ) ) {
		wp_enqueue_script(
			'truonggiang-project-gallery',
			get_theme_file_uri( 'assets/js/project-gallery.js' ),
			array(),
			(string) filemtime( get_theme_file_path( 'assets/js/project-gallery.js' ) ),
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'truonggiang_enqueue_assets' );

/**
 * Load the Google Fonts stylesheet without blocking the first paint. The URL already uses display=swap, so text
 * shows in a fallback font until the web fonts arrive. The <noscript> copy covers browsers without JavaScript.
 *
 * @param string $html   The link tag.
 * @param string $handle Style handle.
 * @param string $href   Stylesheet URL.
 * @return string
 */
function truonggiang_nonblocking_fonts_tag( $html, $handle, $href ) {
	if ( 'truonggiang-fonts' !== $handle ) {
		return $html;
	}

	return sprintf(
		'<link rel="preload" href="%s" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">',
		esc_url( $href )
	) . '<noscript>' . $html . '</noscript>';
}
add_filter( 'style_loader_tag', 'truonggiang_nonblocking_fonts_tag', 10, 3 );

/**
 * Flush the rewrite rules when the theme is activated, so /projects/ works straight away.
 */
add_action( 'after_switch_theme', 'flush_rewrite_rules' );
