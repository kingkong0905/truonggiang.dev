<?php
/**
 * Plugin Name: truonggiang Version
 * Description: Sends an X-Truonggiang-Version header with the commit the image was built from. The deploy workflow waits for it before it purges the Cloudflare cache.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'send_headers',
	static function () {
		$version = getenv( 'TRUONGGIANG_VERSION' );
		if ( is_string( $version ) && '' !== $version ) {
			header( 'X-Truonggiang-Version: ' . $version );
		}
	}
);
