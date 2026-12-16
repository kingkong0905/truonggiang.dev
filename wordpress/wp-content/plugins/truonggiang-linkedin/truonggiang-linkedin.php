<?php
/**
 * Plugin Name: Truong Giang LinkedIn Share
 * Description: When a blog post is published, Gemini writes a LinkedIn post from it. The post goes to your LinkedIn profile with a link back to the blog.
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
require_once __DIR__ . '/includes/class-linkedin-gemini.php';
require_once __DIR__ . '/includes/class-gemini-settings.php';
require_once __DIR__ . '/includes/class-linkedin-settings.php';
require_once __DIR__ . '/includes/class-linkedin-share.php';

TRUONGGIANG_Gemini_Settings::init();
TRUONGGIANG_LinkedIn_Settings::init();
TRUONGGIANG_LinkedIn_Share::init();
