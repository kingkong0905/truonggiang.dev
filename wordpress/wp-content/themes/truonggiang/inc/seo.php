<?php
/**
 * Search settings for the home page and the person. Yoast SEO (in wp-content/plugins/) writes the <title>, the meta
 * description, Open Graph and the JSON-LD graph. Its home page and person values come from the database, so these
 * filters set them in code instead. The change then deploys with the theme.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TRUONGGIANG_SEO_TITLE       = 'Truong Giang Nguyen – Full-Stack Software Engineer';
const TRUONGGIANG_SEO_DESCRIPTION = 'Truong Giang Nguyen, a Full-Stack Software Engineer from Vietnam specializing in TypeScript, React, Node.js, Go, and scalable fintech & e-commerce systems.';
const TRUONGGIANG_SEO_JOB_TITLE   = 'Full-Stack Software Engineer';

/**
 * Home page title. Yoast gives "/" the posts-page template, so the snippet read "Posts - ...".
 *
 * @param string $title Title from Yoast.
 * @return string
 */
function truonggiang_seo_home_title( $title ) {
	return is_front_page() ? TRUONGGIANG_SEO_TITLE : $title;
}
add_filter( 'wpseo_title', 'truonggiang_seo_home_title' );
add_filter( 'wpseo_opengraph_title', 'truonggiang_seo_home_title' );
add_filter( 'wpseo_twitter_title', 'truonggiang_seo_home_title' );

/**
 * Home page meta description.
 *
 * @param string $description Description from Yoast.
 * @return string
 */
function truonggiang_seo_home_description( $description ) {
	return is_front_page() ? TRUONGGIANG_SEO_DESCRIPTION : $description;
}
add_filter( 'wpseo_metadesc', 'truonggiang_seo_home_description' );
add_filter( 'wpseo_opengraph_desc', 'truonggiang_seo_home_description' );
add_filter( 'wpseo_twitter_description', 'truonggiang_seo_home_description' );

/**
 * Person schema: the real name, role, skills and profile links. Yoast otherwise uses the WordPress user's
 * nickname. The LinkedIn and GitHub links come from Appearance > Customize, and are left out while they are empty.
 *
 * @param array<string, mixed> $data Person data from Yoast.
 * @return array<string, mixed>
 */
function truonggiang_seo_person_data( $data ) {
	$data['name']     = 'Truong Giang Nguyen';
	$data['jobTitle'] = TRUONGGIANG_SEO_JOB_TITLE;
	$data['address']  = array(
		'@type'          => 'PostalAddress',
		'addressCountry' => 'VN',
	);

	$skills = truonggiang_get_skills();
	if ( $skills ) {
		$data['knowsAbout'] = $skills;
	}

	$same_as = isset( $data['sameAs'] ) ? (array) $data['sameAs'] : array();
	foreach ( array( 'truonggiang_linkedin', 'truonggiang_github' ) as $mod ) {
		$url = (string) get_theme_mod( $mod, '' );
		if ( '' !== $url && ! in_array( $url, $same_as, true ) ) {
			$same_as[] = $url;
		}
	}
	$data['sameAs'] = array_values( $same_as );

	return $data;
}
add_filter( 'wpseo_schema_person_data', 'truonggiang_seo_person_data' );

/**
 * Blog posts use BlogPosting, which is more specific than Yoast's generic Article. The other fields stay as Yoast
 * writes them (author, datePublished, dateModified).
 *
 * @param string|string[] $type      Schema type from Yoast.
 * @param object          $indexable Yoast indexable for the content being shown.
 * @return string|string[]
 */
function truonggiang_seo_article_type( $type, $indexable ) {
	if ( ! is_object( $indexable ) || 'post' !== $indexable->object_sub_type ) {
		return $type;
	}

	if ( 'Article' === $type ) {
		return 'BlogPosting';
	}

	if ( is_array( $type ) ) {
		return array_map(
			static function ( $item ) {
				return 'Article' === $item ? 'BlogPosting' : $item;
			},
			$type
		);
	}

	return $type;
}
add_filter( 'wpseo_schema_article_type', 'truonggiang_seo_article_type', 10, 2 );
