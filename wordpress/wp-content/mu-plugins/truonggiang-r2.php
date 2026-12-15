<?php
/**
 * Plugin Name: truonggiang Cloudflare R2 images
 * Description: Uploads every image added to the media library (including from the editor), the featured photos of projects and blog posts, and the Site Icon, to a Cloudflare R2 bucket, and serves them from its public domain. Set it up under Settings > Cloudflare R2.
 *
 * WordPress loads only the PHP files in this folder, so this file loads the classes in truonggiang-r2/.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/truonggiang-r2/class-r2-images.php';
require_once __DIR__ . '/truonggiang-r2/class-r2-admin.php';

TRUONGGIANG_R2::init();
TRUONGGIANG_R2_Admin::init();
