<?php
/**
 * Projects: a custom post type with tags, a category, a role, a tech stack, highlights, a flow and a gallery of images.
 * Lists at /projects/.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the project post type and its tag taxonomy.
 */
function truonggiang_register_project_post_type() {
	register_post_type(
		'project',
		array(
			'labels'       => array(
				'name'          => __( 'Projects', 'truonggiang' ),
				'singular_name' => __( 'Project', 'truonggiang' ),
				'add_new_item'  => __( 'Add new project', 'truonggiang' ),
				'add_new'       => __( 'Add new', 'truonggiang' ),
				'edit_item'     => __( 'Edit project', 'truonggiang' ),
				'all_items'     => __( 'All projects', 'truonggiang' ),
				'search_items'  => __( 'Search projects', 'truonggiang' ),
			),
			'public'       => true,
			'has_archive'  => 'projects',
			'rewrite'      => array( 'slug' => 'projects' ),
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-portfolio',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
		)
	);

	register_taxonomy(
		'project_tag',
		'project',
		array(
			'labels'       => array(
				'name'          => __( 'Project tags', 'truonggiang' ),
				'singular_name' => __( 'Project tag', 'truonggiang' ),
			),
			'public'       => true,
			'hierarchical' => false,
			'show_in_rest' => true,
			'rewrite'      => array( 'slug' => 'project-tag' ),
		)
	);
}
add_action( 'init', 'truonggiang_register_project_post_type' );

/**
 * Add the "Project details" box to the project editor.
 */
function truonggiang_add_project_meta_box() {
	add_meta_box(
		'truonggiang_project_details',
		__( 'Project details', 'truonggiang' ),
		'truonggiang_render_project_meta_box',
		'project',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'truonggiang_add_project_meta_box' );

/**
 * Add the "Project images" panel to the project editor. It sits above the project details.
 */
function truonggiang_add_project_images_meta_box() {
	add_meta_box(
		'truonggiang_project_images',
		__( 'Project images', 'truonggiang' ),
		'truonggiang_render_project_images_meta_box',
		'project',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'truonggiang_add_project_images_meta_box' );

/**
 * The images panel: the chosen images as thumbnails, in order. assets/js/project-images.js adds, removes and reorders
 * them, and writes their IDs to the hidden field.
 *
 * @param WP_Post $post Current project.
 */
function truonggiang_render_project_images_meta_box( $post ) {
	wp_nonce_field( 'truonggiang_project_images', 'truonggiang_project_images_nonce' );

	$ids = truonggiang_project_gallery_ids( $post->ID );
	?>
	<div id="truonggiang-project-images" class="truonggiang-project-images">
		<p class="description"><?php esc_html_e( 'Choose several images at once, or upload them from this panel. Drag them to change the order: the first image is shown first on the project page. While there are none, the featured image is shown.', 'truonggiang' ); ?></p>
		<input type="hidden" name="truonggiang_project_images" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
		<ul class="truonggiang-project-images__list">
			<?php foreach ( $ids as $id ) : ?>
				<li class="truonggiang-project-images__item" data-id="<?php echo esc_attr( (string) $id ); ?>">
					<img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $id, 'thumbnail' ) ); ?>" alt="<?php echo esc_attr( get_the_title( $id ) ); ?>">
					<button type="button" class="button-link-delete truonggiang-project-images__remove"><?php esc_html_e( 'Remove', 'truonggiang' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="truonggiang-project-images__empty"<?php echo $ids ? ' hidden' : ''; ?>><?php esc_html_e( 'No images yet.', 'truonggiang' ); ?></p>
		<p>
			<button type="button" class="button button-secondary truonggiang-project-images__add" data-title="<?php esc_attr_e( 'Project images', 'truonggiang' ); ?>" data-button="<?php esc_attr_e( 'Add to project', 'truonggiang' ); ?>"><?php esc_html_e( 'Add images', 'truonggiang' ); ?></button>
		</p>
		<template class="truonggiang-project-images__template">
			<li class="truonggiang-project-images__item">
				<img src="" alt="">
				<button type="button" class="button-link-delete truonggiang-project-images__remove"><?php esc_html_e( 'Remove', 'truonggiang' ); ?></button>
			</li>
		</template>
	</div>
	<?php
}

/**
 * Load the media picker and the sorting for the images panel, on the project editor only.
 *
 * @param string $hook Current admin page.
 */
function truonggiang_enqueue_project_admin( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || 'project' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style(
		'truonggiang-project-admin',
		get_theme_file_uri( 'assets/css/project-admin.css' ),
		array(),
		(string) filemtime( get_theme_file_path( 'assets/css/project-admin.css' ) )
	);
	wp_enqueue_script(
		'truonggiang-project-images',
		get_theme_file_uri( 'assets/js/project-images.js' ),
		array( 'jquery', 'jquery-ui-sortable', 'media-editor' ),
		(string) filemtime( get_theme_file_path( 'assets/js/project-images.js' ) ),
		true
	);
}
add_action( 'admin_enqueue_scripts', 'truonggiang_enqueue_project_admin' );

/**
 * Fields for the project box: category, role, tech stack, highlights and flow.
 *
 * @param WP_Post $post Current project.
 */
function truonggiang_render_project_meta_box( $post ) {
	wp_nonce_field( 'truonggiang_project_details', 'truonggiang_project_nonce' );

	$category   = get_post_meta( $post->ID, 'project_category', true );
	$role       = get_post_meta( $post->ID, 'project_role', true );
	$tech_stack = get_post_meta( $post->ID, 'project_tech_stack', true );
	$highlights = get_post_meta( $post->ID, 'project_highlights', true );
	$flow       = get_post_meta( $post->ID, 'project_flow', true );
	?>
	<p>
		<label for="truonggiang_project_category"><strong><?php esc_html_e( 'Category', 'truonggiang' ); ?></strong></label><br>
		<input type="text" class="widefat" id="truonggiang_project_category" name="truonggiang_project_category" value="<?php echo esc_attr( $category ); ?>" placeholder="<?php esc_attr_e( 'Payment infrastructure', 'truonggiang' ); ?>">
	</p>
	<p>
		<label for="truonggiang_project_role"><strong><?php esc_html_e( 'Role', 'truonggiang' ); ?></strong></label><br>
		<span class="description"><?php esc_html_e( 'Your part in this project. Shown in the sidebar of the project page.', 'truonggiang' ); ?></span>
		<input type="text" class="widefat" id="truonggiang_project_role" name="truonggiang_project_role" value="<?php echo esc_attr( $role ); ?>" placeholder="<?php esc_attr_e( 'Lead engineer', 'truonggiang' ); ?>">
	</p>
	<p>
		<label for="truonggiang_project_tech_stack"><strong><?php esc_html_e( 'Tech stack', 'truonggiang' ); ?></strong></label><br>
		<span class="description"><?php esc_html_e( 'Separate the technologies with commas. Shown in the sidebar of the project page. While empty, the project tags are shown there instead.', 'truonggiang' ); ?></span>
		<input type="text" class="widefat" id="truonggiang_project_tech_stack" name="truonggiang_project_tech_stack" value="<?php echo esc_attr( $tech_stack ); ?>" placeholder="<?php esc_attr_e( 'Laravel, Vue, PostgreSQL, Redis', 'truonggiang' ); ?>">
	</p>
	<p>
		<label for="truonggiang_project_highlights"><strong><?php esc_html_e( 'Design highlights', 'truonggiang' ); ?></strong></label><br>
		<span class="description"><?php esc_html_e( 'One per line. Shown in the sidebar of the project page.', 'truonggiang' ); ?></span>
		<textarea class="widefat" rows="4" id="truonggiang_project_highlights" name="truonggiang_project_highlights"><?php echo esc_textarea( $highlights ); ?></textarea>
	</p>
	<p>
		<label for="truonggiang_project_flow"><strong><?php esc_html_e( 'Conceptual flow', 'truonggiang' ); ?></strong></label><br>
		<span class="description"><?php esc_html_e( 'One step per line, in order. Shown as the flow strip on the project page.', 'truonggiang' ); ?></span>
		<textarea class="widefat" rows="4" id="truonggiang_project_flow" name="truonggiang_project_flow"><?php echo esc_textarea( $flow ); ?></textarea>
	</p>
	<?php
}

/**
 * Save the project box fields.
 *
 * @param int $post_id Project ID.
 */
function truonggiang_save_project_meta( $post_id ) {
	if ( ! isset( $_POST['truonggiang_project_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['truonggiang_project_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'truonggiang_project_details' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$fields = array(
		'project_category'   => 'sanitize_text_field',
		'project_role'       => 'sanitize_text_field',
		'project_tech_stack' => 'sanitize_text_field',
		'project_highlights' => 'sanitize_textarea_field',
		'project_flow'       => 'sanitize_textarea_field',
	);

	foreach ( $fields as $key => $sanitize ) {
		$input = 'truonggiang_' . $key;
		if ( isset( $_POST[ $input ] ) ) {
			update_post_meta( $post_id, $key, call_user_func( $sanitize, wp_unslash( $_POST[ $input ] ) ) );
		}
	}
}
add_action( 'save_post_project', 'truonggiang_save_project_meta' );

/**
 * Save the images panel: the IDs in the order they were shown. Only images are kept, each once. An empty field removes
 * the gallery.
 *
 * @param int $post_id Project ID.
 */
function truonggiang_save_project_images( $post_id ) {
	if ( ! isset( $_POST['truonggiang_project_images_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['truonggiang_project_images_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'truonggiang_project_images' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['truonggiang_project_images'] ) ) {
		return;
	}

	$ids = truonggiang_clean_image_ids(
		explode( ',', sanitize_text_field( wp_unslash( $_POST['truonggiang_project_images'] ) ) )
	);

	if ( $ids ) {
		update_post_meta( $post_id, 'project_images', $ids );
	} else {
		delete_post_meta( $post_id, 'project_images' );
	}
}
add_action( 'save_post_project', 'truonggiang_save_project_images' );

/**
 * Keep the values that are IDs of images that exist, each once, in their order.
 *
 * @param array $values Values to check. Anything that is not a positive whole number is dropped.
 * @return int[]
 */
function truonggiang_clean_image_ids( array $values ) {
	$ids = array();
	foreach ( $values as $value ) {
		$id = absint( $value );
		if ( $id > 0 && ! in_array( $id, $ids, true ) && wp_attachment_is_image( $id ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/**
 * The gallery of a project: its saved images that still exist, in order.
 *
 * @param int $post_id Project ID.
 * @return int[]
 */
function truonggiang_project_gallery_ids( $post_id ) {
	return truonggiang_clean_image_ids( (array) get_post_meta( $post_id, 'project_images', true ) );
}

/**
 * The images shown on the project page: the gallery, or the featured image while the gallery is empty.
 *
 * @param int $post_id Project ID.
 * @return int[]
 */
function truonggiang_project_images( $post_id ) {
	$ids = truonggiang_project_gallery_ids( $post_id );
	if ( ! $ids ) {
		$ids = truonggiang_clean_image_ids( array( get_post_thumbnail_id( $post_id ) ) );
	}
	return $ids;
}

/**
 * The tech stack of a project, from its comma separated field.
 *
 * @param int $post_id Project ID.
 * @return string[]
 */
function truonggiang_project_tech_stack( $post_id ) {
	$items = array_map( 'trim', explode( ',', (string) get_post_meta( $post_id, 'project_tech_stack', true ) ) );
	return array_values( array_filter( $items, 'strlen' ) );
}
