<?php
/**
 * Shares published blog posts to LinkedIn, plus the manual "Share to LinkedIn" row action.
 *
 * A post is queued when it is first published and shared on shutdown, after the editor's response is built. This
 * is the same approach the R2 uploader uses, and it does not depend on WP-Cron loopback requests. Each post is
 * shared once: the LinkedIn post URN is kept in post meta, so later edits never post again.
 *
 * The post goes out as a native LinkedIn post: the title, a summary that Gemini writes from the article, and a link back
 * to the blog post. When the post has a featured image, it is uploaded to LinkedIn and attached as a single image. If
 * the image cannot be used, the post goes out without it and the reason is kept as a note. If Gemini is not set up, or
 * its text is too long for LinkedIn, nothing is posted and the reason is kept as the last result.
 *
 * @package truonggiang_linkedin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TRUONGGIANG_LinkedIn_Share {

	const POST_TYPE   = 'post';
	const META_URN    = '_linkedin_post_urn';
	const META_SHARED = '_linkedin_shared_at';
	const OPTION_LAST = 'truonggiang_linkedin_last_share';

	// One share at a time per post. See acquire_lock().
	const LOCK_PREFIX = 'truonggiang_linkedin_lock_';
	const LOCK_TTL    = 300;

	/** LinkedIn's commentary limit is 3000 characters. Stay under it. */
	const MAX_LENGTH = 2900;

	/** Longest title sent. The title is the first line of the post. */
	const TITLE_LENGTH = 200;

	/** Formats the Images API accepts. Anything else is converted to JPG first. */
	const IMAGE_TYPES = array( 'image/jpeg', 'image/png', 'image/gif' );

	/** Longest side, in pixels, of the image sent to LinkedIn. Larger featured images are scaled down to this. */
	const MAX_SIDE = 1200;

	const CTA = 'Read on my blog: ';

	/**
	 * Characters LinkedIn reads as markup in the commentary (its "little text" format). Each one, and the backslash
	 * itself, needs a backslash in front. Titles and article text often contain parentheses, underscores or asterisks,
	 * and LinkedIn rejects the post when they are not escaped.
	 */
	const COMMENTARY_RESERVED = '/[\\\\|{}@\[\]()<>#*_~]/';

	/** @var int[] Post IDs waiting to be shared at shutdown. */
	private static $queue = array();

	private static $shutdown_hooked = false;

	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'on_transition' ), 10, 3 );
		add_action( 'admin_post_truonggiang_linkedin_share', array( __CLASS__, 'handle_manual_share' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
	}

	/**
	 * Queue a post when it moves to published from any other status.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Previous status.
	 * @param WP_Post $post       The post.
	 */
	public static function on_transition( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}
		if ( self::POST_TYPE !== $post->post_type ) {
			return;
		}
		$settings = TRUONGGIANG_LinkedIn_Settings::settings();
		if ( empty( $settings['auto_share'] ) ) {
			return;
		}

		self::queue( (int) $post->ID );
	}

	public static function queue( $post_id ) {
		if ( ! in_array( $post_id, self::$queue, true ) ) {
			self::$queue[] = $post_id;
		}
		if ( ! self::$shutdown_hooked ) {
			add_action( 'shutdown', array( __CLASS__, 'run_queue' ) );
			self::$shutdown_hooked = true;
		}
	}

	public static function run_queue() {
		$ids         = self::$queue;
		self::$queue = array();

		foreach ( $ids as $post_id ) {
			self::share_post( $post_id );
		}
	}

	/**
	 * Share one post. Used by the queue and by the manual row action.
	 *
	 * Checks that come back as "not shareable" (draft, protected, already shared) are returned without being
	 * recorded as failures. Connection and API failures are recorded, so the settings page can show them.
	 *
	 * @param int $post_id Post ID.
	 * @return string|WP_Error The LinkedIn post URN on success.
	 */
	public static function share_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'not_a_post', __( 'Only blog posts are shared.', 'truonggiang-linkedin' ) );
		}
		if ( 'publish' !== $post->post_status ) {
			return new WP_Error( 'not_published', __( 'The post is not published.', 'truonggiang-linkedin' ) );
		}
		if ( '' !== $post->post_password ) {
			return new WP_Error( 'protected', __( 'Password-protected posts are not shared.', 'truonggiang-linkedin' ) );
		}
		if ( ! self::acquire_lock( $post->ID ) ) {
			return new WP_Error( 'in_progress', __( 'This post is already being shared to LinkedIn.', 'truonggiang-linkedin' ) );
		}

		try {
			// Checked again under the lock: another request may have shared the post while this one was waiting.
			if ( get_post_meta( $post->ID, self::META_URN, true ) ) {
				return new WP_Error( 'already_shared', __( 'This post was already shared.', 'truonggiang-linkedin' ) );
			}
			return self::send_post( $post );
		} finally {
			self::release_lock( $post->ID );
		}
	}

	/**
	 * Takes the share lock for a post. Two requests that publish the same post at the same time (a double submit) both
	 * pass the URN check before either has saved it, so the lock is what stops the second post.
	 *
	 * The lock is a row in the options table, whose names are unique. INSERT IGNORE lets exactly one request insert it.
	 * add_option() cannot do this: when the row exists it updates it instead of failing, so both requests would get the
	 * lock. The table is used directly so that a cached option value cannot hide the lock.
	 *
	 * @param int $post_id Post ID.
	 * @return bool True when this request holds the lock.
	 */
	private static function acquire_lock( $post_id ) {
		global $wpdb;
		$key = self::LOCK_PREFIX . (int) $post_id;
		$now = time();

		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, (string) $now ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb.
		if ( 1 === (int) $wpdb->rows_affected ) {
			return true;
		}

		// A lock older than LOCK_TTL was left by a request that stopped part way (a fatal error or a timeout). Take it
		// over only while it still holds that same stale value, so two requests cannot both take it.
		$since = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb.
		if ( $since && $now - $since > self::LOCK_TTL ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", (string) $now, $key, (string) $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb.
			return 1 === (int) $wpdb->rows_affected;
		}
		return false;
	}

	/**
	 * Releases the lock taken by acquire_lock().
	 *
	 * @param int $post_id Post ID.
	 */
	private static function release_lock( $post_id ) {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::LOCK_PREFIX . (int) $post_id ) );
	}

	/**
	 * Sends a post that share_post() has checked and locked: connects, uploads the image, posts it, and records the result.
	 *
	 * @param WP_Post $post The post.
	 * @return string|WP_Error The LinkedIn post URN on success.
	 */
	private static function send_post( $post ) {
		$connection = TRUONGGIANG_LinkedIn_Settings::connection();
		if ( is_wp_error( $connection ) ) {
			self::record( $post, false, $connection->get_error_message() );
			return $connection;
		}

		$token  = $connection['access_token'];
		$author = $connection['person_urn'];
		$text   = self::build_text( $post );
		if ( is_wp_error( $text ) ) {
			self::record( $post, false, $text->get_error_message() );
			return $text;
		}
		$note = TRUONGGIANG_Gemini_Settings::is_valid() ? '' : __( 'Posted without a Gemini rewrite, because the Gemini key and model are not both set.', 'truonggiang-linkedin' );

		$content = null;
		$image   = self::upload_thumbnail( $post, $token, $author );
		if ( is_wp_error( $image ) ) {
			$note = trim( $note . ' ' . self::no_image_note( $image ) );
		} elseif ( '' !== $image ) {
			$content = self::image_content( $image );
		}

		$urn = TRUONGGIANG_LinkedIn_Api::create_post( $token, $author, $text, $content );
		if ( is_wp_error( $urn ) && null !== $content && self::is_client_error( $urn ) ) {
			// LinkedIn refused the post because of its content, so nothing was published. Send the text alone.
			$note = trim( $note . ' ' . self::no_image_note( $urn ) );
			$urn  = TRUONGGIANG_LinkedIn_Api::create_post( $token, $author, $text );
		}
		if ( is_wp_error( $urn ) ) {
			self::record( $post, false, $urn->get_error_message() );
			return $urn;
		}

		update_post_meta( $post->ID, self::META_URN, $urn );
		update_post_meta( $post->ID, self::META_SHARED, time() );
		self::record( $post, true, $urn, $note );

		return $urn;
	}

	/**
	 * The text of the LinkedIn post: the title, the text (Gemini's summary when Gemini is set up, otherwise the post's excerpt), then the link back to the
	 * post. Gemini keeps its summary short, so nothing is cut here. If the whole post is still over the limit, an error
	 * is returned and nothing is posted.
	 *
	 * @param WP_Post $post The post.
	 * @return string|WP_Error
	 */
	public static function build_text( $post ) {
		$title = self::title( $post );
		if ( TRUONGGIANG_Gemini_Settings::is_valid() ) {
			$body = TRUONGGIANG_LinkedIn_Gemini::write_post( $title, self::body( $post ), TRUONGGIANG_LinkedIn_Settings::post_prompt() );
			if ( is_wp_error( $body ) ) {
				return $body;
			}
		} else {
			// Gemini is not set up (its key or model is missing), so the post's own excerpt is used instead.
			$body = self::plain_text( (string) $post->post_excerpt );
		}

		$parts = array();
		if ( '' !== $title ) {
			$parts[] = self::escape_commentary( $title );
		}
		if ( '' !== $body ) {
			$parts[] = self::escape_commentary( $body );
		}
		$parts[] = self::escape_commentary( self::CTA . get_permalink( $post ) );

		// Counted after escaping, because LinkedIn counts what it receives.
		$text = implode( "\n\n", $parts );
		if ( mb_strlen( $text ) > self::MAX_LENGTH ) {
			return new WP_Error(
				'too_long',
				sprintf(
					/* translators: 1: length of the post, 2: LinkedIn's limit */
					__( 'The post is %1$d characters, over the %2$d-character limit, so nothing was posted. Use "Post to LinkedIn" to try again.', 'truonggiang-linkedin' ),
					mb_strlen( $text ),
					self::MAX_LENGTH
				)
			);
		}

		return $text;
	}

	/**
	 * Escapes text for the commentary field: a backslash goes in front of each reserved character.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	public static function escape_commentary( $text ) {
		return (string) preg_replace_callback(
			self::COMMENTARY_RESERVED,
			static fn( $match ) => '\\' . $match[0],
			(string) $text
		);
	}

	/**
	 * The most recent share attempt, for the settings page and the admin warning.
	 *
	 * @return array
	 */
	public static function last_result() {
		$last = get_option( self::OPTION_LAST, array() );
		return is_array( $last ) ? $last : array();
	}

	/**
	 * Adds "Share to LinkedIn" to the Posts list, or "Shared on LinkedIn" once it has gone out.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    The post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$urn = (string) get_post_meta( $post->ID, self::META_URN, true );
		if ( '' !== $urn ) {
			$link = self::post_url( $urn );
			if ( '' === $link ) {
				$actions['truonggiang_linkedin'] = esc_html__( 'Shared on LinkedIn', 'truonggiang-linkedin' );
			} else {
				$actions['truonggiang_linkedin'] = '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Shared on LinkedIn', 'truonggiang-linkedin' ) . '</a>';
			}
			return $actions;
		}

		// Offer the action only when the credentials are filled in and the connection is valid.
		if ( ! TRUONGGIANG_LinkedIn_Settings::is_ready() ) {
			return $actions;
		}

		$url = wp_nonce_url(
			admin_url( 'admin-post.php?action=truonggiang_linkedin_share&post=' . $post->ID ),
			'truonggiang_linkedin_share_' . $post->ID
		);

		$actions['truonggiang_linkedin'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Post to LinkedIn', 'truonggiang-linkedin' ) . '</a>';
		return $actions;
	}

	/**
	 * The public LinkedIn page for a post URN, for example urn:li:share:123 or urn:li:ugcPost:123.
	 * Returns an empty string for anything else, so nothing unexpected ends up in a link.
	 *
	 * @param string $urn Post URN returned by LinkedIn.
	 * @return string
	 */
	public static function post_url( $urn ) {
		if ( ! preg_match( '/^urn:li:(share|ugcPost):\d+$/', (string) $urn ) ) {
			return '';
		}
		return 'https://www.linkedin.com/feed/update/' . $urn . '/';
	}

	public static function handle_manual_share() {
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		check_admin_referer( 'truonggiang_linkedin_share_' . $post_id );

		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You cannot share this post.', 'truonggiang-linkedin' ) );
		}

		$result = self::share_post( $post_id );
		if ( is_wp_error( $result ) ) {
			TRUONGGIANG_LinkedIn_Settings::flash(
				'error',
				sprintf(
					/* translators: %s: error message */
					__( 'LinkedIn share failed: %s', 'truonggiang-linkedin' ),
					$result->get_error_message()
				)
			);
		} else {
			$message = __( 'Shared to LinkedIn.', 'truonggiang-linkedin' );
			$note    = (string) ( self::last_result()['note'] ?? '' );
			if ( '' !== $note ) {
				$message .= ' ' . $note;
			}
			TRUONGGIANG_LinkedIn_Settings::flash( 'success', $message );
		}

		wp_safe_redirect( admin_url( 'edit.php' ) );
		exit;
	}

	private static function record( $post, $ok, $message, $note = '' ) {
		update_option(
			self::OPTION_LAST,
			array(
				'post_id' => (int) $post->ID,
				'title'   => self::plain_text( $post->post_title ),
				'time'    => time(),
				'ok'      => (bool) $ok,
				'message' => (string) $message,
				'note'    => (string) $note,
			),
			false
		);
	}

	/**
	 * Uploads the featured image and returns its LinkedIn image URN. An empty string means the post has no
	 * featured image.
	 *
	 * @param WP_Post $post      The post.
	 * @param string  $token     Bearer token.
	 * @param string  $owner_urn urn:li:person:{id}.
	 * @return string|WP_Error
	 */
	private static function upload_thumbnail( $post, $token, $owner_urn ) {
		$thumb_id = (int) get_post_thumbnail_id( $post->ID );
		if ( 0 === $thumb_id ) {
			return '';
		}

		$bytes = self::image_bytes( $thumb_id );
		if ( is_wp_error( $bytes ) ) {
			return $bytes;
		}

		return TRUONGGIANG_LinkedIn_Api::upload_image( $token, $owner_urn, $bytes );
	}

	/**
	 * The featured image as bytes LinkedIn accepts. Images with a side over MAX_SIDE are scaled down, and formats
	 * other than JPG, PNG and GIF are converted to JPG. Without an image editor, the file is sent as it is, and a
	 * format LinkedIn does not take is an error.
	 *
	 * @param int $thumb_id Attachment ID.
	 * @return string|WP_Error
	 */
	private static function image_bytes( $thumb_id ) {
		$mime    = (string) get_post_mime_type( $thumb_id );
		$convert = ! in_array( $mime, self::IMAGE_TYPES, true );
		$path    = (string) get_attached_file( $thumb_id );

		if ( '' === $path || ! is_readable( $path ) ) {
			// Offloaded media (R2) may have no local copy, so download the original.
			if ( $convert ) {
				return self::format_error();
			}
			return self::download( (string) wp_get_attachment_url( $thumb_id ) );
		}

		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return $convert ? self::format_error() : self::read( $path );
		}

		$size   = $editor->get_size();
		$resize = max( (int) $size['width'], (int) $size['height'] ) > self::MAX_SIDE;
		if ( ! $resize && ! $convert ) {
			return self::read( $path );
		}

		return self::render_with_editor( $editor, $resize, $convert ? 'image/jpeg' : $mime );
	}

	/**
	 * @param WP_Image_Editor $editor Editor loaded with the image.
	 * @param bool            $resize Whether to scale the image down to MAX_SIDE.
	 * @param string          $mime   Output format.
	 * @return string|WP_Error
	 */
	private static function render_with_editor( $editor, $resize, $mime ) {
		if ( $resize ) {
			$done = $editor->resize( self::MAX_SIDE, self::MAX_SIDE, false );
			if ( is_wp_error( $done ) ) {
				return $done;
			}
		}

		$tmp = wp_tempnam( 'truonggiang-linkedin' );
		if ( ! $tmp ) {
			return new WP_Error( 'image_temp', __( 'A temporary file could not be created for the image.', 'truonggiang-linkedin' ) );
		}

		$saved = $editor->save( $tmp, $mime );
		$bytes = is_wp_error( $saved ) ? $saved : self::read( $tmp );

		if ( is_file( $tmp ) ) {
			unlink( $tmp );
		}
		return $bytes;
	}

	/**
	 * @param string $url Attachment URL.
	 * @return string|WP_Error
	 */
	private static function download( $url ) {
		if ( '' === $url ) {
			return new WP_Error( 'image_missing', __( 'The featured image file could not be found.', 'truonggiang-linkedin' ) );
		}

		$response = wp_remote_get( $url, array( 'timeout' => 30 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new WP_Error(
				'image_download',
				/* translators: %d: HTTP status code */
				sprintf( __( 'The featured image could not be downloaded (HTTP %d).', 'truonggiang-linkedin' ), $code )
			);
		}

		return (string) wp_remote_retrieve_body( $response );
	}

	/**
	 * @param string $path File path.
	 * @return string|WP_Error
	 */
	private static function read( $path ) {
		$bytes = file_get_contents( $path );
		if ( false === $bytes ) {
			return new WP_Error( 'image_read', __( 'The featured image file could not be read.', 'truonggiang-linkedin' ) );
		}
		return $bytes;
	}

	private static function format_error() {
		return new WP_Error( 'image_format', __( 'LinkedIn takes only JPG, PNG and GIF images, and this one could not be converted.', 'truonggiang-linkedin' ) );
	}

	/**
	 * The post's content when it has a featured image: the uploaded image, shown as a single image post.
	 *
	 * @param string $image_urn urn:li:image:{id}.
	 * @return array
	 */
	private static function image_content( $image_urn ) {
		return array( 'media' => array( 'id' => $image_urn ) );
	}

	/**
	 * True when LinkedIn answered with a 4xx status. Network failures and 5xx responses do not count, because the
	 * post may already exist in those cases and a retry could post it twice.
	 *
	 * @param WP_Error $error Error from create_post.
	 * @return bool
	 */
	private static function is_client_error( $error ) {
		$data   = $error->get_error_data();
		$status = is_array( $data ) ? (int) ( $data['status'] ?? 0 ) : 0;
		return 'linkedin_http' === $error->get_error_code() && $status >= 400 && $status < 500;
	}

	private static function no_image_note( $error ) {
		return sprintf(
			/* translators: %s: reason the image was not used */
			__( 'Posted without the image: %s', 'truonggiang-linkedin' ),
			$error->get_error_message()
		);
	}

	private static function title( $post ) {
		return mb_substr( self::plain_text( $post->post_title ), 0, self::TITLE_LENGTH );
	}

	/**
	 * The article text as plain text. Paragraphs, headings and list items each end a line, and a blank line separates
	 * paragraphs and headings. Shortcodes, block comments and other tags are removed, and entities are decoded.
	 *
	 * @param WP_Post $post The post.
	 * @return string
	 */
	private static function body( $post ) {
		$html = strip_shortcodes( (string) $post->post_content );
		$html = (string) preg_replace( '#</(p|h[1-6]|blockquote|figcaption|pre|ul|ol)>|<br\s*/?>#i', "\n\n", $html );
		$html = (string) preg_replace( '#</li>#i', "\n", $html );

		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		$text = (string) preg_replace( '/[^\S\n]+/', ' ', $text );
		$text = (string) preg_replace( '/ ?\n ?/', "\n", $text );
		$text = (string) preg_replace( '/\n{3,}/', "\n\n", $text );

		return trim( $text );
	}

	/**
	 * Post titles and excerpts can contain HTML entities. LinkedIn shows plain text, so decode them here.
	 * Block-level tags become spaces first, so "<p>One.</p><p>Two.</p>" reads "One. Two.", not "One.Two.".
	 *
	 * @param string $html Text that may contain tags or entities.
	 * @return string
	 */
	private static function plain_text( $html ) {
		$spaced = preg_replace( '#</(p|div|li|h[1-6]|blockquote|figcaption|tr|td|th)>|<br\s*/?>#i', ' ', (string) $html );
		return trim( html_entity_decode( wp_strip_all_tags( (string) $spaced ), ENT_QUOTES, 'UTF-8' ) );
	}
}
