<?php
/**
 * Projects: a custom post type with tags, a category, highlights and a flow. Lists at /projects/.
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
 * Fields for the project box: category, highlights and flow.
 *
 * @param WP_Post $post Current project.
 */
function truonggiang_render_project_meta_box( $post ) {
	wp_nonce_field( 'truonggiang_project_details', 'truonggiang_project_nonce' );

	$category   = get_post_meta( $post->ID, 'project_category', true );
	$highlights = get_post_meta( $post->ID, 'project_highlights', true );
	$flow       = get_post_meta( $post->ID, 'project_flow', true );
	?>
	<p>
		<label for="truonggiang_project_category"><strong><?php esc_html_e( 'Category', 'truonggiang' ); ?></strong></label><br>
		<input type="text" class="widefat" id="truonggiang_project_category" name="truonggiang_project_category" value="<?php echo esc_attr( $category ); ?>" placeholder="<?php esc_attr_e( 'Payment infrastructure', 'truonggiang' ); ?>">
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
