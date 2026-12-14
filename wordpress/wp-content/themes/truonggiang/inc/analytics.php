<?php
/**
 * Google Tag Manager, Google Analytics 4, Google Ads and click tracking. The IDs are set in Appearance > Customize >
 * Analytics. Nothing is loaded while they are empty.
 *
 * GA4 events: select_item (a click on a project card), cta_click (a click on See my work, Hire me, Notes over coffee,
 * a contact channel, or a blog post card), and view_project (a project page view).
 *
 * Google Ads: a click on the email contact channel sends a conversion when a conversion label is set.
 *
 * Adapted from the kim-flower theme. The shop events (product view_item, product remarketing) do not apply here.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return string GA4 measurement ID (G-XXXXXXX), or '' when tracking is off.
 */
function truonggiang_ga_id() {
	$id = trim( (string) get_theme_mod( 'truonggiang_ga_id', '' ) );
	return preg_match( '/^G-[A-Z0-9]+$/', $id ) ? $id : '';
}

/**
 * @return string Google Ads ID (AW-XXXXXXXXX), or ''.
 */
function truonggiang_ads_id() {
	$id = trim( (string) get_theme_mod( 'truonggiang_ads_id', '' ) );
	return preg_match( '/^AW-[0-9]+$/', $id ) ? $id : '';
}

/**
 * @return string Google Ads conversion label, or ''.
 */
function truonggiang_ads_label() {
	$label = trim( (string) get_theme_mod( 'truonggiang_ads_label', '' ) );
	return preg_match( '/^[A-Za-z0-9_-]+$/', $label ) ? $label : '';
}

/**
 * @return string Google Tag Manager container ID (GTM-XXXXXXX), or ''.
 */
function truonggiang_gtm_id() {
	$id = trim( (string) get_theme_mod( 'truonggiang_gtm_id', '' ) );
	return preg_match( '/^GTM-[A-Z0-9]+$/', $id ) ? $id : '';
}

/**
 * The tags on the site: the GA4 measurement ID and the Google Ads ID, when they are set.
 *
 * @return string[]
 */
function truonggiang_tag_ids() {
	return array_values( array_filter( array( truonggiang_ga_id(), truonggiang_ads_id() ) ) );
}

/**
 * The Google Tag Manager loader, in the page head. It runs before the Google tag below.
 */
function truonggiang_gtm_head() {
	$id = truonggiang_gtm_id();
	if ( '' === $id ) {
		return;
	}

	echo '<script async src="https://www.googletagmanager.com/gtm.js?id=' . esc_attr( $id ) . '"></script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	echo "<script>\n  window.dataLayer = window.dataLayer || [];\n  function gtag(){dataLayer.push(arguments);}\n  gtag('js', new Date());\n</script>\n";
}
add_action( 'wp_head', 'truonggiang_gtm_head', 1 );

/**
 * The Tag Manager <noscript> frame, right after <body>, as Google's snippet asks.
 */
function truonggiang_gtm_body() {
	$id = truonggiang_gtm_id();
	if ( '' === $id ) {
		return;
	}

	echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $id ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
}
add_action( 'wp_body_open', 'truonggiang_gtm_body' );

/**
 * The Google tag, in the page head: the same script as Google's standard snippet, with one config line per tag.
 */
function truonggiang_analytics_head() {
	$ids = truonggiang_tag_ids();
	if ( empty( $ids ) ) {
		return;
	}

	echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr( $ids[0] ) . '"></script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	$script = "  window.dataLayer = window.dataLayer || [];\n"
		. "  function gtag(){dataLayer.push(arguments);}\n"
		. "  gtag('js', new Date());\n";
	foreach ( $ids as $id ) {
		$script .= "  gtag('config', '" . esc_js( $id ) . "');\n";
	}
	echo "<script>\n" . $script . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_js above.
}
add_action( 'wp_head', 'truonggiang_analytics_head', 2 );

/**
 * The click script, in the footer. Loaded only when a tag is on. The conversion settings are passed to it.
 */
function truonggiang_track_assets() {
	if ( empty( truonggiang_tag_ids() ) && '' === truonggiang_gtm_id() ) {
		return;
	}

	wp_enqueue_script(
		'truonggiang-track',
		get_theme_file_uri( 'assets/js/track.js' ),
		array(),
		(string) filemtime( get_theme_file_path( 'assets/js/track.js' ) ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);

	$ads   = truonggiang_ads_id();
	$label = truonggiang_ads_label();
	if ( '' !== $ads && '' !== $label ) {
		wp_add_inline_script(
			'truonggiang-track',
			'window.tgAdsConversion = ' . wp_json_encode( array( 'send_to' => $ads . '/' . $label ) ) . ';',
			'before'
		);
	}
}
add_action( 'wp_enqueue_scripts', 'truonggiang_track_assets' );

/**
 * Data attributes that tell the click script what was clicked. Use inside a tag: <a <?php echo ... ?>>.
 *
 * @param string $event    GA4 event name: select_item or cta_click.
 * @param string $cta      Button name, for example view_projects, hire, email. Empty for a plain click.
 * @param string $list     Where on the page: hero, projects_archive, blog_list, contact_page, and so on.
 * @param string $item_id  Item ID (a project or post ID, or a slug). Empty for none.
 * @param string $item_name Item name.
 * @param string $category Item category, for example "post". Empty for none.
 * @return string Attributes, with a leading space.
 */
function truonggiang_track_attrs( $event, $cta, $list, $item_id = '', $item_name = '', $category = '' ) {
	$attrs = ' data-tg-event="' . esc_attr( $event ) . '" data-tg-list="' . esc_attr( $list ) . '"';
	if ( '' !== $cta ) {
		$attrs .= ' data-tg-cta="' . esc_attr( $cta ) . '"';
	}
	if ( '' !== (string) $item_id ) {
		$attrs .= ' data-tg-item-id="' . esc_attr( (string) $item_id ) . '" data-tg-item-name="' . esc_attr( $item_name ) . '"';
	}
	if ( '' !== $category ) {
		$attrs .= ' data-tg-item-category="' . esc_attr( $category ) . '"';
	}
	return $attrs;
}

/**
 * On project pages: a view_project event, with the project ID and name.
 */
function truonggiang_project_view_tracking() {
	if ( '' === truonggiang_ga_id() || ! is_singular( 'project' ) ) {
		return;
	}

	$post_id = get_queried_object_id();
	$params  = array(
		'project_id'   => (string) $post_id,
		'project_name' => get_the_title( $post_id ),
	);

	echo '<script>if(typeof window.gtag==="function"){window.gtag("event","view_project",' . wp_json_encode( $params ) . ');}</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode output.
}
add_action( 'wp_footer', 'truonggiang_project_view_tracking', 5 );

/**
 * Customizer fields for the IDs.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function truonggiang_analytics_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'truonggiang_analytics',
		array(
			'title'       => __( 'Analytics', 'truonggiang' ),
			'description' => __( 'Leave every field empty to load no tracking. IDs look like G-XXXXXXXXXX, AW-123456789, GTM-XXXXXXX.', 'truonggiang' ),
			'priority'    => 40,
		)
	);

	$fields = array(
		'truonggiang_ga_id'     => array( 'GA4 measurement ID', 'G-XXXXXXXXXX' ),
		'truonggiang_ads_id'    => array( 'Google Ads ID', 'AW-XXXXXXXXX' ),
		'truonggiang_ads_label' => array( 'Google Ads conversion label (for email clicks)', '' ),
		'truonggiang_gtm_id'    => array( 'Google Tag Manager container ID', 'GTM-XXXXXXX' ),
	);

	foreach ( $fields as $key => $field ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'section'     => 'truonggiang_analytics',
				'label'       => $field[0],
				'description' => '' !== $field[1] ? sprintf( /* translators: %s: example ID */ __( 'Example: %s', 'truonggiang' ), $field[1] ) : '',
				'type'        => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'truonggiang_analytics_customize_register' );
