<?php
/**
 * Customizer settings for the profile: skills, experience and contact links. Edit them under Appearance > Customize.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values. The same values are used when a setting has never been saved.
 *
 * @return array<string, string>
 */
function truonggiang_defaults() {
	return array(
		'skills'     => "TypeScript\nReact\nNode.js\nGo\nPostgreSQL\nAWS\nDocker\nSystem Design",
		'experience' => "2023 — Now | Senior Software Engineer | Fintech startup | Led payments platform serving 2M+ users.\n2020 — 2023 | Software Engineer | E-commerce company | Built checkout & search, cut load time 40%.\n2018 — 2020 | Junior Developer | Digital agency | Shipped 15+ client web apps.",
		'email'      => 'hello@example.com',
		'linkedin'   => 'https://www.linkedin.com/in/your-profile',
		'github'     => 'https://github.com/your-username',
		'tiktok'     => 'https://www.tiktok.com/@code.cua.giang',
		'youtube'    => 'https://www.youtube.com/@gianglamdev',
		'facebook'   => 'https://www.facebook.com/truonggiang.dev/',
	);
}

/**
 * Split a textarea value into non-empty lines.
 *
 * @param string $text Raw text.
 * @return string[]
 */
function truonggiang_lines( $text ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}

/**
 * Skills for the scrolling bar on the home page.
 *
 * @return string[]
 */
function truonggiang_get_skills() {
	$defaults = truonggiang_defaults();
	return truonggiang_lines( get_theme_mod( 'truonggiang_skills', $defaults['skills'] ) );
}

/**
 * Experience entries for the home page. The roles in wp-admin under Experience win. Until there are any, the
 * lines in Appearance > Customize are used, each "year | role | company | note".
 *
 * @return array<int, array{year: string, role: string, org: string, note: string}>
 */
function truonggiang_get_experience() {
	$posts = truonggiang_get_experience_posts();
	if ( $posts ) {
		return $posts;
	}

	$defaults = truonggiang_defaults();
	$items    = array();

	foreach ( truonggiang_lines( get_theme_mod( 'truonggiang_experience', $defaults['experience'] ) ) as $line ) {
		$parts   = array_pad( array_map( 'trim', explode( '|', $line ) ), 4, '' );
		$items[] = array(
			'year' => $parts[0],
			'role' => $parts[1],
			'org'  => $parts[2],
			'note' => $parts[3],
		);
	}

	return $items;
}

/**
 * Contact channels that have a value. Used by the contact page and the contact link on the home page.
 *
 * @return array<int, array{label: string, value: string, href: string}>
 */
function truonggiang_contact_channels() {
	$defaults = truonggiang_defaults();
	$email    = get_theme_mod( 'truonggiang_email', $defaults['email'] );
	$linkedin = get_theme_mod( 'truonggiang_linkedin', $defaults['linkedin'] );
	$github   = get_theme_mod( 'truonggiang_github', $defaults['github'] );
	$tiktok   = get_theme_mod( 'truonggiang_tiktok', $defaults['tiktok'] );
	$youtube  = get_theme_mod( 'truonggiang_youtube', $defaults['youtube'] );
	$facebook = get_theme_mod( 'truonggiang_facebook', $defaults['facebook'] );
	$channels = array();

	if ( $email ) {
		$channels[] = array(
			'key'   => 'email',
			'label' => __( 'Email', 'truonggiang' ),
			'value' => $email,
			'href'  => 'mailto:' . $email,
		);
	}
	if ( $linkedin ) {
		$channels[] = array(
			'key'   => 'linkedin',
			'label' => 'LinkedIn',
			'value' => truonggiang_display_url( $linkedin ),
			'href'  => $linkedin,
		);
	}
	if ( $github ) {
		$channels[] = array(
			'key'   => 'github',
			'label' => 'GitHub',
			'value' => truonggiang_display_url( $github ),
			'href'  => $github,
		);
	}
	if ( $tiktok ) {
		$channels[] = array(
			'key'   => 'tiktok',
			'label' => 'TikTok',
			'value' => truonggiang_display_url( $tiktok ),
			'href'  => $tiktok,
		);
	}
	if ( $youtube ) {
		$channels[] = array(
			'key'   => 'youtube',
			'label' => 'YouTube',
			'value' => truonggiang_display_url( $youtube ),
			'href'  => $youtube,
		);
	}
	if ( $facebook ) {
		$channels[] = array(
			'key'   => 'facebook',
			'label' => 'Facebook',
			'value' => truonggiang_display_url( $facebook ),
			'href'  => $facebook,
		);
	}

	return $channels;
}

/**
 * Show a URL without its scheme and "www.", for example "linkedin.com/in/your-profile".
 *
 * @param string $url URL.
 * @return string
 */
function truonggiang_display_url( $url ) {
	return untrailingslashit( preg_replace( '#^https?://(www\.)?#i', '', $url ) );
}

/**
 * URL of the contact page: a page that uses the "Contact" template. Falls back to the email link.
 *
 * @return string
 */
function truonggiang_contact_url() {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'numberposts'    => 1,
			'fields'         => 'ids',
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => 'page-contact.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	if ( $pages ) {
		return get_permalink( $pages[0] );
	}

	$defaults = truonggiang_defaults();
	$email    = get_theme_mod( 'truonggiang_email', $defaults['email'] );

	return $email ? 'mailto:' . $email : home_url( '/' );
}

/**
 * URL of the Blog: the archive of blog entries at /blog/, or the home page while that archive does not exist.
 *
 * @return string
 */
function truonggiang_blog_url() {
	$url = get_post_type_archive_link( 'blog' );
	return $url ? $url : home_url( '/' );
}

/**
 * URL of the Posts page: the page set as "Posts page" under Settings > Reading, or the home page if none is set.
 *
 * @return string
 */
function truonggiang_posts_url() {
	$page_id = (int) get_option( 'page_for_posts' );
	return $page_id ? get_permalink( $page_id ) : home_url( '/' );
}

/**
 * Register the Customizer panel.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function truonggiang_customize_register( $wp_customize ) {
	$defaults = truonggiang_defaults();

	$wp_customize->add_section(
		'truonggiang_profile',
		array(
			'title'    => __( 'Profile and contact', 'truonggiang' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'truonggiang_skills',
		array(
			'default'           => $defaults['skills'],
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'truonggiang_skills',
		array(
			'section'     => 'truonggiang_profile',
			'label'       => __( 'Skills', 'truonggiang' ),
			'description' => __( 'One skill per line. They scroll across the home page.', 'truonggiang' ),
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'truonggiang_experience',
		array(
			'default'           => $defaults['experience'],
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'truonggiang_experience',
		array(
			'section'     => 'truonggiang_profile',
			'label'       => __( 'Experience (fallback)', 'truonggiang' ),
			'description' => __( 'Shown only while there are no roles under Experience in wp-admin. One role per line: year | role | company | note', 'truonggiang' ),
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'truonggiang_email',
		array(
			'default'           => $defaults['email'],
			'sanitize_callback' => 'sanitize_email',
		)
	);
	$wp_customize->add_control(
		'truonggiang_email',
		array(
			'section' => 'truonggiang_profile',
			'label'   => __( 'Email', 'truonggiang' ),
			'type'    => 'email',
		)
	);

	$wp_customize->add_setting(
		'truonggiang_linkedin',
		array(
			'default'           => $defaults['linkedin'],
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'truonggiang_linkedin',
		array(
			'section' => 'truonggiang_profile',
			'label'   => __( 'LinkedIn URL', 'truonggiang' ),
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'truonggiang_github',
		array(
			'default'           => $defaults['github'],
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'truonggiang_github',
		array(
			'section' => 'truonggiang_profile',
			'label'   => __( 'GitHub URL', 'truonggiang' ),
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'truonggiang_tiktok',
		array(
			'default'           => $defaults['tiktok'],
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'truonggiang_tiktok',
		array(
			'section' => 'truonggiang_profile',
			'label'   => __( 'TikTok URL', 'truonggiang' ),
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'truonggiang_youtube',
		array(
			'default'           => $defaults['youtube'],
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'truonggiang_youtube',
		array(
			'section' => 'truonggiang_profile',
			'label'   => __( 'YouTube URL', 'truonggiang' ),
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'truonggiang_facebook',
		array(
			'default'           => $defaults['facebook'],
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'truonggiang_facebook',
		array(
			'section' => 'truonggiang_profile',
			'label'   => __( 'Facebook page URL', 'truonggiang' ),
			'type'    => 'url',
		)
	);
}
add_action( 'customize_register', 'truonggiang_customize_register' );
