<?php
/**
 * Work experience: one "experience" post per role, managed under Experience in wp-admin. The home page lists them
 * newest first. The post type has no public pages.
 *
 * @package truonggiang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the experience post type. It appears in wp-admin only, so it needs no permalinks.
 */
function truonggiang_register_experience_post_type() {
	register_post_type(
		'experience',
		array(
			'labels'              => array(
				'name'          => __( 'Experience', 'truonggiang' ),
				'singular_name' => __( 'Experience', 'truonggiang' ),
				'menu_name'     => __( 'Experience', 'truonggiang' ),
				'add_new'       => __( 'Add new', 'truonggiang' ),
				'add_new_item'  => __( 'Add new role', 'truonggiang' ),
				'edit_item'     => __( 'Edit role', 'truonggiang' ),
				'all_items'     => __( 'All roles', 'truonggiang' ),
				'search_items'  => __( 'Search roles', 'truonggiang' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'menu_icon'           => 'dashicons-id-alt',
			'supports'            => array( 'title' ),
		)
	);
}
add_action( 'init', 'truonggiang_register_experience_post_type' );

/**
 * Placeholder for the title field: the title is the role.
 *
 * @param string  $text Current placeholder.
 * @param WP_Post $post Current post.
 * @return string
 */
function truonggiang_experience_title_placeholder( $text, $post ) {
	if ( 'experience' === $post->post_type ) {
		return __( 'Role, for example Senior Software Engineer', 'truonggiang' );
	}
	return $text;
}
add_filter( 'enter_title_here', 'truonggiang_experience_title_placeholder', 10, 2 );

/**
 * Add the "Role details" box to the experience editor.
 */
function truonggiang_add_experience_meta_box() {
	add_meta_box(
		'truonggiang_experience_details',
		__( 'Role details', 'truonggiang' ),
		'truonggiang_render_experience_meta_box',
		'experience',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'truonggiang_add_experience_meta_box' );

/**
 * Fields for the role box: period, company and summary.
 *
 * @param WP_Post $post Current experience entry.
 */
function truonggiang_render_experience_meta_box( $post ) {
	wp_nonce_field( 'truonggiang_experience_details', 'truonggiang_experience_nonce' );

	$period  = get_post_meta( $post->ID, 'experience_period', true );
	$company = get_post_meta( $post->ID, 'experience_company', true );
	$note    = get_post_meta( $post->ID, 'experience_note', true );
	?>
	<p>
		<label for="truonggiang_experience_period"><strong><?php esc_html_e( 'Period', 'truonggiang' ); ?></strong></label><br>
		<span class="description"><?php esc_html_e( 'Shown on the left. Start with the year it began, for example 2023 — Now. Roles are sorted by that year, newest first.', 'truonggiang' ); ?></span>
		<input type="text" class="widefat" id="truonggiang_experience_period" name="truonggiang_experience_period" value="<?php echo esc_attr( $period ); ?>" placeholder="<?php esc_attr_e( '2023 — Now', 'truonggiang' ); ?>">
	</p>
	<p>
		<label for="truonggiang_experience_company"><strong><?php esc_html_e( 'Company', 'truonggiang' ); ?></strong></label><br>
		<input type="text" class="widefat" id="truonggiang_experience_company" name="truonggiang_experience_company" value="<?php echo esc_attr( $company ); ?>" placeholder="<?php esc_attr_e( 'Fintech startup', 'truonggiang' ); ?>">
	</p>
	<p>
		<label for="truonggiang_experience_note"><strong><?php esc_html_e( 'Summary', 'truonggiang' ); ?></strong></label><br>
		<span class="description"><?php esc_html_e( 'Shown under the role as bullet points. Each line becomes one bullet, so write one achievement per line.', 'truonggiang' ); ?></span>
		<textarea class="widefat" rows="6" id="truonggiang_experience_note" name="truonggiang_experience_note"><?php echo esc_textarea( $note ); ?></textarea>
	</p>
	<?php
}

/**
 * Save the role box fields.
 *
 * @param int $post_id Experience entry ID.
 */
function truonggiang_save_experience_meta( $post_id ) {
	if ( ! isset( $_POST['truonggiang_experience_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['truonggiang_experience_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'truonggiang_experience_details' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$fields = array(
		'experience_period'  => 'sanitize_text_field',
		'experience_company' => 'sanitize_text_field',
		'experience_note'    => 'sanitize_textarea_field',
	);

	foreach ( $fields as $key => $sanitize ) {
		$input = 'truonggiang_' . $key;
		if ( isset( $_POST[ $input ] ) ) {
			update_post_meta( $post_id, $key, call_user_func( $sanitize, wp_unslash( $_POST[ $input ] ) ) );
		}
	}
}
add_action( 'save_post_experience', 'truonggiang_save_experience_meta' );

/**
 * Show the period and company as columns in the Experience list, after the role.
 *
 * @param array<string, string> $columns Current columns.
 * @return array<string, string>
 */
function truonggiang_experience_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['experience_period']  = __( 'Period', 'truonggiang' );
			$new['experience_company'] = __( 'Company', 'truonggiang' );
		}
	}
	return $new;
}
add_filter( 'manage_experience_posts_columns', 'truonggiang_experience_columns' );

/**
 * Print the period or company for a column in the Experience list.
 *
 * @param string $column  Column name.
 * @param int    $post_id Experience entry ID.
 */
function truonggiang_experience_column_content( $column, $post_id ) {
	if ( 'experience_period' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'experience_period', true ) );
	} elseif ( 'experience_company' === $column ) {
		echo esc_html( get_post_meta( $post_id, 'experience_company', true ) );
	}
}
add_action( 'manage_experience_posts_custom_column', 'truonggiang_experience_column_content', 10, 2 );

/**
 * The first four-digit number in a period, for example 2023 in "2023 — Now". Zero if there is none.
 *
 * @param string $period Period text.
 * @return int
 */
function truonggiang_experience_start_year( $period ) {
	return preg_match( '/\d{4}/', (string) $period, $match ) ? (int) $match[0] : 0;
}

/**
 * The summary as bullet points: one per line. A bullet the author typed at the start of a line (•, ·, -, *) is
 * dropped, because the list draws its own marker.
 *
 * @param string $note Summary text, one point per line.
 * @return string[]
 */
function truonggiang_experience_points( $note ) {
	$points = array();
	foreach ( truonggiang_lines( $note ) as $line ) {
		$cleaned = preg_replace( '/^(?:[•·●▪]\s*|[\-\*–]\s+)/u', '', $line );
		$point   = trim( null === $cleaned ? $line : $cleaned );
		if ( '' !== $point ) {
			$points[] = $point;
		}
	}
	return $points;
}

/**
 * Published experience entries, newest first. Each has the keys the home page uses: year, role, org, note.
 *
 * @return array<int, array{year: string, role: string, org: string, note: string}>
 */
function truonggiang_get_experience_posts() {
	$posts = get_posts(
		array(
			'post_type'      => 'experience',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);

	$rows = array();
	foreach ( $posts as $post ) {
		$period = (string) get_post_meta( $post->ID, 'experience_period', true );
		$rows[] = array(
			'start' => truonggiang_experience_start_year( $period ),
			'item'  => array(
				'year' => $period,
				'role' => $post->post_title,
				'org'  => (string) get_post_meta( $post->ID, 'experience_company', true ),
				'note' => (string) get_post_meta( $post->ID, 'experience_note', true ),
			),
		);
	}

	// PHP's usort is stable, so roles that start in the same year keep the newest-first order from the query.
	usort(
		$rows,
		function ( $a, $b ) {
			return $b['start'] <=> $a['start'];
		}
	);

	return array_column( $rows, 'item' );
}
