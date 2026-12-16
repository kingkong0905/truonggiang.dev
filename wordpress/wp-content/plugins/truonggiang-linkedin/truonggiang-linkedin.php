<?php
/**
 * Plugin Name: Truong Giang LinkedIn Share
 * Description: When a blog post is published, post its text and featured image to your LinkedIn profile, with a link back to the post.
 * Version: 1.0.0
 * Requires PHP: 8.0
 * Text Domain: truonggiang-linkedin
 *
 * @package truonggiang_linkedin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-linkedin-api.php';
require_once __DIR__ . '/includes/class-linkedin-settings.php';
require_once __DIR__ . '/includes/class-linkedin-share.php';

TRUONGGIANG_LinkedIn_Settings::init();
TRUONGGIANG_LinkedIn_Share::init();
