<?php
/**
 * Blog: entries written like Posts, with an optional YouTube or TikTok video shown above the text. The Blog page lists
 * them together with the Posts. They are never shared to LinkedIn: the LinkedIn plugin shares only the built-in posts.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the blog post type. It takes the categories and tags of Posts. It has no archive of its own: the Blog page
 * lists it with the Posts (see truonggiang_blog_in_lists()).
 */
function truonggiang_register_blog_post_type() {
	register_post_type(
		'blog',
		array(
			'labels'        => array(
				'name'          => __( 'Blog', 'truonggiang' ),
				'singular_name' => __( 'Blog entry', 'truonggiang' ),
				'add_new_item'  => __( 'Add new blog entry', 'truonggiang' ),
				'add_new'       => __( 'Add new', 'truonggiang' ),
				'edit_item'     => __( 'Edit blog entry', 'truonggiang' ),
				'all_items'     => __( 'All blog entries', 'truonggiang' ),
				'search_items'  => __( 'Search blog entries', 'truonggiang' ),
			),
			'public'        => true,
			'has_archive'   => false,
			'rewrite'       => array(
				'slug'       => 'blog',
				'with_front' => false,
			),
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-format-video',
			'menu_position' => 6,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
		)
	);

	register_taxonomy_for_object_type( 'category', 'blog' );
	register_taxonomy_for_object_type( 'post_tag', 'blog' );
}
add_action( 'init', 'truonggiang_register_blog_post_type' );

/**
 * Flush the rewrite rules once, so /blog/<entry>/ works without saving the permalinks by hand. Change the option's value
 * when the rules change.
 */
function truonggiang_flush_blog_rewrites() {
	if ( '1' === get_option( 'truonggiang_blog_rewrites' ) ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'truonggiang_blog_rewrites', '1', false );
}
add_action( 'init', 'truonggiang_flush_blog_rewrites', 20 );

/**
 * Add the "Video" box to the blog editor.
 */
function truonggiang_add_blog_video_meta_box() {
	add_meta_box(
		'truonggiang_blog_video',
		__( 'Video', 'truonggiang' ),
		'truonggiang_render_blog_video_meta_box',
		'blog',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'truonggiang_add_blog_video_meta_box' );

/**
 * The video field: one link, from YouTube or TikTok.
 *
 * @param WP_Post $post Current blog entry.
 */
function truonggiang_render_blog_video_meta_box( $post ) {
	wp_nonce_field( 'truonggiang_blog_video', 'truonggiang_blog_video_nonce' );

	$url = (string) get_post_meta( $post->ID, 'blog_video_url', true );
	?>
	<p>
		<label for="truonggiang_blog_video_url"><strong><?php esc_html_e( 'YouTube or TikTok link', 'truonggiang' ); ?></strong></label><br>
		<span class="description"><?php esc_html_e( 'Optional. Paste the full link of the video, for example https://www.youtube.com/watch?v=... or https://www.tiktok.com/@name/video/... The video is shown above the text. TikTok short links (vm.tiktok.com) do not work here: open the video and copy the address from the browser.', 'truonggiang' ); ?></span>
		<input type="text" class="widefat" id="truonggiang_blog_video_url" name="truonggiang_blog_video_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://">
	</p>
	<?php if ( '' !== $url && '' === truonggiang_blog_video_embed( $url ) ) : ?>
		<p class="notice notice-warning inline"><?php esc_html_e( 'This is not a YouTube or TikTok video link, so no video is shown on the site.', 'truonggiang' ); ?></p>
	<?php endif; ?>
	<?php
}

/**
 * Save the video link. An empty field removes it.
 *
 * @param int $post_id Blog entry ID.
 */
function truonggiang_save_blog_video( $post_id ) {
	if ( ! isset( $_POST['truonggiang_blog_video_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['truonggiang_blog_video_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'truonggiang_blog_video' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['truonggiang_blog_video_url'] ) ) {
		return;
	}

	$url = esc_url_raw( trim( (string) wp_unslash( $_POST['truonggiang_blog_video_url'] ) ) );
	if ( '' === $url ) {
		delete_post_meta( $post_id, 'blog_video_url' );
	} else {
		update_post_meta( $post_id, 'blog_video_url', $url );
	}
}
add_action( 'save_post_blog', 'truonggiang_save_blog_video' );

/**
 * The player for a YouTube or TikTok video link. Only the video ID is taken from the link, and it must have the ID
 * format of that site, so the markup is built from known parts. Nothing is fetched from the other site while the page
 * is made.
 *
 * @param string $url Video link.
 * @return string Markup of the player, or an empty string when the link is not a YouTube or TikTok video.
 */
function truonggiang_blog_video_embed( $url ) {
	$parts = wp_parse_url( trim( (string) $url ) );
	if (
		! is_array( $parts )
		|| empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true )
		|| empty( $parts['host'] )
	) {
		return '';
	}

	$host = strtolower( (string) preg_replace( '#^(www|m)\.#', '', $parts['host'] ) );
	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';

	if ( 'youtu.be' === $host || 'youtube.com' === $host ) {
		$youtube_id = '';
		if ( 'youtu.be' === $host ) {
			$youtube_id = trim( $path, '/' );
		} elseif ( '/watch' === $path ) {
			parse_str( isset( $parts['query'] ) ? (string) $parts['query'] : '', $query );
			$youtube_id = isset( $query['v'] ) && is_string( $query['v'] ) ? $query['v'] : '';
		} elseif ( preg_match( '#^/(?:shorts|embed|live)/([^/]+)/?$#', $path, $match ) ) {
			$youtube_id = $match[1];
		}

		if ( ! preg_match( '#^[A-Za-z0-9_-]{11}$#', $youtube_id ) ) {
			return '';
		}

		return sprintf(
			'<div class="article__video article__video--youtube"><iframe src="%s" title="%s" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>',
			esc_url( 'https://www.youtube-nocookie.com/embed/' . $youtube_id ),
			esc_attr__( 'Video from YouTube', 'truonggiang' )
		);
	}

	if ( 'tiktok.com' === $host && preg_match( '#^/(?:@[^/]+/)?video/(\d+)/?$#', $path, $match ) ) {
		return sprintf(
			'<div class="article__video article__video--tiktok"><iframe src="%s" title="%s" loading="lazy" allow="encrypted-media; fullscreen" allowfullscreen></iframe></div>',
			esc_url( 'https://www.tiktok.com/embed/v2/' . $match[1] ),
			esc_attr__( 'Video from TikTok', 'truonggiang' )
		);
	}

	return '';
}

/**
 * The video of an entry, ready to print above its text. Empty when the entry has none, including every Post.
 *
 * @param int $post_id Entry ID.
 * @return string
 */
function truonggiang_blog_video_html( $post_id ) {
	return truonggiang_blog_video_embed( (string) get_post_meta( $post_id, 'blog_video_url', true ) );
}

/**
 * The Blog page, search and the category and tag archives list Posts and blog entries together, newest first.
 *
 * @param WP_Query $query Query being built.
 */
function truonggiang_blog_in_lists( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( $query->is_home() || $query->is_search() || $query->is_category() || $query->is_tag() ) {
		$query->set( 'post_type', array( 'post', 'blog' ) );
	}
}
add_action( 'pre_get_posts', 'truonggiang_blog_in_lists' );

/**
 * Posts > Add new asks what to write: a Post or a Blog entry. Blog > Add new goes straight to a blog entry, because it
 * names the type. The screen is printed as a normal admin page, and the request ends there.
 */
function truonggiang_choose_new_content_type() {
	if ( isset( $_GET['post_type'] ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	global $title, $parent_file, $submenu_file;
	$title        = __( 'Add new', 'truonggiang' );
	$parent_file  = 'edit.php';
	$submenu_file = 'post-new.php';

	require_once ABSPATH . 'wp-admin/admin-header.php';

	$options = array(
		array(
			'url'         => admin_url( 'post-new.php?post_type=post' ),
			'label'       => __( 'Post', 'truonggiang' ),
			'description' => __( 'A written article, as before.', 'truonggiang' ),
		),
		array(
			'url'         => admin_url( 'post-new.php?post_type=blog' ),
			'label'       => __( 'Blog entry', 'truonggiang' ),
			'description' => __( 'A written entry that can also carry one YouTube or TikTok video.', 'truonggiang' ),
		),
	);
	?>
	<div class="wrap truonggiang-choose">
		<h1><?php esc_html_e( 'Add new', 'truonggiang' ); ?></h1>
		<p><?php esc_html_e( 'What do you want to write?', 'truonggiang' ); ?></p>
		<div class="truonggiang-choose__options">
			<?php foreach ( $options as $option ) : ?>
				<a class="truonggiang-choose__option" href="<?php echo esc_url( $option['url'] ); ?>">
					<strong><?php echo esc_html( $option['label'] ); ?></strong>
					<span><?php echo esc_html( $option['description'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<style>
		.truonggiang-choose__options { display: grid; gap: 1rem; grid-template-columns: repeat( auto-fit, minmax( 240px, 1fr ) ); max-width: 720px; margin-top: 1.5rem; }
		.truonggiang-choose__option { display: grid; gap: 0.5rem; padding: 1.5rem; border: 1px solid #c3c4c7; border-radius: 4px; background: #fff; color: #1d2327; text-decoration: none; }
		.truonggiang-choose__option:hover, .truonggiang-choose__option:focus { border-color: #2271b1; color: #2271b1; }
		.truonggiang-choose__option strong { font-size: 1.25rem; }
		.truonggiang-choose__option span { color: #50575e; }
	</style>
	<?php
	require_once ABSPATH . 'wp-admin/admin-footer.php';
	exit;
}
add_action( 'load-post-new.php', 'truonggiang_choose_new_content_type' );

/**
 * REST API: POST /wp/v2/posts takes an optional "type": "post" (the default) or "blog". With "blog", the new item is a
 * blog entry. Only new items take a type: an update keeps the type it has. Any other value gets a 400 error.
 *
 * The posts controller sets the type again after this filter runs, so the choice is kept on the prepared post and
 * applied by truonggiang_rest_blog_insert_type() when the row is written.
 *
 * @param stdClass        $prepared_post Post prepared from the request.
 * @param WP_REST_Request $request       The request.
 * @return stdClass|WP_Error
 */
function truonggiang_rest_post_type_param( $prepared_post, $request ) {
	if ( ! empty( $prepared_post->ID ) ) {
		return $prepared_post;
	}

	// Not sent, or empty: a Post, as the posts endpoint has always made. Only "blog" changes the type.
	$type = $request->get_param( 'type' );
	if ( null === $type || '' === $type ) {
		$type = 'post';
	}

	if ( ! is_string( $type ) || ! in_array( $type, array( 'post', 'blog' ), true ) ) {
		return new WP_Error(
			'rest_invalid_param',
			__( 'Type must be "post" or "blog".', 'truonggiang' ),
			array(
				'status' => 400,
				'params' => array(
					'type' => __( 'Use "post" or "blog".', 'truonggiang' ),
				),
			)
		);
	}

	if ( 'blog' === $type ) {
		$prepared_post->truonggiang_post_type = 'blog';
	}

	return $prepared_post;
}
add_filter( 'rest_pre_insert_post', 'truonggiang_rest_post_type_param', 10, 2 );

/**
 * Write a new REST post as a blog entry when the request asked for one. Its slug is checked again among blog entries,
 * because the slug was made unique among Posts, and blog entries have their own URLs (/blog/<slug>/).
 *
 * @param array $data    Row about to be written, after sanitizing.
 * @param array $postarr The post as passed to wp_insert_post().
 * @return array
 */
function truonggiang_rest_blog_insert_type( $data, $postarr ) {
	if ( empty( $postarr['truonggiang_post_type'] ) || 'blog' !== $postarr['truonggiang_post_type'] || ! empty( $postarr['ID'] ) ) {
		return $data;
	}

	$data['post_type'] = 'blog';
	if ( '' !== $data['post_name'] ) {
		$data['post_name'] = wp_unique_post_slug( $data['post_name'], 0, $data['post_status'], 'blog', $data['post_parent'] );
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'truonggiang_rest_blog_insert_type', 10, 2 );

/**
 * REST responses for blog entries point at /wp/v2/blog, the endpoint that reads them. The posts endpoint answers 404
 * for a blog entry, so the links it gives would not work.
 *
 * @param WP_REST_Response $response Response for the post.
 * @param WP_Post          $post     The post.
 * @return WP_REST_Response
 */
function truonggiang_rest_blog_links( $response, $post ) {
	if ( 'blog' !== $post->post_type ) {
		return $response;
	}

	$response->remove_link( 'self' );
	$response->remove_link( 'collection' );
	$response->remove_link( 'about' );
	$response->add_link( 'self', rest_url( 'wp/v2/blog/' . (int) $post->ID ) );
	$response->add_link( 'collection', rest_url( 'wp/v2/blog' ) );
	$response->add_link( 'about', rest_url( 'wp/v2/types/blog' ) );

	return $response;
}
add_filter( 'rest_prepare_post', 'truonggiang_rest_blog_links', 10, 2 );
