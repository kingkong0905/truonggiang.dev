<?php
/**
 * Cloudflare R2: stores the photos of projects and blog posts in an R2 bucket and serves them from the bucket's
 * public domain.
 *
 * Each image is uploaded once, with every size WordPress made of it, as soon as WordPress has saved its sizes. That
 * covers every way an image enters the media library: the block editor's toolbar and keyboard shortcut, the classic
 * editor and the Media Library. The featured photo of a project or post is also uploaded when it is saved, if it is
 * not on R2 yet, and the Site Icon is uploaded when it is chosen. The attachment is then marked as uploaded and its
 * URLs point to the public domain. The WordPress copy stays in the media library and is used when R2 is off or the
 * upload failed. "Resync" uploads every featured photo and the Site Icon again, in background batches.
 *
 * Deleting an attachment from the media library deletes its objects from the bucket too.
 *
 * Images added before this was turned on are not uploaded, except a featured photo or the Site Icon (see Resync).
 *
 * Adapted from the gocnhakim-instagram-sync plugin (products and WooCommerce galleries removed).
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TRUONGGIANG_R2 {

	const UPLOADED_META     = '_r2_uploaded';
	const FILES_META        = '_r2_files'; // Local file (relative to uploads) => object name in R2.
	const PENDING_META      = '_r2_pending'; // Object names that may exist in R2 but are not in FILES_META (a failed upload, a replaced size). Deleted with the attachment.
	const SETTINGS_OPTION   = 'truonggiang_r2_settings';
	const QUEUE_OPTION      = 'truonggiang_r2_resync_queue';
	const RESULT_OPTION     = 'truonggiang_r2_resync_result';
	const LAST_ERROR_OPTION = 'truonggiang_r2_last_error';
	const BATCH_HOOK        = 'truonggiang_r2_resync_batch';
	const BATCH_SIZE        = 10;

	/**
	 * The post types whose featured photo goes to R2.
	 */
	const POST_TYPES = array( 'project', 'post', 'blog' );

	/**
	 * Hooks that serve the R2 URL when R2 is enabled, and the background resync.
	 */
	public static function init() {
		add_filter( 'wp_get_attachment_url', array( __CLASS__, 'filter_url' ), 10, 2 );
		add_filter( 'wp_get_attachment_image_src', array( __CLASS__, 'filter_image_src' ), 10, 2 );
		add_filter( 'wp_calculate_image_srcset_meta', array( __CLASS__, 'on_srcset_meta' ), 10, 4 );
		add_filter( 'wp_calculate_image_srcset', array( __CLASS__, 'filter_srcset' ), 10, 5 );
		add_action( self::BATCH_HOOK, array( __CLASS__, 'run_batch' ) );
		// Saving a project or a blog post uploads its photo at the end of the request. The block editor sets the
		// featured image after the post is saved, so the end of the request is the first point where it is known.
		add_action( 'save_post_project', array( __CLASS__, 'queue_post_images' ) );
		add_action( 'save_post_post', array( __CLASS__, 'queue_post_images' ) );
		add_action( 'shutdown', array( __CLASS__, 'upload_queued_post_images' ) );
		// The Site Icon (Site Identity in the Customizer, or Settings > General): uploaded when it is chosen.
		add_action( 'update_option_site_icon', array( __CLASS__, 'on_site_icon_saved' ), 10, 2 );
		add_action( 'add_option_site_icon', array( __CLASS__, 'on_site_icon_saved' ), 10, 2 );
		add_filter( 'wp_update_attachment_metadata', array( __CLASS__, 'on_site_icon_metadata' ), 10, 2 );
		add_action( 'shutdown', array( __CLASS__, 'upload_queued_site_icon' ) );
		// Every image is uploaded when WordPress saves its metadata, which is after its sizes exist and before the
		// editor's response is built. So the editor gets the R2 URLs (see on_image_metadata()).
		add_filter( 'wp_update_attachment_metadata', array( __CLASS__, 'on_image_metadata' ), 10, 2 );
		// The REST response (POST, finalize, edit and the media list) gets the R2 URL in guid, like source_url.
		add_filter( 'rest_prepare_attachment', array( __CLASS__, 'on_rest_attachment' ), 10, 2 );
		// Deleting a file from the media library removes its objects from the bucket too.
		add_action( 'delete_attachment', array( __CLASS__, 'on_attachment_deleted' ) );
	}

	/**
	 * Settings, with defaults for the keys that were never saved.
	 *
	 * @return array
	 */
	public static function settings() {
		$saved = get_option( self::SETTINGS_OPTION, array() );
		return array_merge(
			array(
				'r2_enabled'           => 0,
				'r2_account_id'        => '',
				'r2_bucket'            => '',
				'r2_public_url'        => '',
				'r2_access_key_id'     => '',
				'r2_secret_access_key' => '',
			),
			is_array( $saved ) ? $saved : array()
		);
	}

	/**
	 * @param array $settings Settings to save.
	 */
	public static function update_settings( array $settings ) {
		update_option( self::SETTINGS_OPTION, $settings, false );
	}

	/**
	 * @param array $settings Plugin settings.
	 * @return bool True when every connection setting is filled in, whether R2 is on or off.
	 */
	public static function configured( array $settings ) {
		foreach ( array( 'r2_account_id', 'r2_access_key_id', 'r2_secret_access_key', 'r2_bucket', 'r2_public_url' ) as $key ) {
			if ( '' === trim( (string) ( isset( $settings[ $key ] ) ? $settings[ $key ] : '' ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @param array $settings Plugin settings.
	 * @return bool True when R2 is on and every connection setting is filled in.
	 */
	public static function enabled( array $settings ) {
		return ! empty( $settings['r2_enabled'] ) && self::configured( $settings );
	}

	/**
	 * Uploads the attachment's files once. Photos already uploaded are skipped.
	 *
	 * @param int   $attachment_id Attachment ID.
	 * @param array $settings      Plugin settings.
	 * @return string|WP_Error|null '' when uploaded now or before, WP_Error on failure, null when R2 is off.
	 */
	public static function ensure_uploaded( $attachment_id, array $settings ) {
		if ( ! self::enabled( $settings ) ) {
			return null;
		}
		if ( self::is_uploaded( $attachment_id ) ) {
			return '';
		}

		$result = self::upload_attachment( (int) $attachment_id, $settings );
		return is_wp_error( $result ) ? $result : '';
	}

	/**
	 * Uploads every file of the attachment (the original and each size) and marks it as uploaded.
	 *
	 * @param int        $attachment_id Attachment ID.
	 * @param array      $settings      Plugin settings.
	 * @param array|null $metadata      Metadata to read the sizes from. Null reads the saved metadata.
	 * @return true|WP_Error
	 */
	public static function upload_attachment( $attachment_id, array $settings, $metadata = null ) {
		$files = self::files_of( $attachment_id, $metadata );
		if ( empty( $files ) ) {
			return new WP_Error( 'truonggiang_r2_file', __( 'The image file is missing from the media library.', 'truonggiang' ) );
		}

		$upload  = wp_upload_dir();
		$basedir = $upload['basedir'];
		$main    = $files[0];
		$stem    = pathinfo( $main, PATHINFO_FILENAME );
		$base    = self::file_base( (int) $attachment_id );

		// Every object name is worked out and every file checked before anything is sent, so a missing file writes nothing.
		// Files already on R2 from an earlier pass are kept as they are. WordPress saves the metadata after each size it
		// makes, so without this every pass would send every file again.
		$existing = get_post_meta( $attachment_id, self::FILES_META, true );
		$existing = is_array( $existing ) ? $existing : array();

		$plan = array();
		foreach ( $files as $relative ) {
			if ( isset( $existing[ $relative ] ) ) {
				continue;
			}
			$path = $basedir . '/' . $relative;
			if ( ! is_readable( $path ) ) {
				/* translators: %s: file name inside the uploads folder */
				return new WP_Error( 'truonggiang_r2_file', sprintf( __( 'The file %s is missing from the media library.', 'truonggiang' ), $relative ) );
			}

			// The original and each size keep WordPress' naming, with the post name in place of the file name.
			$suffix = $relative === $main ? '' : substr( pathinfo( $relative, PATHINFO_FILENAME ), strlen( $stem ) );
			$dir    = dirname( $relative );
			$dir    = '.' === $dir ? '' : $dir . '/';

			// The original extension is kept (jpg stays jpg, png stays png).
			$ext  = strtolower( pathinfo( $relative, PATHINFO_EXTENSION ) );
			$type = wp_check_filetype( $relative );

			$plan[ $relative ] = array(
				'path'   => $path,
				'target' => $dir . $base . $suffix . '.' . $ext,
				'mime'   => $type['type'] ? $type['type'] : 'application/octet-stream',
			);
		}

		// The object names are saved before the first upload. If an upload fails part way, the objects already sent are
		// still listed, so deleting the attachment removes them. Names from earlier uploads stay listed too.
		$known = array_values( array_unique( array_merge( self::r2_keys_of( $attachment_id ), array_column( $plan, 'target' ) ) ) );
		update_post_meta( $attachment_id, self::PENDING_META, $known );

		$mapping = array_intersect_key( $existing, array_flip( $files ) );
		foreach ( $plan as $relative => $file ) {
			$contents = file_get_contents( $file['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local media file.
			if ( false === $contents ) {
				return new WP_Error( 'truonggiang_r2_file', __( 'Could not read the image file.', 'truonggiang' ) );
			}

			$result = self::put_object( $settings, 'uploads/' . $file['target'], $contents, $file['mime'] );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$mapping[ $relative ] = $file['target'];
		}

		update_post_meta( $attachment_id, self::FILES_META, $mapping );
		update_post_meta( $attachment_id, self::UPLOADED_META, '1' );

		// A name that is no longer in the mapping (a size that was removed) may still exist in R2, so it stays listed.
		$stale = array_values( array_diff( $known, array_values( $mapping ) ) );
		if ( $stale ) {
			update_post_meta( $attachment_id, self::PENDING_META, $stale );
		} else {
			delete_post_meta( $attachment_id, self::PENDING_META );
		}
		return true;
	}

	/**
	 * File name for the photo of an attachment: the project or post name, slugified, and the attachment ID so two
	 * photos with the same name do not clash. Example: payflow-4321.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	private static function file_base( $attachment_id ) {
		$title  = '';
		$owners = get_posts(
			array(
				'post_type'     => self::POST_TYPES,
				'post_status'   => 'any',
				'numberposts'   => 1,
				'fields'        => 'ids',
				'no_found_rows' => true,
				'meta_key'      => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one lookup per photo.
				'meta_value'    => (string) $attachment_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
			)
		);
		if ( $owners ) {
			$title = get_the_title( $owners[0] );
		}
		if ( '' === $title ) {
			$title = get_the_title( $attachment_id );
		}

		$slug = sanitize_title( $title );
		return ( '' !== $slug ? $slug : 'image' ) . '-' . (int) $attachment_id;
	}

	/**
	 * Checks the account, access key and bucket with a small list request. Returns true, or WP_Error.
	 *
	 * @param array $settings Plugin settings.
	 * @return true|WP_Error
	 */
	public static function check( array $settings ) {
		$request  = self::signed_request( $settings, 'GET', '', '', '', 'max-keys=1' );
		$response = wp_remote_get(
			$request['url'],
			array(
				'timeout' => 30,
				'headers' => $request['headers'],
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'truonggiang_r2_http', __( 'Could not reach Cloudflare R2.', 'truonggiang' ) );
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'truonggiang_r2_access', self::error_message( wp_remote_retrieve_body( $response ), __( 'R2 rejected the account ID, access key or bucket.', 'truonggiang' ) ) );
		}
		return true;
	}

	/**
	 * Starts the resync: every project and post photo is queued and uploaded again, in batches. Returns the number queued.
	 *
	 * @return int
	 */
	public static function start_resync() {
		$ids = self::content_attachment_ids();
		update_option( self::QUEUE_OPTION, $ids, false );
		update_option(
			self::RESULT_OPTION,
			array(
				'total'  => count( $ids ),
				'done'   => 0,
				'failed' => 0,
				'errors' => array(),
			),
			false
		);
		if ( $ids ) {
			self::schedule( 0 );
		}
		return count( $ids );
	}

	/**
	 * Uploads the next batch of the queue, then schedules the next one.
	 */
	public static function run_batch() {
		$queue    = (array) get_option( self::QUEUE_OPTION, array() );
		$settings = self::settings();
		if ( empty( $queue ) ) {
			return;
		}
		if ( ! self::enabled( $settings ) ) {
			// R2 was turned off: the queue is dropped, and the page says so.
			delete_option( self::QUEUE_OPTION );
			return;
		}

		$result = self::status_result();
		$batch  = array_splice( $queue, 0, self::BATCH_SIZE );
		foreach ( $batch as $attachment_id ) {
			$outcome = self::upload_attachment( (int) $attachment_id, $settings );
			if ( is_wp_error( $outcome ) ) {
				++$result['failed'];
				$result['errors'][] = get_the_title( (int) $attachment_id ) . ': ' . $outcome->get_error_message();
				$result['errors']   = array_slice( $result['errors'], -10 );
			} else {
				++$result['done'];
			}
		}

		update_option( self::QUEUE_OPTION, array_values( $queue ), false );
		update_option( self::RESULT_OPTION, $result, false );
		if ( ! empty( $queue ) ) {
			self::schedule( 30 );
		}
	}

	/**
	 * Progress of the resync, for the settings page.
	 *
	 * @return array{waiting:int,total:int,done:int,failed:int,errors:string[]}
	 */
	public static function status() {
		$result = self::status_result();
		return array_merge(
			$result,
			array(
				'waiting' => count( (array) get_option( self::QUEUE_OPTION, array() ) ),
			)
		);
	}

	/**
	 * Signs a request with AWS Signature Version 4. Checked against the AWS example in its documentation.
	 *
	 * @param string $method       HTTP method.
	 * @param string $path         Path, starting with "/".
	 * @param string $query        Query string, sorted and encoded.
	 * @param array  $headers      Headers to sign, lowercase names.
	 * @param string $payload_hash Hex SHA-256 of the body.
	 * @param string $access_key   Access key ID.
	 * @param string $secret_key   Secret access key.
	 * @param string $amz_date     Time as YYYYMMDDTHHMMSSZ.
	 * @param string $region       Region ("auto" for R2).
	 * @param string $service      Service ("s3" for R2).
	 * @return string Authorization header value.
	 */
	public static function sign_v4( $method, $path, $query, array $headers, $payload_hash, $access_key, $secret_key, $amz_date, $region, $service ) {
		$headers = array_change_key_case( $headers, CASE_LOWER );
		ksort( $headers );

		$canonical_headers = '';
		foreach ( $headers as $name => $value ) {
			$canonical_headers .= $name . ':' . trim( (string) $value ) . "\n";
		}
		$signed_headers    = implode( ';', array_keys( $headers ) );
		$canonical_request = implode( "\n", array( $method, $path, $query, $canonical_headers, $signed_headers, $payload_hash ) );

		$date           = substr( $amz_date, 0, 8 );
		$scope          = $date . '/' . $region . '/' . $service . '/aws4_request';
		$string_to_sign = "AWS4-HMAC-SHA256\n" . $amz_date . "\n" . $scope . "\n" . hash( 'sha256', $canonical_request );

		$k_date    = hash_hmac( 'sha256', $date, 'AWS4' . $secret_key, true );
		$k_region  = hash_hmac( 'sha256', $region, $k_date, true );
		$k_service = hash_hmac( 'sha256', $service, $k_region, true );
		$k_signing = hash_hmac( 'sha256', 'aws4_request', $k_service, true );
		$signature = hash_hmac( 'sha256', $string_to_sign, $k_signing );

		return 'AWS4-HMAC-SHA256 Credential=' . $access_key . '/' . $scope . ', SignedHeaders=' . $signed_headers . ', Signature=' . $signature;
	}

	/**
	 * URL and headers for one request to the bucket.
	 *
	 * @param array  $settings     Plugin settings.
	 * @param string $method       HTTP method.
	 * @param string $key          Object key, may contain "/". Empty for the bucket itself.
	 * @param string $body         Request body.
	 * @param string $content_type Content type of the body, or empty.
	 * @param string $query        Query string.
	 * @return array{url:string,headers:array<string,string>}
	 */
	private static function signed_request( array $settings, $method, $key, $body, $content_type, $query = '' ) {
		$host = $settings['r2_account_id'] . '.r2.cloudflarestorage.com';
		$path = '/' . rawurlencode( $settings['r2_bucket'] );
		if ( '' !== $key ) {
			$path .= '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $key ) ) );
		}

		$amz_date     = gmdate( 'Ymd\THis\Z' );
		$payload_hash = hash( 'sha256', (string) $body );

		$sign_headers = array(
			'host'                 => $host,
			'x-amz-content-sha256' => $payload_hash,
			'x-amz-date'           => $amz_date,
		);
		if ( '' !== $content_type ) {
			$sign_headers['content-type'] = $content_type;
		}

		$request_headers = array(
			'Authorization'        => self::sign_v4( $method, $path, $query, $sign_headers, $payload_hash, $settings['r2_access_key_id'], $settings['r2_secret_access_key'], $amz_date, 'auto', 's3' ),
			'x-amz-content-sha256' => $payload_hash,
			'x-amz-date'           => $amz_date,
		);
		if ( '' !== $content_type ) {
			$request_headers['Content-Type'] = $content_type;
		}

		return array(
			'url'     => 'https://' . $host . $path . ( '' !== $query ? '?' . $query : '' ),
			'headers' => $request_headers,
		);
	}

	/**
	 * @param array  $settings     Plugin settings.
	 * @param string $key          Object key, for example uploads/2026/12/photo.jpg.
	 * @param string $contents     File bytes.
	 * @param string $content_type MIME type.
	 * @return true|WP_Error
	 */
	private static function put_object( array $settings, $key, $contents, $content_type ) {
		$request  = self::signed_request( $settings, 'PUT', $key, $contents, $content_type );
		$response = wp_remote_request(
			$request['url'],
			array(
				'method'  => 'PUT',
				'timeout' => 60,
				'headers' => $request['headers'],
				'body'    => $contents,
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'truonggiang_r2_http', __( 'Could not upload the image to Cloudflare R2.', 'truonggiang' ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code > 299 ) {
			return new WP_Error( 'truonggiang_r2_upload', self::error_message( wp_remote_retrieve_body( $response ), __( 'R2 did not accept the image.', 'truonggiang' ) ) );
		}
		return true;
	}

	/**
	 * Files of an attachment, relative to the uploads folder: the original and each size.
	 *
	 * @param int        $attachment_id Attachment ID.
	 * @param array|null $metadata      Metadata to read the sizes from. Null reads the saved metadata.
	 * @return string[]
	 */
	private static function files_of( $attachment_id, $metadata = null ) {
		$main = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
		if ( '' === $main ) {
			return array();
		}

		$dir   = dirname( $main );
		$files = array( $main );
		$meta  = null === $metadata ? wp_get_attachment_metadata( $attachment_id ) : $metadata;
		if ( is_array( $meta ) && ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$files[] = ( '.' === $dir ? '' : $dir . '/' ) . $size['file'];
				}
			}
		}
		return array_values( array_unique( $files ) );
	}

	/**
	 * The featured photo of every project and post, and the Site Icon.
	 *
	 * @return int[]
	 */
	private static function content_attachment_ids() {
		$ids   = array();
		$posts = get_posts(
			array(
				'post_type'     => self::POST_TYPES,
				'post_status'   => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts'   => -1,
				'fields'        => 'ids',
				'no_found_rows' => true,
			)
		);
		foreach ( $posts as $post_id ) {
			$ids[] = (int) get_post_thumbnail_id( $post_id );
		}
		$ids[] = (int) get_option( 'site_icon', 0 );
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Projects and posts saved in this request. Their photos are uploaded by upload_queued_post_images().
	 *
	 * @var int[]
	 */
	private static $queued_posts = array();

	/**
	 * Remembers a saved project or post for the end of the request.
	 *
	 * @param int $post_id Project or post ID.
	 */
	public static function queue_post_images( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id > 0 && ! in_array( $post_id, self::$queued_posts, true ) ) {
			self::$queued_posts[] = $post_id;
		}
	}

	/**
	 * Uploads the photos of the projects and posts saved in this request. Runs on shutdown.
	 */
	public static function upload_queued_post_images() {
		$ids                = self::$queued_posts;
		self::$queued_posts = array();
		foreach ( $ids as $post_id ) {
			self::upload_post_images( $post_id );
		}
	}

	/**
	 * Uploads the featured photo of a project or blog post when it is saved, so it is on R2 straight away.
	 *
	 * @param int $post_id Project or post ID.
	 */
	public static function upload_post_images( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! in_array( get_post_type( $post_id ), self::POST_TYPES, true ) ) {
			return;
		}

		$settings = self::settings();
		if ( ! self::enabled( $settings ) ) {
			return;
		}

		$failed = false;
		foreach ( self::attachments_of( $post_id ) as $attachment_id ) {
			$result = self::ensure_uploaded( $attachment_id, $settings );
			if ( is_wp_error( $result ) ) {
				$failed = true;
				update_option(
					self::LAST_ERROR_OPTION,
					array(
						'time'    => time(),
						'message' => get_the_title( $post_id ) . ': ' . $result->get_error_message(),
					),
					false
				);
			}
		}
		if ( ! $failed ) {
			delete_option( self::LAST_ERROR_OPTION );
		}
	}

	/**
	 * Uploads an image as soon as WordPress has saved its metadata. Every way an image enters the media library comes
	 * through here: the block editor's toolbar and keyboard shortcut, the classic editor and the Media Library. The
	 * upload runs inside the request, so the response the editor gets back already holds the R2 URLs, and the editor
	 * inserts those.
	 *
	 * An image that is already on R2 is uploaded again only when one of its files is not, such as a crop made in the
	 * editor. A failed upload is recorded, and the image keeps its WordPress copy.
	 *
	 * @param array|mixed $data          Attachment metadata that is about to be saved.
	 * @param int         $attachment_id Attachment ID.
	 * @return array|mixed The metadata, unchanged.
	 */
	public static function on_image_metadata( $data, $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! is_array( $data ) || $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return $data;
		}

		$settings = self::settings();
		if ( ! self::enabled( $settings ) || self::has_files_on_r2( $attachment_id, $data ) ) {
			return $data;
		}

		$result = self::upload_attachment( $attachment_id, $settings, $data );
		if ( is_wp_error( $result ) ) {
			update_option(
				self::LAST_ERROR_OPTION,
				array(
					'time'    => time(),
					'message' => get_the_title( $attachment_id ) . ': ' . $result->get_error_message(),
				),
				false
			);
		}
		return $data;
	}

	/**
	 * True when the attachment is uploaded and every file it has now (the original and each size) is on R2. A photo
	 * uploaded before the names changed has no mapping. It counts as done, as it did before.
	 *
	 * @param int   $attachment_id Attachment ID.
	 * @param array $metadata      Attachment metadata that is about to be saved.
	 * @return bool
	 */
	private static function has_files_on_r2( $attachment_id, array $metadata ) {
		if ( ! self::is_uploaded( $attachment_id ) ) {
			return false;
		}

		$mapping = get_post_meta( $attachment_id, self::FILES_META, true );
		if ( ! is_array( $mapping ) ) {
			return true;
		}
		foreach ( self::files_of( $attachment_id, $metadata ) as $relative ) {
			if ( ! isset( $mapping[ $relative ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Queues the Site Icon when it is chosen. Its files are uploaded on shutdown (see upload_queued_site_icon()).
	 *
	 * @param mixed $unused Previous value (update) or option name (add). Not used.
	 * @param mixed $value  The Site Icon attachment ID.
	 */
	public static function on_site_icon_saved( $unused, $value ) {
		self::queue_site_icon( (int) $value );
	}

	/**
	 * Queues the Site Icon when WordPress saves its metadata. WordPress makes the sizes of the icon and writes their
	 * metadata after the attachment exists, so the sizes can be missing when the icon is chosen.
	 *
	 * @param array $data          Attachment metadata.
	 * @param int   $attachment_id Attachment ID.
	 * @return array
	 */
	public static function on_site_icon_metadata( $data, $attachment_id ) {
		self::queue_site_icon( (int) $attachment_id );
		return $data;
	}

	/**
	 * The Site Icon whose files are uploaded at the end of this request, or 0.
	 *
	 * @var int
	 */
	private static $queued_site_icon = 0;

	/**
	 * @param int $attachment_id Attachment ID.
	 */
	private static function queue_site_icon( $attachment_id ) {
		if ( $attachment_id > 0 && (int) get_option( 'site_icon', 0 ) === $attachment_id ) {
			self::$queued_site_icon = $attachment_id;
		}
	}

	/**
	 * Uploads every file of the Site Icon (the original and all sizes) on shutdown. By then WordPress has saved the
	 * metadata of this request, so the sizes in it are the ones that get uploaded and mapped.
	 */
	public static function upload_queued_site_icon() {
		$attachment_id          = self::$queued_site_icon;
		self::$queued_site_icon = 0;
		if ( $attachment_id <= 0 || (int) get_option( 'site_icon', 0 ) !== $attachment_id ) {
			return;
		}

		$settings = self::settings();
		if ( ! self::enabled( $settings ) ) {
			return;
		}

		$result = self::upload_attachment( $attachment_id, $settings );
		if ( is_wp_error( $result ) ) {
			update_option(
				self::LAST_ERROR_OPTION,
				array(
					'time'    => time(),
					'message' => __( 'Site icon', 'truonggiang' ) . ': ' . $result->get_error_message(),
				),
				false
			);
			return;
		}
		delete_option( self::LAST_ERROR_OPTION );
	}

	/**
	 * Removes the objects of a deleted attachment from the bucket. WordPress calls this before it deletes the
	 * attachment, so its metadata is still there and the object names can be read. R2 is cleaned up even when it is
	 * switched off, as long as the connection settings are filled in, so no objects are left behind.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public static function on_attachment_deleted( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		self::remove_from_resync_queue( $attachment_id );

		$settings = self::settings();
		if ( ! self::configured( $settings ) ) {
			return;
		}

		$keys = self::r2_keys_of( $attachment_id );
		if ( empty( $keys ) ) {
			return;
		}

		$result = self::delete_attachment_objects( $keys, $settings );
		if ( is_wp_error( $result ) ) {
			update_option(
				self::LAST_ERROR_OPTION,
				array(
					'time'    => time(),
					'message' => get_the_title( $attachment_id ) . ': ' . $result->get_error_message(),
				),
				false
			);
		}
	}

	/**
	 * Object keys, relative to uploads/, that may exist in R2 for an attachment: the objects of its last upload, the
	 * names of an upload that failed part way, and the names that were replaced. A photo uploaded before the names
	 * changed has no mapping: its keys are its file names, and they only exist when it was uploaded.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string[]
	 */
	private static function r2_keys_of( $attachment_id ) {
		$mapping = get_post_meta( $attachment_id, self::FILES_META, true );
		if ( is_array( $mapping ) ) {
			$keys = array_values( $mapping );
		} else {
			$keys = self::is_uploaded( $attachment_id ) ? self::files_of( $attachment_id ) : array();
		}
		$pending = get_post_meta( $attachment_id, self::PENDING_META, true );
		if ( is_array( $pending ) ) {
			$keys = array_merge( $keys, $pending );
		}
		return array_values( array_unique( $keys ) );
	}

	/**
	 * Deletes every key. A key that is already gone counts as deleted. All keys are tried, even after a failure, so
	 * one failure does not leave the rest behind. The first error is returned.
	 *
	 * @param string[] $keys     Keys relative to uploads/.
	 * @param array    $settings Plugin settings.
	 * @return true|WP_Error
	 */
	private static function delete_attachment_objects( array $keys, array $settings ) {
		$first_error = true;
		foreach ( $keys as $key ) {
			$result = self::delete_object( $settings, 'uploads/' . $key );
			if ( is_wp_error( $result ) && true === $first_error ) {
				$first_error = $result;
			}
		}
		return $first_error;
	}

	/**
	 * @param array  $settings Plugin settings.
	 * @param string $key      Object key, for example uploads/2026/12/photo.jpg.
	 * @return true|WP_Error
	 */
	private static function delete_object( array $settings, $key ) {
		$request  = self::signed_request( $settings, 'DELETE', $key, '', '' );
		$response = wp_remote_request(
			$request['url'],
			array(
				'method'  => 'DELETE',
				'timeout' => 30,
				'headers' => $request['headers'],
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'truonggiang_r2_http', __( 'Could not reach Cloudflare R2.', 'truonggiang' ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( ( $code >= 200 && $code <= 299 ) || 404 === $code ) {
			return true;
		}
		return new WP_Error( 'truonggiang_r2_delete', self::error_message( wp_remote_retrieve_body( $response ), __( 'R2 did not delete the image.', 'truonggiang' ) ) );
	}

	/**
	 * A deleted attachment must not stay in the resync queue, where it would be reported as a failed upload.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	private static function remove_from_resync_queue( $attachment_id ) {
		$queue = (array) get_option( self::QUEUE_OPTION, array() );
		$rest  = array_values( array_diff( $queue, array( $attachment_id ) ) );
		if ( count( $rest ) !== count( $queue ) ) {
			update_option( self::QUEUE_OPTION, $rest, false );
		}
	}

	/**
	 * Last failed upload when a project or post was saved, or an empty array.
	 *
	 * @return array{time?:int,message?:string}
	 */
	public static function last_error() {
		$error = get_option( self::LAST_ERROR_OPTION, array() );
		return is_array( $error ) ? $error : array();
	}

	/**
	 * The featured photo of a project or blog post.
	 *
	 * @param int $post_id Project or post ID.
	 * @return int[]
	 */
	private static function attachments_of( $post_id ) {
		$thumbnail = (int) get_post_thumbnail_id( $post_id );
		return $thumbnail ? array( $thumbnail ) : array();
	}

	/**
	 * @return array{total:int,done:int,failed:int,errors:string[]}
	 */
	private static function status_result() {
		$result = get_option(
			self::RESULT_OPTION,
			array(
				'total'  => 0,
				'done'   => 0,
				'failed' => 0,
				'errors' => array(),
			)
		);
		return is_array( $result ) ? array_merge( array( 'total' => 0, 'done' => 0, 'failed' => 0, 'errors' => array() ), $result ) : array( 'total' => 0, 'done' => 0, 'failed' => 0, 'errors' => array() );
	}

	/**
	 * @param int $delay Seconds from now.
	 */
	private static function schedule( $delay ) {
		if ( ! wp_next_scheduled( self::BATCH_HOOK ) ) {
			wp_schedule_single_event( time() + (int) $delay, self::BATCH_HOOK );
		}
	}

	/**
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	private static function is_uploaded( $attachment_id ) {
		return '1' === (string) get_post_meta( $attachment_id, self::UPLOADED_META, true );
	}

	/**
	 * The R2 URL of a file in the uploads folder, when R2 is on and the photo was uploaded.
	 *
	 * Takes the local URL, or a URL on R2 for the same folder. WordPress builds the URL of a size from the URL of the
	 * full image by swapping in the local file name of the size. Once the full image is on R2, that gives a name R2
	 * does not have, so the local name is mapped to its R2 object here.
	 *
	 * @param string $url           Local URL, or a URL on R2.
	 * @param int    $attachment_id Attachment ID.
	 * @return string
	 */
	private static function public_url_for( $url, $attachment_id ) {
		$settings = self::settings();
		if ( '' === (string) $url || ! self::enabled( $settings ) || ! self::is_uploaded( (int) $attachment_id ) ) {
			return (string) $url;
		}

		$url     = (string) $url;
		$mapping = get_post_meta( (int) $attachment_id, self::FILES_META, true );
		$public  = rtrim( (string) $settings['r2_public_url'], '/' ) . '/uploads/';
		if ( 0 === strpos( $url, $public ) ) {
			$relative = substr( $url, strlen( $public ) );
			if ( is_array( $mapping ) && isset( $mapping[ $relative ] ) ) {
				return $public . $mapping[ $relative ];
			}
			if ( is_array( $mapping ) && in_array( $relative, $mapping, true ) ) {
				// Already the name of the R2 object.
				return $url;
			}
			if ( is_array( $mapping ) ) {
				// A size that was never uploaded: WordPress put its local name on the R2 address. Serve this site's copy.
				$upload = wp_upload_dir();
				return untrailingslashit( $upload['baseurl'] ) . '/' . $relative;
			}
			// Uploaded before the names changed: the object has the local name.
			return $url;
		}

		$upload = wp_upload_dir();
		$base   = untrailingslashit( $upload['baseurl'] ) . '/';
		if ( 0 !== strpos( $url, $base ) ) {
			return $url;
		}
		$relative = substr( $url, strlen( $base ) );
		if ( ! is_array( $mapping ) ) {
			// Photos uploaded before the names changed keep theirs.
			return $public . $relative;
		}
		if ( ! isset( $mapping[ $relative ] ) ) {
			if ( in_array( $relative, $mapping, true ) ) {
				// Already the name of the R2 object, which is what the srcset uses (see on_srcset_meta()).
				return $public . $relative;
			}
			// This file is not in R2 (for example a size made after the upload). Serve this site's copy instead of a broken link.
			return (string) $url;
		}
		return $public . $mapping[ $relative ];
	}

	/**
	 * @param string $url           URL.
	 * @param int    $attachment_id Attachment ID.
	 * @return string
	 */
	public static function filter_url( $url, $attachment_id ) {
		return self::public_url_for( $url, (int) $attachment_id );
	}

	/**
	 * @param array|false $image         Image data: URL, width, height, resized.
	 * @param int         $attachment_id Attachment ID.
	 * @return array|false
	 */
	public static function filter_image_src( $image, $attachment_id ) {
		if ( ! is_array( $image ) || empty( $image ) ) {
			return $image;
		}
		$image[0] = self::public_url_for( $image[0], (int) $attachment_id );
		return $image;
	}

	/**
	 * WordPress builds the REST guid from the URL it stored, which its filters do not change. So guid stayed on the
	 * local URL while source_url and the sizes were on R2. Once the photo is on R2, guid is the R2 URL of the full
	 * image, the same as source_url.
	 *
	 * @param WP_REST_Response $response   Response for one attachment.
	 * @param WP_Post          $attachment Attachment.
	 * @return WP_REST_Response
	 */
	public static function on_rest_attachment( $response, $attachment ) {
		if ( ! is_object( $response ) || ! isset( $response->data['guid'] ) || ! is_object( $attachment ) ) {
			return $response;
		}
		$attachment_id = (int) $attachment->ID;
		if ( ! self::enabled( self::settings() ) || ! self::is_uploaded( $attachment_id ) ) {
			return $response;
		}
		$url = wp_get_attachment_url( $attachment_id );
		if ( $url ) {
			$response->data['guid']['rendered'] = $url;
			if ( isset( $response->data['guid']['raw'] ) ) {
				$response->data['guid']['raw'] = $url;
			}
		}
		return $response;
	}

	/**
	 * @param array|mixed $sources       Sources for the srcset.
	 * @param array       $size_array    Requested width and height.
	 * @param string      $image_src     Default source.
	 * @param array       $image_meta    Attachment metadata.
	 * @param int         $attachment_id Attachment ID.
	 * @return array|mixed
	 */
	public static function filter_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
		if ( ! is_array( $sources ) ) {
			return $sources;
		}
		foreach ( $sources as $width => $source ) {
			if ( isset( $source['url'] ) ) {
				$sources[ $width ]['url'] = self::public_url_for( $source['url'], (int) $attachment_id );
			}
		}
		return $sources;
	}

	/**
	 * Gives the srcset of an R2 image the names of its R2 objects. WordPress builds a srcset only when the image URL
	 * contains one of the file names in the metadata. The URL on R2 has the R2 name, so the metadata gets the R2 names
	 * too, and the srcset is built from them.
	 *
	 * When the image URL is still a local one (an older post), the local names stay, and the URLs are mapped to R2 by
	 * public_url_for(). Sizes that are not on R2 are left out, so every candidate is an R2 object.
	 *
	 * @param array|mixed $image_meta    Attachment metadata.
	 * @param array       $size_array    Requested width and height.
	 * @param string      $image_src     Default source.
	 * @param int         $attachment_id Attachment ID.
	 * @return array|mixed
	 */
	public static function on_srcset_meta( $image_meta, $size_array, $image_src, $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! is_array( $image_meta ) || empty( $image_meta['file'] ) || $attachment_id <= 0 ) {
			return $image_meta;
		}

		$settings = self::settings();
		if ( ! self::enabled( $settings ) || ! self::is_uploaded( $attachment_id ) ) {
			return $image_meta;
		}
		$mapping = get_post_meta( $attachment_id, self::FILES_META, true );
		$file    = (string) $image_meta['file'];
		if ( ! is_array( $mapping ) || ! isset( $mapping[ $file ] ) ) {
			// Uploaded before the names changed, or the full image is not on R2: nothing to change.
			return $image_meta;
		}

		$dir         = dirname( $file );
		$dir         = '.' === $dir ? '' : $dir . '/';
		$local_names = array( $file );
		$kept        = array();
		if ( ! empty( $image_meta['sizes'] ) && is_array( $image_meta['sizes'] ) ) {
			foreach ( $image_meta['sizes'] as $name => $size ) {
				if ( ! is_array( $size ) || empty( $size['file'] ) || ! isset( $mapping[ $dir . $size['file'] ] ) ) {
					continue;
				}
				$local_names[] = $dir . $size['file'];
				$kept[ $name ] = $size;
			}
		}

		$local_src = false;
		foreach ( $local_names as $name ) {
			if ( str_contains( (string) $image_src, $name ) ) {
				$local_src = true;
				break;
			}
		}
		if ( $local_src ) {
			$image_meta['sizes'] = $kept;
			return $image_meta;
		}

		$image_meta['file'] = $mapping[ $file ];
		foreach ( $kept as $name => $size ) {
			$kept[ $name ]['file'] = wp_basename( $mapping[ $dir . $size['file'] ] );
		}
		$image_meta['sizes'] = $kept;
		return $image_meta;
	}

	/**
	 * @param string $body     Response body from R2 (XML).
	 * @param string $fallback Message when R2 gives no error code.
	 * @return string
	 */
	private static function error_message( $body, $fallback ) {
		if ( preg_match( '#<Code>([^<]+)</Code>#', (string) $body, $match ) ) {
			return $fallback . ' (' . $match[1] . ')';
		}
		return $fallback;
	}
}
