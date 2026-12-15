<?php
/**
 * Shares published blog posts to LinkedIn, plus the manual "Share to LinkedIn" row action.
 *
 * A post is queued when it is first published and shared on shutdown, after the editor's response is built. This
 * is the same approach the R2 uploader uses, and it does not depend on WP-Cron loopback requests. Each post is
 * shared once: the LinkedIn post URN is kept in post meta, so later edits never post again.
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

	/** LinkedIn's commentary limit is 3000 characters. Stay under it. */
	const MAX_LENGTH = 2900;

	const CTA = 'Read on my blog: ';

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
		if ( get_post_meta( $post->ID, self::META_URN, true ) ) {
			return new WP_Error( 'already_shared', __( 'This post was already shared.', 'truonggiang-linkedin' ) );
		}

		$connection = TRUONGGIANG_LinkedIn_Settings::connection();
		if ( is_wp_error( $connection ) ) {
			self::record( $post, false, $connection->get_error_message() );
			return $connection;
		}

		$urn = TRUONGGIANG_LinkedIn_Api::create_post(
			$connection['access_token'],
			$connection['person_urn'],
			self::build_text( $post )
		);
		if ( is_wp_error( $urn ) ) {
			self::record( $post, false, $urn->get_error_message() );
			return $urn;
		}

		update_post_meta( $post->ID, self::META_URN, $urn );
		update_post_meta( $post->ID, self::META_SHARED, time() );
		self::record( $post, true, $urn );

		return $urn;
	}

	/**
	 * The text of the LinkedIn post: title, excerpt, then the link back to the post.
	 *
	 * @param WP_Post $post The post.
	 * @return string
	 */
	public static function build_text( $post ) {
		$title = mb_substr( self::plain_text( $post->post_title ), 0, 200 );

		if ( '' !== trim( (string) $post->post_excerpt ) ) {
			$excerpt = self::plain_text( $post->post_excerpt );
		} else {
			$excerpt = wp_trim_words( self::plain_text( strip_shortcodes( $post->post_content ) ), 40, '…' );
		}

		$url = get_permalink( $post );

		// The excerpt gives way first, so the link always fits. The four characters are the two line breaks
		// between title, excerpt and link.
		$room = self::MAX_LENGTH - mb_strlen( $title ) - mb_strlen( self::CTA . $url ) - 4;
		if ( mb_strlen( $excerpt ) > $room ) {
			$excerpt = $room > 1 ? rtrim( mb_substr( $excerpt, 0, $room - 1 ) ) . '…' : '';
		}

		$parts = array();
		if ( '' !== $title ) {
			$parts[] = $title;
		}
		if ( '' !== $excerpt ) {
			$parts[] = $excerpt;
		}
		$parts[] = self::CTA . $url;

		return implode( "\n\n", $parts );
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

		if ( get_post_meta( $post->ID, self::META_URN, true ) ) {
			$actions['truonggiang_linkedin'] = esc_html__( 'Shared on LinkedIn', 'truonggiang-linkedin' );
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
			TRUONGGIANG_LinkedIn_Settings::flash( 'success', __( 'Shared to LinkedIn.', 'truonggiang-linkedin' ) );
		}

		wp_safe_redirect( admin_url( 'edit.php' ) );
		exit;
	}

	private static function record( $post, $ok, $message ) {
		update_option(
			self::OPTION_LAST,
			array(
				'post_id' => (int) $post->ID,
				'title'   => self::plain_text( $post->post_title ),
				'time'    => time(),
				'ok'      => (bool) $ok,
				'message' => (string) $message,
			),
			false
		);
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
